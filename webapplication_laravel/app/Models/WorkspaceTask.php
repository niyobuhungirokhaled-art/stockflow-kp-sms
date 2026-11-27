<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class WorkspaceTask extends Model
{
    use HasFactory;

    public const STATUSES = ['pending', 'in_progress', 'completed', 'cancelled'];
    public const PRIORITIES = ['low', 'medium', 'high', 'urgent'];
    public const VISIBILITIES = ['business', 'branch', 'private'];

    protected $table = 'workspace_tasks';
    protected $fillable = ['business_id', 'branch_id', 'created_by', 'assigned_to', 'title', 'description',
        'priority', 'status', 'visibility', 'start_at', 'due_at', 'completed_at'];
    protected $attributes = ['priority' => 'medium', 'status' => 'pending', 'visibility' => 'business'];
    protected $casts = ['start_at' => 'datetime', 'due_at' => 'datetime', 'completed_at' => 'datetime'];

    public function business(): BelongsTo { return $this->belongsTo(Business::class); }
    public function branch(): BelongsTo { return $this->belongsTo(Branch::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
    public function assignee(): BelongsTo { return $this->belongsTo(User::class, 'assigned_to'); }

    public function scopeForBusiness(Builder $query, int $businessId): Builder { return $query->where('business_id', $businessId); }
    public function scopeForBranch(Builder $query, int $branchId): Builder { return $query->where('branch_id', $branchId); }
    public function scopeForUser(Builder $query, int $userId): Builder
    {
        return $query->where(fn (Builder $q) => $q->where('assigned_to', $userId)->orWhere('created_by', $userId));
    }
    public function scopeVisibleTo(Builder $query, User $user): Builder
    {
        if (! $user->business_id) {
            return $query->whereRaw('1 = 0');
        }

        // Business Owner can see and manage all workspace tasks across their business.
        if ($user->isBusinessOwner()) {
            return $query->forBusiness($user->business_id);
        }

        // Validate primary and managed branch IDs against the same tenant, independent
        // of the current branch switcher and any preloaded User relationships.
        $branches = Branch::withoutGlobalScope('manager_branches')
            ->where('business_id', $user->business_id)
            ->whereIn('id', $user->assignedBranchIds());

        return $query->forBusiness($user->business_id)->where(function (Builder $q) use ($user, $branches) {
            // Business tasks are shared with every Enterprise team member; creators always see tasks they created.
            $q->where('visibility', 'business')
                ->orWhere('created_by', $user->id)
                ->orWhere(fn (Builder $private) => $private->where('visibility', 'private')->forUser($user->id))
                ->orWhere(function (Builder $branch) use ($branches) {
                    $branch->where('visibility', 'branch')->whereIn('branch_id', $branches->select('id'));
                });
        });
    }
    public function scopeActive(Builder $query): Builder { return $query->where('status', '!=', 'completed'); }
    public function scopePending(Builder $query): Builder { return $query->where('status', 'pending'); }
    public function scopeInProgress(Builder $query): Builder { return $query->where('status', 'in_progress'); }
    public function scopeCompleted(Builder $query): Builder { return $query->where('status', 'completed'); }
    public function scopeOverdue(Builder $query): Builder
    {
        return $query->whereNotIn('status', ['completed', 'cancelled'])->whereNotNull('due_at')->where('due_at', '<', now());
    }
    public function scopeDueToday(Builder $query): Builder { return $query->whereDate('due_at', today()); }
    public function isCompleted(): bool { return $this->status === 'completed'; }
    public function isOverdue(): bool
    {
        return ! in_array($this->status, ['completed', 'cancelled'], true) && $this->due_at !== null && $this->due_at->isPast();
    }
    public function markCompleted(): bool
    {
        return $this->update(['status' => 'completed', 'completed_at' => $this->completed_at ?? now()]);
    }
    public function reopen(): bool { return $this->update(['status' => 'pending', 'completed_at' => null]); }
}
