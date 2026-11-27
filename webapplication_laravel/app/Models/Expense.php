<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Expense extends Model
{
    use HasFactory;

    protected $fillable = [
        'pay_later', 'due_date', 'payee', 'payable_account_id',
        'business_id',
        'branch_id',
        'title',
        'amount',
        'expense_date',
        'category',
        'note',
        'created_by',
        'service_request_id',
        'staff_id',
        'payment_token',
        'accounting_account_id',
        'payment_account_id',
        'is_prepaid', 'service_starts_on', 'service_ends_on', 'prepaid_account_id',
        'expense_type', 'product_id', 'quantity', 'unit_cost', 'stock_movement_id',
        'reversed_at', 'reversed_by', 'reversal_reason', 'reversal_entry_id',
    ];

    protected $casts = [
        'pay_later' => 'boolean',
        'due_date' => 'date',
        'paid_amount' => 'decimal:2',
        'is_prepaid' => 'boolean',
        'service_starts_on' => 'date',
        'service_ends_on' => 'date',
        'expense_date' => 'date',
        'amount' => 'decimal:2',
        'quantity' => 'decimal:3',
        'unit_cost' => 'decimal:6',
        'reversed_at' => 'datetime',
    ];

    /** Accrued expense reporting excludes prepaid cash outflows and includes posted monthly costs. */
    public function scopeReportingCosts($query)
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('expenses', 'is_prepaid')) {
            return $query;
        }
        $columns = ['expenses.id', 'expenses.business_id', 'expenses.branch_id', 'expenses.title',
            'expenses.category', 'expenses.created_by', 'expenses.reversed_at'];
        $normal = \Illuminate\Support\Facades\DB::table('expenses')->select($columns)
            ->addSelect('expenses.amount')->selectRaw('DATE(expenses.expense_date) as expense_date')
            ->where('is_prepaid', false)->whereNull('expenses.reversed_at');
        $monthly = \Illuminate\Support\Facades\DB::table('expenses')
            ->join('prepaid_expense_allocations as allocations', 'allocations.expense_id', '=', 'expenses.id')
            ->whereColumn('allocations.business_id', 'expenses.business_id')
            ->where('expenses.is_prepaid', true)->whereNotNull('allocations.journal_entry_id')
            ->whereNull('allocations.reversal_entry_id')->select($columns)
            ->addSelect('allocations.amount')->selectRaw('DATE(allocations.recognition_date) as expense_date')
            ->whereNull('expenses.reversed_at');
        return $query->fromSub($normal->unionAll($monthly), 'expenses');
    }

    public function payments()
    {
        return $this->hasMany(ExpensePayment::class)->orderBy('id');
    }

    public function getBalanceAttribute(): string
    {
        return $this->pay_later
            ? \App\Support\PayrollMoney::subtract((string) $this->amount, (string) ($this->paid_amount ?? '0.00'))
            : '0.00';
    }

    public function getPaymentStatusAttribute(): string
    {
        if (! $this->pay_later || (float) $this->balance <= 0) return 'paid';
        return (float) $this->paid_amount > 0 ? 'partially_paid' : 'pending';
    }

    public function getIsOverdueAttribute(): bool
    {
        return $this->pay_later && ! $this->reversed_at && (float) $this->balance > 0
            && $this->due_date && $this->due_date->lt(today());
    }

    public function prepaidAllocations()
    {
        return $this->hasMany(PrepaidExpenseAllocation::class)->orderBy('starts_on');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function accountingAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'accounting_account_id');
    }

    public function paymentAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'payment_account_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function staff(): BelongsTo
    {
        return $this->belongsTo(User::class, 'staff_id');
    }

    public function serviceRequest(): BelongsTo
    {
        return $this->belongsTo(ServiceRequest::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
