<?php

namespace App\Services\Payroll;

use App\Enums\PayrollRunStatus;
use App\Enums\StaffAdvanceStatus;
use App\Models\Employee;
use App\Models\PayrollRun;
use App\Models\StaffAdvance;
use App\Models\StaffAdvanceInstalment;
use App\Services\AccountingDecimal;
use App\Services\AuditLogger;
use Brick\Math\BigDecimal;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Reads staff advance recovery from posted payroll runs. It never writes a
 * payroll line or a journal: a recovery exists only when an approved payroll
 * run carrying the recovery component for the employee has been posted.
 *
 * Allocation is recomputed from scratch, so reversing a payroll run releases
 * its recoveries again. For one employee and recovery component, each posted
 * deduction settles the oldest unrecovered instalments due in or before the
 * period of its run (oldest advance first); any excess is not carried forward.
 */
class StaffAdvanceRecoveryService
{
    /** Payroll runs whose accrual journal stands. */
    public const RECOVERING_RUN_STATUSES = [PayrollRunStatus::Posted, PayrollRunStatus::Paid];

    public function __construct(private AuditLogger $audit) {}

    /** Recompute recovery for every employee on a payroll run, e.g. after it was posted or reversed. */
    public function syncForRun(PayrollRun $run): void
    {
        $employeeIds = $run->lines()->pluck('employee_id')->all();
        StaffAdvance::query()->whereIn('employee_id', $employeeIds)->whereIn('status', [StaffAdvanceStatus::Active->value, StaffAdvanceStatus::Settled->value])
            ->select(['employee_id', 'payroll_component_id'])->distinct()->get()
            ->each(fn (StaffAdvance $pair) => $this->sync((int) $pair->employee_id, (int) $pair->payroll_component_id));
    }

    /** Recompute recovery for the employee and recovery component of this advance. */
    public function syncAdvance(StaffAdvance $advance): void
    {
        if ($advance->status->isDisbursed()) {
            $this->sync((int) $advance->employee_id, (int) $advance->payroll_component_id);
        }
    }

    /**
     * Allocate posted recovery deductions of one employee and component to the
     * instalments of their disbursed advances, and settle or reopen advances.
     */
    public function sync(int $employeeId, int $componentId): void
    {
        DB::transaction(function () use ($employeeId, $componentId): void {
            $advances = StaffAdvance::query()->where('employee_id', $employeeId)->where('payroll_component_id', $componentId)
                ->whereIn('status', [StaffAdvanceStatus::Active->value, StaffAdvanceStatus::Settled->value])
                ->orderBy('id')->lockForUpdate()->get();
            if ($advances->isEmpty()) {
                return;
            }
            $instalments = StaffAdvanceInstalment::query()->with('period:id,start_date')->whereIn('staff_advance_id', $advances->pluck('id'))->lockForUpdate()->get()
                ->sortBy(fn (StaffAdvanceInstalment $instalment): array => [$instalment->period->start_date->toDateString(), $instalment->staff_advance_id, $instalment->sequence])->values();

            $zero = BigDecimal::zero()->toScale(4);
            $allocated = $instalments->mapWithKeys(fn (StaffAdvanceInstalment $instalment): array => [$instalment->id => ['recovered' => $zero, 'line' => null]])->all();
            foreach ($this->postedDeductions($employeeId, $componentId) as $deduction) {
                $remaining = AccountingDecimal::of($deduction->amount);
                foreach ($instalments as $instalment) {
                    if (! $remaining->isPositive()) {
                        break;
                    }
                    if ($instalment->period->start_date->toDateString() > $deduction->period_start) {
                        continue;
                    }
                    $open = AccountingDecimal::of($instalment->amount)->minus($allocated[$instalment->id]['recovered']);
                    if (! $open->isPositive()) {
                        continue;
                    }
                    $take = $remaining->isLessThan($open) ? $remaining : $open;
                    $allocated[$instalment->id] = ['recovered' => $allocated[$instalment->id]['recovered']->plus($take), 'line' => (int) $deduction->line_id];
                    $remaining = $remaining->minus($take);
                }
            }

            foreach ($instalments as $instalment) {
                $recovered = AccountingDecimal::string($allocated[$instalment->id]['recovered']);
                if (! AccountingDecimal::of($instalment->recovered_amount)->isEqualTo($allocated[$instalment->id]['recovered']) || $instalment->payroll_run_line_id !== $allocated[$instalment->id]['line']) {
                    $instalment->update(['recovered_amount' => $recovered, 'payroll_run_line_id' => $allocated[$instalment->id]['line']]);
                }
            }

            foreach ($advances as $advance) {
                $advance->load('instalments');
                $settled = AccountingDecimal::of($advance->outstandingAmount())->isZero();
                $target = $settled ? StaffAdvanceStatus::Settled : StaffAdvanceStatus::Active;
                if ($target === $advance->status) {
                    continue;
                }
                $from = $advance->status;
                $advance->update(['status' => $target, 'settled_at' => $settled ? now() : null]);
                $advance->history()->create([
                    'action' => $settled ? 'settled' : 'reopened',
                    'from_status' => $from->value,
                    'to_status' => $target->value,
                    'actor_id' => null,
                    'created_at' => now(),
                    'comments' => $settled ? 'Fully recovered through posted payroll runs.' : 'A recovering payroll run is no longer posted.',
                ]);
                $this->audit->log($settled ? 'staff_advances.settled' : 'staff_advances.reopened', $advance, ['reference' => $advance->reference, 'recovered_amount' => $advance->recoveredAmount()]);
            }
        }, 3);
    }

