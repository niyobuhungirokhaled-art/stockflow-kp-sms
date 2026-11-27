<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class SalesLead extends Model
{
    public const STATUSES = ['new', 'contacted', 'quoted', 'negotiating', 'won', 'lost'];
    public const SOURCES = ['walk_in', 'phone', 'whatsapp', 'social_media', 'referral', 'website', 'other'];
    protected $fillable = ['branch_id', 'customer_id', 'assigned_to', 'customer_name', 'phone', 'email', 'source', 'status', 'estimated_value', 'notes'];
    protected $casts = ['estimated_value' => 'decimal:2', 'converted_at' => 'datetime'];
    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        return $q->where('business_id', $user->business_id ?: 0)
            ->when(!$user->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $user->assignedBranchIds()));
    }
    public function branch() { return $this->belongsTo(Branch::class); }
    public function customer() { return $this->belongsTo(Customer::class); }
    public function assignee() { return $this->belongsTo(User::class, 'assigned_to'); }
    public function creator() { return $this->belongsTo(User::class, 'created_by'); }
    public function sale() { return $this->belongsTo(Sale::class); }
    public function items() { return $this->hasMany(SalesLeadItem::class); }
    public function activities() { return $this->hasMany(SalesLeadActivity::class)->latest('id'); }
    public function nextFollowUp() { return $this->hasOne(SalesLeadFollowUp::class)->whereNull('completed_at')->orderBy('scheduled_at'); }
    public function followUps() { return $this->hasMany(SalesLeadFollowUp::class)->orderBy('scheduled_at'); }
}
