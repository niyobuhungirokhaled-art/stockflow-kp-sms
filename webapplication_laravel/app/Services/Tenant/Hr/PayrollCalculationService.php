<?php

namespace App\Services\Tenant\Hr;

use App\Models\PayrollItem;
use App\Models\PayrollItemComponent;
use App\Models\PayrollRun;
use App\Models\User;
use App\Support\PayrollMoney;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PayrollCalculationService
{
    public function calculate(User $actor, PayrollRun $payrollRun): PayrollRun
    {
        return $this->buildCalculation($actor, $payrollRun, false);
    }

    public function preview(User $actor, PayrollRun $payrollRun): PayrollRun
    {
        return $this->buildCalculation($actor, $payrollRun, true);
    }

    private function buildCalculation(User $actor, PayrollRun $payrollRun, bool $preview): PayrollRun
    {
        return DB::transaction(function () use ($actor, $payrollRun, $preview) {
            $run = PayrollRun::forBusiness((int) $actor->business_id)
                ->whereKey($payrollRun->id)
                ->lockForUpdate()
                ->with('period')
                ->firstOrFail();

            if (! in_array($run->status, [PayrollRun::DRAFT, PayrollRun::CALCULATED], true)) {
                throw ValidationException::withMessages([
                    'payroll' => __('hr.payroll_run_not_editable'),
                ]);
            }

            $period = $run->period;
            $from = CarbonImmutable::parse($period->start_date)->startOfDay();
            $to = CarbonImmutable::parse($period->end_date)->startOfDay();
            $daysInPeriod = $from->diffInDays($to) + 1;

            $employeesQuery = User::query()
                ->where('business_id', $run->business_id)
                ->where('status', 'active')
                ->staff()
                ->with('branch')
                ->orderBy('id');
            if ($run->branch_id) {
                $employeesQuery->where('branch_id', $run->branch_id);
            }
            $employees = $employeesQuery->lockForUpdate()->get();

            $overlappingItems = DB::table('payroll_items')
                ->join('payroll_runs', 'payroll_runs.id', '=', 'payroll_items.payroll_run_id')
                ->join('payroll_periods', 'payroll_periods.id', '=', 'payroll_items.payroll_period_id')
                ->where('payroll_items.business_id', $run->business_id)
                ->where('payroll_runs.id', '!=', $run->id)
                ->where('payroll_runs.status', '!=', PayrollRun::CANCELLED)
                ->whereIn('payroll_items.user_id', $employees->modelKeys())
                ->whereDate('payroll_periods.start_date', '<=', $to->toDateString())
                ->whereDate('payroll_periods.end_date', '>=', $from->toDateString())
                ->lockForUpdate()
                ->pluck('payroll_items.user_id')
                ->map(fn ($id) => (int) $id)
                ->all();
            $alreadyProcessed = array_fill_keys($overlappingItems, true);

            $errors = [];
            if ($employees->isEmpty()) {
                $errors[] = [
                    'code' => 'no_eligible_employees',
                    'message' => __('hr.payroll_no_eligible_employees'),
                ];
            }

            if (! $preview) {
                PayrollItemComponent::where('business_id', $run->business_id)
                    ->whereIn('payroll_item_id', $run->items()->select('id'))
                    ->delete();
                PayrollItem::where('business_id', $run->business_id)
                    ->where('payroll_run_id', $run->id)
                    ->delete();
            }

            $previewItems = new Collection;
            $totalBasic = [];
            $totalAllowances = [];
            $totalGross = [];
            $totalDeductions = [];
            $totalNet = [];
            $totalEmployer = [];
            foreach ($employees as $employee) {
                $itemErrors = [];
                if (isset($alreadyProcessed[$employee->id])) {
                    $itemErrors[] = __('hr.payroll_employee_already_processed');
                }
                $salaryResult = $this->salaryComponents($employee, $run->business_id, $from, $to, $daysInPeriod);
                $itemErrors = [...$itemErrors, ...$salaryResult['errors']];

                $basic = $salaryResult['basic'];
                $allowances = $salaryResult['allowances'];
                $gross = PayrollMoney::sum([$basic, $allowances]);
                $deductions = $salaryResult['deductions'];
                $employerContributions = '0.00';
                $components = $salaryResult['components'];
                $loanComponents = app(EmployeeLoanService::class)->deductionComponents(
                    (int) $run->business_id, (int) $employee->id, $to->toDateString()
                );
                $components = [...$components, ...$loanComponents];
                $deductions = PayrollMoney::add($deductions, PayrollMoney::sum(array_column($loanComponents, 'amount')));
                $net = '0.00';
                try {
                    $net = PayrollMoney::subtract($gross, $deductions);
                } catch (\InvalidArgumentException) {
                    $itemErrors[] = __('hr.payroll_deductions_exceed_gross');
                }

                $salaryIds = $salaryResult['salary_ids'];
                $item = new PayrollItem([
                    'business_id' => $run->business_id,
                    'payroll_period_id' => $period->id,
                    'payroll_run_id' => $run->id,
                    'user_id' => $employee->id,
                    'employee_salary_id' => count($salaryIds) === 1 ? $salaryIds[0] : null,
                    'branch_id' => $employee->branch_id,
                    'basic_salary' => $basic,
                    'total_allowances' => $allowances,
                    'gross_salary' => $gross,
                    'taxable_income' => $gross,
                    'total_deductions' => $deductions,
                    'net_salary' => $net,
                    'employer_contributions' => $employerContributions,
                    'status' => $itemErrors ? 'blocked' : ($preview ? 'draft' : 'calculated'),
                ]);

                if ($preview) {
                    $item->setRelation('employee', $employee);
                    $item->setRelation('branch', $employee->branch);
                    $item->setRelation('payments', new Collection);
                    $item->setRelation('components', new Collection(
                        array_map(fn ($component) => new PayrollItemComponent($component), $components)
                    ));
                    $previewItems->push($item);
                } else {
                    $item->save();
                    foreach ($components as $component) {
                        PayrollItemComponent::create([
                            'business_id' => $run->business_id,
                            'payroll_item_id' => $item->id,
                            ...$component,
                        ]);
                    }
                }

                $totalBasic[] = $basic;
                $totalAllowances[] = $allowances;
                $totalGross[] = $gross;
                $totalDeductions[] = $deductions;
                $totalNet[] = $net;
                $totalEmployer[] = $employerContributions;
                foreach ($itemErrors as $message) {
                    $errors[] = [
                        'code' => 'employee_calculation_blocked',
                        'user_id' => $employee->id,
                        'message' => $message,
                    ];
                }
            }

            $run->forceFill([
                'status' => $preview ? $run->status : PayrollRun::CALCULATED,
                'employee_count' => count($employees),
                'total_basic_salary' => PayrollMoney::sum($totalBasic),
                'total_allowances' => PayrollMoney::sum($totalAllowances),
                'total_gross' => PayrollMoney::sum($totalGross),
                'total_deductions' => PayrollMoney::sum($totalDeductions),
                'total_net' => PayrollMoney::sum($totalNet),
                'total_employer_contributions' => PayrollMoney::sum($totalEmployer),
                'calculation_errors' => $errors,
                'calculated_at' => $preview ? $run->calculated_at : now(),
            ]);

            if ($preview) {
                $run->setRelations(array_merge($run->getRelations(), $payrollRun->getRelations()));
                return $run->setRelation('items', $previewItems);
            }

            $run->save();

            return $run->fresh(['period', 'items.employee', 'items.components']);
        }, attempts: 3);
    }

    private function salaryComponents(User $employee, int $businessId, CarbonImmutable $from, CarbonImmutable $to, int $periodDays): array
    {
        $joiningDate = $employee->joining_date
            ? CarbonImmutable::parse($employee->joining_date)->startOfDay()
            : null;
        $terminationDate = $employee->termination_date
            ? CarbonImmutable::parse($employee->termination_date)->startOfDay()
            : null;

        $eligibleFrom = $joiningDate && $joiningDate->gt($from) ? $joiningDate : $from;
        $eligibleTo = $terminationDate && $terminationDate->lt($to) ? $terminationDate : $to;

        $salaries = $employee->salaries()
            ->where('business_id', $businessId)
            ->where('status', 'active')
            ->effectiveOn(now()->toDateString())
            ->with('salaryItems')
            ->orderByDesc('effective_from')
            ->orderByDesc('id')
            ->limit(1)
            ->lockForUpdate()
            ->get();

        $basic = [];
        $allowances = [];
        $deductions = [];
        $components = [];
        $salaryIds = [];
        $errors = [];

        if ($eligibleFrom->gt($eligibleTo)) {
            $errors[] = __('hr.payroll_salary_missing', ['employee' => $employee->name]);

            return [
                'basic' => '0.00',
                'allowances' => '0.00',
                'deductions' => '0.00',
                'components' => [],
                'salary_ids' => [],
                'errors' => $errors,
            ];
        }

        foreach ($salaries as $salary) {
            try {
                foreach ([
                    $salary->basic_salary,
                    $salary->house_allowance,
                    $salary->transport_allowance,
                    $salary->other_allowance,
                    ...$salary->salaryItems->pluck('amount')->all(),
                ] as $amount) {
                    PayrollMoney::minorUnits($amount);
                }
            } catch (\InvalidArgumentException) {
                throw ValidationException::withMessages([
                    'payroll' => __('hr.payroll_invalid_salary_amount', ['employee' => $employee->name]),
                ]);
            }
        }

        foreach ($salaries as $salary) {
            if ($salary->payment_frequency !== 'monthly') {
                $errors[] = __('hr.payroll_monthly_salary_required', ['employee' => $employee->name]);
                continue;
            }

            $effectiveFromDate = CarbonImmutable::parse($salary->effective_from)->startOfDay();
            $salaryIds[] = (int) $salary->id;

            $structureAllowances = PayrollMoney::sum([
                (string) $salary->house_allowance,
                (string) $salary->transport_allowance,
                (string) $salary->other_allowance,
                ...$salary->salaryItems->where('type_kind', 'addition')->pluck('amount')->map(fn ($a) => (string) $a)->all(),
            ]);
            $structureDeductions = PayrollMoney::sum(
                $salary->salaryItems->where('type_kind', 'deduction')->pluck('amount')->map(fn ($a) => (string) $a)->all()
            );
            $structureGross = PayrollMoney::add((string) $salary->basic_salary, $structureAllowances);

            $commonMeta = [
                'salary_id' => $salary->id,
                'salary_selection' => 'current_profile',
                'salary_as_of' => now()->toDateString(),
                'covered_days' => $periodDays,
                'eligible_days' => $periodDays,
                'period_days' => $periodDays,
                'proration_factor' => '1.0000',
                'proration_reason' => 'full_period',
                'slice_from' => $from->toDateString(),
                'slice_to' => $to->toDateString(),
                'effective_from' => $effectiveFromDate->toDateString(),
                'effective_to' => $salary->effective_to?->toDateString(),
                'joining_date' => $joiningDate?->toDateString(),
                'termination_date' => $terminationDate?->toDateString(),
                'payment_frequency' => $salary->payment_frequency,
                'applied_structure' => [
                    'basic_salary' => (string) $salary->basic_salary,
                    'allowances' => $structureAllowances,
                    'deductions' => $structureDeductions,
                    'gross_salary' => $structureGross,
                    'payment_frequency' => $salary->payment_frequency,
                ],
            ];

            $sliceBasic = (string) $salary->basic_salary;
            $basic[] = $sliceBasic;
            $components[] = [
                'code' => 'salary:'.$salary->id.':basic',
                'name' => __('hr.basic_salary'),
                'type' => 'earning',
                'amount' => $sliceBasic,
                'calculation_details' => [
                    ...$commonMeta,
                    'monthly_amount' => (string) $salary->basic_salary,
                ],
            ];

            foreach ([
                ['code' => 'house_allowance', 'name' => __('hr.house_allowance'), 'amount' => $salary->house_allowance],
                ['code' => 'transport_allowance', 'name' => __('hr.transport_allowance'), 'amount' => $salary->transport_allowance],
                ['code' => 'other_allowance', 'name' => __('hr.other_allowance'), 'amount' => $salary->other_allowance],
            ] as $allowance) {
                $amount = (string) $allowance['amount'];
                $allowances[] = $amount;
                if (PayrollMoney::compareAmounts($amount, '0.00') > 0) {
                    $components[] = [
                        'code' => 'salary:'.$salary->id.':'.$allowance['code'],
                        'name' => $allowance['name'],
                        'type' => 'earning',
                        'amount' => $amount,
                        'calculation_details' => [
                            ...$commonMeta,
                            'monthly_amount' => (string) $allowance['amount'],
                        ],
                    ];
                }
            }

            foreach ($salary->salaryItems as $salaryItem) {
                $amount = (string) $salaryItem->amount;
                $componentType = $salaryItem->type_kind === 'addition' ? 'earning' : 'employee_deduction';
                if ($componentType === 'earning') {
                    $allowances[] = $amount;
                } else {
                    $deductions[] = $amount;
                }
                $components[] = [
                    'code' => 'salary:'.$salary->id.':type:'.$salaryItem->salary_type_id,
                    'name' => $salaryItem->type_name,
                    'type' => $componentType,
                    'amount' => $amount,
                    'calculation_details' => [
                        ...$commonMeta,
                        'salary_type_id' => $salaryItem->salary_type_id,
                        'salary_type_kind' => $salaryItem->type_kind,
                        'monthly_amount' => (string) $salaryItem->amount,
                    ],
                ];
            }
        }

        if ($salaries->isEmpty()) {
            $errors[] = __('hr.payroll_current_salary_missing', ['employee' => $employee->name]);
        }

        return [
            'basic' => PayrollMoney::sum($basic),
            'allowances' => PayrollMoney::sum($allowances),
            'deductions' => PayrollMoney::sum($deductions),
            'components' => $components,
            'salary_ids' => array_values(array_unique($salaryIds)),
            'errors' => $errors,
        ];
    }
}
