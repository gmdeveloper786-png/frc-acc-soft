<?php

use App\Enums\AccountingPeriodStatus;
use App\Enums\AccountMappingKey;
use App\Enums\EmploymentStatus;
use App\Enums\FiscalYearStatus;
use App\Enums\OperationalTransactionStatus;
use App\Enums\OperationalTransactionType;
use App\Enums\PayrollRunStatus;
use App\Enums\SystemRole;
use App\Models\Account;
use App\Models\AccountingPeriod;
use App\Models\AccountMapping;
use App\Models\AppSetting;
use App\Models\AuditLog;
use App\Models\Branch;
use App\Models\Employee;
use App\Models\FinancialAccount;
use App\Models\FiscalYear;
use App\Models\JournalEntry;
use App\Models\PaymentPurpose;
use App\Models\PayrollComponent;
use App\Models\PayrollRun;
use App\Models\PayrollRunHistory;
use App\Models\User;
use App\Services\GeneralLedgerService;
use App\Services\OperationalTransactionService;
use App\Services\Payments\UnifiedPaymentService;
use App\Services\Payroll\EmployeeService;
use App\Services\Payroll\PayrollRunService;
use App\Services\Payroll\StaffAdvanceService;
use App\Services\Reports\Payroll\PayrollReportService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Database\Seeders\AppSettingSeeder;
use Database\Seeders\RolePermissionSeeder;
use Database\Seeders\VoucherTypeSeeder;
use Illuminate\Validation\ValidationException;

