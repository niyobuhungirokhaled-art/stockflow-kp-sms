<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountingReceivable extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['affects_accounting' => 'boolean', 'amount' => 'decimal:2', 'entry_date' => 'date', 'due_date' => 'date',
        'contract_date' => 'date', 'original_amount' => 'decimal:2',
        'historical_paid_amount' => 'decimal:2', 'installment_amount' => 'decimal:2', 'attachments' => 'array', 'payment_schedule' => 'array'];

    public function payments()
    {
        return $this->hasMany(AccountingReceivablePayment::class, 'receivable_id')->orderBy('paid_on')->orderBy('id');
    }

    public function historicalPayments()
    {
        return $this->hasMany(AccountingReceivableHistoricalPayment::class, 'receivable_id')->orderBy('paid_on')->orderBy('id');
    }

    public function branch()
    {
        return $this->belongsTo(Branch::class);
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function getInstallmentProgressAttribute(): array
    {
        $collected = (int) round((float) ($this->relationLoaded('payments') ? $this->payments->sum('amount') : $this->payments()->sum('amount')) * 100);
        $progress = [];
        foreach ($this->payment_schedule ?? [] as $stage) {
            $amount = (int) round((float) $stage['amount'] * 100);
            $paid = min($collected, $amount);
            $collected -= $paid;
            $progress[] = $stage + ['paid' => number_format($paid / 100, 2, '.', ''),
                'remaining' => number_format(($amount - $paid) / 100, 2, '.', '')];
        }

        return $progress;
    }

    public function getOutstandingAttribute(): string
    {
        $paid = array_key_exists('payments_sum_amount', $this->attributes)
            ? $this->payments_sum_amount
            : ($this->relationLoaded('payments') ? $this->payments->sum('amount') : $this->payments()->sum('amount'));

        return number_format(max(0, (float) $this->amount - (float) $paid), 2, '.', '');
    }
}
