<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class LaundryService extends Model
{
    use HasFactory, SoftDeletes;

    /*
    |--------------------------------------------------------------------------
    | Status
    |--------------------------------------------------------------------------
    */

    public const STATUS_ACTIVE = 'active';
    public const STATUS_INACTIVE = 'inactive';

    /*
    |--------------------------------------------------------------------------
    | Service Types
    |--------------------------------------------------------------------------
    */

    public const TYPE_WASH = 'wash';
    public const TYPE_WASH_IRON = 'wash_iron';
    public const TYPE_IRON_ONLY = 'iron_only';
    public const TYPE_DRY_CLEAN = 'dry_clean';

    protected $fillable = [
        'business_id',
        'branch_id',

        'code',
        'name',
        'service_type',
        'description',

        'price',
        'express_price',
        'turnaround_minutes',

        'status',
        'sort_order',

        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'price' => 'decimal:2',
        'express_price' => 'decimal:2',
        'turnaround_minutes' => 'integer',
        'sort_order' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function items()
    {
        return $this->hasMany(
            LaundryOrderItem::class,
            'laundry_service_id'
        );
    }

    public function creator()
    {
        return $this->belongsTo(
            User::class,
            'created_by'
        );
    }

    public function updater()
    {
        return $this->belongsTo(
            User::class,
            'updated_by'
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */

    public function scopeActive($query)
    {
        return $query->where(
            'status',
            self::STATUS_ACTIVE
        );
    }

    public function scopeForBusiness($query, int $businessId)
    {
        return $query->where(
            'business_id',
            $businessId
        );
    }

    public function scopeForBranch($query, ?int $branchId)
    {
        return $query->when(
            $branchId,
            function ($query) use ($branchId) {
                $query->where(function ($q) use ($branchId) {
                    $q->whereNull('branch_id')
                        ->orWhere('branch_id', $branchId);
                });
            }
        );
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function hasExpressPrice(): bool
    {
        return $this->express_price !== null;
    }
}
