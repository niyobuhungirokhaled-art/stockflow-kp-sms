<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class ManagerBranchAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user || !$request->routeIs('tenant.*')) {
            return $next($request);
        }

        if ($user->isBusinessOwner()) {
            $requested = $request->input('branch_id');
            if ($requested !== null && $requested !== '') {
                abort_unless(is_scalar($requested) && ctype_digit((string) $requested)
                    && \App\Models\Branch::where('business_id', $user->business_id)->whereKey($requested)->exists(),
                    403, 'You cannot access this branch.');
            }
            return $next($request);
        }
        if (!$user->isStaff()) {
            return $next($request);
        }

        $ids = $user->assignedBranchIds();
        abort_if(empty($ids), 403, 'No branch has been assigned to your account.');
        $requested = $request->input('branch_id');
        if ($requested !== null && $requested !== '') {
            abort_unless(is_scalar($requested) && ctype_digit((string) $requested)
                && in_array((int) $requested, $ids, true), 403, 'You cannot access this branch.');
        }

        // Reject direct links to records belonging to an unassigned branch.
        $recordBranchId = null;
        foreach ($request->route()->parameters() as $record) {
            if ($record instanceof Model && !($record instanceof \App\Models\User)) {
                $branchId = $record instanceof \App\Models\Branch ? $record->id : $record->getAttribute('branch_id');
                $isOwnLoan = $record instanceof \App\Models\EmployeeLoan
                    && $request->isMethod('GET') && $request->routeIs('tenant.hr.loans.show')
                    && (int) $record->business_id === (int) $user->business_id
                    && (int) $record->user_id === (int) $user->id;
                if ($branchId && ! $isOwnLoan) {
                    abort_unless(in_array((int) $branchId, $ids, true), 403, 'You cannot access this branch.');
                    $recordBranchId = (int) $branchId;
                }
            }
        }

        $selected = (int) ($requested ?: $recordBranchId ?: $request->session()->get('branch_id'));
        if (!in_array($selected, $ids, true)) {
            $selected = $ids[0];
        }
        // The existing Branch scope consumes this context for every staff role.
        $request->attributes->set('manager_branch_context', [
            'user_id' => $user->id, 'business_id' => $user->business_id,
            'branch_id' => $selected, 'assigned_ids' => $ids,
        ]);
        $user->unsetRelation('branch');
        $user->business?->unsetRelation('branches');
        $branch = $this->findBranch($selected);
        $request->session()->put(['branch_id' => $selected, 'branch_name' => $branch->name]);
        if (!$request->routeIs('tenant.staff.*') && !$request->routeIs('tenant.accounting.*')) {
            $request->merge(['branch_id' => $selected]);
        }

        return $next($request);
    }

    protected function findBranch(int $id): \App\Models\Branch
    {
        return \App\Models\Branch::findOrFail($id);
    }
}