beforeEach(function () {
    $this->seed([AppSettingSeeder::class, RolePermissionSeeder::class, VoucherTypeSeeder::class]);
    $this->branch = Branch::factory()->create(['status' => 'publish']);
    $this->year = FiscalYear::factory()->create([
        'start_date' => '2026-01-01',
        'end_date' => '2026-12-31',
        'status' => FiscalYearStatus::Open,
        'is_current' => true,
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
    $this->december = AccountingPeriod::factory()->create([
        'fiscal_year_id' => $this->year->id,
        'name' => 'December 2026',
        'period_number' => 12,
        'start_date' => '2026-12-01',
        'end_date' => '2026-12-31',
        'status' => AccountingPeriodStatus::Open,
    ]);

    $this->maker = cutoffUser(SystemRole::Accountant, $this->branch);
    $this->approver = cutoffUser(SystemRole::Approver, $this->branch);
    $this->administrator = cutoffUser(SystemRole::Administrator, $this->branch);
    $this->auditor = cutoffUser(SystemRole::Auditor, $this->branch);

    $this->salaryExpense = Account::factory()->create(['account_type' => 'expense', 'financial_statement' => 'income_expenditure']);
    $this->salaryPayable = Account::factory()->create(['account_type' => 'liability', 'normal_balance' => 'credit']);
    $this->advanceLedger = Account::factory()->create(['code' => '11401', 'name' => 'Staff Advances', 'account_type' => 'asset', 'normal_balance' => 'debit']);
    $this->bank = FinancialAccount::factory()->create(['type' => 'bank', 'branch_id' => $this->branch->id, 'account_id' => Account::factory()]);

    AccountMapping::query()->create(['mapping_key' => AccountMappingKey::SalaryExpense->value, 'account_id' => $this->salaryExpense->id, 'updated_by' => $this->administrator->id]);
    AccountMapping::query()->create(['mapping_key' => AccountMappingKey::SalaryPayable->value, 'account_id' => $this->salaryPayable->id, 'updated_by' => $this->administrator->id]);
    AppSetting::query()->where('key', 'payroll.calculation_policy_approved')->first()->update(['value' => '1']);

    $this->basic = PayrollComponent::query()->where('code', 'BASIC')->firstOrFail();
    $this->allowance = PayrollComponent::query()->where('code', 'ALLOWANCE')->firstOrFail();
    $this->advanceComponent = PayrollComponent::query()->where('code', 'ADVANCE')->firstOrFail();
    $this->advanceComponent->update(['account_id' => $this->advanceLedger->id]);

    $this->actingAs($this->maker);
});

afterEach(function () {
    Carbon::setTestNow();
    CarbonImmutable::setTestNow();
});

function cutoffUser(SystemRole $role, Branch $branch): User
{
    $user = User::factory()->create();
    $user->assignRole($role->value);
    $user->branches()->attach($branch);

    return $user;
}

function cutoffEmployee(object $test, array $amounts = ['BASIC' => '10000.0000']): Employee
{
    static $seq = 0;
    $seq++;
    $employee = app(EmployeeService::class)->create([
        'employee_code' => 'CUT-EMP-'.str_pad((string) $seq, 3, '0', STR_PAD_LEFT),
        'name' => 'Cutoff Employee '.$seq,
        'branch_id' => $test->branch->id,
        'designation' => 'Therapist',
        'employment_status' => EmploymentStatus::Active->value,
        'joined_on' => '2026-01-01',
    ], $test->maker);

    $components = PayrollComponent::query()->whereIn('code', array_keys($amounts))->get()->keyBy('code');
    $mapped = [];
    foreach ($amounts as $code => $amount) {
        $mapped[$components[$code]->id] = $amount;
    }
    app(EmployeeService::class)->saveSalaryStructure($employee, $mapped, $test->maker);

    return $employee->fresh();
}

function cutoffApprovedRun(object $test, AccountingPeriod $period): PayrollRun
{
    $runs = app(PayrollRunService::class);
    $run = $runs->createFromStructures(['branch_id' => $test->branch->id, 'accounting_period_id' => $period->id], $test->maker);
    $run = $runs->validate($run, $test->maker);
    $runs->submit($run, $test->maker);

    return $runs->approve($run->fresh(), $test->approver);
}

test('november 18: december payroll preparation validation and approval are allowed, while GL posting is blocked', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-18 17:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-11-18 17:00:00', 'Asia/Karachi'));

    cutoffEmployee($this, ['BASIC' => '12000.0000']);
    $runs = app(PayrollRunService::class);

    $run = cutoffApprovedRun($this, $this->december);

    expect($run->status)->toBe(PayrollRunStatus::Approved)
        ->and($runs->isBeforePostingCutoff($run))->toBeTrue()
        ->and($runs->canPost($run, $this->maker))->toBeFalse()
        ->and($runs->postingBlockedReason($run))->toContain('31 Dec 2026')
        ->and(fn () => $runs->post($run->fresh(), $this->maker))->toThrow(ValidationException::class, '31 Dec 2026')
        ->and(JournalEntry::query()->count())->toBe(0);

    $this->get(route('payroll-runs.show', $run))
        ->assertOk()
        ->assertSee('Future-period payroll cutoff')
        ->assertSee('31 Dec 2026');
});

test('december 30: december payroll GL posting remains blocked before effective accounting date', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-30 23:59:59', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-12-30 23:59:59', 'Asia/Karachi'));

    cutoffEmployee($this, ['BASIC' => '15000.0000']);
    $runs = app(PayrollRunService::class);
    $run = cutoffApprovedRun($this, $this->december);

    expect($runs->isBeforePostingCutoff($run))->toBeTrue()
        ->and(fn () => $runs->post($run, $this->maker))->toThrow(ValidationException::class, '31 Dec 2026')
        ->and($run->fresh()->status)->toBe(PayrollRunStatus::Approved)
        ->and(JournalEntry::query()->count())->toBe(0);
});

test('december 31: december payroll GL posting succeeds in configured timezone when accounting period is open', function () {
    // 2026-12-30 19:30:00 UTC is 2026-12-31 00:30:00 in Asia/Karachi
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-30 19:30:00', 'UTC'));
    Carbon::setTestNow(Carbon::parse('2026-12-30 19:30:00', 'UTC'));

    cutoffEmployee($this, ['BASIC' => '15000.0000']);
    $runs = app(PayrollRunService::class);
    $run = cutoffApprovedRun($this, $this->december);

    expect($runs->isBeforePostingCutoff($run))->toBeFalse()
        ->and($runs->canPost($run, $this->maker))->toBeTrue();

    $posted = $runs->post($run->fresh(), $this->maker);

    expect($posted->status)->toBe(PayrollRunStatus::Posted)
        ->and($posted->journalEntry)->not->toBeNull()
        ->and($posted->journalEntry->transaction_date->toDateString())->toBe('2026-12-31')
        ->and($posted->journalEntry->accounting_period_id)->toBe($this->december->id);
});

