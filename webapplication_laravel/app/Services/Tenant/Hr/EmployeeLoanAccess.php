<?php

namespace App\Services\Tenant\Hr;

use App\Models\Permission;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Support\Facades\Schema;

class EmployeeLoanAccess
{
    public const PERMISSIONS = [
        'view_employee_loans' => 'View Employee Loans',
        'manage_employee_loans' => 'Request Employee Loans',
        'disburse_employee_loans' => 'Approve and Disburse Employee Loans',
        'record_employee_loan_repayments' => 'Record Direct Employee Loan Repayments',
    ];

    public function ensurePermissionsExist(): void
    {
        if (! Schema::hasTable('permissions')) {
            return;
        }
        foreach (self::PERMISSIONS as $name => $label) {
            Permission::updateOrCreate(['name' => $name], ['label' => $label, 'module' => 'HR', 'is_active' => true]);
        }
        if (Schema::hasTable('plans') && Schema::hasTable('plan_permissions')) {
            $ids = Permission::whereIn('name', array_keys(self::PERMISSIONS))->pluck('id');
            Plan::whereRaw('LOWER(TRIM(name)) = ?', ['enterprise'])
                ->each(fn (Plan $plan) => $plan->permissions()->syncWithoutDetaching($ids));
        }
    }

    public function canManagePermissions(?User $user): bool
    {
        return $this->allowed($user, []);
    }

    public function canView(?User $user): bool
    {
        return $this->allowed($user, array_keys(self::PERMISSIONS));
    }

    public function canViewOwn(?User $user): bool
    {
        return $this->availableTo($user) && $user->isStaff();
    }

    public function canManage(?User $user): bool
    {
        return $this->allowed($user, ['manage_employee_loans']);
    }

    public function canDisburse(?User $user): bool
    {
        return $this->allowed($user, ['disburse_employee_loans']);
    }

    public function canRepay(?User $user): bool
    {
        return $this->allowed($user, ['record_employee_loan_repayments']);
    }

    public function canAccessBranch(User $user, ?int $branchId): bool
    {
        return $user->isBusinessOwner() || ($branchId !== null && in_array($branchId, $user->assignedBranchIds(), true));
    }

    public function availableTo(?User $user): bool
    {
        $subscription = $user?->business?->activeSubscription;

        return $user?->business_id && $subscription && ! $subscription->isExpired()
            && strcasecmp(trim((string) $subscription->plan?->name), 'Enterprise') === 0;
    }

    private function allowed(?User $user, array $permissions): bool
    {
        return $this->availableTo($user)
            && ($user->isBusinessOwner() || collect($permissions)->contains(fn ($permission) => $user->hasPermission($permission)));
    }
}
