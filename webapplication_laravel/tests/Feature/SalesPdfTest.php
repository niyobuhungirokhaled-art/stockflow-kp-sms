<?php

namespace Tests\Feature;

use App\Models\{Business, Sale, SaleItem, SaleReturn, SaleReturnItem, User};
use Barryvdh\DomPDF\Facade\Pdf;
use Tests\TestCase;

class SalesPdfTest extends TestCase
{
    public function test_sales_pdf_can_be_opened_inline_and_contains_valid_pdf_bytes(): void
    {
        $user = new User(['name' => 'Sales User']);
        $this->actingAs($user);
        $sale = new Sale;
        $sale->setDateFormat('Y-m-d H:i:s');
        $sale->fill([
            'sale_no' => 'SALE-0001', 'sale_date' => '2026-10-23',
            'total' => 100, 'paid_amount' => 80, 'due_amount' => 20,
            'discount' => 0, 'additional_charges' => 0,
        ]);
        $sale->items_sum_profit_amount = 30;
        foreach (['customer', 'branch', 'creator'] as $relation) {
            $sale->setRelation($relation, null);
        }
        $item = new SaleItem(['quantity' => 2, 'input_unit_name' => 'pcs']);
        $item->setRelation('product', null);
        $item->setRelation('service', null);
        $sale->setRelation('items', collect([$item]));
        $return = new SaleReturn;
        $return->setRelation('items', collect([
            new SaleReturnItem(['quantity' => 1, 'return_value' => 20, 'unit_cost' => 12]),
        ]));
        $sale->setRelation('returns', collect([$return]));
        $lossSale = clone $sale;
        $lossSale->sale_no = 'SALE-LOSS';
        $lossSale->items_sum_profit_amount = -12;
        $lossSale->setRelation('returns', collect());

        $data = [
            'sales' => collect([$sale, $lossSale]),
            'summary' => ['item_gross_profit' => 10],
            'filters' => ['date_range' => '', 'branch_id' => ''],
            'business' => new Business(['name' => 'Test Shop']),
        ];
        $html = view('tenant.reports.exports.sales_pdf', $data)->render();
        foreach (['Total profit', 'Total loss', 'NET PROFIT', 'Daily total', 'Grand total', 'All dates'] as $label) {
            $this->assertStringContainsString($label, $html);
        }
        // Returned profit is deducted; positive and negative invoices remain separate.
        $this->assertStringContainsString('class="right money green">22.00</td>', $html);
        $this->assertStringContainsString('class="right money red">12.00</td>', $html);
        $this->assertStringContainsString('TZS 10.00', $html);
        $this->assertStringContainsString('class="right money">200.00</td>', $html);
        $lossData = array_replace($data, [
            'sales' => collect([$lossSale]), 'summary' => ['item_gross_profit' => -12],
        ]);
        $lossHtml = view('tenant.reports.exports.sales_pdf', $lossData)->render();
        $this->assertStringContainsString('NET LOSS', $lossHtml);
        $this->assertStringContainsString('TZS 12.00', $lossHtml);
        $emptyHtml = view('tenant.reports.exports.sales_pdf', array_replace($data, [
            'sales' => collect(), 'summary' => [],
        ]))->render();
        $this->assertStringContainsString('No sales found', $emptyHtml);
        $this->assertStringContainsString('TZS 0.00', $emptyHtml);
        $pdf = Pdf::loadView('tenant.reports.exports.sales_pdf', $data)->setPaper('a4', 'landscape');

        $response = $pdf->stream('sales_records.pdf');
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('inline;', $response->headers->get('Content-Disposition'));
        $bytes = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $bytes);
        $this->assertStringEndsWith('%%EOF', trim($bytes));
        $this->assertStringContainsString('/Type /Page', $bytes);
    }
}