test('closed period blocks payroll GL posting regardless of effective date', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2027-01-05 12:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2027-01-05 12:00:00', 'Asia/Karachi'));

    cutoffEmployee($this, ['BASIC' => '15000.0000']);
    $runs = app(PayrollRunService::class);
    $run = cutoffApprovedRun($this, $this->december);

    $this->december->update(['status' => AccountingPeriodStatus::Closed]);

    expect($runs->isBeforePostingCutoff($run))->toBeFalse()
        ->and($runs->canPost($run->fresh(), $this->maker))->toBeFalse()
        ->and(fn () => $runs->post($run->fresh(), $this->maker))->toThrow(ValidationException::class, 'accounting period')
        ->and(JournalEntry::query()->count())->toBe(0);
});

test('approved unposted run can be reopened with mandatory reason, edited, validated and reapproved with maker-checker intact', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-18 17:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-11-18 17:00:00', 'Asia/Karachi'));

    cutoffEmployee($this, ['BASIC' => '10000.0000']);
    $runs = app(PayrollRunService::class);
    $run = cutoffApprovedRun($this, $this->december);

    // Reason too short is rejected
    $this->post(route('payroll-runs.reopen', $run), ['reason' => 'abc'])
        ->assertSessionHasErrors('reason');

    // Valid reopen returns run to draft and clears approval metadata
    $this->post(route('payroll-runs.reopen', $run), ['reason' => 'Adding December bonus before final review'])
        ->assertRedirect();

    $reopened = $run->fresh();
    expect($reopened->status)->toBe(PayrollRunStatus::Draft)
        ->and($reopened->validated_by)->toBeNull()
        ->and($reopened->submitted_by)->toBeNull()
        ->and($reopened->approved_by)->toBeNull()
        ->and(PayrollRunHistory::query()->where('payroll_run_id', $run->id)->where('action', 'reopened_for_review')->exists())->toBeTrue()
        ->and(AuditLog::query()->where('auditable_type', $run->getMorphClass())->where('auditable_id', $run->id)->where('event', 'payroll.reopened_for_review')->exists())->toBeTrue();

    // Edit line using an approver who also has manage rights, then validate & submit
    $editorApprover = cutoffUser(SystemRole::Approver, $this->branch);
    $editorApprover->givePermissionTo('payroll.manage');
    $line = $reopened->lines()->firstOrFail();
    $runs->updateLine($line, [$this->basic->id => '10000.0000', $this->allowance->id => '2000.0000'], $editorApprover);
    $validated = $runs->validate($reopened->fresh(), $this->maker);
    $submitted = $runs->submit($validated, $this->maker);

    // Maker-checker blocks both the editor-approver and any preparer/submitter from approving
    expect($runs->canApprove($submitted->fresh(), $editorApprover))->toBeFalse()
        ->and(fn () => $runs->approve($submitted->fresh(), $editorApprover))
        ->toThrow(ValidationException::class, 'You edited this payroll run')
        ->and($runs->approve($submitted->fresh(), $this->approver)->net_amount)->toBe('12000.0000');
});

