<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeLoan extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'principal_amount' => 'decimal:2', 'interest_rate' => 'decimal:2',
        'interest_amount' => 'decimal:2', 'total_payable' => 'decimal:2',
        'monthly_installment' => 'decimal:2', 'remaining_balance' => 'decimal:2',
        'start_date' => 'date', 'disbursed_at' => 'date', 'approved_at' => 'datetime',
    ];

    public function totalPayableAmount(): string
    {
        $total = (string) ($this->total_payable ?? '0.00');
        if ((float) $total > 0) {
            return $total;
        }

        return \App\Support\PayrollMoney::add(
            (string) ($this->principal_amount ?? '0.00'),
            (string) ($this->interest_amount ?? '0.00')
        );
    }

    public function interestAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'interest_account_id');
    }

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'payment_account_id');
    }

    public function directPayments(): HasMany
    {
        return $this->hasMany(EmployeeLoanPayment::class);
    }

    public function repayments(): HasMany
    {
        return $this->hasMany(EmployeeLoanRepayment::class);
    }
}
