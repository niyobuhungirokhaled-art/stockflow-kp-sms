<?php

namespace App\Services\Tenant\Leads;

use App\Models\{User, SalesLead};
use App\Services\Tenant\Accounting\AccountingAccess;

class LeadAccess
{
    public function allows(?User $user, string $action = 'view'): bool
    {
        if (!$user || in_array($user->role, ['super_admin', 'customer'], true)
            || !app(AccountingAccess::class)->availableTo($user)) return false;
        $permission = match ($action) {
            'create' => 'create_customers', 'edit' => 'edit_customers', 'delete' => 'delete_customers', default => 'view_customers',
        };
        return $user->hasPermission('manage_customers') || $user->hasPermission($permission)
            || ($action === 'view' && ($user->hasPermission('create_customers') || $user->hasPermission('edit_customers')));
    }
    public function authorize(User $user, string $action = 'view', ?SalesLead $lead = null): void
    {
        abort_unless($this->allows($user, $action), 403);
        if ($lead) abort_unless(SalesLead::visibleTo($user)->whereKey($lead->id)->exists(), 404);
    }
    public function canConvert(User $user): bool
    {
        return $this->allows($user, 'edit') && ($user->hasPermission('manage_sales') || $user->hasPermission('create_sales'));
    }
}
