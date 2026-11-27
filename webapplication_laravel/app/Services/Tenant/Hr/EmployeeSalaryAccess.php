<?php

namespace App\Services\Tenant\Hr;

use App\Models\User;

class EmployeeSalaryAccess
{
    public function canView(?User $user): bool
    {
        return $this->hasEnterpriseAccess($user)
            && ($user->isBusinessOwner()
                || $user->hasPermission('view_employee_salaries')
                || $user->hasPermission('view_salary_history')
                || $user->hasPermission('manage_employee_salaries'));
    }

    public function canManage(?User $user): bool
    {
        return $this->hasEnterpriseAccess($user)
            && ($user->isBusinessOwner() || $user->hasPermission('manage_employee_salaries'));
    }

    public function canViewHistory(?User $user): bool
    {
        return $this->hasEnterpriseAccess($user)
            && ($user->isBusinessOwner()
                || $user->hasPermission('manage_employee_salaries')
                || $user->hasPermission('view_salary_history'));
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
