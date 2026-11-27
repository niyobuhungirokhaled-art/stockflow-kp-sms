<?php

namespace App\Services\Tenant\Accounting;

use Carbon\CarbonImmutable;

class LoanSchedule
{
    /** Flat interest uses the contractual term; reducing interest uses actual days / 365. */
    public function build(array $terms): array
    {
        $start = CarbonImmutable::parse($terms['starts_on']);
        $end = $start->addMonthsNoOverflow($terms['term_months']);
        $first = CarbonImmutable::parse($terms['first_due_on']);
        $dates = [];
        if ($terms['frequency'] !== 'end') {
            for ($i = 0; ; $i++) {
                // Reserve the last monthly installment for maturity, rather than adding an extra payment.
                if ($terms['frequency'] === 'monthly' && $i >= $terms['term_months'] - 1) {
                    break;
                }
                $date = $terms['frequency'] === 'weekly' ? $first->addWeeks($i)
                    : ($first->equalTo($start->addMonthNoOverflow()) ? $start->addMonthsNoOverflow($i + 1) : $first->addMonthsNoOverflow($i));
                if ($date->gte($end) || ($terms['frequency'] === 'monthly' && $date->format('Y-m') === $end->format('Y-m'))) {
                    break;
                }
                $dates[] = $date;
            }
        }
        $dates[] = $end;
        $principal = (int) round((float) $terms['principal'] * 100);
        $remaining = $principal;
        $annualRate = (float) $terms['interest_rate'] / 100 * ($terms['rate_period'] === 'month' ? 12 : 1);
        $flatInterest = isset($terms['fixed_interest_amount'])
            ? (int) round((float) $terms['fixed_interest_amount'] * 100)
            : (int) round($principal * $annualRate * $terms['term_months'] / 12);
        $count = count($dates);
        $flatTotal = $principal + $flatInterest;
        $previous = $start;
        $rows = [];
        foreach ($dates as $i => $date) {
            $portion = $i === count($dates) - 1 ? $remaining : intdiv($principal, count($dates));
            if ($terms['interest_method'] === 'flat') {
                // Distribute cents across installments so total payments differ by at most one cent.
                $portion = intdiv($principal, $count) + ($i < $principal % $count ? 1 : 0);
                $payment = intdiv($flatTotal, $count) + ($i < $flatTotal % $count ? 1 : 0);
                $interest = $payment - $portion;
            } else {
                $interest = (int) round($remaining * $annualRate * $previous->diffInDays($date) / 365);
            }
            $rows[] = ['sequence' => $i + 1, 'due_on' => $date->toDateString(), 'principal' => $portion / 100, 'interest' => $interest / 100];
            $remaining -= $portion;
            $previous = $date;
        }

        return $rows;
    }
}
