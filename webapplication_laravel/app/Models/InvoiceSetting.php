<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InvoiceSetting extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'digital_signature',
        'stamp',
        'invoice_prefix',
        'invoice_terms',
        'show_signature',
        'show_stamp',
        'invoice_layout',
        'invoice_color',
    ];

    protected $casts = [
        'show_signature' => 'boolean',
        'show_stamp' => 'boolean',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }
}

