<?php

namespace App\Services\Tenant\Hr;

use App\Models\User;

class HrAccess
{
    public function canViewUsers(?User $user): bool
    {
        $subscription = $user?->business?->activeSubscription;

        return $user?->business_id
            && $subscription
            && ! $subscription->isExpired()
            && strcasecmp(trim((string) $subscription->plan?->name), 'Enterprise') === 0
            && $user->hasPermission('manage_users');
    }
}
