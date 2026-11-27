<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Services\StockFlowKP\PermissionService;
use Illuminate\Http\Request;

class PermissionController extends Controller
{
    public function __construct(
        protected PermissionService $permissionService
    ) {}

    public function index()
    {
        $permissions = Permission::with('plans')->orderBy('module')->orderBy('label')->get();
        $plans = \App\Models\Plan::all();

        return view('superadmin.permissions.index', compact('permissions', 'plans'));
    }

    public function create()
    {
        $modules = $this->getModulesAndModels();
        return view('superadmin.permissions.create', compact('modules'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name'],
            'label' => ['required', 'string', 'max:255'],
            'module' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $this->permissionService->create($validated);

        return redirect()
            ->route('superadmin.permissions.index')
            ->with('success', 'Permission created successfully.');
    }

    public function edit(Permission $permission)
    {
        $modules = $this->getModulesAndModels();
        return view('superadmin.permissions.edit', compact('permission', 'modules'));
    }

    public function update(Request $request, Permission $permission)
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255', 'unique:permissions,name,' . $permission->id],
            'label' => ['required', 'string', 'max:255'],
            'module' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $validated['is_active'] = $request->boolean('is_active');

        $this->permissionService->update($permission, $validated);

        return redirect()
            ->route('superadmin.permissions.index')
            ->with('success', 'Permission updated successfully.');
    }

    public function destroy(Permission $permission)
    {
        $this->permissionService->delete($permission);

        return redirect()
            ->route('superadmin.permissions.index')
            ->with('success', 'Permission deleted successfully.');
    }

    public function plans(Permission $permission)
    {
        $plans = \App\Models\Plan::all();
        $assignedPlanIds = $permission->plans()->pluck('plans.id')->toArray();

        return view('superadmin.permissions.plans', compact('permission', 'plans', 'assignedPlanIds'));
    }

    public function updatePlans(Request $request, Permission $permission)
    {
        $validated = $request->validate([
            'plans' => ['nullable', 'array'],
            'plans.*' => ['exists:plans,id'],
        ]);

        $permission->plans()->sync($validated['plans'] ?? []);

        return redirect()
            ->back()
            ->with('success', 'Plans mapped to permission successfully.');
    }

    public function bulkAssign(Request $request)
    {
        if ($request->isMethod('get')) {
            return redirect()->route('superadmin.permissions.index')
                ->with('info', 'Please select permissions first.');
        }

        $validated = $request->validate([
            'permission_ids' => ['nullable', 'array'],
            'permission_ids.*' => ['exists:permissions,id'],
            'plan_id' => ['required', 'exists:plans,id'],
            'action' => ['required', 'string', 'in:toggle,attach,detach'],
        ]);

        $plan = \App\Models\Plan::findOrFail($validated['plan_id']);
        
        if ($request->boolean('assign_all')) {
            $permissionIds = \App\Models\Permission::where('is_active', true)->pluck('id')->toArray();
        } else {
            $permissionIds = $validated['permission_ids'];
        }

        switch ($validated['action']) {
            case 'attach':
                $plan->permissions()->syncWithoutDetaching($permissionIds);
                $message = 'Permissions assigned to plan.';
                break;
            case 'detach':
                $plan->permissions()->detach($permissionIds);
                $message = 'Permissions removed from plan.';
                break;
            case 'toggle':
            default:
                // For toggle, we would need more complex logic per ID, 
                // but usually user wants to just "Enable these for this plan"
                $plan->permissions()->syncWithoutDetaching($permissionIds);
                $message = 'Permissions updated for plan.';
                break;
        }

        return redirect()
            ->back()
            ->with('success', $message);
    }

    public function rolesMatrix()
    {
        $roles = [
            'receptionist' => 'Receptionist / Reception',
            'manager' => 'Hotel / Store Manager',
            'housekeeper' => 'Housekeeper',
            'maintenance' => 'Maintenance Tech',
            'seller' => 'Seller / POS Cashier',
            'accountant' => 'Accountant',
            'store_keeper' => 'Store Keeper',
            'technician' => 'Technician',
            'barmade' => 'Bar Attendant',
            'waiter' => 'Waiter',
            'bartender' => 'Bartender',
            'dj' => 'DJ',
            'bouncer' => 'Bouncer',
        ];

        $permissions = Permission::where('is_active', true)->orderBy('module')->orderBy('label')->get()->groupBy('module');
        $roleDefaults = \App\Models\RoleDefaultPermission::all()->groupBy('role');

        return view('superadmin.permissions.roles', compact('roles', 'permissions', 'roleDefaults'));
    }

    public function updateRolesMatrix(Request $request)
    {
        $validated = $request->validate([
            'matrix' => ['nullable', 'array'],
        ]);

        $matrix = $validated['matrix'] ?? [];

        \App\Models\RoleDefaultPermission::truncate();

        foreach ($matrix as $role => $permIds) {
            if (is_array($permIds)) {
                foreach ($permIds as $permId) {
                    \App\Models\RoleDefaultPermission::create([
                        'role' => $role,
                        'permission_id' => $permId,
                    ]);
                }
            }
        }

        return redirect()->back()->with('success', 'Role default permissions updated successfully.');
    }

    private function getModulesAndModels()
    {
        $existingModules = Permission::distinct()
            ->whereNotNull('module')
            ->where('module', '!=', '')
            ->pluck('module')
            ->toArray();
        
        $modelFiles = scandir(app_path('Models'));
        $models = array_map(function($file) {
            return str_replace('.php', '', $file);
        }, array_filter($modelFiles, function($file) {
            return str_ends_with($file, '.php');
        }));

        $suggestions = array_unique(array_merge($existingModules, $models));
        sort($suggestions);
        
        return $suggestions;
    }
}
