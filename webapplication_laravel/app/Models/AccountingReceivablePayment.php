<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingReceivablePayment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['amount' => 'decimal:2', 'paid_on' => 'date'];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function receivingAccount()
    {
        return $this->belongsTo(AccountingAccount::class, 'receiving_account_id');
    }
}
