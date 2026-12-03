<?php

namespace App\Services;

use App\Enums\AccountMappingKey;
use App\Enums\AccountType;
use App\Enums\JournalStatus;
use App\Enums\OperationalTransactionStatus;
use App\Enums\OperationalTransactionType;
use App\Enums\PayrollComponentCategory;
use App\Enums\PayrollComponentType;
use App\Enums\PayrollRunStatus;
use App\Enums\PurchaseBillStatus;
use App\Enums\StaffAdvanceStatus;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\AccountMapping;
use App\Models\Branch;
use App\Models\DonationCategory;
use App\Models\FinancialAccount;
use App\Models\Fund;
use App\Models\ImprestFloat;
use App\Models\ImprestReplenishment;
use App\Models\JournalEntry;
use App\Models\OperationalTransaction;
use App\Models\PayableObligation;
use App\Models\PayrollComponent;
use App\Models\PayrollRun;
use App\Models\PayrollRunPayment;
use App\Models\PurchaseBill;
use App\Models\StaffAdvance;
use App\Models\User;
use App\Models\VoucherType;
use App\Services\Funds\FundRestrictionPolicy;
use App\Services\Payroll\StaffAdvanceService;
use App\Services\PettyCash\ImprestLedgerService;
use App\Support\AppSettings;
use Brick\Math\BigDecimal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class OperationalTransactionService
{
    public function __construct(
        private BranchAccess $branchAccess,
        private JournalPostingService $posting,
        private JournalReversalService $reversal,
        private AppSettings $settings,
        private AuditLogger $audit,
        private AccountMappingService $mappings,
        private ApprovalAuthorityService $authority,
        private SplitPaymentDetector $splits,
        private ManualJournalGuard $guard,
        private FundRestrictionPolicy $fundRules,
        private PayableObligationService $payableObligations,
        private ImprestLedgerService $imprest,
    ) {}

    /** @param array<string, mixed> $data */
    public function create(array $data, User $actor): OperationalTransaction
    {
        $type = OperationalTransactionType::from($data['type']);
        abort_unless($actor->can($type->permissionPrefix().'.create'), 403);

        return DB::transaction(function () use ($data, $type, $actor): OperationalTransaction {
            $branch = Branch::query()->findOrFail($data['branch_id']);
            abort_unless($this->branchAccess->canAccess($actor, $branch), 403);
            $amount = AccountingDecimal::of($data['amount']);
            if (! $amount->isPositive()) {
                throw ValidationException::withMessages(['amount' => 'Amount must be greater than zero.']);
            }
            $sourceKey = $this->payableObligations->settlementSourceKey($data);
            if ($sourceKey && ($existing = $this->payableObligations->existingSettlement($sourceKey, $data))) {
                return $existing;
            }
            $data = $this->payableObligations->prepareSettlement($data, $branch, $amount);
            $data = $this->applyMappingDefaults($type, $data);
            $this->validateMappings($type, $data, $branch);
            $this->guardFloat($type, isset($data['financial_account_id']) ? (int) $data['financial_account_id'] : null, AccountingDecimal::string($amount));
            $data = $this->applyFund($type, $data, $amount);
            if ($type === OperationalTransactionType::VendorPayment) {
                $data = $this->guardVendorPayment($data, $amount);
            } else {
                // Only a vendor payment settles a purchase bill; any other type must not count against one.
                $data['purchase_bill_id'] = null;
            }
            $this->guardPaymentLedger($type, $data);

            $transaction = OperationalTransaction::query()->create([
                ...collect($data)->except(['attachment', 'settlement_request_token'])->all(),
                ...($sourceKey ? ['source_key' => $sourceKey] : []),
                'amount' => AccountingDecimal::string($amount),
                'status' => OperationalTransactionStatus::Draft,
                'created_by' => $actor->id,
                'approval_tier' => $this->approvalTier($type, $amount, $data['settlement_type'] ?? null),
            ]);
            $this->audit->log($type->permissionPrefix().'.created', $transaction, ['type' => $type->value, 'branch_id' => $branch->id, 'amount' => AccountingDecimal::string($amount)]);
            if ($split = $this->splits->analyze($transaction)) {
                $this->audit->log($type->permissionPrefix().'.split_warning', $transaction, $split);
            }

            return $transaction;
        }, 3);
    }

    public function submit(OperationalTransaction $transaction, User $actor): OperationalTransaction
    {
        $prefix = $transaction->type->permissionPrefix();
        abort_unless($actor->can($prefix.'.submit'), 403);

        return DB::transaction(function () use ($transaction, $actor, $prefix): OperationalTransaction {
            $lockedPayableObligation = $this->payableObligations->lockSettlement($transaction->payable_obligation_id);
            $transaction = OperationalTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            $this->guardBranch($transaction, $actor);
            if (! $transaction->type->requiresApproval() || ! in_array($transaction->status, [OperationalTransactionStatus::Draft, OperationalTransactionStatus::Rejected], true)) {
                throw ValidationException::withMessages(['status' => 'This transaction is not eligible for submission.']);
            }
            $this->guardObligation($transaction, $lockedPayableObligation);
            $this->guardTransactionFloat($transaction);
            $this->guardSalaryPaymentDates($transaction);
            if ($transaction->type === OperationalTransactionType::Donation && $transaction->fund_id && $transaction->donation_category_id) {
                $fund = Fund::query()->find($transaction->fund_id);
                if ($fund) {
                    $this->validateDonationFundCompatibility((int) $transaction->donation_category_id, $fund);
                }
            }
            $transaction->update(['status' => OperationalTransactionStatus::Submitted, 'submitted_by' => $actor->id, 'submitted_at' => now(), 'rejection_reason' => null]);
            $this->audit->log($prefix.'.submitted', $transaction);

            return $transaction;
        }, 3);
    }

    public function approve(OperationalTransaction $transaction, User $actor): OperationalTransaction
    {
        $prefix = $transaction->type->permissionPrefix();
        if ($this->approvalBasis($transaction, $actor) === null) {
            $this->audit->log($prefix.'.approval_denied', $transaction, ['approval_tier' => $this->currentTier($transaction), 'amount' => $transaction->amount]);
            abort(403, 'You do not hold the approval authority this transaction requires.');
        }

        return DB::transaction(function () use ($transaction, $actor, $prefix): OperationalTransaction {
            $lockedPayableObligation = $this->payableObligations->lockSettlement($transaction->payable_obligation_id);
            $transaction = OperationalTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            $this->guardBranch($transaction, $actor);
            $basis = $this->approvalBasis($transaction, $actor);
            abort_if($basis === null, 403);
            if ($transaction->status !== OperationalTransactionStatus::Submitted || in_array($actor->id, [$transaction->created_by, $transaction->submitted_by], true)) {
                throw ValidationException::withMessages(['approval' => 'A submitted transaction requires approval by a different authorized user.']);
            }
            $this->guardObligation($transaction, $lockedPayableObligation);
            $this->guardTransactionFloat($transaction);
            $this->guardSalaryPaymentDates($transaction);
            $transaction->update(['status' => OperationalTransactionStatus::Approved, 'approval_tier' => $this->currentTier($transaction), 'approved_by' => $actor->id, 'approved_at' => now()]);
            $this->audit->log($prefix.'.approved', $transaction, ['approval_tier' => $transaction->approval_tier, 'authority_basis' => $basis, 'split_warning' => $this->splits->analyze($transaction)]);

            return $transaction;
        });
    }

    /**
     * The authority under which the user may approve this transaction, or
     * null. A payment above the configured threshold needs Director authority
     * by role or delegation; a permission alone is not enough.
     */
    public function approvalBasis(OperationalTransaction $transaction, User $actor): ?string
    {
        $prefix = $transaction->type->permissionPrefix();
        if (! $actor->is_active || ! $this->branchAccess->canAccess($actor, $transaction->branch)) {
            return null;
        }
        if ($this->currentTier($transaction) === 'director') {
            return $this->authority->directorBasis($actor, $transaction->branch, $transaction->amount, $this->highValuePermission($transaction->type), $prefix.'.approve');
        }

        return $actor->can($prefix.'.approve') ? 'standard' : null;
    }

    /** Whether the user may return this submitted transaction to its maker. */
    public function canReject(OperationalTransaction $transaction, User $actor): bool
    {
        $prefix = $transaction->type->permissionPrefix();

        return $actor->is_active
            && $transaction->status === OperationalTransactionStatus::Submitted
            && ! in_array($actor->id, [$transaction->created_by, $transaction->submitted_by], true)
            && ($actor->can($prefix.'.approve') || $actor->can($this->highValuePermission($transaction->type)))
            && $this->branchAccess->canAccess($actor, $transaction->branch);
    }

    /** Expenses and petty cash have no separate high-value permission. */
    private function highValuePermission(OperationalTransactionType $type): string
    {
        $prefix = $type->permissionPrefix();

        return in_array($type, [OperationalTransactionType::Expense, OperationalTransactionType::PettyCash], true) ? $prefix.'.approve' : $prefix.'.approve_high_value';
    }

    /** Whether the user may approve this submitted transaction right now. */
    public function canApprove(OperationalTransaction $transaction, User $actor): bool
    {
        return $transaction->status === OperationalTransactionStatus::Submitted
            && ! in_array($actor->id, [$transaction->created_by, $transaction->submitted_by], true)
            && $this->approvalBasis($transaction, $actor) !== null;
    }

    public function hasActivePayableSettlementsForSource(OperationalTransaction $transaction): bool
    {
        return $this->payableObligations->hasActiveSettlementsForSource($transaction);
    }

    public function pettyCashReversalBlockedReason(OperationalTransaction $transaction, bool $lock = false): ?string
    {
        if ($transaction->type !== OperationalTransactionType::PettyCash || $transaction->status !== OperationalTransactionStatus::Posted) {
            return null;
        }

        $financial = $transaction->financialAccount ?? ($transaction->financial_account_id ? FinancialAccount::query()->find($transaction->financial_account_id) : null);
        $float = $financial ? $this->imprest->activeFloatFor($financial, $lock) : null;
        if (! $float && $financial) {
            $query = ImprestFloat::query()->where('branch_id', $financial->branch_id)->where('account_id', $financial->account_id)->latest('id');
            $float = $lock ? $query->lockForUpdate()->first() : $query->first();
        }

        if (! $float) {
            return null;
        }

        $this->imprest->syncStatuses($float);

        $covering = ImprestReplenishment::query()->with('journalEntry')
            ->where('imprest_float_id', $float->id)
            ->whereNotIn('status', [ImprestReplenishment::CANCELLED, ImprestReplenishment::REVERSED])
            ->get()
            ->first(fn (ImprestReplenishment $rep): bool => in_array((int) $transaction->id, collect($rep->covered_voucher_ids)->map(fn ($id): int => (int) $id)->all(), true));

        if ($covering) {
            $voucherNumber = $covering->journalEntry?->voucher_number ?? ('#'.$covering->id);

            return "This petty cash voucher is covered by replenishment {$voucherNumber}. The replenishment journal must be reversed before this voucher can be reversed.";
        }

        $currentBalance = $this->imprest->balance($float);
        $newBalance = $currentBalance->plus(AccountingDecimal::of($transaction->amount));
        $floatCeiling = AccountingDecimal::of($float->float_amount);
        if ($newBalance->isGreaterThan($floatCeiling)) {
            return 'Reversing this voucher would cause the petty cash balance (PKR '.AccountingDecimal::string($newBalance).') to exceed the authorized imprest float of PKR '.AccountingDecimal::string($floatCeiling).'.';
        }

        return null;
    }

    private function guardPettyCashReversal(OperationalTransaction $transaction): void
    {
        if ($reason = $this->pettyCashReversalBlockedReason($transaction, true)) {
            $field = str_contains($reason, 'exceed') ? 'amount' : 'status';
            throw ValidationException::withMessages([$field => $reason]);
        }
    }

    /** Approval level for the amount under the threshold configured right now. */
    private function currentTier(OperationalTransaction $transaction): ?string
    {
        return $this->approvalTier($transaction->type, AccountingDecimal::of($transaction->amount), $transaction->settlement_type);
    }

    public function reject(OperationalTransaction $transaction, string $reason, User $actor): OperationalTransaction
    {
        $prefix = $transaction->type->permissionPrefix();
        abort_unless($actor->is_active && ($actor->can($prefix.'.approve') || $actor->can($this->highValuePermission($transaction->type))), 403);

        return DB::transaction(function () use ($transaction, $reason, $actor, $prefix): OperationalTransaction {
            $this->payableObligations->lockSettlement($transaction->payable_obligation_id);
            $transaction = OperationalTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            $this->guardBranch($transaction, $actor);
            if ($transaction->status !== OperationalTransactionStatus::Submitted || in_array($actor->id, [$transaction->created_by, $transaction->submitted_by], true)) {
                throw ValidationException::withMessages(['status' => 'Sirf doosra authorized user submitted transaction reject kar sakta hai.']);
            }
            $transaction->update(['status' => OperationalTransactionStatus::Rejected, 'rejection_reason' => $reason]);
            $this->audit->log($prefix.'.rejected', $transaction, ['reason' => $reason]);

            return $transaction->refresh();
        });
    }

    public function disburse(OperationalTransaction $transaction, User $actor): OperationalTransaction
    {
        $prefix = $transaction->type->permissionPrefix();
        abort_unless($actor->can($prefix.'.disburse'), 403);

        return DB::transaction(function () use ($transaction, $actor, $prefix): OperationalTransaction {
            $lockedPayableObligation = $this->payableObligations->lockSettlement($transaction->payable_obligation_id);
            $transaction = OperationalTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            $this->guardBranch($transaction, $actor);
            if (! $this->needsDisbursement($transaction) || $transaction->status !== OperationalTransactionStatus::Approved) {
                throw ValidationException::withMessages(['status' => 'Only an approved payment awaiting actual disbursement can be confirmed.']);
            }
            $this->guardObligation($transaction, $lockedPayableObligation);
            $this->guardTransactionFloat($transaction);
            $this->guardSalaryPaymentDates($transaction);
            $transaction->update(['status' => OperationalTransactionStatus::Disbursed, 'disbursed_by' => $actor->id, 'disbursed_at' => now()]);
            $this->audit->log($prefix.'.disbursed', $transaction);

            return $transaction;
        }, 3);
    }

    /** Whether the user may cancel this draft transaction now, for the screen. cancelDraft() checks everything again inside its lock. */
    public function canCancelDraft(OperationalTransaction $transaction, User $actor): bool
    {
        $prefix = $transaction->type->permissionPrefix();

        return $transaction->status === OperationalTransactionStatus::Draft
            && $transaction->journal_entry_id === null
            && $actor->is_active
            && $actor->can($prefix.'.cancel')
            && $this->branchAccess->canAccess($actor, $transaction->branch);
    }

    public function cancelDraft(OperationalTransaction $transaction, string $reason, User $actor): OperationalTransaction
    {
        $prefix = $transaction->type->permissionPrefix();
        abort_unless($actor->is_active && $actor->can($prefix.'.cancel'), 403);

        $reason = trim($reason);
        if (mb_strlen($reason) < 5 || mb_strlen($reason) > 2000) {
            throw ValidationException::withMessages(['reason' => 'Cancellation reason must be between 5 and 2000 characters.']);
        }

        return DB::transaction(function () use ($transaction, $reason, $actor, $prefix): OperationalTransaction {
            $transaction = OperationalTransaction::query()->with('branch')->lockForUpdate()->findOrFail($transaction->id);
            $this->guardBranch($transaction, $actor);

            if ($transaction->status !== OperationalTransactionStatus::Draft || $transaction->journal_entry_id !== null) {
                throw ValidationException::withMessages(['status' => 'Sirf draft transaction cancel kiya ja sakta hai.']);
            }

            $fromStatus = $transaction->status;
            $transaction->update(['status' => OperationalTransactionStatus::Cancelled]);

            $this->audit->log($prefix.'.cancelled', $transaction, [
                'from_status' => $fromStatus->value,
                'reason' => $reason,
                'cancelled_by' => $actor->id,
                'reference_number' => $transaction->reference_number,
                'amount' => $transaction->amount,
            ], $actor);

            return $transaction->refresh();
        }, 3);
    }

    /**
     * The only status from which a transaction may be posted: disbursed when money
     * leaves cash or bank, approved when only approval is required, otherwise draft.
     * post() and canPost() both use it, so the screen never offers a step the server refuses.
     */
    public function postableStatus(OperationalTransaction $transaction): OperationalTransactionStatus
    {
        return $this->needsDisbursement($transaction)
            ? OperationalTransactionStatus::Disbursed
            : ($transaction->type->requiresApproval() ? OperationalTransactionStatus::Approved : OperationalTransactionStatus::Draft);
    }

    /** Whether the user may post this transaction now, for the screen. post() checks everything again inside its lock. */
    public function canPost(OperationalTransaction $transaction, User $actor): bool
    {
        return $actor->can($transaction->type->permissionPrefix().'.post')
            && $this->branchAccess->canAccess($actor, $transaction->branch)
            && $transaction->journal_entry_id === null
            && $transaction->status === $this->postableStatus($transaction)
            && $this->postingBlockedReason($transaction) === null;
    }

    public function postingBlockedReason(OperationalTransaction $transaction): ?string
    {
        if ($transaction->journal_entry_id !== null || in_array($transaction->status, [OperationalTransactionStatus::Posted, OperationalTransactionStatus::Reversed, OperationalTransactionStatus::Cancelled], true)) {
            return null;
        }

        if ($transaction->type === OperationalTransactionType::Donation) {
            try {
                $this->guardDonationPosting($transaction);
            } catch (ValidationException $e) {
                return collect($e->errors())->flatten()->first();
            }
        }

        if ($error = $this->salaryPaymentDateError($transaction)) {
            return $error;
        }

        return null;
    }

    private function salaryPaymentDateError(OperationalTransaction $transaction): ?string
    {
        $runId = null;
        if (preg_match('/^payroll_run:(\d+)$/', (string) $transaction->source_reference, $match) === 1) {
            $runId = (int) $match[1];
        } else {
            $runId = PayrollRunPayment::query()->where('operational_transaction_id', $transaction->id)->value('payroll_run_id');
        }
        if (! $runId) {
            return null;
        }

        $today = CarbonImmutable::now($this->settings->string('app.timezone', (string) config('app.timezone', 'Asia/Karachi')))->toDateString();
        $txDate = $transaction->transaction_date?->toDateString();
        if (! $txDate || $txDate > $today) {
            return "Salary payment date cannot be in the future (after {$today}). Record the actual disbursement date.";
        }

        $run = PayrollRun::query()->with(['period', 'journalEntry'])->find($runId);
        if ($run) {
            $accrualDate = ($run->journalEntry?->transaction_date ?? $run->period?->end_date)?->toDateString();
            if ($accrualDate && $txDate < $accrualDate) {
                return "Salary payment date cannot be earlier than the payroll accrual date ({$accrualDate}).";
            }
        }

        return null;
    }

    private function guardSalaryPaymentDates(OperationalTransaction $transaction): void
    {
        if ($message = $this->salaryPaymentDateError($transaction)) {
            throw ValidationException::withMessages(['transaction_date' => $message]);
        }
    }

    public function post(OperationalTransaction $transaction, User $actor): OperationalTransaction
    {
        $prefix = $transaction->type->permissionPrefix();
        abort_unless($actor->can($prefix.'.post'), 403);

        return DB::transaction(function () use ($transaction, $actor, $prefix): OperationalTransaction {
            $lockedPayableObligation = $this->payableObligations->lockSettlement($transaction->payable_obligation_id);
            $transaction = OperationalTransaction::query()->with(['financialAccount.account', 'donationCategory', 'purchaseBill'])->lockForUpdate()->findOrFail($transaction->id);
            $this->guardBranch($transaction, $actor);
            if ($transaction->journal_entry_id !== null || $transaction->status === OperationalTransactionStatus::Posted) {
                throw ValidationException::withMessages(['status' => 'This transaction has already been posted.']);
            }
            if ($transaction->status !== $this->postableStatus($transaction)) {
                throw ValidationException::withMessages(['status' => 'The required workflow steps are incomplete.']);
            }
            $this->validateMappings($transaction->type, [
                'financial_account_id' => $transaction->financial_account_id,
                'contra_account_id' => $transaction->contra_account_id,
                'payable_account_id' => $transaction->payable_account_id,
                'settlement_type' => $transaction->settlement_type,
            ], $transaction->branch);
            $this->guardObligation($transaction, $lockedPayableObligation);
            $this->guardTransactionFloat($transaction);
            $this->guardSalaryPaymentDates($transaction);
            if ($transaction->type === OperationalTransactionType::Donation) {
                $this->guardDonationPosting($transaction);
            }
            if (blank($transaction->fund_id) && (
                in_array($transaction->type, [OperationalTransactionType::Expense, OperationalTransactionType::PettyCash], true)
                || (in_array($transaction->type, [OperationalTransactionType::CashPayment, OperationalTransactionType::BankPayment], true)
                    && $transaction->contraAccount?->account_type === AccountType::Expense)
            )) {
                $genFund = Fund::query()->where('code', 'GEN')->where('is_active', true)->first();
                if ($genFund) {
                    $transaction->update(['fund_id' => $genFund->id]);
                    $transaction->refresh();
                }
            }
            $journal = $this->buildJournal($transaction, $actor);
            $journal = $this->posting->postSystem($journal, $actor);
            $transaction->update(['status' => OperationalTransactionStatus::Posted, 'journal_entry_id' => $journal->id, 'posted_at' => now()]);
            // A payment raised for a staff advance becomes its payout now, in this same transaction;
            // resolved lazily because the staff advance service depends on this service through payroll.
            if (StaffAdvanceService::advanceIdFrom($transaction->source_reference) !== null) {
                app(StaffAdvanceService::class)->linkPostedPayment($transaction->fresh(), $actor);
            }
            if ($transaction->type === OperationalTransactionType::Expense && $transaction->settlement_type === 'accrued') {
                $this->payableObligations->createForPostedExpense($transaction->fresh(), $journal);
            }
            if ($transaction->payable_obligation_id) {
                $this->audit->log('payable_obligations.settled', $transaction, ['payable_obligation_id' => $transaction->payable_obligation_id, 'amount' => $transaction->amount]);
            }
            $this->audit->log($prefix.'.posted', $transaction, ['journal_entry_id' => $journal->id, 'voucher_number' => $journal->voucher_number]);

            return $transaction->refresh()->load('journalEntry');
        }, 3);
    }

    public function reverse(OperationalTransaction $transaction, AccountingPeriod $period, string $date, string $reason, User $actor): OperationalTransaction
    {
        $prefix = $transaction->type->permissionPrefix();
        abort_unless($actor->can($prefix.'.reverse'), 403);

        return DB::transaction(function () use ($transaction, $period, $date, $reason, $actor, $prefix): OperationalTransaction {
            $lockedSourceObligation = $this->payableObligations->lockSourceExpense($transaction->id);
            $lockedPayableObligation = $lockedSourceObligation ?? $this->payableObligations->lockSettlement($transaction->payable_obligation_id);
            $transaction = OperationalTransaction::query()->with(['branch', 'journalEntry', 'financialAccount'])->lockForUpdate()->findOrFail($transaction->id);
            $this->guardBranch($transaction, $actor);
            if ($transaction->status !== OperationalTransactionStatus::Posted || ! $transaction->journalEntry) {
                throw ValidationException::withMessages(['status' => 'Only a posted transaction can be reversed.']);
            }
            if ($transaction->type === OperationalTransactionType::Expense && $transaction->settlement_type === 'accrued') {
                $this->payableObligations->assertSourceCanReverse($transaction, $lockedSourceObligation);
            }
            // A payment that paid out a staff advance: refuse before anything changes if recovery has started.
            $advances = app(StaffAdvanceService::class);
            $advance = $advances->lockForPaymentReversal($transaction);
            $this->guardPettyCashReversal($transaction);
            $this->reversal->reverse($transaction->journalEntry, $period, $date, $reason, $actor);
            $transaction->update(['status' => OperationalTransactionStatus::Reversed]);
            if ($advance) {
                $advances->reopenAfterPaymentReversal($advance, $transaction, $reason, $actor);
            }
            if ($transaction->payable_obligation_id) {
                $this->audit->log('payable_obligations.settlement_reversed', $transaction, ['payable_obligation_id' => $transaction->payable_obligation_id]);
            }
            $this->audit->log($prefix.'.reversed', $transaction, ['reason' => $reason]);

            return $transaction->refresh();
        }, 3);
    }

    private function buildJournal(OperationalTransaction $transaction, User $actor): JournalEntry
    {
        $period = AccountingPeriod::query()->with('fiscalYear')->where('status', 'open')->whereDate('start_date', '<=', $transaction->transaction_date)->whereDate('end_date', '>=', $transaction->transaction_date)->first();
        if (! $period || $period->fiscalYear->status->value !== 'open') {
            throw ValidationException::withMessages(['transaction_date' => 'No open accounting period exists for this date.']);
        }
        $financial = $transaction->financialAccount;
        if ($financial && (! $financial->is_active || ! $financial->usableIn((int) $transaction->branch_id))) {
            throw ValidationException::withMessages(['financial_account_id' => 'The selected cash or bank account is unavailable for this branch.']);
        }
        if ($transaction->type === OperationalTransactionType::Donation && (! $transaction->donationCategory?->is_active || ! $transaction->donationCategory?->income_account_id)) {
            throw ValidationException::withMessages(['donation_category_id' => 'Active donation category ki approved income account mapping required hai.']);
        }
        $debitAccount = null;
        $creditAccount = null;
        if (in_array($transaction->type, [OperationalTransactionType::CashReceipt, OperationalTransactionType::BankReceipt, OperationalTransactionType::Donation], true)) {
            $debitAccount = $financial?->account_id;
            $creditAccount = $transaction->type === OperationalTransactionType::Donation ? $transaction->donationCategory?->income_account_id : $transaction->contra_account_id;
        } elseif ($transaction->type === OperationalTransactionType::Expense && $transaction->settlement_type === 'accrued') {
            $debitAccount = $transaction->contra_account_id;
            $creditAccount = $transaction->payable_account_id;
        } else {
            $debitAccount = $transaction->type === OperationalTransactionType::VendorPayment ? $transaction->purchaseBill?->payable_account_id : $transaction->contra_account_id;
            $creditAccount = $financial?->account_id;
        }
        if (! $debitAccount || ! $creditAccount || $debitAccount === $creditAccount) {
            throw ValidationException::withMessages(['mapping' => 'Complete, distinct debit and credit account mappings are required before posting.']);
        }
        $voucherCode = $transaction->type === OperationalTransactionType::VendorPayment
            ? ($financial?->type === 'cash' ? 'CP' : 'BP') : $transaction->type->voucherCode();
        $voucher = VoucherType::query()->where('code', $voucherCode)->where('is_active', true)->firstOrFail();
        $journal = JournalEntry::query()->create([
            'voucher_type_id' => $voucher->id, 'transaction_date' => $transaction->transaction_date,
            'fiscal_year_id' => $period->fiscal_year_id, 'accounting_period_id' => $period->id,
            'branch_id' => $transaction->branch_id, 'narration' => $transaction->narration,
            'reference_number' => $transaction->reference_number, 'source_system' => $transaction->source_system,
            'source_type' => $transaction->type->value, 'source_id' => (string) $transaction->id,
            'source_key' => 'operational_transaction:'.$transaction->id, 'status' => JournalStatus::Approved,
            'total_debit' => $transaction->amount, 'total_credit' => $transaction->amount,
            'created_by' => $transaction->created_by, 'submitted_by' => $transaction->submitted_by ?: $transaction->created_by,
            'approved_by' => $transaction->approved_by ?: $actor->id, 'submitted_at' => $transaction->submitted_at ?: now(),
            'approved_at' => $transaction->approved_at ?: now(),
        ]);
        $creditAccountModel = Account::query()->find($creditAccount);
        $debitFundId = $transaction->fund_id;
        $creditFundId = ($creditAccountModel?->account_type === AccountType::Liability || ($transaction->type === OperationalTransactionType::Expense && $transaction->settlement_type === 'accrued'))
            ? null
            : $transaction->fund_id;

        $lineDescription = $this->journalLineDescription($transaction);
        $journal->lines()->create([
            'line_number' => 1,
            'account_id' => $debitAccount,
            'service_id' => $transaction->service_id,
            'fund_id' => $debitFundId,
            'description' => $lineDescription,
            'debit' => $transaction->amount,
            'credit' => '0.0000',
        ]);
        $journal->lines()->create([
            'line_number' => 2,
            'account_id' => $creditAccount,
            'service_id' => $transaction->service_id,
            'fund_id' => $creditFundId,
            'description' => $lineDescription,
            'debit' => '0.0000',
            'credit' => $transaction->amount,
        ]);

        return $journal;
    }

    /**
     * Build a concise, meaningful journal-line description within the 255-character
     * database limit while preserving transaction references and audit traceability.
     */
    private function journalLineDescription(OperationalTransaction $transaction): string
    {
        $raw = trim((string) $transaction->narration);

        if (mb_strlen($raw) <= 255 && $raw !== '') {
            return $raw;
        }

        if ($raw === '') {
            $parts = array_filter([
                $transaction->type->label(),
                $transaction->party_name,
                filled($transaction->reference_number) ? 'Ref: '.$transaction->reference_number : null,
            ]);

            return Str::limit(implode(' - ', $parts), 255, '');
        }

        $ref = filled($transaction->reference_number) && ! str_contains($raw, $transaction->reference_number)
            ? ' [Ref: '.$transaction->reference_number.']'
            : '';

        $ellipsis = '...';
        $targetBodyLength = 255 - mb_strlen($ref) - mb_strlen($ellipsis);
        if ($targetBodyLength <= 0) {
            return mb_substr($ref !== '' ? $ref : $raw, 0, 255);
        }

        $body = mb_substr($raw, 0, $targetBodyLength);

        return $body.$ellipsis.$ref;
    }

    /**
     * Fill ledgers the user left blank from the GL mapping configuration. A
     * missing required mapping stops here with a configuration error.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function applyMappingDefaults(OperationalTransactionType $type, array $data): array
    {
        $isReceipt = in_array($type, [OperationalTransactionType::CashReceipt, OperationalTransactionType::BankReceipt], true);
        $needsContra = ! in_array($type, [OperationalTransactionType::Donation, OperationalTransactionType::VendorPayment], true);
        if ($needsContra && blank($data['contra_account_id'] ?? null)) {
            $data['contra_account_id'] = $isReceipt
                ? $this->mappings->feeIncomeFor(filled($data['service_id'] ?? null) ? (int) $data['service_id'] : null)->id
                : $this->mappings->resolve(AccountMappingKey::DefaultExpense)->id;
        }
        if ($type === OperationalTransactionType::Expense && ($data['settlement_type'] ?? null) === 'accrued' && blank($data['payable_account_id'] ?? null)) {
            $data['payable_account_id'] = $this->mappings->resolve(AccountMappingKey::AccountsPayable)->id;
        }

        return $data;
    }

    /**
     * A donation without a chosen fund takes the default fund of its
     * category. The restricted-fund rule is checked on the ledger the
     * transaction charges; it is always enforced.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function guardDonationPosting(OperationalTransaction $transaction): void
    {
        if (! $transaction->donation_category_id) {
            throw ValidationException::withMessages(['donation_category_id' => 'Active donation category mapping is required before posting.']);
        }

        $hasAttachment = ! empty($transaction->attachment_path)
            && Storage::disk('local')->exists($transaction->attachment_path);

        $this->validateDonationFundPolicy(
            (int) $transaction->donation_category_id,
            $transaction->fund_id,
            $hasAttachment,
            true
        );
    }

    private function applyFund(OperationalTransactionType $type, array $data, BigDecimal $amount): array
    {
        if ($type === OperationalTransactionType::Donation && blank($data['fund_id'] ?? null) && filled($data['donation_category_id'] ?? null)) {
            $category = DonationCategory::query()->find($data['donation_category_id']);
            $isRestricted = $category && ($category->slug === 'zakat' || $category->slug === 'new-frc-project-donation' || str_contains(strtolower($category->name), 'zakat') || str_contains(strtolower($category->name), 'project'));
            if (! $isRestricted) {
                $data['fund_id'] = $category?->fund_id;
            }
        }
        if ($type === OperationalTransactionType::Donation && filled($data['donation_category_id'] ?? null)) {
            $this->validateDonationFundPolicy(
                (int) $data['donation_category_id'],
                $data['fund_id'] ?? null,
                ! empty($data['attachment_path']) || ! empty($data['attachment']),
                false
            );
        }

        $isOperatingExpense = in_array($type, [OperationalTransactionType::Expense, OperationalTransactionType::PettyCash], true)
            || (in_array($type, [OperationalTransactionType::CashPayment, OperationalTransactionType::BankPayment], true)
                && filled($data['contra_account_id'] ?? null)
                && Account::query()->whereKey($data['contra_account_id'])->where('account_type', AccountType::Expense->value)->exists());

        if ($isOperatingExpense && blank($data['fund_id'] ?? null)) {
            $genFund = Fund::query()->where('code', 'GEN')->where('is_active', true)->first();
            if ($genFund) {
                $data['fund_id'] = $genFund->id;
            }
        }

        if (blank($data['fund_id'] ?? null)) {
            unset($data['fund_id']);

            return $data;
        }
        $fund = Fund::query()->whereKey($data['fund_id'])->where('is_active', true)->first();
        if (! $fund) {
            throw ValidationException::withMessages(['fund_id' => 'The selected fund is not active.']);
        }
        $this->enforceFundRule($type, $data, $amount);

        return $data;
    }

    public function validateDonationFundPolicy(int $donationCategoryId, mixed $fundId, bool $hasAttachment = false, bool $isPosting = false): void
    {
        $category = DonationCategory::query()->find($donationCategoryId);
        if (! $category) {
            return;
        }

        $isZakatCategory = $category->slug === 'zakat' || str_contains(strtolower($category->name), 'zakat');
        $isProjectCategory = $category->slug === 'new-frc-project-donation' || str_contains(strtolower($category->name), 'project');
        $isGeneralCategory = ! $isZakatCategory && ! $isProjectCategory;

        $fund = filled($fundId) ? Fund::query()->with('parent')->find($fundId) : null;

        // Policy 1: Mandatory ZKT for Zakat
        if ($isZakatCategory) {
            if (! $fund || ($fund->code !== 'ZKT' && $fund->category !== Fund::CATEGORY_ZAKAT)) {
                $msg = $isPosting
                    ? 'Zakat donations must be allocated to the ZKT (Zakat / Charity) fund before posting.'
                    : 'Zakat donations must be allocated to the ZKT (Zakat / Charity) fund.';
                throw ValidationException::withMessages(['fund_id' => $msg]);
            }
        }

        // Policy 2: Project-specific child fund under DNR
        if ($isProjectCategory) {
            if (! $fund) {
                $msg = $isPosting
                    ? 'New FRC Project Donations must be allocated to an active project child fund under DNR before posting.'
                    : 'New FRC Project Donations must be allocated to an active project child fund under DNR.';
                throw ValidationException::withMessages(['fund_id' => $msg]);
            }
            if (! $fund->is_active) {
                throw ValidationException::withMessages(['fund_id' => 'The selected project fund is not active.']);
            }
            if (! $fund->parent_id || ($fund->parent?->code !== 'DNR' && $fund->parent?->category !== 'donor')) {
                $msg = $isPosting
                    ? 'New FRC Project Donations must be allocated to an active project child fund under DNR before posting. Generic parent DNR cannot be used.'
                    : 'New FRC Project Donations must be allocated to an active project child fund under DNR. Generic parent DNR cannot be used.';
                throw ValidationException::withMessages(['fund_id' => $msg]);
            }
        }

        // Policy 5: Fund Compatibility & Donor restriction evidence
        if ($fund) {
            $isZakatFund = $fund->category === Fund::CATEGORY_ZAKAT || $fund->code === 'ZKT';
            $isGrantFund = $fund->category === Fund::CATEGORY_GRANT || str_starts_with($fund->code, 'GRT');
            $isDnrOrChild = $fund->code === 'DNR' || $fund->parent?->code === 'DNR' || $fund->category === 'donor' || $fund->parent?->category === 'donor';

            if ($isZakatFund && ! $isZakatCategory) {
                throw ValidationException::withMessages([
                    'fund_id' => "Restricted fund {$fund->code} ({$fund->name}) can only receive Zakat donations. It cannot be selected for {$category->name}.",
                ]);
            }

            if ($isGrantFund) {
                throw ValidationException::withMessages([
                    'fund_id' => "Grant project fund {$fund->code} is reserved for contractual grants. Donations cannot be allocated to grant funds.",
                ]);
            }

            if ($isGeneralCategory && $isDnrOrChild && ! $hasAttachment) {
                throw ValidationException::withMessages([
                    'attachment' => 'Allocating a General Donation to a donor-restricted fund requires an attached donor-written restriction document.',
                ]);
            }
        }
    }

    public function validateDonationFundCompatibility(int $donationCategoryId, Fund $fund): void
    {
        $this->validateDonationFundPolicy($donationCategoryId, $fund->id, true);
    }

    /** @param array<string, mixed> $data */
    private function enforceFundRule(OperationalTransactionType $type, array $data, BigDecimal $amount): void
    {
        $line = $this->fundRules->transactionChargeLine($type, $data['fund_id'] ?? null, $data['contra_account_id'] ?? null, AccountingDecimal::string($amount));
        if ($line !== null) {
            $this->fundRules->check([$line], fn (): string => 'contra_account_id');
        }
    }

    /** @param array<string, mixed> $data */
    private function validateMappings(OperationalTransactionType $type, array $data, Branch $branch): void
    {
        if ($type === OperationalTransactionType::Expense && ($data['settlement_type'] ?? null) === 'accrued' && filled($data['financial_account_id'] ?? null)) {
            throw ValidationException::withMessages(['financial_account_id' => 'An accrued expense cannot use a cash or bank account.']);
        }
        if ($type === OperationalTransactionType::Expense && ($data['settlement_type'] ?? null) === 'paid' && blank($data['financial_account_id'] ?? null)) {
            throw ValidationException::withMessages(['financial_account_id' => 'A cash or bank account is required when an expense is paid now.']);
        }
        $financial = filled($data['financial_account_id'] ?? null) ? FinancialAccount::query()->with('account')->findOrFail($data['financial_account_id']) : null;
        if ($financial && (! $financial->usableIn($branch->id) || ! $financial->is_active)) {
            throw ValidationException::withMessages(['financial_account_id' => 'The financial account must be active and belong to the selected branch.']);
        }
        if ($financial && (! $financial->account || $financial->account->account_type->value !== 'asset' || ! $financial->account->is_postable || ! $financial->account->is_active)) {
            throw ValidationException::withMessages(['financial_account_id' => 'Cash/bank account ko active postable asset ledger se linked hona chahiye.']);
        }
        if ($financial) {
            $expected = in_array($type, [OperationalTransactionType::CashReceipt, OperationalTransactionType::CashPayment, OperationalTransactionType::PettyCash], true) ? 'cash' : (in_array($type, [OperationalTransactionType::BankReceipt, OperationalTransactionType::BankPayment], true) ? 'bank' : null);
            if ($expected && $financial->type !== $expected) {
                throw ValidationException::withMessages(['financial_account_id' => "A {$expected} account is required."]);
            }
        }
        $controlled = array_map('intval', $this->guard->controlledAccountIds());
        foreach (['contra_account_id', 'payable_account_id'] as $field) {
            if (filled($data[$field] ?? null) && ! Account::query()->whereKey($data[$field])->where('level', 'ledger')->where('is_postable', true)->where('is_active', true)->exists()) {
                throw ValidationException::withMessages([$field => 'Only an active postable ledger account may be selected.']);
            }
            if (filled($data[$field] ?? null) && in_array((int) $data[$field], $controlled, true)) {
                throw ValidationException::withMessages([$field => 'A cash, bank or petty cash ledger cannot be the other side of this transaction. Record cash-bank transfers as a CV (contra) journal, which needs maker-checker approval.']);
            }
        }
        if (filled($data['payable_account_id'] ?? null) && ! Account::query()->whereKey($data['payable_account_id'])->where('account_type', 'liability')->where('normal_balance', 'credit')->exists()) {
            throw ValidationException::withMessages(['payable_account_id' => 'Accounts payable mapping credit-balance liability ledger honi chahiye.']);
        }
    }

    /** @param array<string, mixed> $data */
    /**
     * The bill decides the branch and vendor of its payment: a different
     * submitted branch or vendor is refused, and the vendor is taken from the bill.
     *
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    private function guardVendorPayment(array $data, BigDecimal $amount): array
    {
        $bill = PurchaseBill::query()->lockForUpdate()->findOrFail($data['purchase_bill_id']);
        if ($bill->status->value !== 'posted' || (int) $bill->branch_id !== (int) $data['branch_id']) {
            throw ValidationException::withMessages(['purchase_bill_id' => 'Only a posted bill from the selected branch can be paid.']);
        }
        if (filled($data['vendor_id'] ?? null) && (int) $data['vendor_id'] !== (int) $bill->vendor_id) {
            throw ValidationException::withMessages(['vendor_id' => 'The vendor must be the vendor of the selected purchase bill.']);
        }
        // A vendor payment always debits the bill's payable ledger; a different one sent with it is refused, not ignored.
        if (filled($data['contra_account_id'] ?? null) && (int) $data['contra_account_id'] !== (int) $bill->payable_account_id) {
            throw ValidationException::withMessages(['contra_account_id' => 'A vendor payment debits the payable ledger of its purchase bill.']);
        }
        $data['vendor_id'] = $bill->vendor_id;
        // A locking read: a plain read could miss payments committed while this transaction waited for the bill.
        $reserved = $bill->reservingPayments()->lockForUpdate()->get(['id', 'amount'])
            ->reduce(fn (BigDecimal $sum, OperationalTransaction $payment): BigDecimal => $sum->plus(AccountingDecimal::of($payment->amount)), BigDecimal::zero()->toScale(4));
        if ($reserved->plus($amount)->isGreaterThan(AccountingDecimal::of($bill->total_amount))) {
            throw ValidationException::withMessages(['amount' => 'Payment exceeds the bill outstanding amount.']);
        }

        return $data;
    }

    /**
     * Re-check the obligation a payment settles before it moves forward. A
     * rejected payment stops reserving its purchase bill or payroll run, so a
     * resubmitted one must still fit, and the obligation must still be posted.
     */
    private function guardObligation(OperationalTransaction $transaction, ?PayableObligation $lockedPayableObligation = null): void
    {
        $live = fn ($query) => $query->whereKeyNot($transaction->id)->whereNotIn('status', [OperationalTransactionStatus::Rejected->value, OperationalTransactionStatus::Reversed->value, OperationalTransactionStatus::Cancelled->value]);
        $sum = fn ($payments): BigDecimal => $payments->reduce(fn (BigDecimal $carry, OperationalTransaction $payment): BigDecimal => $carry->plus(AccountingDecimal::of($payment->amount)), AccountingDecimal::of($transaction->amount));

        if ($transaction->type === OperationalTransactionType::VendorPayment) {
            $bill = PurchaseBill::query()->lockForUpdate()->find($transaction->purchase_bill_id);
            if (! $bill || $bill->status !== PurchaseBillStatus::Posted) {
                throw ValidationException::withMessages(['purchase_bill_id' => 'The purchase bill of this payment is no longer posted, so it cannot be paid.']);
            }
            if ($sum($live($bill->payments())->lockForUpdate()->get(['id', 'amount']))->isGreaterThan(AccountingDecimal::of($bill->total_amount))) {
                throw ValidationException::withMessages(['amount' => 'Payment exceeds the bill outstanding amount.']);
            }
        }
        $this->payableObligations->guardSettlement($transaction, $lockedPayableObligation);

        $link = PayrollRunPayment::query()->where('operational_transaction_id', $transaction->id)->first();
        if ($link) {
            $run = PayrollRun::query()->lockForUpdate()->findOrFail($link->payroll_run_id);
            if (! in_array($run->status, [PayrollRunStatus::Posted, PayrollRunStatus::Paid], true)) {
                throw ValidationException::withMessages(['status' => 'The payroll run of this salary payment is no longer posted, so it cannot be paid.']);
            }
            $linked = PayrollRunPayment::query()->where('payroll_run_id', $run->id)->lockForUpdate()->pluck('operational_transaction_id');
            $others = OperationalTransaction::query()->whereIn('id', $linked);
            if ($sum($live($others)->lockForUpdate()->get(['id', 'amount']))->isGreaterThan(AccountingDecimal::of($run->net_amount))) {
                throw ValidationException::withMessages(['amount' => 'Payment exceeds the unpaid net salary of its payroll run.']);
            }
        }
    }

    /**
     * Every workflow that pays money out of cash or bank is subject to the
     * payment threshold: payments, vendor payments, petty cash and expenses
     * settled as paid. An accrued expense only records a payable.
     */
    private function approvalTier(OperationalTransactionType $type, BigDecimal $amount, ?string $settlement = null): ?string
    {
        $paysOut = in_array($type, [OperationalTransactionType::CashPayment, OperationalTransactionType::BankPayment, OperationalTransactionType::VendorPayment, OperationalTransactionType::PettyCash], true)
            || ($type === OperationalTransactionType::Expense && $settlement === 'paid');
        if (! $paysOut) {
            return $type->requiresApproval() ? 'standard' : null;
        }
        $threshold = AccountingDecimal::of($this->settings->string('approval.payment_threshold', '150000.00'));

        return $amount->isGreaterThan($threshold) ? 'director' : 'standard';
    }

    private function needsDisbursement(OperationalTransaction $transaction): bool
    {
        return $transaction->type->requiresDisbursement() || ($transaction->type === OperationalTransactionType::Expense && $transaction->settlement_type === 'paid');
    }

    private function guardTransactionFloat(OperationalTransaction $transaction): void
    {
        $this->guardFloat($transaction->type, $transaction->financial_account_id, (string) $transaction->amount, $transaction->id);
        $this->guardPaymentLedger($transaction->type, $transaction->only(['branch_id', 'contra_account_id', 'payable_obligation_id', 'source_reference', 'settlement_type']), $transaction->id);
    }

    /**
     * A cash, bank or petty cash payment may only debit a ledger that has its own settlement
     * workflow through that workflow, so the workflow's outstanding checks always apply:
     * - payables (accounts payable / purchase bill control mappings, and the payable ledger of any
     *   purchase bill or accrued payable): only as the settlement of a validated payable obligation
     *   (a purchase bill is paid as a vendor payment, which is not checked here);
     * - salary payable (its mapping): only as the payment raised for a posted payroll run, linked to it;
     * - a staff advance ledger (the component of any staff advance): only as the disbursement of that
     *   approved, not yet disbursed advance of the branch, for its own ledger.
     * The source reference is never taken from a request (only services set it) and is checked against
     * the run or advance it names. Any other expense ledger must be approved for direct payment.
     * An expense settled as paid takes money out of cash or bank too, so it is checked the same way;
     * an accrued expense only records a payable and is not.
     * Applied on create and at every later step; reversals do not pass through here.
     *
     * @param  array<string, mixed>  $data
     */
    private function guardPaymentLedger(OperationalTransactionType $type, array $data, ?int $transactionId = null): void
    {
        $paysOut = in_array($type, [OperationalTransactionType::CashPayment, OperationalTransactionType::BankPayment, OperationalTransactionType::PettyCash], true)
            || ($type === OperationalTransactionType::Expense && ($data['settlement_type'] ?? null) === 'paid');
        if (! $paysOut || blank($data['contra_account_id'] ?? null)) {
            return;
        }
        $contra = (int) $data['contra_account_id'];
        $branchId = (int) $data['branch_id'];
        $ids = fn ($values) => $values->filter()->map(fn ($id): int => (int) $id)->unique();
        $salaryLedgers = $ids(AccountMapping::query()->where('mapping_key', AccountMappingKey::SalaryPayable->value)->pluck('account_id'));
        $advanceLedgers = $ids(PayrollComponent::query()->where('type', PayrollComponentType::Deduction->value)->where('category', PayrollComponentCategory::Advance->value)->whereNotNull('account_id')->pluck('account_id')
            ->merge(StaffAdvance::query()->join('payroll_components', 'payroll_components.id', '=', 'staff_advances.payroll_component_id')->distinct()->pluck('payroll_components.account_id')));
        $payableLedgers = $ids(AccountMapping::query()->whereIn('mapping_key', [AccountMappingKey::AccountsPayable->value, AccountMappingKey::PurchaseBillControl->value])->pluck('account_id')
            ->merge(PurchaseBill::query()->distinct()->pluck('payable_account_id'))->merge(PayableObligation::query()->distinct()->pluck('payable_account_id')));
        $source = (string) ($data['source_reference'] ?? '');

        if ($salaryLedgers->contains($contra) && preg_match('/^payroll_run:(\d+)$/', $source, $match) === 1) {
            $run = PayrollRun::query()->find((int) $match[1]);
            $linked = $transactionId === null || PayrollRunPayment::query()->where('payroll_run_id', (int) $match[1])->where('operational_transaction_id', $transactionId)->exists();
            if ($run && (int) $run->branch_id === $branchId && in_array($run->status, [PayrollRunStatus::Posted, PayrollRunStatus::Paid], true) && $linked) {
                return;
            }
        }
        if ($advanceLedgers->contains($contra) && ($advanceId = StaffAdvanceService::advanceIdFrom($source)) !== null) {
            $advance = StaffAdvance::query()->with('component')->find($advanceId);
            $open = $advance?->status === StaffAdvanceStatus::Approved && ($advance->disbursement_transaction_id === null || ($transactionId !== null && (int) $advance->disbursement_transaction_id === $transactionId));
            if ($advance && (int) $advance->branch_id === $branchId && (int) $advance->component?->account_id === $contra) {
                if ($open) {
                    return;
                }
                throw ValidationException::withMessages(['status' => 'This payment is for a staff advance that is no longer an approved, undisbursed advance of this amount, ledger and branch. It cannot be '.($transactionId === null ? 'created' : 'completed').'.']);
            }
        }
        if ($payableLedgers->contains($contra) && filled($data['payable_obligation_id'] ?? null)) {
            return;
        }
        if ($payableLedgers->contains($contra)) {
            throw ValidationException::withMessages(['contra_account_id' => 'This is a payable ledger. Pay a purchase bill as a vendor payment, and an accrued payable through its settlement, from Payments.']);
        }
        if ($salaryLedgers->contains($contra)) {
            throw ValidationException::withMessages(['contra_account_id' => 'Salary payable is paid only through the salary payment of a posted payroll run.']);
        }
        if ($advanceLedgers->contains($contra)) {
            throw ValidationException::withMessages(['contra_account_id' => 'A staff advance ledger is paid only as the disbursement of an approved staff advance, from Payments.']);
        }
        $ledger = Account::query()->find($contra);
        if ($ledger && $ledger->account_type->value === 'expense' && ! $ledger->direct_payment_eligible) {
            throw ValidationException::withMessages(['contra_account_id' => 'This expense ledger is not approved for direct payment.']);
        }
    }

    /**
     * Petty cash float control, applied on create and at every step up to posting,
     * on every screen. A petty cash voucher must pay from the cash account of an
     * active imprest float of its branch and may not exceed what the float still
     * holds (posted balance less other vouchers in approval or awaiting posting).
     * No other transaction (payment, receipt or donation) may use a float's cash
     * account, so a float is only spent through vouchers and only refilled through
     * Imprest replenishment.
     * The float row is locked, so concurrent vouchers are checked one after another.
     */
    private function guardFloat(OperationalTransactionType $type, ?int $financialAccountId, string $amount, ?int $exceptId = null): void
    {
        $financial = $financialAccountId ? FinancialAccount::query()->find($financialAccountId) : null;
        $float = $financial ? $this->imprest->activeFloatFor($financial, true) : null;
        if ($type === OperationalTransactionType::PettyCash) {
            if (! $float) {
                throw ValidationException::withMessages(['financial_account_id' => 'A petty cash voucher must be paid from the cash account of an active imprest float of its branch.']);
            }
            $available = $this->imprest->available($float, $exceptId);
            if (AccountingDecimal::of($amount)->isGreaterThan($available)) {
                throw ValidationException::withMessages(['amount' => 'This voucher exceeds the petty cash available in the float (PKR '.AccountingDecimal::string($available->isNegative() ? AccountingDecimal::of('0') : $available).' after vouchers awaiting posting). Replenish the float first.']);
            }

            return;
        }
        // Receipts and donations may not fund it either: a float is only refilled through Imprest replenishment.
        if ($float) {
            throw ValidationException::withMessages(['financial_account_id' => 'This cash account holds an imprest float: only petty cash vouchers may use it, and it is refilled through Imprest replenishment.']);
        }
    }

    private function guardBranch(OperationalTransaction $transaction, User $actor): void
    {
        abort_unless($this->branchAccess->canAccess($actor, $transaction->branch), 403);
    }
}