    /**
     * Unrecovered instalments due in or before the period of a payroll run, per
     * employee of the run's branch and recovery component.
     *
     * @return Collection<int, array{employee: Employee, component_id: int, component_name: string, due: string, advances: list<string>}>
     */
    public function dueForRun(PayrollRun $run): Collection
    {
        $run->loadMissing('period');
        $advances = StaffAdvance::query()->with(['employee:id,employee_code,name,branch_id', 'component:id,name', 'instalments.period:id,start_date'])
            ->where('branch_id', $run->branch_id)->where('status', StaffAdvanceStatus::Active->value)->orderBy('id')->get();
        $zero = BigDecimal::zero()->toScale(4);
        $due = [];
        foreach ($advances as $advance) {
            $amount = $advance->instalments
                ->filter(fn (StaffAdvanceInstalment $instalment): bool => $instalment->period->start_date->lte($run->period->start_date))
                ->reduce(fn (BigDecimal $sum, StaffAdvanceInstalment $instalment): BigDecimal => $sum->plus(AccountingDecimal::of($instalment->outstandingAmount())), $zero);
            if (! $amount->isPositive()) {
                continue;
            }
            $key = $advance->employee_id.':'.$advance->payroll_component_id;
            $due[$key] ??= ['employee' => $advance->employee, 'component_id' => (int) $advance->payroll_component_id, 'component_name' => $advance->component->name, 'total' => $zero, 'advances' => []];
            $due[$key]['total'] = $due[$key]['total']->plus($amount);
            $due[$key]['advances'][] = (string) $advance->reference;
        }

        return collect($due)->map(fn (array $entry): array => [
            'employee' => $entry['employee'],
            'component_id' => $entry['component_id'],
            'component_name' => $entry['component_name'],
            'due' => AccountingDecimal::string($entry['total']),
            'advances' => $entry['advances'],
        ])->values();
    }

