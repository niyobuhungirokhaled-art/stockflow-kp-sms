<?php

namespace Tests\Feature;

use App\Services\Tenant\Reports\SalesPdfExporter;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class SalesPdfExporterTest extends TestCase
{
    public function test_daily_totals_count_invoices_once_when_an_invoice_has_multiple_items(): void
    {
        if (!is_executable('/usr/bin/pdftotext')) {
            $this->markTestSkipped('pdftotext is required to inspect PDF text.');
        }

        $invoice = [
            'id' => 1, 'sale_no' => 'S-1', 'sale_date' => '2026-11-13',
            'customer_name' => 'Customer', 'branch_name' => 'Main',
            'unit_short_name' => 'PCS', 'unit_name' => 'Pieces',
            'quantity' => 1, 'input_quantity' => null, 'input_unit_name' => null,
            'conversion_factor' => 1, 'service_name' => null,
            'total' => 300, 'paid_amount' => 200, 'due_amount' => 100,
            'items_sum_profit_amount' => 90, 'discount' => 0,
            'additional_charges' => 0, 'service_request_id' => null,
        ];
        $rows = [
            (object) array_merge($invoice, ['product_name' => 'Pens']),
            (object) array_merge($invoice, ['product_name' => 'Paper']),
            (object) array_merge($invoice, [
                'id' => 2, 'sale_no' => 'S-2', 'sale_date' => '2026-11-12',
                'product_name' => 'Ink', 'total' => 50, 'paid_amount' => 50,
                'due_amount' => 0, 'items_sum_profit_amount' => 20,
            ]),
        ];
        $pdf = app(SalesPdfExporter::class)->render($rows, [
            'transactions_count' => 2, 'gross_sales' => 350,
            'amount_paid' => 250, 'outstanding_balance' => 100,
            'item_gross_profit' => 110,
        ], [
            'business' => 'Test Shop', 'currency' => 'TZS',
            'period' => 'Nov 2026', 'branch' => 'Main',
            'all_branches' => false, 'prepared_by' => 'Tester',
            'generated_at' => '14 Nov 2026',
            'net_profit' => 95, 'expenses' => 10, 'adjustment_losses' => 5,
        ]);

        $this->assertStringStartsWith('%PDF-', $pdf);
        $file = tempnam(sys_get_temp_dir(), 'sales-pdf-');
        try {
            file_put_contents($file, $pdf);
            $process = new Process(['/usr/bin/pdftotext', '-layout', $file, '-']);
            $process->mustRun();
            $text = $process->getOutput();
            $this->assertSame(2, substr_count($text, 'Daily total / 1 sales'));
            $this->assertStringContainsString('350.00', $text);
            $this->assertStringContainsString('Average sale: TZS 175.00', $text);
            $this->assertStringContainsString('Net profit (after expenses)', $text);
            $this->assertStringContainsString('Gross profit 110.00 - expenses 10.00 - stock losses 5.00 = net profit 95.00', $text);
            $this->assertStringContainsString('Friday, 13 Nov 2026', $text);
            $this->assertStringContainsString('Thursday, 12 Nov 2026', $text);
        } finally {
            unlink($file);
        }
    }
}
