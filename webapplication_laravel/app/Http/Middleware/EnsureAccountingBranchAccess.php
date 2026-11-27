<?php

namespace App\Http\Middleware;

use App\Models\AccountingJournalEntry;
use App\Models\AccountingLoan;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\Purchase;
use App\Models\User;
use Closure;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class EnsureAccountingBranchAccess
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        abort_unless($user, 403);
        if ($user->isBusinessOwner()) {
            return $next($request);
        }

        $branches = Branch::withoutGlobalScope('manager_branches')
            ->where('business_id', $user->business_id)
            ->whereIn('id', $user->assignedBranchIds())->get();
        $ids = $branches->modelKeys();
        abort_if(empty($ids), 403, 'No branch has been assigned to your account.');

        $requested = $request->input('branch_id');
        if ($requested !== null && $requested !== '') {
            abort_unless(is_scalar($requested) && ctype_digit((string) $requested)
                && in_array((int) $requested, $ids, true), 403, 'You cannot access this branch.');
        }
        abort_if($request->input('scope') === 'company', 403);

        $recordBranch = null;
        $route = $request->route();
        foreach (($route ? $route->parameters() : []) as $record) {
            if (! $record instanceof Model || $record instanceof User) {
                continue;
            }
            if ($record->getAttribute('business_id') !== null) {
                abort_unless((int) $record->business_id === (int) $user->business_id, 404);
            }
            $branch = $record->getAttribute('branch_id');
            if ($record instanceof AccountingJournalEntry || $record instanceof AccountingLoan
                || $record instanceof Purchase || $record instanceof Payment) {
                // Company/unallocated transactions are private to the business owner.
                abort_unless($branch && in_array((int) $branch, $ids, true), 403);
            } elseif ($branch) {
                abort_unless(in_array((int) $branch, $ids, true), 403);
            }
            if ($branch) {
                $recordBranch = (int) $branch;
            }
        }

        $selected = (int) ($requested ?: $recordBranch ?: $request->session()->get('branch_id'));
        if (! in_array($selected, $ids, true)) {
            $selected = $ids[0];
        }
        $request->attributes->set('manager_branch_context', [
            'user_id' => $user->id, 'business_id' => $user->business_id,
            'branch_id' => $selected, 'assigned_ids' => $ids,
        ]);
        if ($requested !== null && $requested !== '') {
            $request->merge(['branch_id' => $selected]);
        } elseif ($recordBranch !== null) {
            $request->merge(['branch_id' => $recordBranch]);
        }
        $user->business?->unsetRelation('branches');
        $request->session()->put(['branch_id' => $selected, 'branch_name' => $branches->find($selected)->name]);

        return $next($request);
    }
}