    /**
     * Compute point-in-time (as-of) effective status, recovered and outstanding
     * amounts for each advance using disbursement and recovery journal dates,
     * without mutating stored records or processing timestamps.
     *
     * @param  Collection<int, StaffAdvance>  $advances
     * @return array<int, array{effective_status: ?StaffAdvanceStatus, principal: string, recovered: string, outstanding: string, effective_settlement_date: ?string, next_due: ?string, open_instalments: int}>
     */
    public function snapshotAsOf(Collection $advances, string $asOf): array
    {
        if ($advances->isEmpty()) {
            return [];
        }

        $advances->loadMissing(['disbursement.journalEntry', 'instalments.period']);
        $zero = BigDecimal::zero()->toScale(4);

        $pairs = $advances
            ->map(fn (StaffAdvance $advance): array => [(int) $advance->employee_id, (int) $advance->payroll_component_id])
            ->unique(fn (array $pair): string => $pair[0].':'.$pair[1])
            ->values();

        $allocatedByInstalment = [];
        foreach ($pairs as [$employeeId, $componentId]) {
            $pairAdvances = StaffAdvance::query()
                ->with(['disbursement.journalEntry', 'instalments.period:id,start_date,name'])
                ->where('employee_id', $employeeId)
                ->where('payroll_component_id', $componentId)
                ->whereIn('status', [StaffAdvanceStatus::Active->value, StaffAdvanceStatus::Settled->value])
                ->orderBy('id')
                ->get()
                ->filter(function (StaffAdvance $candidate) use ($asOf): bool {
                    $disbursedDate = $candidate->effectiveDisbursementDate();

                    return $disbursedDate !== null && $disbursedDate <= $asOf;
                });

            if ($pairAdvances->isEmpty()) {
                continue;
            }

            $instalments = $pairAdvances->flatMap->instalments
                ->sortBy(fn (StaffAdvanceInstalment $instalment): array => [
                    $instalment->period->start_date->toDateString(),
                    $instalment->staff_advance_id,
                    $instalment->sequence,
                ])
                ->values();

            foreach ($instalments as $instalment) {
                $allocatedByInstalment[$instalment->id] = ['recovered' => $zero, 'effective_date' => null];
            }

            foreach ($this->postedDeductions($employeeId, $componentId, $asOf) as $deduction) {
                $remaining = AccountingDecimal::of($deduction->amount);
                foreach ($instalments as $instalment) {
                    if (! $remaining->isPositive()) {
                        break;
                    }
                    if ($instalment->period->start_date->toDateString() > $deduction->period_start) {
                        continue;
                    }
                    $open = AccountingDecimal::of($instalment->amount)->minus($allocatedByInstalment[$instalment->id]['recovered']);
                    if (! $open->isPositive()) {
                        continue;
                    }
                    $take = $remaining->isLessThan($open) ? $remaining : $open;
                    $allocatedByInstalment[$instalment->id] = [
                        'recovered' => $allocatedByInstalment[$instalment->id]['recovered']->plus($take),
                        'effective_date' => $deduction->effective_date,
                    ];
                    $remaining = $remaining->minus($take);
                }
            }
        }

        $snapshots = [];
        foreach ($advances as $advance) {
            $principal = AccountingDecimal::of($advance->principal_amount);
            $disbursedDate = $advance->effectiveDisbursementDate();

            if ($disbursedDate !== null && $disbursedDate <= $asOf) {
                $recovered = $zero;
                $openInstalments = [];
                $settlementDate = null;

                foreach ($advance->instalments as $instalment) {
                    $alloc = $allocatedByInstalment[$instalment->id] ?? ['recovered' => $zero, 'effective_date' => null];
                    $recovered = $recovered->plus($alloc['recovered']);
                    $instOutstanding = AccountingDecimal::of($instalment->amount)->minus($alloc['recovered']);
                    if ($instOutstanding->isPositive()) {
                        $openInstalments[] = $instalment;
                    }
                    if ($alloc['effective_date'] !== null && ($settlementDate === null || $alloc['effective_date'] > $settlementDate)) {
                        $settlementDate = $alloc['effective_date'];
                    }
                }

                $outstanding = $principal->minus($recovered);
                $settled = $outstanding->isZero();

                $snapshots[$advance->id] = [
                    'effective_status' => $settled ? StaffAdvanceStatus::Settled : StaffAdvanceStatus::Active,
                    'principal' => AccountingDecimal::string($principal),
                    'recovered' => AccountingDecimal::string($recovered),
                    'outstanding' => AccountingDecimal::string($outstanding),
                    'effective_settlement_date' => $settled ? $settlementDate : null,
                    'next_due' => $openInstalments !== [] ? (string) $openInstalments[0]->period->name : null,
                    'open_instalments' => count($openInstalments),
                ];

                continue;
            }

            if ($advance->status === StaffAdvanceStatus::Cancelled && $advance->cancelled_at?->toDateString() <= $asOf) {
                $snapshots[$advance->id] = [
                    'effective_status' => StaffAdvanceStatus::Cancelled,
                    'principal' => AccountingDecimal::string($principal),
                    'recovered' => AccountingDecimal::string($zero),
                    'outstanding' => AccountingDecimal::string($zero),
                    'effective_settlement_date' => null,
                    'next_due' => null,
                    'open_instalments' => 0,
                ];

                continue;
            }

            $approvedDate = $advance->approved_at?->toDateString();
            if ($approvedDate !== null && $approvedDate <= $asOf) {
                $snapshots[$advance->id] = [
                    'effective_status' => StaffAdvanceStatus::Approved,
                    'principal' => AccountingDecimal::string($principal),
                    'recovered' => AccountingDecimal::string($zero),
                    'outstanding' => AccountingDecimal::string($principal),
                    'effective_settlement_date' => null,
                    'next_due' => $advance->instalments->first()?->period->name,
                    'open_instalments' => $advance->instalments->count(),
                ];

                continue;
            }

            $snapshots[$advance->id] = [
                'effective_status' => null,
                'principal' => AccountingDecimal::string($principal),
                'recovered' => AccountingDecimal::string($zero),
                'outstanding' => AccountingDecimal::string($zero),
                'effective_settlement_date' => null,
                'next_due' => null,
                'open_instalments' => 0,
            ];
        }

        return $snapshots;
    }

