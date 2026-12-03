<?php

use App\Enums\AccountingPeriodStatus;
use App\Enums\AccountMappingKey;
use App\Enums\FiscalYearStatus;
use App\Enums\JournalStatus;
use App\Enums\SystemRole;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\AccountMapping;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\FeeSettlementMapping;
use App\Models\FinancialAccount;
use App\Models\FiscalYear;
use App\Models\FrcFeePosting;
use App\Models\FrcPayment;
use App\Models\FrcService;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use App\Models\User;
use App\Models\VoucherType;
use App\Services\FeePosting\FeePostingService;
use App\Services\Frc\FinancialSync\FrcReconciliationService;
use Database\Factories\FrcEnrollmentFactory;
use Database\Factories\FrcPaymentFactory;
use Database\Seeders\AppSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\VoucherTypeSeeder;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    Carbon::setTestNow(Carbon::parse('2026-11-19 18:00:00'));

    $this->seed([AppSettingSeeder::class, RolePermissionSeeder::class, VoucherTypeSeeder::class]);
    $this->poster = User::factory()->create();
    $this->poster->assignRole(SystemRole::Administrator->value);

    $this->year = FiscalYear::factory()->create([
        'name' => 'FY 2026',
        'start_date' => '2026-01-01',
        'end_date' => '2026-12-31',
        'status' => FiscalYearStatus::Open,
        'is_current' => true,
    ]);
    $this->january = AccountingPeriod::factory()->create([
        'fiscal_year_id' => $this->year->id,
        'name' => 'January 2026',
        'period_number' => 1,
        'start_date' => '2026-01-01',
        'end_date' => '2026-01-31',
        'status' => AccountingPeriodStatus::Open,
    ]);
    $this->october = AccountingPeriod::factory()->create([
        'fiscal_year_id' => $this->year->id,
        'name' => 'October 2026',
        'period_number' => 10,
        'start_date' => '2026-10-01',
        'end_date' => '2026-10-31',
        'status' => AccountingPeriodStatus::Open,
    ]);
    $this->november = AccountingPeriod::factory()->create([
        'fiscal_year_id' => $this->year->id,
        'name' => 'November 2026',
        'period_number' => 11,
        'start_date' => '2026-11-01',
        'end_date' => '2026-11-30',
        'status' => AccountingPeriodStatus::Open,
    ]);

    $this->branch = Branch::factory()->create(['name' => 'Shahrah-e-Faisal']);

    $this->cashLedger = Account::factory()->create(['code' => '11102', 'name' => 'Cash in Hand - Rehab Centre', 'account_type' => 'asset', 'normal_balance' => 'debit']);
    $this->bankLedger = Account::factory()->create(['code' => '11203', 'name' => 'Bank - Rehab Centre Account', 'account_type' => 'asset', 'normal_balance' => 'debit']);
    $this->equityLedger = Account::factory()->create(['code' => '31101', 'name' => 'Opening Fund Balance', 'account_type' => 'equity', 'normal_balance' => 'credit']);
    $this->therapyIncome = Account::factory()->create(['code' => '42102', 'name' => 'Therapy Session Fees', 'account_type' => 'income', 'normal_balance' => 'credit', 'financial_statement' => 'income_expenditure']);
    $this->dayProgIncome = Account::factory()->create(['code' => '42105', 'name' => 'Day Programme Fees', 'account_type' => 'income', 'normal_balance' => 'credit', 'financial_statement' => 'income_expenditure']);
    $this->generalIncome = Account::factory()->create(['code' => '42108', 'name' => 'General FRC Service Fee Income', 'account_type' => 'income', 'normal_balance' => 'credit', 'financial_statement' => 'income_expenditure']);
    $this->receivable = Account::factory()->create(['code' => '11302', 'name' => 'Client Service Fees Receivable', 'account_type' => 'asset', 'normal_balance' => 'debit']);

    AccountMapping::query()->create(['mapping_key' => AccountMappingKey::FeeIncomeGeneral->value, 'account_id' => $this->generalIncome->id]);
    AccountMapping::query()->create(['mapping_key' => AccountMappingKey::AccountsReceivable->value, 'account_id' => $this->receivable->id]);

    $this->physio = FrcService::factory()->create(['name' => 'Physiotherapy', 'revenue_account_id' => $this->therapyIncome->id]);
    $this->schoolReadiness = FrcService::factory()->create(['name' => 'School Readiness Program', 'revenue_account_id' => $this->dayProgIncome->id]);

    $this->cashAccount = FinancialAccount::factory()->create(['type' => 'cash', 'branch_id' => $this->branch->id, 'account_id' => $this->cashLedger->id]);
    $this->bankAccount = FinancialAccount::factory()->create(['type' => 'bank', 'branch_id' => $this->branch->id, 'account_id' => $this->bankLedger->id]);

    FeeSettlementMapping::query()->create(['branch_id' => $this->branch->id, 'payment_method' => 'cash', 'financial_account_id' => $this->cashAccount->id]);
    FeeSettlementMapping::query()->create(['branch_id' => $this->branch->id, 'payment_method' => 'card', 'financial_account_id' => $this->bankAccount->id]);
    FeeSettlementMapping::query()->create(['branch_id' => $this->branch->id, 'payment_method' => 'easypaisa', 'financial_account_id' => $this->bankAccount->id]);
    FeeSettlementMapping::query()->create(['branch_id' => $this->branch->id, 'payment_method' => 'bank_transfer', 'financial_account_id' => $this->bankAccount->id]);

    AppSetting::query()->where('key', 'fees.accounting_policy_approved')->update(['value' => '1']);
    $this->actingAs($this->poster);
});

