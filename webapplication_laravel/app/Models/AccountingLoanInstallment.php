<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingLoanInstallment extends Model
{
    protected $guarded = ['id'];
    protected $casts = ['due_on' => 'date', 'principal' => 'decimal:2', 'interest' => 'decimal:2'];

    public function allocations()
    {
        return $this->hasMany(AccountingLoanAllocation::class, 'installment_id');
    }
}