    /** Effective accounting settlement date derived from the latest recovering journal. */
    public function effectiveSettlementDate(StaffAdvance $advance): ?string
    {
        if ($advance->status !== StaffAdvanceStatus::Settled) {
            return null;
        }

        $advance->loadMissing('instalments.payrollRunLine.run.journalEntry', 'instalments.payrollRunLine.run.period');

        $dates = $advance->instalments
            ->map(function (StaffAdvanceInstalment $instalment): ?string {
                $run = $instalment->payrollRunLine?->run;
                if (! $run) {
                    return null;
                }

                return ($run->journalEntry?->transaction_date ?? $run->period?->end_date)?->toDateString();
            })
            ->filter()
            ->values();

        if ($dates->isNotEmpty()) {
            return $dates->max();
        }

        return $advance->settled_at?->toDateString();
    }

    /**
     * Whether any payroll run that is still alive (draft to paid) deducts this
     * component from the employee. Such a deduction may be recovering an
     * advance, so the advance's payout must not be undone underneath it.
     */
    public function hasRecoveryDeductions(int $employeeId, int $componentId): bool
    {
        return DB::table('payroll_run_line_items')
            ->join('payroll_run_lines', 'payroll_run_lines.id', '=', 'payroll_run_line_items.payroll_run_line_id')
            ->join('payroll_runs', 'payroll_runs.id', '=', 'payroll_run_lines.payroll_run_id')
            ->where('payroll_run_lines.employee_id', $employeeId)->where('payroll_run_line_items.payroll_component_id', $componentId)
            ->where('payroll_run_line_items.amount', '>', 0)
            ->whereNotIn('payroll_runs.status', [PayrollRunStatus::Rejected->value, PayrollRunStatus::Reversed->value])
            ->exists();
    }

    /**
     * Recovery component deductions on posted payroll runs, oldest period first.
     *
     * @return Collection<int, object{line_id: int, amount: string, period_start: string, effective_date: string}>
     */
    private function postedDeductions(int $employeeId, int $componentId, ?string $asOf = null): Collection
    {
        return DB::table('payroll_run_line_items')
            ->join('payroll_run_lines', 'payroll_run_lines.id', '=', 'payroll_run_line_items.payroll_run_line_id')
            ->join('payroll_runs', 'payroll_runs.id', '=', 'payroll_run_lines.payroll_run_id')
            ->join('accounting_periods', 'accounting_periods.id', '=', 'payroll_runs.accounting_period_id')
            ->leftJoin('journal_entries', 'journal_entries.id', '=', 'payroll_runs.journal_entry_id')
            ->where('payroll_run_lines.employee_id', $employeeId)->where('payroll_run_line_items.payroll_component_id', $componentId)
            ->whereIn('payroll_runs.status', array_map(fn (PayrollRunStatus $status): string => $status->value, self::RECOVERING_RUN_STATUSES))
            ->when($asOf !== null, function ($query) use ($asOf): void {
                $query->whereDate(DB::raw('COALESCE(journal_entries.transaction_date, accounting_periods.end_date)'), '<=', $asOf);
            })
            ->orderBy('accounting_periods.start_date')->orderBy('payroll_runs.id')
            ->get([
                'payroll_run_lines.id as line_id',
                'payroll_run_line_items.amount',
                'accounting_periods.start_date as period_start',
                DB::raw('COALESCE(journal_entries.transaction_date, accounting_periods.end_date) as effective_date'),
            ])
            ->map(function (object $row): object {
                $row->period_start = substr((string) $row->period_start, 0, 10);
                $row->effective_date = substr((string) $row->effective_date, 0, 10);

                return $row;
            });
    }
}
