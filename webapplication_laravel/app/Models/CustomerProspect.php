<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CustomerProspect extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_name',
        'shop_name',
        'owner_name',
        'owner_phone',
        'owner_email',
        'owner_role',
        'area_address',
        'business_type',
        'products_services',
        'status',
        'created_by',
        'latitude',
        'longitude',
    ];

    protected $casts = ['latitude' => 'decimal:7', 'longitude' => 'decimal:7'];

    public function visits(): HasMany
    {
        return $this->hasMany(CustomerVisit::class);
    }

    public function latestVisit()
    {
        return $this->hasOne(CustomerVisit::class)->latestOfMany('visit_date');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
