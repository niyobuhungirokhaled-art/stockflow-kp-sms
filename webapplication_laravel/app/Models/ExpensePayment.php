<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExpensePayment extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['amount' => 'decimal:2', 'payment_date' => 'date'];

    public function paymentAccount()
    {
        return $this->belongsTo(AccountingAccount::class, 'payment_account_id');
    }
}