test('salary payment date cannot precede accrual date or be in the future across payroll, unified payments, and payment workflow gates', function () {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 14:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-12-31 14:00:00', 'Asia/Karachi'));

    cutoffEmployee($this, ['BASIC' => '10000.0000']);
    $runs = app(PayrollRunService::class);
    $run = cutoffApprovedRun($this, $this->december);
    $run = $runs->post($run->fresh(), $this->maker);

    // Pre-accrual date blocked on PayrollRunService::pay()
    expect(fn () => $runs->pay($run, [
        'type' => 'bank_payment',
        'financial_account_id' => $this->bank->id,
        'amount' => '10000.0000',
        'transaction_date' => '2026-12-30',
    ], $this->maker))->toThrow(ValidationException::class, 'earlier than the payroll accrual date');

    // Future date blocked on PayrollRunService::pay()
    expect(fn () => $runs->pay($run, [
        'type' => 'bank_payment',
        'financial_account_id' => $this->bank->id,
        'amount' => '10000.0000',
        'transaction_date' => '2027-01-01',
    ], $this->maker))->toThrow(ValidationException::class, 'cannot be in the future');

    // Future date blocked on HTTP payroll-runs.pay
    $this->post(route('payroll-runs.pay', $run), [
        'type' => 'bank_payment',
        'financial_account_id' => $this->bank->id,
        'amount' => '10000.0000',
        'transaction_date' => '2027-01-02',
    ])->assertSessionHasErrors('transaction_date');

    // Pre-accrual and future dates blocked on UnifiedPaymentService
    $purposeId = PaymentPurpose::query()->where('code', 'salary_payable')->value('id');
    $unified = app(UnifiedPaymentService::class);

    expect(fn () => $unified->create([
        'payment_source' => 'bank',
        'payment_purpose_id' => $purposeId,
        'payroll_run_id' => $run->id,
        'branch_id' => $this->branch->id,
        'financial_account_id' => $this->bank->id,
        'amount' => '10000.0000',
        'transaction_date' => '2026-12-30',
    ], $this->maker))->toThrow(ValidationException::class, 'earlier than the payroll accrual date');

    expect(fn () => $unified->create([
        'payment_source' => 'bank',
        'payment_purpose_id' => $purposeId,
        'payroll_run_id' => $run->id,
        'branch_id' => $this->branch->id,
        'financial_account_id' => $this->bank->id,
        'amount' => '10000.0000',
        'transaction_date' => '2027-01-05',
    ], $this->maker))->toThrow(ValidationException::class, 'cannot be in the future');

    // Valid payment date succeeds, and OperationalTransactionService gates also protect against tampered/early dates
    $payment = $runs->pay($run, [
        'type' => 'bank_payment',
        'financial_account_id' => $this->bank->id,
        'amount' => '5000.0000',
        'transaction_date' => '2026-12-31',
    ], $this->maker);
    expect($payment->status)->toBe(OperationalTransactionStatus::Draft);

    // Overpayment guard preserved
    expect(fn () => $runs->pay($run->fresh(), [
        'type' => 'bank_payment',
        'financial_account_id' => $this->bank->id,
        'amount' => '5000.0001',
        'transaction_date' => '2026-12-31',
    ], $this->maker))->toThrow(ValidationException::class, 'exceeds the unpaid net salary');

    // Boundary check in OperationalTransactionService: if transaction_date is pre-accrual, submit/post reject it
    $payment->update(['transaction_date' => '2026-12-30']);
    $engine = app(OperationalTransactionService::class);
    expect(fn () => $engine->submit($payment->fresh(), $this->maker))
        ->toThrow(ValidationException::class, 'earlier than the payroll accrual date');

    // Restore valid date, submit, approve, disburse, post succeeds on actual disbursement date
    $payment->update(['transaction_date' => '2026-12-31']);
    $engine->submit($payment->fresh(), $this->maker);
    $engine->approve($payment->fresh(), $this->approver);
    $engine->disburse($payment->fresh(), $this->maker);
    $postedPayment = $engine->post($payment->fresh(), $this->maker);
    expect($postedPayment->status)->toBe(OperationalTransactionStatus::Posted)
        ->and($postedPayment->journalEntry->transaction_date->toDateString())->toBe('2026-12-31');
});

