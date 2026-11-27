<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BranchController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_branches')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $branches = $user->business->branches;

        $limitExceeded = $business->branchLimitExceeded();
        $excessCount = $business->excessBranchesCount();

        return view('tenant.branches.index', compact('branches', 'limitExceeded', 'excessCount'));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_branches')) {
            abort(403, 'Unauthorized access.');
        }
        return view('tenant.branches.create');
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_branches')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $plan = $business->plan;

        // Enforce Plan Limits
        // Enforce Plan Limits
        if ($plan && !$plan->canAddBranch($business->branches()->where('status', 'active')->count())) {
            return redirect()
                ->route('tenant.branches.index')
                ->with('error', "Your current plan allows only {$plan->max_dukas} active branches. Please upgrade your plan or inactivate existing branches to add more.");
        }

        $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'email'     => ['nullable', 'email', 'max:255'],
            'address'   => ['nullable', 'string'],
            'latitude'  => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'is_main'   => ['nullable', 'boolean'],
        ]);

        $hasBranches = $business->branches()->exists();

        $branch = Branch::create([
            'business_id' => $business->id,
            'name'        => $request->name,
            'code'        => $this->generateUniqueBranchCode($business->id),
            'phone'       => $request->phone,
            'email'       => $request->email,
            'address'     => $request->address,
            'latitude'    => $request->latitude,
            'longitude'   => $request->longitude,
            'is_main'     => !$hasBranches ? true : ($request->is_main ?? false),
            'status'      => 'active',
        ]);

        // Ensure only one main branch exists if this one is set as main
        if ($branch->is_main) {
            $business->branches()->where('id', '!=', $branch->id)->update(['is_main' => false]);

            // Link user to this branch if they don't have one
            if (!auth()->user()->branch_id) {
                auth()->user()->update(['branch_id' => $branch->id]);
            }
        }

        return redirect()
            ->route('tenant.branches.index')
            ->with('success', 'Branch created successfully!');
    }

    public function edit(Branch $branch)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_branches')) {
            abort(403, 'Unauthorized access.');
        }
        // Ensure user belongs to the same business
        if ($branch->business_id !== $user->business_id) {
            abort(403);
        }

        return view('tenant.branches.edit', compact('branch'));
    }

    public function update(Request $request, Branch $branch)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_branches')) {
            abort(403, 'Unauthorized access.');
        }
        if ($branch->business_id !== $user->business_id) {
            abort(403);
        }

        $request->validate([
            'name'      => ['required', 'string', 'max:255'],
            'phone'     => ['nullable', 'string', 'max:20'],
            'email'     => ['nullable', 'email', 'max:255'],
            'address'   => ['nullable', 'string'],
            'latitude'  => ['nullable', 'numeric'],
            'longitude' => ['nullable', 'numeric'],
            'is_main'   => ['nullable', 'boolean'],
            'status'    => ['required', 'in:active,inactive'],
        ]);

        $branch->update([
            'name'      => $request->name,
            'phone'     => $request->phone,
            'email'     => $request->email,
            'address'   => $request->address,
            'latitude'  => $request->latitude,
            'longitude' => $request->longitude,
            'is_main'   => $request->is_main ?? $branch->is_main,
            'status'    => $request->status,
        ]);

        // Ensure only one main branch exists if this one is set as main
        if ($branch->is_main) {
            $branch->business->branches()->where('id', '!=', $branch->id)->update(['is_main' => false]);
        }

        return redirect()
            ->route('tenant.branches.index')
            ->with('success', 'Branch updated successfully!');
    }

    public function destroy(Branch $branch)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_branches')) {
            abort(403, 'Unauthorized access.');
        }
        if ($branch->business_id !== $user->business_id) {
            abort(403);
        }

        if ($branch->is_main) {
            return back()->with('error', 'Cannot delete the main branch. Please designate another branch as main first.');
        }

        $branch->delete();

        return redirect()
            ->route('tenant.branches.index')
            ->with('success', 'Branch deleted successfully!');
    }

    private function generateUniqueBranchCode($businessId): string
    {
        do {
            $code = strtoupper('BR-' . Str::random(6));
        } while (Branch::where('business_id', $businessId)->where('code', $code)->exists());

        return $code;
    }
}
