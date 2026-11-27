<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

class Service extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected $casts = [
        'price' => 'decimal:2',
        'cost' => 'decimal:2',
        'is_online_visible' => 'boolean',
        'status' => 'boolean',
    ];

    protected static bool $columnsVerified = false;

    public static function ensureCostColumns(): void
    {
        if (static::$columnsVerified) {
            return;
        }
        static::$columnsVerified = true;

        try {
            if (Schema::hasTable('services') && !Schema::hasColumn('services', 'price')) {
                Schema::table('services', function (Blueprint $table) {
                    $table->decimal('price', 15, 2)->default(0)->after('slug');
                });
                DB::table('services')->update(['price' => DB::raw('COALESCE(cost, 0)')]);
            }

            if (Schema::hasTable('service_requests')) {
                if (!Schema::hasColumn('service_requests', 'service_price') || !Schema::hasColumn('service_requests', 'labour_cost')) {
                    Schema::table('service_requests', function (Blueprint $table) {
                        if (!Schema::hasColumn('service_requests', 'service_price')) {
                            $table->decimal('service_price', 15, 2)->nullable()->after('complexity_multiplier');
                        }
                        if (!Schema::hasColumn('service_requests', 'labour_cost')) {
                            $table->decimal('labour_cost', 15, 2)->nullable()->after('service_price');
                        }
                    });
                }
            }
        } catch (\Throwable $e) {
            // Ignore if schema check fails
        }
    }

    protected function price(): Attribute
    {
        return Attribute::make(
            get: function ($value, $attributes) {
                if (isset($attributes['price']) && (float) $attributes['price'] > 0) {
                    return (float) $attributes['price'];
                }
                return isset($attributes['cost']) ? (float) $attributes['cost'] : 0.0;
            },
            set: fn ($value) => [
                'price' => $value,
            ],
        );
    }

    protected function readableDuration(): Attribute
    {
        return Attribute::get(function () {
            if (!$this->duration) {
                return '0m';
            }

            $hours = floor($this->duration / 60);
            $minutes = $this->duration % 60;

            if ($hours < 1) {
                return "{$minutes}m";
            }

            return $minutes > 0 ? "{$hours}h {$minutes}m" : "{$hours}h";
        });
    }

    public function business()
    {
        return $this->belongsTo(Business::class);
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function category()
    {
        return $this->belongsTo(ServiceCategory::class, 'service_category_id');
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by');
    }

    public function images()
    {
        return $this->hasMany(ServiceImage::class);
    }
}