afterEach(function () {
    Carbon::setTestNow();
});

function repostHelperPayment(object $test, array $overrides = []): FrcPayment
{
    $serviceId = $overrides['service_id'] ?? $test->physio->id;
    $enrollment = FrcEnrollmentFactory::new()->create([
        'branch_id' => $test->branch->id,
        'service_id' => $serviceId,
        'final_total' => $overrides['amount'] ?? '3000.0000',
        'source_approved_at' => '2026-10-01 10:00:00',
        'source_updated_at' => '2026-10-01 10:00:00',
    ]);

    return FrcPaymentFactory::new()->create([
        'frc_enrollment_id' => $enrollment->frc_enrollment_id,
        'frc_enrollment_mirror_id' => $enrollment->id,
        'branch_id' => $test->branch->id,
        'service_id' => $serviceId,
        'enrollment_status' => 'active',
        'amount' => '3000.0000',
        'payment_method' => 'cash',
        'source_status' => 'paid',
        'payment_date' => '2026-10-13',
        ...$overrides,
    ]);
}

function glNetAsOf(Account $account, string $asOf): string
{
    $row = JournalLine::query()
        ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
        ->where('journal_lines.account_id', $account->id)
        ->whereIn('journal_entries.status', [JournalStatus::Posted->value, JournalStatus::Reversed->value])
        ->whereDate('journal_entries.transaction_date', '<=', $asOf)
        ->selectRaw('COALESCE(SUM(debit), 0) as dr, COALESCE(SUM(credit), 0) as cr')
        ->first();

    return bcsub((string) $row->dr, (string) $row->cr, 2);
}

