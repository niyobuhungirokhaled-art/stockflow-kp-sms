<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerVisit extends Model
{
    use HasFactory;

    protected $fillable = [
        'customer_prospect_id',
        'visited_by',
        'visit_date',
        'feedback',
        'feedback_sentiment',
        'interest_level',
        'outcome',
        'next_action',
        'follow_up_date',
        'latitude',
        'longitude',
    ];

    protected $casts = [
        'visit_date' => 'date',
        'follow_up_date' => 'date',
        'latitude' => 'decimal:7',
        'longitude' => 'decimal:7',
    ];

    public function prospect(): BelongsTo
    {
        return $this->belongsTo(CustomerProspect::class, 'customer_prospect_id');
    }

    public function visitor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'visited_by');
    }
}
