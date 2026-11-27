<?php

namespace Tests\Feature;

use App\Models\{Branch, Business, Sale, SaleItem, SaleReturnItem, Product};
use App\Services\Tenant\Sales\InvoiceSummary;
use Tests\TestCase;

class InvoiceReturnsTest extends TestCase
{
    private function item(string $name, float $quantity, float $price, array $returns = [], float $factor = 1): SaleItem
    {
        $product = new Product(['name' => $name, 'sku' => $name]);
        $product->setRelation('category', null);
        $product->setRelation('unit', null);
        $item = new SaleItem([
            'quantity' => $quantity, 'price' => $price, 'subtotal' => $quantity * $price,
            'input_quantity' => $quantity / $factor, 'conversion_factor' => $factor,
            'input_unit_name' => $factor > 1 ? 'Roll' : 'Meter',
        ]);
        $item->setRelation('product', $product);
        $item->setRelation('service', null);
        $item->setRelation('returns', collect($returns)->map(fn ($qty) => new SaleReturnItem(['quantity' => $qty])));

        return $item;
    }

    private function sale(array $items, float $total): Sale
    {
        $sale = (new Sale)->setDateFormat('Y-m-d H:i:s')->fill([
            'sale_no' => 'SAL-00174', 'sale_status' => 'completed', 'payment_status' => 'paid',
            'sale_date' => '2026-10-17', 'subtotal' => collect($items)->sum('subtotal'),
            'total' => $total, 'paid_amount' => $total, 'due_amount' => 0,
            'additional_charges' => 0, 'discount' => 0, 'tax' => 0,
        ]);
        $sale->setRelation('items', collect($items));
        $sale->setRelation('business', new Business(['name' => 'Business']));
        $sale->setRelation('branch', new Branch(['name' => 'Branch']));
        $sale->setRelation('customer', null);
        $sale->setRelation('creator', null);

        return $sale;
    }

    private function html(Sale $sale): string
    {
        return view('tenant.sales.invoice', [
            'sale' => $sale, 'invoiceSetting' => null, 'invoiceCurrency' => 'TZS',
            'settings' => null, 'logo' => null,
        ])->render();
    }

    public function test_fully_returned_product_is_removed_and_subtotal_matches_remaining_sale(): void
    {
        $sale = $this->sale([
            $this->item('Bridal Satin', 1, 13000, [1]),
            $this->item('Cotton Plain White', 1, 5000),
            $this->item('Cotton Plain Black', 2, 5000),
            $this->item('Cotton Poplin', 1, 6000),
        ], 21000);
        $summary = (new InvoiceSummary)->build($sale);
        $this->assertCount(3, $summary['items']);
        $this->assertEquals(4, $summary['quantity']);
        $this->assertEquals(21000, $summary['subtotal']);
        $this->assertEquals(21000, $summary['items']->sum('total'));
        $html = $this->html($sale);
        $this->assertStringNotContainsString('Bridal Satin', $html);
        $this->assertStringContainsString('Cotton Plain Black', $html);
        $this->assertStringContainsString('21,000', $html);
        // Generating an invoice must preserve the original records.
        $this->assertCount(4, $sale->items);
        $this->assertEquals(34000, $sale->subtotal);
    }

    public function test_partial_returns_across_batches_use_original_sale_unit(): void
    {
        $sale = $this->sale([$this->item('Fabric', 2000, 5, [250, 250], 1000)], 7500);
        $summary = (new InvoiceSummary)->build($sale);
        $this->assertCount(1, $summary['items']);
        $this->assertEquals(1.5, $summary['quantity']);
        $this->assertEquals(7500, $summary['subtotal']);
        $this->assertEquals(5000, $summary['items'][0]['price']);
        $this->assertStringContainsString('Fabric', $this->html($sale));
    }

    public function test_all_items_returned_produces_empty_zero_invoice(): void
    {
        $sale = $this->sale([$this->item('Returned Product', 1, 13000, [1])], 0);
        $summary = (new InvoiceSummary)->build($sale);
        $this->assertCount(0, $summary['items']);
        $this->assertEquals(0, $summary['subtotal']);
        $this->assertEquals(0, $summary['quantity']);
        $html = $this->html($sale);
        $this->assertStringNotContainsString('Returned Product', $html);
        $this->assertStringContainsString('No items remaining', $html);
    }

    public function test_adjustments_are_reduced_in_proportion_to_remaining_goods(): void
    {
        $sale = $this->sale([$this->item('Fabric', 2, 10000, [1])], 10450);
        $sale->additional_charges = 1000;
        $sale->discount = 2000;
        $sale->tax = 1900;
        $summary = (new InvoiceSummary)->build($sale);
        $this->assertEquals(10500, $summary['subtotal']);
        $this->assertEquals(1000, $summary['discount']);
        $this->assertEquals(950, $summary['tax']);
        $this->assertEquals($sale->total, $summary['subtotal'] - $summary['discount'] + $summary['tax']);
    }

    public function test_invoice_without_returns_keeps_original_quantities_and_amounts(): void
    {
        $sale = $this->sale([$this->item('Fabric', 2, 5000)], 10000);
        $summary = (new InvoiceSummary)->build($sale);
        $this->assertEquals(2, $summary['quantity']);
        $this->assertEquals(10000, $summary['subtotal']);
        $this->assertEquals(5000, $summary['items'][0]['price']);
    }
}