it('reposts a previously reversed payment using a controlled effective date while preserving source date, immutable journals, source key, and audit trail', function () {
    $service = app(FeePostingService::class);
    $payment = repostHelperPayment($this, ['frc_payment_id' => 1, 'receipt_number' => 'FRC-000001']);

    $originalPosting = $service->postPayment($payment, $this->poster);
    $originalJournalId = $originalPosting->journal_entry_id;

    $reversedPosting = $service->reverse($originalPosting, $this->november, '2026-11-19', 'Controlled UAT reversal test', $this->poster);
    $reversalJournalId = $reversedPosting->reversal_journal_entry_id;

    $reposted = $service->postPayment($payment->fresh(), $this->poster, '2026-11-19');

    expect($payment->fresh()->payment_date->toDateString())->toBe('2026-10-13')
        ->and($payment->fresh()->posting_status)->toBe('posted')
        ->and($reposted->source_key)->toBe('frc_payment:1:r1')
        ->and($reposted->status)->toBe('posted')
        ->and($reposted->journalEntry->transaction_date->toDateString())->toBe('2026-11-19')
        ->and($reposted->journalEntry->accounting_period_id)->toBe($this->november->id)
        ->and($reposted->journalEntry->branch_id)->toBe($this->branch->id);

    $lines = $reposted->journalEntry->lines()->orderBy('line_number')->get();
    expect($lines)->toHaveCount(2)
        ->and($lines[0]->account_id)->toBe($this->cashLedger->id)
        ->and($lines[0]->debit)->toBe('3000.0000')
        ->and($lines[0]->service_id)->toBe($this->physio->id)
        ->and($lines[1]->account_id)->toBe($this->therapyIncome->id)
        ->and($lines[1]->credit)->toBe('3000.0000')
        ->and($lines[1]->service_id)->toBe($this->physio->id);

    // Original and reversal journals stay immutable
    $origJe = JournalEntry::query()->findOrFail($originalJournalId);
    $revJe = JournalEntry::query()->findOrFail($reversalJournalId);
    expect($origJe->status)->toBe(JournalStatus::Reversed)
        ->and($origJe->transaction_date->toDateString())->toBe('2026-10-13')
        ->and($revJe->status)->toBe(JournalStatus::Posted)
        ->and($revJe->transaction_date->toDateString())->toBe('2026-11-19')
        ->and($revJe->reversal_of_id)->toBe($originalJournalId);

    // Audit trail logs both source_payment_date and effective_accounting_date
    $audit = AuditLog::query()->where('event', 'fee_posting.payment_posted')->latest('id')->first();
    expect($audit)->not->toBeNull()
        ->and($audit->properties['source_payment_date'] ?? null)->toBe('2026-10-13')
        ->and($audit->properties['effective_accounting_date'] ?? null)->toBe('2026-11-19')
        ->and($audit->properties['repost_effective_date_applied'] ?? null)->toBeTrue();
});

it('rejects future repost effective dates, dates earlier than latest reversal journal date, closed periods, and closed fiscal years', function () {
    $service = app(FeePostingService::class);
    $payment = repostHelperPayment($this, ['frc_payment_id' => 11, 'receipt_number' => 'FRC-000011']);
    $original = $service->postPayment($payment, $this->poster);

    // Reversal journal is dated 2026-11-15 even though reversed_at is 2026-11-19
    $service->reverse($original, $this->november, '2026-11-15', 'Reversal dated Nov 15', $this->poster);

    // 1. Future date rejected
    expect(fn () => $service->postPayment($payment->fresh(), $this->poster, '2026-11-20'))
        ->toThrow(ValidationException::class, 'cannot be after the current date');

    // 2. Date earlier than reversal journal transaction_date (2026-11-15) rejected
    expect(fn () => $service->postPayment($payment->fresh(), $this->poster, '2026-11-14'))
        ->toThrow(ValidationException::class, 'cannot be earlier than the latest reversal journal date');

    // 3. Closed accounting period rejected
    $this->november->update(['status' => AccountingPeriodStatus::Closed]);
    expect(fn () => $service->postPayment($payment->fresh(), $this->poster, '2026-11-19'))
        ->toThrow(ValidationException::class, 'No open fiscal year and accounting period');

    // 4. Closed fiscal year rejected (even if period reopened)
    $this->november->update(['status' => AccountingPeriodStatus::Open]);
    $this->year->update(['status' => FiscalYearStatus::Closed]);
    expect(fn () => $service->postPayment($payment->fresh(), $this->poster, '2026-11-19'))
        ->toThrow(ValidationException::class, 'No open fiscal year and accounting period');
});

