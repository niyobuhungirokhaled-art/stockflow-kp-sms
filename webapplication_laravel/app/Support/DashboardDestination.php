<?php

namespace App\Support;

use App\Models\User;

class DashboardDestination
{
    public static function routeName(?User $user): string
    {
        return match (true) {
            $user === null => 'login',
            $user->isSuperAdmin() => 'superadmin.dashboard',
            default => 'tenant.dashboard',
        };
    }

    public static function url(?User $user): string
    {
        return route(self::routeName($user));
    }
}
