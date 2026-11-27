<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PayrollRun extends Model
{
    public const DRAFT = 'draft';
    public const CALCULATED = 'calculated';
    public const PENDING_APPROVAL = 'pending_approval';
    public const APPROVED = 'approved';
    public const PARTIALLY_PAID = 'partially_paid';
    public const PAID = 'paid';
    public const CANCELLED = 'cancelled';
    private const RETIRED_STATUTORY_RULE_ERROR = 'statutory_rules_missing';

    protected $guarded = ['id'];

    protected $casts = [
        'employee_count' => 'integer',
        'total_basic_salary' => 'decimal:2',
        'total_allowances' => 'decimal:2',
        'total_gross' => 'decimal:2',
        'total_deductions' => 'decimal:2',
        'total_net' => 'decimal:2',
        'total_employer_contributions' => 'decimal:2',
        'calculation_errors' => 'array',
        'calculated_at' => 'datetime',
        'approved_at' => 'datetime',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function period(): BelongsTo
    {
        return $this->belongsTo(PayrollPeriod::class, 'payroll_period_id');
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function expenseAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'expense_account_id');
    }

    public function payableAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'payroll_payable_account_id');
    }

    public function deductionsPayableAccount(): BelongsTo
    {
        return $this->belongsTo(AccountingAccount::class, 'deductions_payable_account_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PayrollItem::class);
    }

    public function approvals(): HasMany
    {
        return $this->hasMany(PayrollApproval::class);
    }

    public function scopeForBusiness(Builder $query, int $businessId): Builder
    {
        return $query->where('business_id', $businessId);
    }

    public function currentCalculationErrors(): array
    {
        return array_values(array_filter(
            $this->calculation_errors ?? [],
            fn ($error) => ! is_array($error)
                || ($error['code'] ?? null) !== self::RETIRED_STATUTORY_RULE_ERROR
        ));
    }
}
