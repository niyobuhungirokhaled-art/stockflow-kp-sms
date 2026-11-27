<?php

namespace App\Models;

use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class EmployeeSalary extends Model
{
    protected $fillable = [
        'business_id',
        'user_id',
        'basic_salary',
        'house_allowance',
        'transport_allowance',
        'other_allowance',
        'payment_frequency',
        'effective_from',
        'effective_to',
        'prorate_initial_period',
        'status',
        'created_by',
    ];

    protected $casts = [
        'basic_salary' => 'decimal:2',
        'house_allowance' => 'decimal:2',
        'transport_allowance' => 'decimal:2',
        'other_allowance' => 'decimal:2',
        'effective_from' => 'date',
        'effective_to' => 'date',
        'prorate_initial_period' => 'boolean',
    ];

    public function employee(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function salaryItems(): HasMany
    {
        return $this->hasMany(EmployeeSalaryItem::class, 'salary_id');
    }

    public function scopeForBusiness(Builder $query, int $businessId): Builder
    {
        return $query->where('business_id', $businessId);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', 'active');
    }

    public function scopeEffectiveOn(Builder $query, CarbonInterface|string $date): Builder
    {
        return $query->whereDate('effective_from', '<=', $date)
            ->where(fn (Builder $period) => $period
                ->whereNull('effective_to')
                ->orWhereDate('effective_to', '>=', $date));
    }

    public function getAllowanceTotalAttribute(): string
    {
        return self::sumAmounts([
            $this->house_allowance,
            $this->transport_allowance,
            $this->other_allowance,
            $this->salaryTypeAmounts('addition'),
        ]);
    }

    public function getGrossSalaryAttribute(): string
    {
        return self::sumAmounts([
            $this->basic_salary,
            $this->allowance_total,
        ]);
    }

    public function getSalaryDeductionsTotalAttribute(): string
    {
        return $this->salaryTypeAmounts('deduction');
    }

    public function getNetSalaryAttribute(): string
    {
        $gross = self::toMinorUnits($this->gross_salary);
        $deductions = self::toMinorUnits($this->salary_deductions_total);
        $negative = self::compareIntegerStrings($deductions, $gross) > 0;
        $minorUnits = $negative
            ? self::subtractIntegerStrings($deductions, $gross)
            : self::subtractIntegerStrings($gross, $deductions);

        return self::formatMinorUnits($minorUnits, $negative);
    }

    public static function formatAmount(mixed $amount): string
    {
        $value = trim((string) ($amount ?? '0'));
        if (! preg_match('/^(-?)(\d+)(?:\.(\d{1,2}))?$/', $value, $matches)) {
            throw new \UnexpectedValueException('Salary amounts must be decimal values with at most two decimal places.');
        }

        $whole = ltrim($matches[2], '0') ?: '0';
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);
        $fraction = str_pad($matches[3] ?? '', 2, '0');
        $negative = ($matches[1] ?? '') === '-' && ($whole !== '0' || $fraction !== '00');

        return ($negative ? '-' : '').$whole.'.'.$fraction;
    }

    private function salaryTypeAmounts(string $kind): string
    {
        $items = $this->relationLoaded('salaryItems')
            ? $this->salaryItems
            : $this->salaryItems()->get();

        return self::sumAmounts($items
            ->where('type_kind', $kind)
            ->pluck('amount')
            ->all());
    }

    private static function sumAmounts(array $amounts): string
    {
        $total = '0';
        foreach ($amounts as $amount) {
            $total = self::addIntegerStrings($total, self::toMinorUnits($amount));
        }

        return self::formatMinorUnits($total);
    }

    private static function toMinorUnits(mixed $value): string
    {
        $value = trim((string) ($value ?? '0'));
        if (! preg_match('/^\d+(?:\.\d{1,2})?$/', $value)) {
            throw new \UnexpectedValueException('Salary amounts must be non-negative decimal values with at most two decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
        return ltrim($whole.str_pad($fraction, 2, '0'), '0') ?: '0';
    }

    private static function formatMinorUnits(string $value, bool $negative = false): string
    {
        $value = str_pad($value, 3, '0', STR_PAD_LEFT);
        $whole = ltrim(substr($value, 0, -2), '0') ?: '0';
        $fraction = substr($value, -2);
        return ($negative && $value !== '000' ? '-' : '').$whole.'.'.$fraction;
    }

    private static function addIntegerStrings(string $left, string $right): string
    {
        $left = strrev($left);
        $right = strrev($right);
        $length = max(strlen($left), strlen($right));
        $carry = 0;
        $sum = '';

        for ($index = 0; $index < $length; $index++) {
            $digit = (int) ($left[$index] ?? '0') + (int) ($right[$index] ?? '0') + $carry;
            $sum .= (string) ($digit % 10);
            $carry = intdiv($digit, 10);
        }

        if ($carry) {
            $sum .= (string) $carry;
        }

        return strrev($sum);
    }

    private static function compareIntegerStrings(string $left, string $right): int
    {
        $left = ltrim($left, '0') ?: '0';
        $right = ltrim($right, '0') ?: '0';
        return strlen($left) <=> strlen($right) ?: strcmp($left, $right);
    }

    private static function subtractIntegerStrings(string $larger, string $smaller): string
    {
        $larger = strrev($larger);
        $smaller = strrev($smaller);
        $borrow = 0;
        $difference = '';

        for ($index = 0, $length = strlen($larger); $index < $length; $index++) {
            $digit = (int) $larger[$index] - (int) ($smaller[$index] ?? '0') - $borrow;
            $borrow = $digit < 0 ? 1 : 0;
            $difference .= (string) ($digit < 0 ? $digit + 10 : $digit);
        }

        return ltrim(strrev($difference), '0') ?: '0';
    }
}
