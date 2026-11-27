<?php

namespace App\Services\Tenant\Hr;

use App\Models\Permission;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class PayrollAccess
{
    public const PAYROLL_PERMISSIONS = [
        'view_payroll' => 'View Payroll',
        'create_payroll' => 'Create Payroll Runs',
        'calculate_payroll' => 'Calculate Payroll',
        'approve_payroll' => 'Approve Payroll',
        'manage_payroll_payments' => 'Record Payroll Payments',
        'view_payslips' => 'View Payslips',
    ];

    public const HR_PERMISSIONS = [
        ...EmployeeLoanAccess::PERMISSIONS,
        'view_employee_salaries' => 'View Employee Salaries',
        'manage_employee_salaries' => 'Manage Employee Salaries',
        'view_salary_history' => 'View Salary History',
        'view_payroll' => 'View Payroll',
        'create_payroll' => 'Create Payroll Runs',
        'calculate_payroll' => 'Calculate Payroll',
        'approve_payroll' => 'Approve Payroll',
        'manage_payroll_payments' => 'Record Payroll Payments',
        'view_payslips' => 'View Payslips',
    ];

    public function ensurePermissionsExist(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }

        foreach (self::HR_PERMISSIONS as $name => $label) {
            Permission::updateOrCreate(
                ['name' => $name],
                ['label' => $label, 'module' => 'HR', 'is_active' => true]
            );
        }

        if (Schema::hasTable('plans') && Schema::hasTable('plan_permissions')) {
            $ids = Permission::whereIn('name', array_keys(self::HR_PERMISSIONS))->pluck('id');
            Plan::whereRaw('LOWER(TRIM(name)) = ?', ['enterprise'])
                ->each(fn (Plan $plan) => $plan->permissions()->syncWithoutDetaching($ids));
        }
    }

    public function canManagePermissions(?User $user): bool
    {
        return $this->hasEnterpriseAccess($user)
            && ($user->isBusinessOwner() || $user->hasPermission('manage_users'));
    }

    public function canView(?User $user): bool
    {
        return $this->hasEnterpriseAccess($user)
            && ($user->isBusinessOwner()
                || $this->hasAny($user, [
                    'view_payroll', 'create_payroll', 'calculate_payroll', 'approve_payroll',
                    'manage_payroll_payments',
                ]));
    }

    public function canCreate(?User $user): bool
    {
        return $this->hasEnterpriseAccess($user)
            && ($user->isBusinessOwner() || $user->hasPermission('create_payroll'));
    }

    public function canCalculate(?User $user): bool
    {
        return $this->hasEnterpriseAccess($user)
            && ($user->isBusinessOwner() || $user->hasPermission('calculate_payroll'));
    }

    public function canApprove(?User $user): bool
    {
        return $this->hasEnterpriseAccess($user)
            && ($user->isBusinessOwner() || $user->hasPermission('approve_payroll'));
    }

    public function canPay(?User $user): bool
    {
        return $this->hasEnterpriseAccess($user)
            && ($user->isBusinessOwner() || $user->hasPermission('manage_payroll_payments'));
    }

    public function canViewPayslips(?User $user): bool
    {
        return $this->hasEnterpriseAccess($user)
            && ($user->isBusinessOwner() || $user->hasPermission('view_payslips'));
    }

    public function canAccessBranch(User $user, ?int $branchId): bool
    {
        if ($user->isBusinessOwner()) {
            return true;
        }

        if ($branchId === null) {
            return $this->canView($user);
        }

        return in_array($branchId, $user->assignedBranchIds(), true);
    }

    private function hasAny(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($user->hasPermission($permission)) {
                return true;
            }
        }
        return false;
    }

    private function hasEnterpriseAccess(?User $user): bool
    {
        if (! $user?->business_id) {
            return false;
        }

        $subscription = $user->business?->activeSubscription;

        return $subscription
            && ! $subscription->isExpired()
            && strcasecmp(trim((string) $subscription->plan?->name), 'Enterprise') === 0;
    }
}
