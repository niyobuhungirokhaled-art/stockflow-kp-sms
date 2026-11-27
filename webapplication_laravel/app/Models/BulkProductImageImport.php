<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

class BulkProductImageImport extends Model
{
    protected $guarded = [];
    protected $casts = ['overwrite' => 'boolean'];

    // Web requests can change app.timezone for the business; workers use server defaults.
    // Store and interpret this shared deadline in UTC in both processes.
    public function getExpiresAtAttribute($value): Carbon
    {
        return Carbon::parse($value, 'UTC');
    }

    public function setExpiresAtAttribute($value): void
    {
        $this->attributes['expires_at'] = Carbon::parse($value, 'UTC')->utc()->format('Y-m-d H:i:s');
    }

    public function previewHasExpired(): bool
    {
        return $this->expires_at->lessThanOrEqualTo(now('UTC'));
    }

    public function items()
    {
        return $this->hasMany(BulkProductImageImportItem::class, 'import_id');
    }
}
