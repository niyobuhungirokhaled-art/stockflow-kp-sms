<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class InventoryLocation extends Model
{
    use HasFactory, SoftDeletes;

    protected $table = 'inventory_locations';

    /*
    |--------------------------------------------------------------------------
    | Location Type Constants
    |--------------------------------------------------------------------------
    */
    public const TYPE_MAIN_STORE = 'main_store';
    public const TYPE_KITCHEN = 'kitchen';
    public const TYPE_COLD_ROOM = 'cold_room';
    public const TYPE_DRY_STORE = 'dry_store';
    public const TYPE_RESTAURANT_KITCHEN = 'restaurant_kitchen';
    public const TYPE_BANQUET_KITCHEN = 'banquet_kitchen';
    public const TYPE_BAR_STORE = 'bar_store';
    public const TYPE_OTHER = 'other';

    protected $fillable = [
        'business_id',
        'branch_id',
        'code',
        'name',
        'location_type',
        'description',
        'is_default',
        'is_active',
        'sort_order',
        'created_by',
        'updated_by',
    ];

    protected $casts = [
        'is_default' => 'boolean',
        'is_active'  => 'boolean',
        'sort_order' => 'integer',
    ];

    /*
    |--------------------------------------------------------------------------
    | Relationships
    |--------------------------------------------------------------------------
    */
    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function stocks(): HasMany
    {
        return $this->hasMany(ProductStock::class, 'inventory_location_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }

    public function batches(): HasMany
    {
        return $this->hasMany(InventoryStockBatch::class, 'inventory_location_id');
    }

    public function inventoryBatches(): HasMany
    {
        return $this->hasMany(InventoryStockBatch::class, 'inventory_location_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Scopes
    |--------------------------------------------------------------------------
    */
    public function scopeForBusiness(Builder $query, int $businessId): Builder
    {
        return $query->where('business_id', $businessId);
    }

    public function scopeForBranch(Builder $query, ?int $branchId): Builder
    {
        if (!$branchId) {
            return $query;
        }
        return $query->where('branch_id', $branchId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeDefault(Builder $query): Builder
    {
        return $query->where('is_default', true);
    }

    public function scopeKitchens(Builder $query): Builder
    {
        return $query->whereIn('location_type', [
            self::TYPE_KITCHEN,
            self::TYPE_RESTAURANT_KITCHEN,
            self::TYPE_BANQUET_KITCHEN,
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | Helpers
    |--------------------------------------------------------------------------
    */
    public function isKitchen(): bool
    {
        return in_array($this->location_type, [
            self::TYPE_KITCHEN,
            self::TYPE_RESTAURANT_KITCHEN,
            self::TYPE_BANQUET_KITCHEN,
        ], true);
    }
}
