<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingLoan extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['starts_on' => 'date', 'matures_on' => 'date', 'first_due_on' => 'date', 'principal' => 'decimal:2', 'fixed_interest_amount' => 'decimal:2'];

    public function installments()
    {
        return $this->hasMany(AccountingLoanInstallment::class, 'loan_id')->orderBy('sequence');
    }

    public function payments()
    {
        return $this->hasMany(AccountingLoanPayment::class, 'loan_id')->orderBy('paid_on')->orderBy('id');
    }

    public function fundingEntry()
    {
        return $this->belongsTo(AccountingJournalEntry::class, 'funding_entry_id');
    }
}
