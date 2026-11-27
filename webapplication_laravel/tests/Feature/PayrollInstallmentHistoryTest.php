<?php

namespace Tests\Feature;

use App\Models\PayrollItem;
use App\Models\PayrollPayment;
use App\Models\User;
use Tests\TestCase;

class PayrollInstallmentHistoryTest extends TestCase
{
    public function test_history_shows_each_installment_and_running_balance_in_record_order(): void
    {
        app()->setLocale('en');
        $item = new PayrollItem(['net_salary' => '300000.00']);
        $item->id = 7;
        $item->setRelation('employee', new User(['name' => 'Employee Example']));
        $payments = collect();
        foreach ([['100000.00', '2026-11-22'], ['50000.00', '2026-11-20'], ['150000.00', '2026-11-23']] as $index => [$amount, $date]) {
            $payment = new PayrollPayment(['amount' => $amount, 'payment_date' => $date, 'payment_method' => 'cash', 'reference' => 'PAY-'.($index + 1)]);
            $payment->id = $index + 1;
            $payment->setRelation('paymentAccount', null);
            $payment->setRelation('recorder', new User(['name' => 'Payroll Officer']));
            $payments->push($payment);
        }
        $item->setRelation('payments', $payments->reverse());
        $html = view('tenant.hr.payroll.partials.payment-history', compact('item'))->render();
        $this->assertStringContainsString('Employee Example', $html);
        $this->assertStringContainsString('Payroll Officer', $html);
        $this->assertStringContainsString('200,000.00', $html);
        $this->assertStringContainsString('150,000.00', $html);
        $this->assertStringContainsString('300,000.00', $html);
        $this->assertStringContainsString('>0.00</td>', $html);
        $this->assertLessThan(strpos($html, 'PAY-2'), strpos($html, 'PAY-1'));
        $this->assertLessThan(strpos($html, 'PAY-3'), strpos($html, 'PAY-2'));
        $this->assertSame(3, substr_count($html, 'Payroll Officer'));
    }
}
