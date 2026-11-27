<?php

namespace App\Services\StockFlowKP;

use App\Models\Plan;

class PlanPermissionService
{
    public function getPlanPermissionIds(Plan $plan): array
    {
        return $plan->permissions()
            ->pluck('permissions.id')
            ->toArray();
    }

    public function syncPermissions(Plan $plan, array $permissionIds = []): void
    {
        $plan->permissions()->sync($permissionIds);
    }
}
