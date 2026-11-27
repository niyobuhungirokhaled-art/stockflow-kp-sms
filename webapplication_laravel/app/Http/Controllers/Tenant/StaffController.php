<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class StaffController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_users')) {
            abort(403, 'Unauthorized access.');
        }
        $businessId = $user->business_id;
        $staff = User::forBusiness($businessId)
            ->staff()
            ->with(['branch', 'managedBranches'])
            ->latest()
            ->paginate(10);
        $salaryAccess = app(\App\Services\Tenant\Hr\EmployeeSalaryAccess::class);
        $canViewEmployeeSalaries = $salaryAccess->canView($user);

        return view('tenant.staff.index', compact('staff', 'canViewEmployeeSalaries'));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_users')) {
            abort(403, 'Unauthorized access.');
        }
        $businessCount = User::forBusiness($user->business_id)->staff()->count();
        $plan = $user->business->plan;

        if (!$plan->canAddStaff($businessCount)) {
            return redirect()->route('tenant.staff.index')
                ->with('error', __('messages.max_staff_reached', ['count' => $plan->max_staff]));
        }

        $branches = Branch::where('business_id', auth()->user()->business_id)->get();
        $permissions = $this->getFilteredPermissions($user);
        $roleDefaults = \App\Models\RoleDefaultPermission::all()->groupBy('role')->map(function ($items) {
            return $items->pluck('permission_id')->toArray();
        });

        $jobTitles = $this->jobTitles($user->business_id);

        return view('tenant.staff.create', compact('branches', 'permissions', 'roleDefaults', 'jobTitles'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_users')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $staffCount = User::forBusiness($business->id)->staff()->count();

        if (!$business->plan->canAddStaff($staffCount)) {
            return redirect()->route('tenant.staff.index')
                ->with('error', __('messages.max_staff_reached', ['count' => $business->plan->max_staff]));
        }

        \App\Support\StaffJobTitle::prepare($request);
        $this->useSelectedStartingBranch($request);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'job_title' => 'nullable|string|max:100',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('business_id', $user->business_id)->whereIn('id', Branch::where('business_id', $user->business_id)->pluck('id')->all())],
            'branch_ids' => 'nullable|array',
            'branch_ids.*' => ['required', 'integer', 'distinct', Rule::exists('branches', 'id')->where('business_id', $user->business_id)->whereIn('id', Branch::where('business_id', $user->business_id)->pluck('id')->all())],
            'role' => ['required', Rule::in(['manager', 'seller', 'store_keeper', 'accountant', 'technician', 'barmade', 'waiter', 'bartender', 'dj', 'bouncer', 'receptionist', 'housekeeper', 'maintenance'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $validated['business_id'] = $business->id;
        $validated['password'] = Hash::make($request->password);

        $branchIds = $validated['branch_ids'] ?? [];
        unset($validated['branch_ids']);
        $staff = \Illuminate\Support\Facades\DB::transaction(function () use ($validated, $branchIds) {
            $staff = User::create($validated);
            $staff->managedBranches()->sync($staff->canAccessMultipleBranches() ? array_unique([...$branchIds, $validated['branch_id']]) : []);
            return $staff;
        });

        if ($request->has('permissions')) {
            $staff->permissions()->sync($request->permissions);
        }

        return redirect()->route('tenant.staff.index')
            ->with('success', __('messages.staff_created_successfully'));
    }

    public function edit(User $staff)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_users')) {
            abort(403, 'Unauthorized access.');
        }
        // Ensure staff belongs to the same business
        if ($staff->business_id !== $user->business_id) {
            abort(403);
        }

        $branches = Branch::where('business_id', auth()->user()->business_id)->get();
        $permissions = $this->getFilteredPermissions($user);
        $roleDefaults = \App\Models\RoleDefaultPermission::all()->groupBy('role')->map(function ($items) {
            return $items->pluck('permission_id')->toArray();
        });

        $jobTitles = $this->jobTitles($user->business_id);
        $salaryAccess = app(\App\Services\Tenant\Hr\EmployeeSalaryAccess::class);
        $salaryService = app(\App\Services\Tenant\Hr\EmployeeSalaryService::class);
        $canViewStaffSalary = $salaryAccess->canView($user)
            && $salaryService->employeesFor($user)->whereKey($staff->id)->exists();
        $canManageStaffSalary = $canViewStaffSalary && $salaryAccess->canManage($user);
        $currentSalary = $canViewStaffSalary ? $staff->currentSalary()->first() : null;

        return view('tenant.staff.edit', compact(
            'staff', 'branches', 'permissions', 'roleDefaults', 'jobTitles',
            'canViewStaffSalary', 'canManageStaffSalary', 'currentSalary'
        ));
    }

    private function jobTitles(int $businessId)
    {
        return User::forBusiness($businessId)->whereNotNull('job_title')
            ->where('role', 'manager')->distinct()->orderBy('job_title')->pluck('job_title');
    }

    private function useSelectedStartingBranch(Request $request): void
    {
        $branches = $request->input('branch_ids');
        if (in_array($request->input('role'), ['manager', 'accountant'], true) && !$request->filled('branch_id') && is_array($branches)) {
            $first = reset($branches);
            if (is_int($first) || is_string($first)) {
                $request->merge(['branch_id' => $first]);
            }
        }
    }

    private function getFilteredPermissions($user)
    {
        $business = $user->business;
        if (!$business || !$business->plan) {
            return collect([]);
        }

        app(\App\Services\Tenant\Hr\PayrollAccess::class)->ensurePermissionsExist();
        app(\App\Services\Tenant\Hr\EmployeeLoanAccess::class)->ensurePermissionsExist();

        $plan = $business->plan;
        $isHotel = $business->isHotel();

        $hasAllReports = $plan->hasPermission('view_reports');
        $query = \App\Models\Permission::query()->where('is_active', true)
            ->where(function ($query) use ($plan, $hasAllReports) {
                $query->whereHas('plans', fn ($plans) => $plans->where('plans.id', $plan->id));
                if ($hasAllReports) {
                    // A plan offering all reports also permits assigning individual reports.
                    $query->orWhere('module', 'Reports');
                }
            });

        if (!app(\App\Services\Tenant\Hr\EmployeeLoanAccess::class)->availableTo($user)) {
            $query->whereNotIn('name', array_keys(\App\Services\Tenant\Hr\EmployeeLoanAccess::PERMISSIONS));
        }

        if ($isHotel) {
            // For Hotel businesses, include all Hotel sub-modules plus standard modules
            $query->where(function($q) {
                $q->where('module', 'like', 'Hotel%')
                  ->orWhereIn('module', ['Dashboard', 'Reports', 'Settings', 'Users', 'Branches', 'Sales', 'Products', 'Inventory', 'Finance', 'CRM', 'Purchases', 'Orders', 'Services', 'Stock Transfer', 'HR', 'Accounting']);
            });
        } else {
            // Hide Hotel modules for non-hotel businesses
            $query->where('module', 'not like', 'Hotel%');
        }

        return $query->get()->groupBy(fn ($permission) => array_key_exists(
            $permission->name, \App\Services\Tenant\Hr\EmployeeLoanAccess::PERMISSIONS
        ) ? __('hr.employee_loans') : $permission->module);
    }

    public function update(Request $request, User $staff)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_users')) {
            abort(403, 'Unauthorized access.');
        }
        if ($staff->business_id !== $user->business_id) {
            abort(403);
        }

        \App\Support\StaffJobTitle::prepare($request);
        $this->useSelectedStartingBranch($request);
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'job_title' => 'nullable|string|max:100',
            'email' => ['required', 'email', Rule::unique('users')->ignore($staff->id)],
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8|confirmed',
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('business_id', $user->business_id)->whereIn('id', Branch::where('business_id', $user->business_id)->pluck('id')->all())],
            'branch_ids' => 'nullable|array',
            'branch_ids.*' => ['required', 'integer', 'distinct', Rule::exists('branches', 'id')->where('business_id', $user->business_id)->whereIn('id', Branch::where('business_id', $user->business_id)->pluck('id')->all())],
            'role' => ['required', Rule::in(['manager', 'seller', 'store_keeper', 'accountant', 'technician', 'barmade', 'waiter', 'bartender', 'dj', 'bouncer', 'receptionist', 'housekeeper', 'maintenance'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($request->password);
        } else {
            unset($validated['password']);
        }

        $branchIds = $validated['branch_ids'] ?? [];
        unset($validated['branch_ids']);
        \Illuminate\Support\Facades\DB::transaction(function () use ($staff, $validated, $branchIds) {
            $staff->update($validated);
            $staff->managedBranches()->sync($staff->canAccessMultipleBranches() ? array_unique([...$branchIds, $validated['branch_id']]) : []);
        });

        if ($request->has('permissions')) {
            $staff->permissions()->sync($request->permissions);
        } else {
            $staff->permissions()->detach();
        }

        return redirect()->route('tenant.staff.index')
            ->with('success', __('messages.staff_updated_successfully'));
    }

    public function destroy(Request $request, User $staff)
    {
        $user = auth()->user();
        $redirectRoute = $request->input('return_to') === 'hr_users'
            ? 'tenant.hr.users.index'
            : 'tenant.staff.index';
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_users')) {
            abort(403, 'Unauthorized access.');
        }
        if ($staff->business_id !== $user->business_id) {
            abort(403);
        }

        // Don't allow deleting yourself
        if ($staff->id === auth()->id()) {
            return redirect()->route($redirectRoute)
                ->with('error', __('messages.cannot_delete_self'));
        }

        if ($staff->salaries()->exists()) {
            return redirect()->route($redirectRoute)
                ->with('error', __('hr.staff_has_salary_history'));
        }

        $staff->delete();

        return redirect()->route($redirectRoute)
            ->with('success', __('messages.staff_deleted_successfully'));
    }
}
