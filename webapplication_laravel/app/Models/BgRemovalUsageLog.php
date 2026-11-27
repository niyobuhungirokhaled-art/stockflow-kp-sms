<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BgRemovalUsageLog extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'subscription_id',
        'job_id',
        'user_id',
        'action',
        'delta',
        'reserved_after',
        'used_after',
        'notes',
    ];

    protected $casts = [
        'delta' => 'integer',
        'reserved_after' => 'integer',
        'used_after' => 'integer',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(BgRemovalSubscription::class, 'subscription_id');
    }

    public function job(): BelongsTo
    {
        return $this->belongsTo(BgRemovalJob::class, 'job_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

