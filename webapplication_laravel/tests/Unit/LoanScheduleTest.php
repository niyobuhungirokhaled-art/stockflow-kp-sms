<?php

namespace Tests\Unit;

use App\Services\Tenant\Accounting\LoanSchedule;
use PHPUnit\Framework\TestCase;

class LoanScheduleTest extends TestCase
{
    private function terms(array $replace = []): array
    {
        return array_replace(['starts_on' => '2026-01-01', 'term_months' => 12, 'first_due_on' => '2026-02-01',
            'principal' => 1200, 'interest_rate' => 12, 'rate_period' => 'year', 'interest_method' => 'flat', 'frequency' => 'monthly'], $replace);
    }

    public function test_flat_payments_are_equal_while_reducing_interest_uses_actual_days(): void
    {
        $builder = new LoanSchedule;
        $flat = $builder->build($this->terms());
        $reducing = $builder->build($this->terms(['interest_method' => 'reducing']));
        $this->assertCount(12, $flat);
        $this->assertEquals(1200, array_sum(array_column($flat, 'principal')));
        $this->assertEquals(12, $flat[0]['interest']);
        $this->assertEquals(12, $flat[1]['interest']);
        $this->assertEquals(144, array_sum(array_column($flat, 'interest')));
        $this->assertEquals(10.13, $reducing[1]['interest']);
        $this->assertLessThan(array_sum(array_column($flat, 'interest')), array_sum(array_column($reducing, 'interest')));
        $this->assertSame($flat, $builder->build($this->terms(['interest_rate' => 1, 'rate_period' => 'month'])));
    }

    public function test_fifteen_month_flat_loan_has_fifteen_equal_payments_with_custom_first_date(): void
    {
        $rows = (new LoanSchedule)->build($this->terms([
            'starts_on' => '2026-11-01', 'first_due_on' => '2026-11-30', 'term_months' => 15,
            'principal' => 26700000, 'interest_rate' => 11,
        ]));
        $this->assertCount(15, $rows);
        $this->assertSame('2026-11-30', $rows[0]['due_on']);
        $this->assertSame('2028-02-01', $rows[14]['due_on']);
        $this->assertEquals(26700000, array_sum(array_column($rows, 'principal')));
        $this->assertEquals(3671250, array_sum(array_column($rows, 'interest')));
        foreach ($rows as $row) {
            $this->assertEquals(2024750, $row['principal'] + $row['interest']);
        }
    }

    public function test_flat_rounding_preserves_totals_and_never_creates_negative_interest(): void
    {
        foreach ([0, 0.01, 11] as $rate) {
            $rows = (new LoanSchedule)->build($this->terms(['principal' => 100.01, 'interest_rate' => $rate]));
            $payments = array_map(fn ($row) => (int) round(($row['principal'] + $row['interest']) * 100), $rows);
            $this->assertEqualsWithDelta(100.01, array_sum(array_column($rows, 'principal')), 0.00001);
            $this->assertEqualsWithDelta(round(100.01 * $rate / 100, 2), array_sum(array_column($rows, 'interest')), 0.00001);
            $this->assertLessThanOrEqual(1, max($payments) - min($payments));
            $this->assertGreaterThanOrEqual(0, min(array_column($rows, 'interest')));
        }
    }

    public function test_month_end_weekly_and_maturity_schedules_have_exact_final_deadlines(): void
    {
        $builder = new LoanSchedule;
        $rows = $builder->build($this->terms(['starts_on' => '2026-01-31', 'first_due_on' => '2026-02-28', 'term_months' => 3]));
        $this->assertSame(['2026-02-28', '2026-03-31', '2026-04-30'], array_column($rows, 'due_on'));
        $weekly = $builder->build($this->terms(['frequency' => 'weekly', 'first_due_on' => '2026-01-08', 'term_months' => 1, 'principal' => 100.01]));
        $this->assertSame('2026-02-01', $weekly[count($weekly) - 1]['due_on']);
        $this->assertEqualsWithDelta(100.01, array_sum(array_column($weekly, 'principal')), 0.00001);
        $bullet = $builder->build($this->terms(['frequency' => 'end']));
        $this->assertCount(1, $bullet);
        $this->assertEquals(144, $bullet[0]['interest']);
        $this->assertEquals(1200, $bullet[0]['principal']);
        $this->assertSame('2027-01-01', $bullet[0]['due_on']);
    }
}