test('staff advance GL 11401 and as-of reports reconcile across nov 18, nov 30 and dec 31', function () {
    $empA = cutoffEmployee($this, ['BASIC' => '1000.0000']);
    $empB = cutoffEmployee($this, ['BASIC' => '8000.0000']);

    $advances = app(StaffAdvanceService::class);
    $runs = app(PayrollRunService::class);
    $engine = app(OperationalTransactionService::class);

    // Step 1 (Oct 27, 2026): Advance 1 (PKR 100) approved & disbursed
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-10-27 12:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-10-27 12:00:00', 'Asia/Karachi'));

    $adv1 = $advances->create([
        'employee_id' => $empA->id,
        'type' => 'advance',
        'principal_amount' => '100.0000',
        'instalment_count' => 1,
        'first_recovery_period_id' => $this->november->id,
        'payroll_component_id' => $this->advanceComponent->id,
        'purpose' => 'Oct UAT Advance',
    ], $this->maker);
    $advances->submit($adv1, $this->maker);
    $advances->approve($adv1->fresh(), $this->approver);

    $tx1 = $engine->create([
        'type' => OperationalTransactionType::BankPayment->value,
        'branch_id' => $this->branch->id,
        'transaction_date' => '2026-10-27',
        'amount' => '100.0000',
        'financial_account_id' => $this->bank->id,
        'contra_account_id' => $this->advanceLedger->id,
        'party_name' => $empA->name,
        'narration' => 'Disbursement Advance 1',
        'source_reference' => 'staff_advance:'.$adv1->id,
    ], $this->maker);
    $engine->submit($tx1, $this->maker);
    $engine->approve($tx1->fresh(), $this->approver);
    $engine->disburse($tx1->fresh(), $this->maker);
    $engine->post($tx1->fresh(), $this->maker);

    // Step 2 (Nov 18, 2026): Advance 2 (PKR 500) approved & disbursed
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-18 12:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-11-18 12:00:00', 'Asia/Karachi'));

    $adv2 = $advances->create([
        'employee_id' => $empB->id,
        'type' => 'advance',
        'principal_amount' => '500.0000',
        'instalment_count' => 1,
        'first_recovery_period_id' => $this->december->id,
        'payroll_component_id' => $this->advanceComponent->id,
        'purpose' => 'Nov UAT Advance',
    ], $this->maker);
    $advances->submit($adv2, $this->maker);
    $advances->approve($adv2->fresh(), $this->approver);

    $tx2 = $engine->create([
        'type' => OperationalTransactionType::BankPayment->value,
        'branch_id' => $this->branch->id,
        'transaction_date' => '2026-11-18',
        'amount' => '500.0000',
        'financial_account_id' => $this->bank->id,
        'contra_account_id' => $this->advanceLedger->id,
        'party_name' => $empB->name,
        'narration' => 'Disbursement Advance 2',
        'source_reference' => 'staff_advance:'.$adv2->id,
    ], $this->maker);
    $engine->submit($tx2, $this->maker);
    $engine->approve($tx2->fresh(), $this->approver);
    $engine->disburse($tx2->fresh(), $this->maker);
    $engine->post($tx2->fresh(), $this->maker);

    // Step 3 (Nov 30, 2026): Post November payroll recovering Advance 1 (PKR 100)
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-30 16:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-11-30 16:00:00', 'Asia/Karachi'));

    $novRun = $runs->createFromStructures(['branch_id' => $this->branch->id, 'accounting_period_id' => $this->november->id], $this->maker);
    $advances->applyDueRecoveries($novRun, $this->maker);
    $novRun = $runs->validate($novRun->fresh(), $this->maker);
    $runs->submit($novRun, $this->maker);
    $runs->approve($novRun->fresh(), $this->approver);
    $runs->post($novRun->fresh(), $this->maker);

    // Step 4 (Dec 31, 2026): Post December payroll recovering Advance 2 (PKR 500)
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 16:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-12-31 16:00:00', 'Asia/Karachi'));

    $decRun = $runs->createFromStructures(['branch_id' => $this->branch->id, 'accounting_period_id' => $this->december->id], $this->maker);
    $advances->applyDueRecoveries($decRun, $this->maker);
    $decRun = $runs->validate($decRun->fresh(), $this->maker);
    $runs->submit($decRun, $this->maker);
    $runs->approve($decRun->fresh(), $this->approver);
    $runs->post($decRun->fresh(), $this->maker);

    $gl = app(GeneralLedgerService::class);
    $reports = app(PayrollReportService::class);
    $branchIds = [$this->branch->id];

    // Reconcile Nov 18, 2026: GL = 600 Dr, Subledger Outstanding = 600.0000
    $glNov18 = $gl->report($this->advanceLedger, $branchIds, '2026-01-01', '2026-11-18', null, 50);
    $subNov18 = collect($reports->build('advances-outstanding', $this->auditor, ['as_of' => '2026-11-18'])['table']->rows);
    expect($glNov18['closing_balance'])->toBe('600.0000')
        ->and($glNov18['closing_side'])->toBe('debit')
        ->and($subNov18->firstWhere('reference', 'Total')['outstanding'])->toBe('600.0000');

    // Reconcile Nov 30, 2026: GL = 500 Dr, Subledger Outstanding = 500.0000
    $glNov30 = $gl->report($this->advanceLedger, $branchIds, '2026-01-01', '2026-11-30', null, 50);
    $subNov30 = collect($reports->build('advances-outstanding', $this->auditor, ['as_of' => '2026-11-30'])['table']->rows);
    expect($glNov30['closing_balance'])->toBe('500.0000')
        ->and($glNov30['closing_side'])->toBe('debit')
        ->and($subNov30->where('reference', $adv1->reference)->all())->toBe([])
        ->and($subNov30->firstWhere('reference', 'Total')['outstanding'])->toBe('500.0000');

    // Reconcile Dec 31, 2026: GL = 0.0000, Subledger Outstanding = 0 rows (0)
    $glDec31 = $gl->report($this->advanceLedger, $branchIds, '2026-01-01', '2026-12-31', null, 50);
    $subDec31 = collect($reports->build('advances-outstanding', $this->auditor, ['as_of' => '2026-12-31'])['table']->rows);
    expect($glDec31['closing_balance'])->toBe('0.0000')
        ->and($subDec31->all())->toBe([]);

    // Accrual summary as-of Nov 30 vs Dec 31
    $accrualNov30 = collect($reports->build('accrual-summary', $this->auditor, ['as_of' => '2026-11-30'])['table']->rows);
    $accrualDec31 = collect($reports->build('accrual-summary', $this->auditor, ['as_of' => '2026-12-31'])['table']->rows);
    expect($accrualNov30->firstWhere('period', 'November 2026'))->not->toBeNull()
        ->and($accrualNov30->firstWhere('period', 'December 2026'))->toBeNull()
        ->and($accrualDec31->firstWhere('period', 'December 2026'))->not->toBeNull();
});

