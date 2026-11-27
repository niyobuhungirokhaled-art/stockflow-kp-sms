<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Services\StockFlowKP\PermissionService;
use App\Services\StockFlowKP\PlanPermissionService;
use Illuminate\Http\Request;

class PlanPermissionController extends Controller
{
    public function __construct(
        protected PermissionService $permissionService,
        protected PlanPermissionService $planPermissionService
    ) {}

    public function edit(Plan $plan)
    {
        $permissions = $this->permissionService->grouped();
        $assignedPermissionIds = $this->planPermissionService->getPlanPermissionIds($plan);

        return view('superadmin.plans.permissions', compact(
            'plan',
            'permissions',
            'assignedPermissionIds'
        ));
    }

    public function update(Request $request, Plan $plan)
    {
        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['exists:permissions,id'],
        ]);

        $this->planPermissionService->syncPermissions(
            $plan,
            $validated['permissions'] ?? []
        );

        return redirect()
            ->back()
            ->with('success', 'Plan permissions updated successfully.');
    }
}
