<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BgRemovalJob extends Model
{
    use HasFactory;

    protected $fillable = [
        'uuid',
        'business_id',
        'user_id',
        'subscription_id',
        'original_filename',
        'original_path',
        'transparent_png_path',
        'white_bg_path',
        'status',
        'quota_state',
        'file_size_bytes',
        'width',
        'height',
        'processing_time_ms',
        'error_message',
        'expires_at',
    ];

    protected $casts = [
        'file_size_bytes' => 'integer',
        'width' => 'integer',
        'height' => 'integer',
        'processing_time_ms' => 'integer',
        'expires_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function subscription(): BelongsTo
    {
        return $this->belongsTo(BgRemovalSubscription::class, 'subscription_id');
    }

    public function usageLogs(): HasMany
    {
        return $this->hasMany(BgRemovalUsageLog::class, 'job_id');
    }

    public function filesHaveExpired(): bool
    {
        return $this->status === 'expired'
            || ($this->expires_at !== null && $this->expires_at->isPast());
    }

    public function linkedProductMeta(): ?array
    {
        $metaPath = 'bg-remover/jobs/' . $this->business_id . '/' . $this->uuid . '/linked_product.json';
        if (!\Illuminate\Support\Facades\Storage::disk('local')->exists($metaPath)) {
            return null;
        }
        $decoded = json_decode(\Illuminate\Support\Facades\Storage::disk('local')->get($metaPath), true);
        return is_array($decoded) ? $decoded : null;
    }
}

