<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BgRemovalPayment extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'user_id',
        'plan_id',
        'subscription_id',
        'duration_months',
        'amount_tzs',
        'reference',
        'payment_channel',
        'payer_phone',
        'receipt_path',
        'status',
        'reviewed_by',
        'reviewed_at',
        'admin_notes',
    ];

    protected $casts = [
        'duration_months' => 'integer',
        'amount_tzs' => 'decimal:2',
        'reviewed_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(BgRemovalPlan::class, 'plan_id');
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(BgRemovalSubscription::class, 'subscription_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