it('rejects effective date override on first-time payments and rejects unsafe mixed batches atomically', function () {
    $service = app(FeePostingService::class);
    $firstTime = repostHelperPayment($this, ['frc_payment_id' => 21, 'receipt_number' => 'FRC-000021']);
    $reversed = repostHelperPayment($this, ['frc_payment_id' => 22, 'receipt_number' => 'FRC-000022']);

    $orig = $service->postPayment($reversed, $this->poster);
    $service->reverse($orig, $this->november, '2026-11-19', 'Reverse for mixed batch test', $this->poster);

    // Direct first-time override rejected
    expect(fn () => $service->postPayment($firstTime, $this->poster, '2026-11-19'))
        ->toThrow(ValidationException::class, 'only permitted for payments that have a previously reversed posting');

    // Mixed batch with repost effective date rejected atomically — neither posted
    expect(fn () => $service->postBatch('payment', [$firstTime->id, $reversed->id], $this->poster, '2026-11-19'))
        ->toThrow(ValidationException::class, 'cannot be applied when the selection includes first-time payments');

    expect($firstTime->fresh()->posting_status)->toBe('unposted')
        ->and($reversed->fresh()->posting_status)->toBe('unposted');

    // Normal first-time posting without override still uses payment_date
    $firstPosting = $service->postPayment($firstTime, $this->poster);
    expect($firstPosting->journalEntry->transaction_date->toDateString())->toBe('2026-10-13');

    // Duplicate active posting after controlled repost is rejected
    $service->postPayment($reversed->fresh(), $this->poster, '2026-11-19');
    expect(fn () => $service->postPayment($reversed->fresh(), $this->poster, '2026-11-19'))
        ->toThrow(ValidationException::class, FeePostingService::ALREADY_POSTED);
});

it('shows Repost Effective Date field only when a previously reversed payment is eligible and validates HTTP submissions', function () {
    $firstTime = repostHelperPayment($this, ['frc_payment_id' => 31, 'receipt_number' => 'FRC-000031']);

    // First-time only: Repost Effective Date input is NOT displayed
    $this->get(route('fee-posting.payments.index'))
        ->assertOk()
        ->assertDontSee('name="repost_effective_date"', false);

    // Post and reverse on 2026-11-19
    $service = app(FeePostingService::class);
    $posting = $service->postPayment($firstTime, $this->poster);
    $service->reverse($posting, $this->november, '2026-11-19', 'UI test reversal', $this->poster);

    // Now Repost Effective Date input IS displayed with default 2026-11-19
    $this->get(route('fee-posting.payments.index'))
        ->assertOk()
        ->assertSee('name="repost_effective_date"', false)
        ->assertSee('value="2026-11-19"', false);

    // HTTP rejects future date
    $this->post(route('fee-posting.payments.post'), [
        'ids' => [$firstTime->id],
        'repost_effective_date' => '2026-11-20',
    ])->assertSessionHasErrors('repost_effective_date');

    // HTTP accepts valid controlled repost date 2026-11-19
    $this->post(route('fee-posting.payments.post'), [
        'ids' => [$firstTime->id],
        'repost_effective_date' => '2026-11-19',
    ])->assertRedirect()->assertSessionHasNoErrors();

    $latest = FrcFeePosting::query()->where('frc_payment_id', $firstTime->id)->where('status', 'posted')->first();
    expect($latest)->not->toBeNull()
        ->and($latest->journalEntry->transaction_date->toDateString())->toBe('2026-11-19');
});

