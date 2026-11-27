<?php

namespace App\Services\Tenant\Hr;

use App\Models\EmployeeSalary;
use App\Models\EmployeeSalaryItem;
use App\Models\SalaryType;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EmployeeSalaryService
{
    public function createEffectiveRecord(
        User $actor,
        int $employeeId,
        array $data,
        ?EmployeeSalary $replacing = null,
        array $salaryItems = []
    ): EmployeeSalary
    {
        return DB::transaction(function () use ($actor, $employeeId, $data, $replacing, $salaryItems) {
            $employee = User::query()
                ->where('business_id', $actor->business_id)
                ->whereKey($employeeId)
                ->lockForUpdate()
                ->firstOrFail();

            abort_unless($employee->isStaff() && $this->canManageEmployee($actor, $employee), 404);
            $salaryTypes = $this->validatedSalaryTypes($actor, $employee, $salaryItems);

            $effectiveFrom = Carbon::parse($data['effective_from'])->toDateString();
            $effectiveTo = $data['effective_to'] ?? null;
            $replacedRecord = null;

            if ($replacing) {
                $replacedRecord = EmployeeSalary::forBusiness((int) $actor->business_id)
                    ->whereKey($replacing->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                abort_unless((int) $replacedRecord->user_id === (int) $employee->id, 404);

                $sameStartRecord = EmployeeSalary::forBusiness((int) $actor->business_id)
                    ->where('user_id', $employee->id)
                    ->whereDate('effective_from', $effectiveFrom)
                    ->lockForUpdate()
                    ->first();

                if ($sameStartRecord) {
                    $replacedRecord = $sameStartRecord;
                }

                $nextRecord = EmployeeSalary::forBusiness((int) $actor->business_id)
                    ->where('user_id', $employee->id)
                    ->where('id', '!=', $replacedRecord->id)
                    ->whereDate('effective_from', '>', $effectiveFrom)
                    ->whereDate('effective_from', '<=', $effectiveTo ?? '9999-12-31')
                    ->orderBy('effective_from')
                    ->lockForUpdate()
                    ->first();

                if ($nextRecord) {
                    $effectiveTo = $nextRecord->effective_from->copy()->subDay()->toDateString();
                    $data['effective_to'] = $effectiveTo;

                    if ($nextRecord->effective_from->lt($replacedRecord->effective_from)) {
                        $replacedRecord = null;
                    }
                }
            }

            $isCorrection = $replacedRecord
                && $effectiveFrom <= $replacedRecord->effective_from->toDateString();

            $overlaps = EmployeeSalary::forBusiness((int) $actor->business_id)
                ->where('user_id', $employee->id)
                ->when($replacedRecord, fn ($query) => $query->where('id', '!=', $replacedRecord->id))
                ->whereDate('effective_from', '<=', $effectiveTo ?? '9999-12-31')
                ->where(fn ($query) => $query
                    ->whereNull('effective_to')
                    ->orWhereDate('effective_to', '>=', $effectiveFrom))
                ->lockForUpdate()
                ->get();

            foreach ($overlaps as $overlap) {
                if ($overlap->effective_from->toDateString() < $effectiveFrom) {
                    $overlap->update([
                        'effective_to' => Carbon::parse($effectiveFrom)->subDay()->toDateString(),
                    ]);
                    continue;
                }

                throw ValidationException::withMessages([
                    'effective_from' => __('hr.salary_period_overlaps'),
                ]);
            }

            if ($replacedRecord
                && ! $isCorrection
                && ($replacedRecord->effective_to === null
                    || $replacedRecord->effective_to->toDateString() >= $effectiveFrom)) {
                $replacedRecord->update([
                    'effective_to' => Carbon::parse($effectiveFrom)->subDay()->toDateString(),
                ]);
            }

            if ($isCorrection) {
                $replacedRecord->update($data);
                $salary = $replacedRecord;
                $salary->salaryItems()->delete();
            } else {
                $salary = EmployeeSalary::create([
                    ...$data,
                    'business_id' => $actor->business_id,
                    'user_id' => $employee->id,
                    'created_by' => $actor->id,
                ]);
            }

            foreach ($salaryTypes as $typeId => $details) {
                EmployeeSalaryItem::create([
                    'business_id' => $actor->business_id,
                    'salary_id' => $salary->id,
                    'salary_type_id' => $typeId,
                    'type_name' => $details['type']->name,
                    'type_kind' => $details['type']->kind,
                    'amount' => $details['amount'],
                ]);
            }

            return $salary;
        }, attempts: 3);
    }

    private function validatedSalaryTypes(User $actor, User $employee, array $items): array
    {
        if ($items === []) {
            return [];
        }

        $typeIds = [];
        foreach ($items as $typeId => $amount) {
            if (! ctype_digit((string) $typeId)
                || ! is_string($amount)
                || ! preg_match('/^\d{1,16}(?:\.\d{1,2})?$/', $amount)) {
                throw ValidationException::withMessages([
                    'salary_items' => __('hr.invalid_salary_items'),
                ]);
            }
            $typeIds[] = (int) $typeId;
        }

        $types = SalaryType::forBusiness((int) $actor->business_id)
            ->where('is_active', true)
            ->whereIn('id', $typeIds)
            ->where(fn ($query) => $query
                ->whereNull('branch_id')
                ->orWhere('branch_id', $employee->branch_id))
            ->lockForUpdate()
            ->get()
            ->keyBy('id');

        if ($types->count() !== count(array_unique($typeIds))) {
            throw ValidationException::withMessages([
                'salary_items' => __('hr.invalid_salary_items'),
            ]);
        }

        $validated = [];
        foreach ($items as $typeId => $amount) {
            $validated[(int) $typeId] = [
                'type' => $types->get((int) $typeId),
                'amount' => $amount,
            ];
        }

        return $validated;
    }

    public function employeesFor(User $actor): Builder
    {
        $employees = User::forBusiness((int) $actor->business_id)->staff();
        if ($actor->isBusinessOwner()) {
            return $employees;
        }

        $branchIds = $actor->assignedBranchIds();
        if ($branchIds === []) {
            return $employees->whereRaw('1 = 0');
        }

        return $employees->where(function ($query) use ($branchIds, $actor) {
            $query->whereIn('branch_id', $branchIds)
                ->orWhereHas('managedBranches', fn ($branches) => $branches
                    ->withoutGlobalScope('manager_branches')
                    ->where('branches.business_id', $actor->business_id)
                    ->whereIn('branches.id', $branchIds));
        });
    }

    private function canManageEmployee(User $actor, User $employee): bool
    {
        if ($actor->isBusinessOwner()) {
            return true;
        }

        return $this->employeesFor($actor)->whereKey($employee->id)->exists();
    }
}
