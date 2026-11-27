<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BgRemovalPlan extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'slug',
        'description',
        'price_tzs',
        'image_limit',
        'duration_days',
        'is_active',
        'sort_order',
    ];

    protected $casts = [
        'price_tzs' => 'decimal:2',
        'image_limit' => 'integer',
        'duration_days' => 'integer',
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function subscriptions(): HasMany
    {
        return $this->hasMany(BgRemovalSubscription::class, 'plan_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(BgRemovalPayment::class, 'plan_id');
    }
}

