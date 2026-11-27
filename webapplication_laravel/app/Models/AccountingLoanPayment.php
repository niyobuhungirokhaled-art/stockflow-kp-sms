<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingLoanPayment extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['paid_on' => 'date'];

    public function paymentAccount()
    {
        return $this->belongsTo(AccountingAccount::class, 'payment_account_id');
    }

    public function journalEntry()
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'journal_entry_id');
    }
}
