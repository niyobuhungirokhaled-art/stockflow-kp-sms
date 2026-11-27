<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StockCountProject extends Model
{
    protected $fillable = ['name', 'business_id', 'branch_id', 'status', 'created_by'];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function members(): HasMany
    {
        return $this->hasMany(StockCountProjectMember::class, 'project_id');
    }

    public function tempProducts(): HasMany
    {
        return $this->hasMany(StockCountTempProduct::class, 'project_id');
    }

    public function entries(): HasMany
    {
        return $this->hasMany(StockCountEntry::class, 'project_id');
    }

    public function zones(): HasMany
    {
        return $this->hasMany(StockCountZone::class, 'project_id');
    }
}
