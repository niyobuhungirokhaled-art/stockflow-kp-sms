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
            ->with('branch')
            ->latest()
            ->paginate(10);

        return view('tenant.staff.index', compact('staff'));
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
        $permissions = $plan->permissions()->where('is_active', true)->get()->groupBy('module');

        return view('tenant.staff.create', compact('branches', 'permissions'));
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

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'password' => 'required|string|min:8|confirmed',
            'branch_id' => 'required|exists:branches,id',
            'role' => ['required', Rule::in(['manager', 'seller', 'store_keeper', 'accountant'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        $validated['business_id'] = $business->id;
        $validated['password'] = Hash::make($request->password);

        $staff = User::create($validated);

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
        $plan = auth()->user()->business->plan;
        $permissions = $plan->permissions()->where('is_active', true)->get()->groupBy('module');

        return view('tenant.staff.edit', compact('staff', 'branches', 'permissions'));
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

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => ['required', 'email', Rule::unique('users')->ignore($staff->id)],
            'phone' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8|confirmed',
            'branch_id' => 'required|exists:branches,id',
            'role' => ['required', Rule::in(['manager', 'seller', 'store_keeper', 'accountant'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);

        if ($request->filled('password')) {
            $validated['password'] = Hash::make($request->password);
        } else {
            unset($validated['password']);
        }

        $staff->update($validated);

        if ($request->has('permissions')) {
            $staff->permissions()->sync($request->permissions);
        } else {
            $staff->permissions()->detach();
        }

        return redirect()->route('tenant.staff.index')
            ->with('success', __('messages.staff_updated_successfully'));
    }

    public function destroy(User $staff)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_users')) {
            abort(403, 'Unauthorized access.');
        }
        if ($staff->business_id !== $user->business_id) {
            abort(403);
        }

        // Don't allow deleting yourself
        if ($staff->id === auth()->id()) {
            return redirect()->route('tenant.staff.index')
                ->with('error', __('messages.cannot_delete_self'));
        }

        $staff->delete();

        return redirect()->route('tenant.staff.index')
            ->with('success', __('messages.staff_deleted_successfully'));
    }
}
