<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Builder;

class ProductDescription extends Model
{
    use HasFactory;

    protected $touches = ['product'];

    protected $fillable = [
        'product_id',
        'branch_id',
        'business_id',
        'title',
        'short_description',
        'full_description',
        'specifications',
        'tags',
        'seo_keywords',
        'is_active',
        'is_online_visible',
        'created_by',
        'images',
    ];

    protected $casts = [
        'specifications' => 'json',
        'tags' => 'json',
        'is_active' => 'boolean',
        'is_online_visible' => 'boolean',
        'images' => 'array',
    ];

    /**
     * Relationships
     */

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scopes
     */

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeOnline(Builder $query): Builder
    {
        return $query->where('is_online_visible', true);
    }

    public function scopeForBranch(Builder $query, $branchId): Builder
    {
        return $query->where(function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)
                ->orWhereNull('branch_id');
        });
    }
}
