<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AccountingFiscalYear extends Model
{
    protected $guarded = ['id', 'business_id', 'status', 'closed_at', 'closed_by', 'created_by'];

    protected $casts = ['starts_on' => 'date', 'ends_on' => 'date', 'closed_at' => 'datetime'];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function periods(): HasMany
    {
        return $this->hasMany(AccountingPeriod::class, 'fiscal_year_id')->orderBy('period_number');
    }

    public function events(): HasMany
    {
        return $this->hasMany(AccountingCalendarEvent::class, 'fiscal_year_id')->orderByDesc('id');
    }
}
