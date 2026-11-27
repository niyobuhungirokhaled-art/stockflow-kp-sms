<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ProductController;
use App\Models\{Business, Product, ProductStock, PurchaseItem, Sale, SaleItemAllocation, Unit, User};
use App\Services\StockFlowKP\{ProductUnitSettings, PurchaseService, SaleService};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema, Validator};
use Illuminate\Validation\ValidationException;
use Tests\Support\StockLifecycleTestCase;

class ProductMeasurementTest extends StockLifecycleTestCase
{
    private function purchase(array $overrides = [])
    {
        return app(PurchaseService::class)->create(array_replace_recursive([
            'branch_id' => 1, 'purchase_date' => '2026-10-15', 'store_status' => 'active',
            'items' => [['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 2, 'buy_price' => 100000]],
        ], $overrides));
    }

    private function sell(float $quantity)
    {
        return app(SaleService::class)->create([
            'branch_id' => 1, 'items' => [['product_id' => $this->wire->id, 'quantity' => $quantity, 'price' => 2000]],
        ]);
    }

    public function test_api_product_conversion_preserves_independent_prices_and_converts_opening_stock(): void
    {
        (require database_path('migrations/2026_04_22_161332_create_product_descriptions_table.php'))->up();
        (require database_path('migrations/2026_05_17_171545_add_images_to_product_descriptions_table.php'))->up();
        $payload = [
            'name' => 'Cable package', 'sku' => 'CABLE-PACK', 'branch_id' => 1,
            'unit_id' => $this->metre->id, 'purchase_unit_id' => $this->roll->id,
            'purchase_unit_factor' => 100, 'allows_decimal' => true,
            'buy_price' => 2, 'sell_price' => 5, 'purchase_unit_sell_price' => 450,
            'initial_stock' => 2, 'initial_stock_unit' => 'purchase', 'stock_alert_level' => 10,
        ];
        $response = $this->postJson('/api/products', $payload);
        $this->assertSame(201, $response->status(), $response->getContent());
        $response->assertCreated()
            ->assertJsonPath('data.purchase_unit.name', 'Roll')
            ->assertJsonPath('data.purchase_unit_sell_price', '450.00');
        $id = $response->json('data.id');
        $this->assertDatabaseHas('product_stocks', ['product_id' => $id, 'quantity' => 200]);
        $this->assertDatabaseHas('purchase_items', ['product_id' => $id, 'quantity' => 200]);

        // Existing app clients can omit conversion fields without clearing them.
        $update = $this->putJson("/api/products/{$id}", ['name' => 'Cable package', 'sell_price' => 6]);
        $this->assertSame(200, $update->status(), $update->getContent());
        $update->assertJsonPath('data.purchase_unit_sell_price', '450.00');

        $this->putJson("/api/products/{$id}", array_replace($payload, ['purchase_unit_sell_price' => 420]))
            ->assertOk()->assertJsonPath('data.purchase_unit_sell_price', '420.00');
        $this->assertDatabaseHas('products', ['id' => $id, 'sell_price' => 5]);
        $this->assertDatabaseHas('product_stocks', ['product_id' => $id, 'quantity' => 200]);

        // Legacy mobile clients may echo a display unit; the API keeps the recorded stock unit.
        $this->putJson("/api/products/{$id}", array_replace($payload, ['unit_id' => $this->roll->id, 'purchase_unit_id' => null, 'purchase_unit_sell_price' => null]))
            ->assertOk()->assertJsonPath('data.unit_id', $this->metre->id);

        $this->putJson("/api/products/{$id}", array_replace($payload, ['purchase_unit_id' => null, 'purchase_unit_sell_price' => null]))
            ->assertOk()->assertJsonPath('data.purchase_unit_id', null);
    }

    public function test_api_product_conversion_rejects_invalid_units_and_factors(): void
    {
        $payload = [
            'name' => 'Invalid mapping', 'unit_id' => $this->metre->id,
            'purchase_unit_id' => $this->roll->id, 'purchase_unit_factor' => 0,
        ];
        $this->postJson('/api/products', $payload)->assertUnprocessable()->assertJsonValidationErrors('purchase_unit_factor');
        $this->postJson('/api/products', array_replace($payload, ['purchase_unit_factor' => 12, 'purchase_unit_id' => $this->metre->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('purchase_unit_id');
        $foreignUnit = Unit::create(['business_id' => 2, 'name' => 'Foreign unit', 'short_name' => 'FU']);
        $this->postJson('/api/products', array_replace($payload, ['purchase_unit_factor' => 12, 'purchase_unit_id' => $foreignUnit->id]))
            ->assertUnprocessable()->assertJsonValidationErrors('purchase_unit_id');
    }

    public function test_api_return_permission_and_fractional_stock_restoration(): void
    {
        $this->purchase();
        $sale = $this->sell(2);
        $itemId = $sale->items->first()->id;
        $user = auth()->user();
        $user->role = 'seller';
        $user->setRelation('permissions', collect());
        $payload = ['items' => [$itemId => 0.5], 'refund_method' => 'cash', 'reason' => 'wrong_item'];
        $this->postJson("/api/sales/{$sale->id}/returns", $payload)->assertForbidden();
        $this->assertDatabaseCount('sale_returns', 0);

        // Staff can return items without delete_sales permission.
        $user->setRelation('permissions', collect([new \App\Models\Permission(['name' => 'return_sales'])]));
        $this->postJson("/api/sales/{$sale->id}/returns", $payload)
            ->assertCreated()
            ->assertJsonPath('data.items.0.returnable_quantity', 1.5)
            ->assertJsonPath('data.items.0.return_unit', 'm');
        $this->assertSame('198.500', ProductStock::first()->quantity);
        $this->assertSame('198.500', PurchaseItem::first()->remaining_qty);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_returns', 1);

        $this->postJson("/api/sales/{$sale->id}/returns", array_replace($payload, ['items' => [$itemId => 2]]))
            ->assertUnprocessable()->assertJsonValidationErrors('items');
        $this->assertSame('198.500', ProductStock::first()->quantity);
    }

    public function test_api_returns_enforce_business_branch_and_reason(): void
    {
        $this->purchase();
        $sale = $this->sell(1);
        $payload = ['items' => [$sale->items->first()->id => 1], 'refund_method' => 'cash', 'reason' => 'other'];
        $user = auth()->user();
        $user->business_id = 2;
        $this->postJson("/api/sales/{$sale->id}/returns", $payload)->assertNotFound();
        $user->business_id = 1;
        $user->role = 'seller';
        $user->branch_id = 2;
        $user->setRelation('permissions', collect([new \App\Models\Permission(['name' => 'return_sales'])]));
        $this->postJson("/api/sales/{$sale->id}/returns", $payload)->assertNotFound();
        $user->branch_id = 1;
        $this->postJson("/api/sales/{$sale->id}/returns", array_replace($payload, ['reason' => '']))
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
        $sale->update(['sale_status' => 'proforma']);
        $this->postJson("/api/sales/{$sale->id}/returns", $payload)
            ->assertUnprocessable()->assertJsonValidationErrors('sale');
        $this->assertDatabaseCount('sale_returns', 0);
    }

    public function test_api_full_return_refunds_paid_amount_and_keeps_the_invoice(): void
    {
        $this->purchase();
        $sale = app(SaleService::class)->create([
            'branch_id' => 1, 'paid_amount' => 4000, 'payment_method' => 'cash',
            'items' => [['product_id' => $this->wire->id, 'quantity' => 2, 'price' => 2000]],
        ]);
        $payload = ['items' => [$sale->items->first()->id => 1], 'refund_method' => 'cash', 'reason' => 'other'];
        $this->postJson("/api/sales/{$sale->id}/returns", $payload)
            ->assertCreated()->assertJsonPath('return.refund_amount', '2000.00');
        $this->postJson("/api/sales/{$sale->id}/returns", $payload)
            ->assertCreated()->assertJsonPath('data.payment_status', 'returned')
            ->assertJsonPath('data.items.0.returnable_quantity', 0);
        $this->assertSame('200.000', ProductStock::first()->quantity);
        $this->assertDatabaseCount('sales', 1);
        $this->assertDatabaseCount('sale_returns', 2);
        $this->postJson("/api/sales/{$sale->id}/returns", $payload)->assertUnprocessable();
    }

    public function test_two_rolls_become_200_metres_and_sale_of_5_8_uses_base_unit_fifo_cost(): void
    {
        $purchase = $this->purchase();
        $batch = $purchase->items->first();
        $this->assertSame('200.000', $batch->quantity);
        $this->assertSame('2.000', $batch->input_quantity);
        $this->assertSame('1000.000000', $batch->buy_price);
        $this->assertSame('200000.00', $purchase->total);
        $sale = $this->sell(5.8);
        $this->assertSame('11600.00', $sale->total);
        $this->assertSame('5.800', $sale->items->first()->quantity);
        $this->assertSame('5800.00', $sale->items->first()->total_cost);
        $this->assertSame('194.200', ProductStock::first()->quantity);
        $this->assertSame('194.200', $batch->fresh()->remaining_qty);
        $this->assertSame('5.800', SaleItemAllocation::first()->quantity);
    }

    public function test_three_decimal_quantities_survive_storage_and_fifo(): void
    {
        $this->purchase();
        $this->sell(0.001);
        $this->assertSame('199.999', ProductStock::first()->quantity);
        $this->assertSame('199.999', PurchaseItem::first()->remaining_qty);
        $this->assertSame('0.001', SaleItemAllocation::first()->quantity);
    }

    public function test_fractional_return_restores_the_same_base_quantity_and_fifo_batch(): void
    {
        $this->purchase();
        $sale = $this->sell(0.251);
        app(SaleService::class)->returnItems($sale, [$sale->items->first()->id => 0.001], 'cash', 'other', null, 1);
        $this->assertSame('199.750', ProductStock::first()->quantity);
        $this->assertSame('199.750', PurchaseItem::first()->remaining_qty);
        $this->assertSame('0.001', \App\Models\SaleReturnItem::first()->quantity);
    }

    public function test_base_unit_purchase_without_unit_id_remains_compatible(): void
    {
        $purchase = app(PurchaseService::class)->create([
            'branch_id' => 1, 'purchase_date' => '2026-10-15',
            'items' => [['product_id' => $this->wire->id, 'quantity' => 5.8, 'buy_price' => 1000]],
        ]);
        $this->assertSame('5.800', $purchase->items->first()->quantity);
        $this->assertSame('5.800', ProductStock::first()->quantity);
    }

    public function test_each_product_uses_its_own_conversion_ratio_and_old_purchases_keep_their_ratio(): void
    {
        $first = $this->purchase();
        $this->wire->update(['purchase_unit_factor' => 50]);
        $second = $this->purchase();
        $this->assertSame('100.000', $second->items->first()->quantity);
        $this->assertSame('200.000', $first->items->first()->fresh()->quantity);
        $this->assertSame('100.000000', $first->items->first()->fresh()->conversion_factor);
        $this->assertSame('300.000', ProductStock::first()->quantity);
    }

    public function test_piece_products_reject_fractional_sales_without_modifying_stock(): void
    {
        $this->wire->update(['allows_decimal' => false]);
        $this->purchase();
        try {
            $this->sell(5.8);
            $this->fail('Fractional piece sale accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('items.0.quantity', $error->errors());
            $this->assertSame(0, Sale::count());
            $this->assertSame('200.000', ProductStock::first()->quantity);
        }
    }

    public function test_purchase_cannot_use_an_unconfigured_unit(): void
    {
        $this->expectException(ValidationException::class);
        $this->purchase(['items' => [['unit_id' => 999]]]);
    }

    public function test_excess_stock_and_excess_decimal_precision_are_rejected(): void
    {
        $this->purchase();
        foreach ([200.001, 0.0001] as $quantity) {
            try {
                $this->sell($quantity);
                $this->fail('Invalid quantity accepted.');
            } catch (\Exception $error) {
                $this->assertSame(0, Sale::count());
                $this->assertSame('200.000', ProductStock::first()->quantity);
            }
        }
    }

    public function test_draft_edit_and_activation_add_converted_stock_and_payment_once(): void
    {
        $draft = $this->purchase(['store_status' => 'draft']);
        $this->assertSame(0, ProductStock::count());
        app(PurchaseService::class)->update($draft, [
            'supplier_id' => null, 'purchase_date' => '2026-10-15', 'store_status' => 'active', 'paid_amount' => 100000,
            'items' => [['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 1, 'buy_price' => 100000]],
        ]);
        $this->assertSame('100.000', ProductStock::first()->quantity);
        $this->assertSame(1, $draft->payments()->count());
        app(PurchaseService::class)->activatePurchase($draft->fresh());
        $this->assertSame('100.000', ProductStock::first()->quantity);
        $this->assertSame(1, $draft->payments()->count());
    }

    public function test_product_form_persists_purchase_settings_and_opening_stock_in_base_units(): void
    {
        $response = (new ProductController)->store(Request::create('/', 'POST', [
            'name' => 'Cable', 'category_id' => 1, 'branch_id' => 1, 'unit_id' => $this->metre->id,
            'purchase_unit_id' => $this->roll->id, 'purchase_unit_factor' => 50, 'allows_decimal' => 1,
            'purchase_unit_sell_price' => 45000,
            'buy_price' => 500, 'sell_price' => 1000, 'initial_stock' => 100, 'status' => 'active',
        ]));
        $this->assertSame(302, $response->getStatusCode());
        $cable = Product::where('name', 'Cable')->firstOrFail();
        $this->assertSame('50.000000', $cable->purchase_unit_factor);
        $this->assertTrue($cable->allows_decimal);
        $this->assertSame('45000.00', $cable->purchase_unit_sell_price);
        $this->assertSame('100.000', $cable->stocks->first()->quantity);
    }

    public function test_opening_stock_and_alert_in_trays_are_saved_as_pieces(): void
    {
        (new ProductController)->store(Request::create('/', 'POST', [
            'name' => 'Eggs', 'category_id' => 1, 'branch_id' => 1, 'unit_id' => $this->metre->id,
            'purchase_unit_id' => $this->roll->id, 'purchase_unit_factor' => 30, 'allows_decimal' => 0,
            'purchase_unit_sell_price' => 28000, 'buy_price' => 500, 'sell_price' => 1000,
            'initial_stock' => 5, 'initial_stock_unit' => 'purchase',
            'stock_alert_level' => 2, 'stock_alert_level_unit' => 'purchase', 'status' => 'active',
        ]));
        $eggs = Product::where('name', 'Eggs')->firstOrFail();
        $this->assertSame('150.000', $eggs->stocks->first()->quantity);
        $this->assertEquals(60, $eggs->stock_alert_level);
        $this->assertSame('28000.00', $eggs->purchase_unit_sell_price);
        $this->assertEquals(500, PurchaseItem::where('product_id', $eggs->id)->firstOrFail()->buy_price);
    }

    public function test_added_stock_converts_and_input_unit_fields_are_removed(): void
    {
        $data = ProductUnitSettings::prepare([
            'unit_id' => $this->metre->id, 'purchase_unit_id' => $this->roll->id,
            'purchase_unit_factor' => 30, 'allows_decimal' => false,
            'add_stock' => 5, 'add_stock_unit' => 'purchase',
            'stock_alert_level' => 3, 'stock_alert_level_unit' => 'base',
        ]);
        $this->assertEquals(150, $data['add_stock']);
        $this->assertEquals(3, $data['stock_alert_level']);
        $this->assertArrayNotHasKey('add_stock_unit', $data);
        $this->assertArrayNotHasKey('stock_alert_level_unit', $data);
    }

    public function test_package_stock_requires_a_configured_conversion(): void
    {
        $this->expectException(ValidationException::class);
        ProductUnitSettings::prepare([
            'unit_id' => $this->metre->id, 'initial_stock' => 5, 'initial_stock_unit' => 'purchase',
        ]);
    }

    public function test_stock_conversion_rejects_fractional_pieces_instead_of_rounding(): void
    {
        $this->expectException(ValidationException::class);
        ProductUnitSettings::prepare([
            'unit_id' => $this->metre->id, 'purchase_unit_id' => $this->roll->id,
            'purchase_unit_factor' => 3, 'allows_decimal' => false,
            'initial_stock' => 0.5, 'initial_stock_unit' => 'purchase',
        ]);
    }

    public function test_stale_proforma_cannot_deduct_stock_a_second_time(): void
    {
        $this->prepareSocks();
        $service = app(SaleService::class);
        $sale = $service->create([
            'branch_id' => 1, 'sale_status' => 'proforma',
            'items' => [['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 2]],
        ]);
        $stale = $sale->fresh();
        $service->convertProformaToSale($sale);
        try {
            $service->convertProformaToSale($stale);
            $this->fail('Repeated conversion was accepted.');
        } catch (ValidationException $error) {
            $this->assertArrayHasKey('sale', $error->errors());
            $this->assertSame('16.000', ProductStock::first()->quantity);
            $this->assertSame('16.000', PurchaseItem::first()->remaining_qty);
            $this->assertSame(1, $sale->payments()->count());
        }
    }

    public function test_product_settings_reject_units_from_another_business_and_invalid_factors(): void
    {
        $foreign = Unit::create(['business_id' => 2, 'name' => 'Foreign', 'short_name' => 'x']);
        $validator = Validator::make(['purchase_unit_id' => $foreign->id, 'purchase_unit_factor' => 0], ProductUnitSettings::rules(1));
        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('purchase_unit_id', $validator->errors()->toArray());
        $this->assertArrayHasKey('purchase_unit_factor', $validator->errors()->toArray());
    }

    public function test_fractional_stock_cannot_be_switched_to_whole_units(): void
    {
        $this->purchase();
        $this->sell(5.8);
        $this->expectException(ValidationException::class);
        ProductUnitSettings::prepare(['unit_id' => $this->metre->id, 'allows_decimal' => false], $this->wire);
    }

    private function prepareSocks(): void
    {
        $this->metre->update(['name' => 'Piece', 'short_name' => 'PC']);
        $this->roll->update(['name' => 'Pair', 'short_name' => 'PAIR']);
        $this->wire->update([
            'name' => 'Socks', 'purchase_unit_factor' => 2, 'purchase_unit_sell_price' => 1800,
            'sell_price' => 1000, 'buy_price' => 500, 'allows_decimal' => false,
        ]);
        $this->purchase(['items' => [['quantity' => 10, 'buy_price' => 1000]]]);
    }

    public function test_pair_uses_special_price_and_deducts_two_pieces_with_fifo_cost(): void
    {
        $this->prepareSocks();
        $sale = app(SaleService::class)->create([
            'branch_id' => 1,
            'items' => [['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 1]],
        ]);
        $item = $sale->items->first();
        $this->assertSame('1800.00', $sale->total);
        $this->assertSame('2.000', $item->quantity);
        $this->assertSame('900.000000', $item->price);
        $this->assertSame('1000.00', $item->total_cost);
        $this->assertSame('800.00', $item->profit_amount);
        $this->assertSame('18.000', ProductStock::first()->quantity);
        $this->assertSame('18.000', PurchaseItem::first()->remaining_qty);
        $this->assertSame(1.0, $item->display_quantity);
        $this->assertSame(1800.0, $item->display_price);
        $this->assertSame('PAIR', $item->display_unit);

        // Product edits must not rewrite the historical pair quantity or price.
        $this->wire->update(['purchase_unit_factor' => 3, 'purchase_unit_sell_price' => 2500]);
        $this->roll->update(['short_name' => 'Changed']);
        $this->assertSame('PAIR', $item->fresh()->display_unit);
        $this->assertSame(1800.0, $item->fresh()->display_price);

        // Returns remain in stock units: returning one piece refunds half the pair.
        $return = app(SaleService::class)->returnItems($sale, [$item->id => 1], 'cash', 'other', null, 1);
        $this->assertSame('900.00', $return->return_value);
        $this->assertSame('19.000', ProductStock::first()->quantity);
    }

    public function test_pair_price_must_be_entered_when_no_pair_price_is_saved(): void
    {
        $this->prepareSocks();
        $this->wire->update(['purchase_unit_sell_price' => null]);
        $this->expectException(ValidationException::class);
        app(SaleService::class)->create([
            'branch_id' => 1,
            'items' => [['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 2]],
        ]);
    }

    public function test_piece_sales_keep_the_piece_price_and_explicit_pair_price_is_per_pair(): void
    {
        $this->prepareSocks();
        $sale = app(SaleService::class)->create([
            'branch_id' => 1,
            'items' => [
                ['product_id' => $this->wire->id, 'quantity' => 1, 'price' => 1000],
                ['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 2, 'price' => 1700],
            ],
        ]);
        $this->assertSame('4400.00', $sale->total);
        $this->assertSame('15.000', ProductStock::first()->quantity);
        $this->assertSame('1700.00', $sale->items->last()->input_price);
    }

    public function test_invalid_pair_sales_roll_back_stock_and_sale(): void
    {
        $this->prepareSocks();
        foreach ([
            ['unit_id' => 999, 'quantity' => 1],
            ['unit_id' => $this->roll->id, 'quantity' => 11],
            ['unit_id' => $this->roll->id, 'quantity' => 0.5],
        ] as $item) {
            try {
                app(SaleService::class)->create([
                    'branch_id' => 1, 'items' => [array_merge(['product_id' => $this->wire->id, 'price' => 1800], $item)],
                ]);
                $this->fail('Invalid pair sale accepted.');
            } catch (\Exception $error) {
                $this->assertSame(0, Sale::count());
                $this->assertSame('20.000', ProductStock::first()->quantity);
                $this->assertSame('20.000', PurchaseItem::first()->remaining_qty);
            }
        }
    }

    public function test_special_price_requires_a_purchase_unit_and_cannot_be_negative(): void
    {
        foreach ([
            ['purchase_unit_sell_price' => 1800],
            ['purchase_unit_id' => $this->roll->id, 'purchase_unit_factor' => 2, 'purchase_unit_sell_price' => -1],
        ] as $data) {
            $validator = Validator::make($data, ProductUnitSettings::rules(1));
            $this->assertTrue($validator->fails());
            $this->assertArrayHasKey(isset($data['purchase_unit_id']) ? 'purchase_unit_sell_price' : 'purchase_unit_id', $validator->errors()->toArray());
        }
    }

    public function test_pair_proforma_deducts_pieces_once_when_converted_and_deletion_restores_them(): void
    {
        $this->prepareSocks();
        $service = app(SaleService::class);
        $sale = $service->create([
            'branch_id' => 1, 'sale_status' => 'proforma',
            'items' => [['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 2]],
        ]);
        $this->assertSame('3600.00', $sale->total);
        $this->assertSame('20.000', ProductStock::first()->quantity);
        $converted = $service->convertProformaToSale($sale);
        $this->assertSame('16.000', ProductStock::first()->quantity);
        $this->assertSame(2.0, $converted->items->first()->display_quantity);
        $this->assertSame('PAIR', $converted->items->first()->display_unit);
        $service->delete($converted);
        $this->assertSame('20.000', ProductStock::first()->quantity);
        $this->assertSame('20.000', PurchaseItem::first()->remaining_qty);
    }

    public function test_legacy_receipts_use_base_quantity_and_price(): void
    {
        $item = new \App\Models\SaleItem(['quantity' => 5.8, 'price' => 2000]);
        $item->setRelation('product', $this->wire);
        $this->assertSame(5.8, $item->display_quantity);
        $this->assertSame(2000.0, $item->display_price);
        $this->assertSame('m', $item->display_unit);
    }
    private function dispatchTransfer(array $item = [], array $requestData = []): ?\App\Models\StockTransfer
    {
        DB::table('branches')->insertOrIgnore(['id' => 2, 'business_id' => 1, 'name' => 'Shop']);
        app(\App\Http\Controllers\Tenant\StockTransferController::class)->store(Request::create('/', 'POST', array_replace([
            'from_branch_id' => 1, 'to_branch_id' => 2,
            'items' => [array_merge(['product_id' => $this->wire->id, 'quantity' => 1, 'unit_id' => $this->roll->id], $item)],
        ], $requestData)));
        return \App\Models\StockTransfer::latest('id')->first();
    }

    public function test_transfer_converts_rolls_and_receives_three_decimal_base_quantities(): void
    {
        $this->purchase();
        $transfer = $this->dispatchTransfer();
        $this->assertNotNull($transfer, session('error', ''));
        $item = $transfer->items->first();
        $this->assertSame('100.000', $item->quantity_sent);
        $this->assertSame('1.000', $item->input_quantity);
        $this->assertSame('100.000000', $item->conversion_factor);
        $this->assertSame('roll', $item->input_unit_name);
        $this->assertSame('100.000', ProductStock::where('branch_id', 1)->first()->quantity);
        // Later edits must not reinterpret a transfer already in transit.
        $this->wire->update(['purchase_unit_factor' => 50]);
        $controller = app(\App\Http\Controllers\Tenant\StockTransferController::class);
        foreach ([0.001, 99.999] as $qty) {
            $controller->receive(Request::create('/', 'POST', ['received_qty_' . $item->id => $qty]), $transfer->fresh());
        }
        $this->assertSame('completed', $transfer->fresh()->status, session('error', ''));
        $this->assertSame('100.000', $transfer->fresh()->total_received_quantity);
        $this->assertSame('100.000', ProductStock::where('branch_id', 2)->first()->quantity);
        $this->assertSame('0.001', $transfer->receipts->first()->total_received_quantity);
        $this->assertSame('0.001', $transfer->receipts->first()->items->first()->quantity_received);
        $this->assertSame('100.000000', $item->fresh()->conversion_factor);
        $this->assertEquals(100, PurchaseItem::where('branch_id', 2)->sum('remaining_qty'));
    }

    public function test_transfer_rejects_wrong_units_excess_stock_and_invalid_precision(): void
    {
        $this->purchase();
        foreach ([
            ['unit_id' => 999],
            ['quantity' => 3],
            ['quantity' => 0.0001, 'unit_id' => $this->metre->id],
        ] as $item) {
            $this->assertNull($this->dispatchTransfer($item));
            $this->assertSame('200.000', ProductStock::first()->quantity);
            $this->assertSame('200.000', PurchaseItem::first()->remaining_qty);
        }
    }

    public function test_piece_transfer_and_receipt_enforce_whole_base_units(): void
    {
        $this->wire->update(['allows_decimal' => false]);
        $this->purchase();
        $this->assertNull($this->dispatchTransfer(['quantity' => 0.5, 'unit_id' => $this->metre->id]));
        // Half a roll is valid because it contains 50 whole stock units.
        $transfer = $this->dispatchTransfer(['quantity' => 0.5]);
        $this->assertNotNull($transfer, session('error', ''));
        $item = $transfer->items->first();
        $controller = app(\App\Http\Controllers\Tenant\StockTransferController::class);
        foreach ([0.5, 51, 'invalid'] as $qty) {
            $controller->receive(Request::create('/', 'POST', ['received_qty_' . $item->id => $qty]), $transfer->fresh());
            $this->assertSame(0, ProductStock::where('branch_id', 2)->count());
            $this->assertNull($item->fresh()->quantity_received);
        }
        $controller->receive(Request::create('/', 'POST', ['received_qty_' . $item->id => 50]), $transfer->fresh());
        $this->assertNotNull(ProductStock::where('branch_id', 2)->first(), session('error', ''));
        $this->assertSame('50.000', ProductStock::where('branch_id', 2)->first()->quantity);
    }

    public function test_legacy_base_transfer_preserves_a_thousandth_and_cancellation_returns_it(): void
    {
        $this->purchase();
        $transfer = $this->dispatchTransfer(['unit_id' => null, 'quantity' => 0.001]);
        $this->assertNotNull($transfer, session('error', ''));
        $this->assertSame('0.001', $transfer->items->first()->quantity_sent);
        $this->assertSame('199.999', ProductStock::first()->quantity);
        app(\App\Http\Controllers\Tenant\StockTransferController::class)->cancel(Request::create('/', 'POST'), $transfer);
        $this->assertSame('200.000', ProductStock::first()->quantity);
    }

    public function test_transfers_never_allow_negative_stock_even_when_enabled_for_sales(): void
    {
        $this->purchase();
        auth()->user()->business->setRelation('settings', (object) ['allow_negative_stock' => true]);
        foreach ([
            ['quantity' => 201, 'unit_id' => $this->metre->id],
            ['quantity' => 2.001, 'unit_id' => $this->roll->id],
        ] as $item) {
            $this->assertNull($this->dispatchTransfer($item, ['shipping_cost' => 5000]));
            $this->assertSame('200.000', ProductStock::first()->quantity);
            $this->assertSame('200.000', PurchaseItem::first()->remaining_qty);
            $this->assertSame(0, \App\Models\Expense::count());
        }
        $transfer = $this->dispatchTransfer(['quantity' => 2], ['shipping_cost' => 5000]);
        $this->assertNotNull($transfer, session('error', ''));
        $this->assertSame('0.000', ProductStock::first()->quantity);
        $expense = \App\Models\Expense::sole();
        $this->assertEquals(1, $expense->branch_id);
        $this->assertEquals(1, $expense->business_id);
        $this->assertSame('5000.00', $expense->amount);
        $this->assertStringContainsString($transfer->transfer_number, $expense->title);
        $this->assertEquals($transfer->created_by, $expense->created_by);
    }

    public function test_duplicate_transfer_lines_cannot_exceed_stock_using_different_units(): void
    {
        $this->purchase();
        auth()->user()->business->setRelation('settings', (object) ['allow_negative_stock' => true]);
        $transfer = $this->dispatchTransfer([], [
            'shipping_cost' => 5000,
            'items' => [
                ['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 1],
                ['product_id' => $this->wire->id, 'unit_id' => $this->metre->id, 'quantity' => 101],
            ],
        ]);
        $this->assertNull($transfer);
        $this->assertSame('200.000', ProductStock::first()->quantity);
        $this->assertSame('200.000', PurchaseItem::first()->remaining_qty);
        $this->assertSame(0, \App\Models\Expense::count());
        $this->assertSame(0, \App\Models\StockMovement::where('type', 'transfer_out')->count());
    }

    public function test_zero_shipping_cost_does_not_create_an_expense(): void
    {
        $this->purchase();
        $this->assertNotNull($this->dispatchTransfer());
        $this->assertSame(0, \App\Models\Expense::count());
    }

    public function test_api_transfers_enforce_available_units_and_charge_sending_branch(): void
    {
        $this->purchase();
        DB::table('branches')->insert(['id' => 2, 'business_id' => 1, 'name' => 'Shop']);
        auth()->user()->business->setRelation('settings', (object) ['allow_negative_stock' => true]);
        $controller = app(\App\Http\Controllers\Api\StockTransferApiController::class);
        $data = [
            'from_branch_id' => 1, 'to_branch_id' => 2, 'shipping_cost' => 1234.5,
            'items' => [['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 3]],
        ];
        $this->assertSame(422, $controller->store(Request::create('/', 'POST', $data))->getStatusCode());
        $this->assertSame(0, \App\Models\Expense::count());
        $this->assertSame('200.000', ProductStock::first()->quantity);
        $data['items'][0]['quantity'] = 1;
        $this->assertSame(201, $controller->store(Request::create('/', 'POST', $data))->getStatusCode());
        $expense = \App\Models\Expense::sole();
        $this->assertSame('1234.50', $expense->amount);
        $this->assertEquals(1, $expense->branch_id);
    }

    public function test_pdf_export_reads_more_than_5000_sales_ignoring_screen_pagination(): void
    {
        $rows = [];
        for ($id = 1; $id <= 6001; $id++) {
            $rows[] = ['id' => $id, 'business_id' => 1, 'branch_id' => 1, 'sale_no' => 'BULK-' . $id,
                'sale_date' => '2026-10-15', 'total' => 100, 'paid_amount' => 100];
            if (count($rows) === 500) {
                DB::table('sales')->insert($rows);
                $rows = [];
            }
        }
        DB::table('sales')->insert($rows);
        DB::table('sales')->insert([
            ['business_id' => 2, 'branch_id' => 1, 'sale_no' => 'OTHER-BUSINESS', 'sale_date' => '2026-10-15', 'sale_status' => 'completed'],
            ['business_id' => 1, 'branch_id' => 1, 'sale_no' => 'PROFORMA', 'sale_date' => '2026-10-15', 'sale_status' => 'proforma'],
        ]);
        $service = app(\App\Services\Tenant\Reports\SalesReportService::class);
        $filters = ['page' => 9, 'per_page' => 15, 'branch_id' => 1];
        $export = $service->getSalesExportRows($filters);
        $this->assertInstanceOf(\Illuminate\Support\LazyCollection::class, $export);
        $ids = $export->pluck('id')->all();
        $this->assertCount(6001, $ids);
        $this->assertSame(6001, (int) $ids[0]);
        $this->assertSame(1, (int) end($ids));
        $this->assertCount(6001, array_unique($ids));
        $this->assertSame(6001, $service->getSalesReportSummary($filters)['transactions_count']);
    }

    public function test_pdf_export_keeps_item_units_and_date_filters(): void
    {
        $this->purchase();
        $sale = app(SaleService::class)->create([
            'branch_id' => 1,
            'items' => [['product_id' => $this->wire->id, 'unit_id' => $this->roll->id, 'quantity' => 1, 'price' => 200000]],
        ]);
        $sale->update(['sale_date' => '2026-10-15']);
        $service = app(\App\Services\Tenant\Reports\SalesReportService::class);
        $rows = $service->getSalesExportRows(['date_range' => 'custom', 'from_date' => '2026-10-15', 'to_date' => '2026-10-15'])->all();
        $this->assertCount(1, $rows);
        $this->assertEquals(100, $rows[0]->quantity);
        $this->assertEquals(1, $rows[0]->input_quantity);
        $this->assertSame('roll', $rows[0]->input_unit_name);
        $this->assertSame('Wire', $rows[0]->product_name);
        $this->assertSame(0, $service->getSalesExportRows(['date_range' => 'custom', 'from_date' => '2026-10-16'])->count());
    }

    public function test_quick_register_creates_product_without_recording_opening_stock(): void
    {
        $request = Request::create('/', 'POST', [
            'name' => 'Quick product',
            'category_id' => 1,
            'unit_id' => $this->metre->id,
            'branch_id' => 1,
            'buy_price' => 1200,
            'sell_price' => 1800,
        ]);

        $response = app(ProductController::class)->quickStore($request);
        $product = $response->getData(true)['product'];

        $this->assertSame(201, $response->getStatusCode());
        $this->assertSame('Quick product', $product['name']);
        $this->assertEquals(1200.0, $product['buy_price']);
        $this->assertDatabaseHas('products', [
            'id' => $product['id'],
            'business_id' => 1,
            'branch_id' => 1,
            'category_id' => 1,
            'unit_id' => $this->metre->id,
            'status' => 'active',
        ]);
        $this->assertSame(0, PurchaseItem::where('product_id', $product['id'])->count());
        $this->assertSame(0, ProductStock::where('product_id', $product['id'])->count());
    }

    public function test_sales_pdf_endpoint_exports_filtered_sales_even_from_a_later_screen_page(): void
    {
        $this->purchase();
        $sale = $this->sell(0.001);
        $response = app(\App\Http\Controllers\Tenant\ReportController::class)->salesExportPdf(
            Request::create('/', 'GET', ['date_range' => 'custom', 'from_date' => '2026-01-01', 'page' => 99, 'branch_id' => 1])
        );
        $this->assertSame(200, $response->getStatusCode());
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
    }

}
