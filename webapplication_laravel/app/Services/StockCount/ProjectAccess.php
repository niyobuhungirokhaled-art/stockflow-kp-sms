<?php

namespace App\Services\StockCount;

use App\Models\Branch;
use App\Models\Product;
use App\Models\StockCountProject;
use App\Models\StockCountProjectMember;
use App\Models\StockCountTeamMember;
use App\Models\User;

class ProjectAccess
{
    public function team(User $user): StockCountTeamMember
    {
        abort_unless($user->isActive(), 403, 'Inactive account.');

        return $user->stockCountTeamMember()->where('status', 'active')->first()
            ?? abort(403, 'Active counting team membership required.');
    }

    public function authorize(User $user, StockCountProject $project, bool $write = false): StockCountProjectMember
    {
        $team = $this->team($user);
        // Never infer tenant authority from users.business_id or the mobile payload.
        abort_unless(Branch::withoutGlobalScopes()->whereKey($project->branch_id)->where('business_id', $project->business_id)->exists(), 404);
        $member = $project->members()->where('team_member_id', $team->id)->first() ?? abort(403, 'Project assignment required.');
        if ($write) {
            abort_unless($project->status === 'active', 409, 'Project is not active.');
        }

        return $member;
    }

    public function supervisor(User $user, StockCountProject $project, bool $write = false): void
    {
        $member = $this->authorize($user, $project, $write);
        abort_unless($member->role === 'supervisor' && in_array($this->team($user)->role, ['admin', 'supervisor'], true), 403, 'Project supervisor required.');
    }

    public function official(StockCountProject $project, int $id): Product
    {
        return Product::where('business_id', $project->business_id)->where(function ($q) use ($project) {
            $q->whereNull('branch_id')->orWhere('branch_id', $project->branch_id);
        })->whereKey($id)->firstOrFail();
    }
}
