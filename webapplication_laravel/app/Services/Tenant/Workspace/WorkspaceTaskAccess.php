<?php

namespace App\Services\Tenant\Workspace;

use App\Models\User;
use App\Models\WorkspaceTask;

class WorkspaceTaskAccess
{
    public function availableTo(?User $user): bool
    {
        $subscription = $user?->business?->activeSubscription;

        return $user?->business_id && ! in_array($user->role, ['super_admin', 'customer'], true)
            && $subscription && ! $subscription->isExpired()
            && strcasecmp(trim((string) $subscription->plan?->name), 'Enterprise') === 0;
    }
    public function canManage(User $user, WorkspaceTask $task): bool
    {
        return $this->availableTo($user) && (int) $user->business_id === (int) $task->business_id
            && ($user->isBusinessOwner() || (int) $task->created_by === (int) $user->id)
            && WorkspaceTask::visibleTo($user)->whereKey($task->id)->exists();
    }
    public function canUpdateStatus(User $user, WorkspaceTask $task): bool
    {
        return $this->canManage($user, $task) || ($this->availableTo($user)
            && (int) $user->business_id === (int) $task->business_id && (int) $task->assigned_to === (int) $user->id
            && WorkspaceTask::visibleTo($user)->whereKey($task->id)->exists());
    }
}
