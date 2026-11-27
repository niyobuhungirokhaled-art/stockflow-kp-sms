<?php

namespace App\Support;

use InvalidArgumentException;

class PayrollMoney
{
    public static function minorUnits(mixed $value): string
    {
        $value = trim((string) ($value ?? '0'));
        if (! preg_match('/^\d{1,16}(?:\.\d{1,2})?$/', $value)) {
            throw new InvalidArgumentException('Payroll amounts must be non-negative decimals with at most two fractional digits.');
        }

        [$whole, $fraction] = array_pad(explode('.', $value, 2), 2, '0');
        return self::normalize($whole.str_pad($fraction, 2, '0'));
    }

    public static function decimal(string $minorUnits): string
    {
        $minorUnits = str_pad(self::normalize($minorUnits), 3, '0', STR_PAD_LEFT);
        return (ltrim(substr($minorUnits, 0, -2), '0') ?: '0').'.'.substr($minorUnits, -2);
    }

    public static function format(mixed $amount): string
    {
        [$whole, $fraction] = explode('.', self::decimal(self::minorUnits($amount)), 2);
        $whole = preg_replace('/\B(?=(\d{3})+(?!\d))/', ',', $whole);

        return $whole.'.'.$fraction;
    }

    public static function add(string ...$amounts): string
    {
        $sum = '0';
        foreach ($amounts as $amount) {
            $sum = self::addIntegers($sum, self::minorUnits($amount));
        }
        return self::decimal($sum);
    }

    public static function sum(array $amounts): string
    {
        $sum = '0';
        foreach ($amounts as $amount) {
            $sum = self::addIntegers($sum, self::minorUnits($amount));
        }
        return self::decimal($sum);
    }

    public static function subtract(string $left, string $right, bool $allowNegative = false): string
    {
        $left = self::minorUnits($left);
        $right = self::minorUnits($right);
        if (self::compare($left, $right) < 0) {
            if (! $allowNegative) {
                throw new InvalidArgumentException('Payroll deductions exceed the available amount.');
            }
            return '-'.self::decimal(self::subtractIntegers($right, $left));
        }

        return self::decimal(self::subtractIntegers($left, $right));
    }

    public static function prorate(string $amount, int $coveredDays, int $periodDays): string
    {
        if ($coveredDays < 0 || $periodDays < 1 || $coveredDays > $periodDays) {
            throw new InvalidArgumentException('Invalid payroll proration days.');
        }

        return self::decimal(self::divideRounded(
            self::multiplyBySmall(self::minorUnits($amount), $coveredDays),
            $periodDays
        ));
    }

    public static function percentage(string $basis, string $percentage): string
    {
        $percentage = trim($percentage);
        if (! preg_match('/^\d{1,3}(?:\.\d{1,6})?$/', $percentage)) {
            throw new InvalidArgumentException('Payroll rule percentages must be between 0 and 999 with up to six decimal places.');
        }

        [$whole, $fraction] = array_pad(explode('.', $percentage, 2), 2, '0');
        $rateUnits = (int) ($whole.str_pad($fraction, 6, '0'));

        return self::decimal(self::divideRounded(
            self::multiplyBySmall(self::minorUnits($basis), $rateUnits),
            100_000_000
        ));
    }

    public static function compareAmounts(string $left, string $right): int
    {
        return self::compare(self::minorUnits($left), self::minorUnits($right));
    }

    private static function normalize(string $integer): string
    {
        return ltrim($integer, '0') ?: '0';
    }

    private static function compare(string $left, string $right): int
    {
        $left = self::normalize($left);
        $right = self::normalize($right);
        return strlen($left) <=> strlen($right) ?: strcmp($left, $right);
    }

    private static function addIntegers(string $left, string $right): string
    {
        $left = strrev($left);
        $right = strrev($right);
        $carry = 0;
        $sum = '';

        for ($i = 0, $length = max(strlen($left), strlen($right)); $i < $length; $i++) {
            $digit = (int) ($left[$i] ?? '0') + (int) ($right[$i] ?? '0') + $carry;
            $sum .= (string) ($digit % 10);
            $carry = intdiv($digit, 10);
        }
        if ($carry > 0) {
            $sum .= (string) $carry;
        }

        return strrev($sum);
    }

    private static function subtractIntegers(string $left, string $right): string
    {
        $left = strrev($left);
        $right = strrev($right);
        $borrow = 0;
        $difference = '';

        for ($i = 0, $length = strlen($left); $i < $length; $i++) {
            $digit = (int) $left[$i] - (int) ($right[$i] ?? '0') - $borrow;
            $borrow = $digit < 0 ? 1 : 0;
            $difference .= (string) ($digit < 0 ? $digit + 10 : $digit);
        }

        return self::normalize(strrev($difference));
    }

    private static function multiplyBySmall(string $value, int $factor): string
    {
        if ($factor === 0 || $value === '0') {
            return '0';
        }

        $value = strrev($value);
        $carry = 0;
        $product = '';
        for ($i = 0, $length = strlen($value); $i < $length; $i++) {
            $part = (int) $value[$i] * $factor + $carry;
            $product .= (string) ($part % 10);
            $carry = intdiv($part, 10);
        }
        while ($carry > 0) {
            $product .= (string) ($carry % 10);
            $carry = intdiv($carry, 10);
        }

        return self::normalize(strrev($product));
    }

    private static function divideRounded(string $value, int $divisor): string
    {
        if ($divisor < 1) {
            throw new InvalidArgumentException('Payroll division must use a positive divisor.');
        }

        $quotient = '';
        $remainder = 0;
        foreach (str_split($value) as $digit) {
            $current = ($remainder * 10) + (int) $digit;
            $quotient .= (string) intdiv($current, $divisor);
            $remainder = $current % $divisor;
        }

        if ($remainder * 2 >= $divisor) {
            $quotient = self::addIntegers(self::normalize($quotient), '1');
        }

        return self::normalize($quotient);
    }
}
