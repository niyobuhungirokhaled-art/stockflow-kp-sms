<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Subscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'plan_id',
        'start_date',
        'end_date',
        'trial_ends_at',
        'status',
    ];

    protected $casts = [
        'start_date' => 'date',
        'end_date' => 'date',
        'trial_ends_at' => 'date',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isTrial(): bool
    {
        return $this->status === 'trial';
    }

    public function daysRemaining(): int
    {
        if ($this->status === 'trial' && $this->trial_ends_at) {
            $end = Carbon::parse($this->trial_ends_at)->startOfDay();

            return max(0, now()->startOfDay()->diffInDays($end, false));
        }

        if ($this->status === 'active' && $this->end_date) {
            $end = Carbon::parse($this->end_date)->startOfDay();

            return max(0, now()->startOfDay()->diffInDays($end, false));
        }

        return 0;
    }

    public function isExpired(): bool
    {
        if (in_array($this->status, ['expired', 'cancelled'])) {
            return true;
        }

        if ($this->status === 'trial') {
            if (!$this->trial_ends_at) {
                return true;
            }

            return now()->startOfDay()->gt(
                Carbon::parse($this->trial_ends_at)->startOfDay()
            );
        }

        if ($this->status === 'active') {
            if (!$this->end_date) {
                return false;
            }

            return now()->startOfDay()->gt(
                Carbon::parse($this->end_date)->startOfDay()
            );
        }

        return true;
    }
}