test('before accrual date, salary payment action is hidden with a clear notice and no impossible min > max date input is rendered', function () {
    // Post a December 2026 run on Dec 31, then simulate viewing it earlier on Nov 19 (mirroring pre-policy UAT Run #2)
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 12:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-12-31 12:00:00', 'Asia/Karachi'));

    cutoffEmployee($this, ['BASIC' => '20500.0000']);
    $runs = app(PayrollRunService::class);
    $run = cutoffApprovedRun($this, $this->december);
    $run = $runs->post($run->fresh(), $this->maker);

    // Move clock back to 19 Nov 2026 (before 31 Dec 2026 accrual date)
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-11-19 15:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-11-19 15:00:00', 'Asia/Karachi'));

    $expectedNotice = "Salary payment is not available yet. This payroll's accrual date is 31 Dec 2026. Salary payments can be created on or after that date.";

    expect($runs->isPaymentAvailable($run))->toBeFalse()
        ->and($runs->canCreatePayment($run, $this->maker))->toBeFalse()
        ->and($runs->paymentUnavailableReason($run))->toBe($expectedNotice);

    // UI hides Create salary payment button & #payModal / #payDate (no conflicting min > max), and shows clear notice
    $this->get(route('payroll-runs.show', $run))
        ->assertOk()
        ->assertSee($expectedNotice)
        ->assertDontSee('Create salary payment')
        ->assertDontSee('id="payDate"', false);

    // Direct POST to payroll-runs.pay is blocked with the clear user-friendly notice
    $this->post(route('payroll-runs.pay', $run), [
        'type' => 'bank_payment',
        'financial_account_id' => $this->bank->id,
        'amount' => '20500.0000',
        'transaction_date' => '2026-11-19',
    ])->assertSessionHasErrors(['transaction_date' => $expectedNotice]);

    // Unified Payments screen hides pre-accrual run and direct UnifiedPaymentService attempt is blocked
    $this->get(route('payments.create'))
        ->assertOk()
        ->assertDontSee('December 2026');

    $purposeId = PaymentPurpose::query()->where('code', 'salary_payable')->value('id');
    expect(fn () => app(UnifiedPaymentService::class)->create([
        'payment_source' => 'bank',
        'payment_purpose_id' => $purposeId,
        'payroll_run_id' => $run->id,
        'branch_id' => $this->branch->id,
        'financial_account_id' => $this->bank->id,
        'amount' => '20500.0000',
        'transaction_date' => '2026-11-19',
    ], $this->maker))->toThrow(ValidationException::class, $expectedNotice);

    // Once cutoff date (31 Dec 2026) arrives, payment button and valid date picker (min <= max) appear
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-31 09:00:00', 'Asia/Karachi'));
    Carbon::setTestNow(Carbon::parse('2026-12-31 09:00:00', 'Asia/Karachi'));

    expect($runs->isPaymentAvailable($run))->toBeTrue()
        ->and($runs->canCreatePayment($run, $this->maker))->toBeTrue()
        ->and($runs->paymentUnavailableReason($run))->toBeNull();

    $this->get(route('payroll-runs.show', $run))
        ->assertOk()
        ->assertSee('Create salary payment')
        ->assertSee('id="payDate"', false)
        ->assertSee('min="2026-12-31" max="2026-12-31"', false)
        ->assertDontSee($expectedNotice);
});
