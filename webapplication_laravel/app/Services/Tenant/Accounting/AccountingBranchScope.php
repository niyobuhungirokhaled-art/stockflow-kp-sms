<?php

namespace App\Services\Tenant\Accounting;

use App\Models\Branch;
use App\Models\User;

class AccountingBranchScope
{
    /** Company scope is owner-only; a role never grants access to other branches. */
    public function authorize(User $actor, ?int $branchId): void
    {
        if ($branchId === null) {
            abort_unless($actor->isBusinessOwner(), 403);
            return;
        }
        abort_unless(Branch::withoutGlobalScope('manager_branches')->where('business_id', $actor->business_id)
            ->whereKey($branchId)->exists(), 403);
        abort_unless($actor->isBusinessOwner() || in_array($branchId, $actor->assignedBranchIds(), true), 403);
    }
}
