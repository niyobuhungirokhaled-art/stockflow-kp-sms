<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingLoanAllocation extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];

    public function payment()
    {
        return $this->belongsTo(AccountingLoanPayment::class, 'payment_id');
    }
}