it('achieves exact October and November GL balances and zero reconciliation difference after controlled repost on 2026-11-19', function () {
    // Seed opening cash balance matching UAT non-FRC baseline (82,800 Dr so +11,000 FRC cash = 93,800 Dr)
    $jv = VoucherType::query()->where('code', 'JV')->firstOrFail();
    $opening = JournalEntry::query()->create([
        'voucher_type_id' => $jv->id,
        'voucher_number' => 'JV-2026-00001',
        'transaction_date' => '2026-01-01',
        'fiscal_year_id' => $this->year->id,
        'accounting_period_id' => $this->january->id,
        'branch_id' => $this->branch->id,
        'narration' => 'Opening cash baseline',
        'status' => JournalStatus::Approved,
        'total_debit' => '82800.0000',
        'total_credit' => '82800.0000',
        'created_by' => $this->poster->id,
        'submitted_by' => $this->poster->id,
        'approved_by' => $this->poster->id,
        'submitted_at' => now(),
        'approved_at' => now(),
    ]);
    $opening->lines()->create(['line_number' => 1, 'account_id' => $this->cashLedger->id, 'debit' => '82800.0000', 'credit' => '0.0000']);
    $opening->lines()->create(['line_number' => 2, 'account_id' => $this->equityLedger->id, 'debit' => '0.0000', 'credit' => '82800.0000']);
    $opening->forceFill(['status' => JournalStatus::Posted, 'posted_by' => $this->poster->id, 'posted_at' => now()])->save();

    $p1 = repostHelperPayment($this, ['frc_payment_id' => 1, 'receipt_number' => 'FRC-000001', 'amount' => '3000.0000', 'payment_method' => 'cash', 'payment_date' => '2026-10-13']);
    $p2 = repostHelperPayment($this, ['frc_payment_id' => 2, 'receipt_number' => 'FRC-000002', 'amount' => '4000.0000', 'payment_method' => 'cash', 'payment_date' => '2026-10-13']);
    $p3 = repostHelperPayment($this, ['frc_payment_id' => 3, 'receipt_number' => 'FRC-000003', 'amount' => '2000.0000', 'payment_method' => 'cash', 'payment_date' => '2026-10-13']);
    $p4 = repostHelperPayment($this, ['frc_payment_id' => 4, 'receipt_number' => 'FRC-000004', 'amount' => '2000.0000', 'payment_method' => 'cash', 'payment_date' => '2026-10-13']);
    $p5 = repostHelperPayment($this, ['frc_payment_id' => 7, 'receipt_number' => 'FRC-000005', 'amount' => '2000.0000', 'payment_method' => 'card', 'payment_date' => '2026-10-13']);
    $p6 = repostHelperPayment($this, ['frc_payment_id' => 6, 'receipt_number' => 'FRC-000006', 'amount' => '2000.0000', 'payment_method' => 'easypaisa', 'payment_date' => '2026-10-12', 'service_id' => $this->schoolReadiness->id]);
    $p7 = repostHelperPayment($this, ['frc_payment_id' => 5, 'receipt_number' => 'FRC-000007', 'amount' => '3000.0000', 'payment_method' => 'bank_transfer', 'payment_date' => '2026-10-13', 'service_id' => $this->schoolReadiness->id]);

    $service = app(FeePostingService::class);
    $posting1 = $service->postPayment($p1, $this->poster);
    $service->reverse($posting1, $this->november, '2026-11-19', 'Controlled UAT reversal', $this->poster);
    foreach ([$p2, $p3, $p4, $p5, $p6, $p7] as $p) {
        $service->postPayment($p, $this->poster);
    }

    // Controlled repost of FRC-000001 on 2026-11-19
    $service->postPayment($p1->fresh(), $this->poster, '2026-11-19');

    // As of 2026-10-31: exact balances with zero October overstatement
    expect(glNetAsOf($this->cashLedger, '2026-10-31'))->toBe('93800.00')
        ->and(glNetAsOf($this->therapyIncome, '2026-10-31'))->toBe('-13000.00');

    // As of 2026-11-19: exact cumulative balances with zero November distortion
    expect(glNetAsOf($this->cashLedger, '2026-11-19'))->toBe('93800.00')
        ->and(glNetAsOf($this->therapyIncome, '2026-11-19'))->toBe('-13000.00');

    // FRC Reconciliation: 18,000 source, 18,000 active posted, 3,000 historical reversed, 0 difference
    $recon = app(FrcReconciliationService::class)->reconcile($this->poster, []);
    expect($recon['status'])->toBe('reconciled')
        ->and($recon['source']['paid_total'])->toBe('18000.0000')
        ->and($recon['ledger']['posted_total'])->toBe('18000.0000')
        ->and($recon['ledger']['reversed_total'])->toBe('3000.0000')
        ->and($recon['difference_total'])->toBe(0);
});
