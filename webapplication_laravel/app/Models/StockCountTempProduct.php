<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class StockCountTempProduct extends Model
{
    protected $fillable = ['uuid', 'project_id', 'stockflow_product_id', 'name', 'normalized_name', 'barcode', 'sku', 'brand', 'category', 'unit', 'image_path', 'purchase_price', 'selling_price', 'status', 'created_by', 'matched_by', 'matched_at', 'reviewed_by', 'reviewed_at', 'submission_hash'];

    protected $hidden = ['submission_hash'];

    protected $casts = ['purchase_price' => 'decimal:2', 'selling_price' => 'decimal:2', 'matched_at' => 'datetime', 'reviewed_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (self $product) {
            $product->uuid ??= (string) Str::uuid();
            $product->normalized_name = self::normalizeName($product->name);
        });
        static::updating(fn (self $product) => $product->normalized_name = self::normalizeName($product->name));
    }

    public static function normalizeName(string $name): string
    {
        return mb_strtolower(preg_replace('/\s+/u', ' ', trim($name)));
    }

    public function project(): BelongsTo
    {
        return $this->belongsTo(StockCountProject::class, 'project_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function officialProduct(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'stockflow_product_id');
    }

    public function events(): HasMany
    {
        return $this->hasMany(StockCountProductEvent::class, 'temp_product_id');
    }

    public function scopeForProject(Builder $query, int $projectId): Builder
    {
        return $query->where('project_id', $projectId);
    }

    public function scopeWithStatus(Builder $query, string $status): Builder
    {
        return $query->where('status', $status);
    }
}
