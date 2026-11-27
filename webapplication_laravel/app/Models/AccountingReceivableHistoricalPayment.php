<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingReceivableHistoricalPayment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'paid_on' => 'date'];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
