<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BatchStockAdjustment extends Model
{
    // Stable labels are stored with the existing reason so movement notes and PDFs retain the cause.
    public const REASON_TYPES = [
        'lost' => 'Lost',
        'damaged' => 'Damaged',
        'theft' => 'Theft',
        'count_correction' => 'Stock count correction',
        'other' => 'Other',
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'old_quantity' => 'decimal:3',
        'new_quantity' => 'decimal:3',
        'unit_cost' => 'decimal:6',
    ];

    public function getReasonTypeAttribute(): ?string
    {
        foreach (self::REASON_TYPES as $type => $label) {
            if (str_starts_with($this->reason, '['.$label.'] ')) {
                return $type;
            }
        }
        return null;
    }

    public function getReasonDetailsAttribute(): string
    {
        $type = $this->reason_type;
        return $type ? substr($this->reason, strlen('['.self::REASON_TYPES[$type].'] ')) : $this->reason;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
