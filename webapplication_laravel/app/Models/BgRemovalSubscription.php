<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BgRemovalSubscription extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'plan_id',
        'last_payment_id',
        'status',
        'starts_at',
        'ends_at',
        'image_limit',
        'images_reserved',
        'images_used',
        'auto_renew',
    ];

    protected $casts = [
        'starts_at' => 'datetime',
        'ends_at' => 'datetime',
        'image_limit' => 'integer',
        'images_reserved' => 'integer',
        'images_used' => 'integer',
        'auto_renew' => 'boolean',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(BgRemovalPlan::class, 'plan_id');
    }

    public function lastPayment(): BelongsTo
    {
        return $this->belongsTo(BgRemovalPayment::class, 'last_payment_id');
    }

    public function jobs(): HasMany
    {
        return $this->hasMany(BgRemovalJob::class, 'subscription_id');
    }

    public function usageLogs(): HasMany
    {
        return $this->hasMany(BgRemovalUsageLog::class, 'subscription_id');
    }

    public function isActive(): bool
    {
        return $this->status === 'active'
            && $this->ends_at !== null
            && $this->ends_at->isFuture();
    }

    public function isExpired(): bool
    {
        return $this->status === 'expired'
            || ($this->ends_at !== null && $this->ends_at->isPast());
    }

    public function remainingImages(): int
    {
        return max(0, (int) $this->image_limit - ((int) $this->images_used + (int) $this->images_reserved));
    }

    public function daysRemaining(): int
    {
        if (!$this->isActive() || !$this->ends_at) {
            return 0;
        }

        return max(0, (int) now()->startOfDay()->diffInDays($this->ends_at->copy()->startOfDay(), false));
    }

    public function usagePercentage(): int
    {
        if ($this->image_limit <= 0) {
            return 100;
        }

        $consumedOrReserved = (int) $this->images_used + (int) $this->images_reserved;
        return min(100, (int) round(($consumedOrReserved / $this->image_limit) * 100));
    }
}

