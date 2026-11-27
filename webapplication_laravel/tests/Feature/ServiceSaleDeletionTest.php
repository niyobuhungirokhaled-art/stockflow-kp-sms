<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\SaleController;
use App\Models\{Payment, ProductStock, Sale, SaleItem, Service, User};
use App\Services\StockFlowKP\SaleService;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\StockLifecycleTestCase;

class ServiceSaleDeletionTest extends StockLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Schema::table('services', function (Blueprint $table) {
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->decimal('price', 15, 2)->default(25000);
            $table->decimal('cost', 15, 2)->default(5000);
        });
        // Mirror the nullable product ID used by service sales without DBAL on SQLite.
        Schema::drop('sale_items');
        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('sale_id');
            $table->unsignedBigInteger('product_id')->nullable();
            $table->unsignedBigInteger('service_id')->nullable();
            foreach (['quantity', 'price', 'cost_price', 'total_cost', 'profit_amount', 'subtotal'] as $column) {
                $table->decimal($column, 18, 2)->default(0);
            }
            $table->timestamps();
        });
        DB::table('services')->insert(['id' => 1, 'business_id' => 1, 'branch_id' => 1, 'name' => 'Repair']);
    }

    private function serviceSale(): Sale
    {
        return app(SaleService::class)->create([
            'branch_id' => 1,
            'paid_amount' => 10000,
            'payment_method' => 'cash',
            'items' => [['service_id' => 1, 'quantity' => 1, 'price' => 25000]],
        ]);
    }

    public function test_owner_can_delete_service_sale_with_its_items_and_payments(): void
    {
        $sale = $this->serviceSale();
        $this->assertSame(1, $sale->payments()->count());
        $response = app(SaleController::class)->destroy($sale);

        $this->assertFalse(session()->has('error'), (string) session('error'));
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame(0, Sale::count());
        $this->assertSame(0, SaleItem::count());
        $this->assertSame(0, Payment::count());
        $this->assertSame(1, Service::count());
        $this->assertEquals(0, ProductStock::sum('quantity'));
    }

    public function test_owner_service_delete_shortcut_is_hidden_from_staff_without_permission(): void
    {
        $sale = $this->serviceSale();
        $render = fn () => view('tenant.sales.partials.owner-service-delete', ['sale' => $sale])->render();
        $this->assertStringContainsString('delete-sale-btn', $render());
        $this->assertStringContainsString(route('tenant.sales.destroy', $sale->id), $render());

        $staff = new User(['role' => 'seller', 'business_id' => 1]);
        $staff->id = 2;
        $staff->setRelation('permissions', collect());
        $this->actingAs($staff);
        $this->assertStringNotContainsString('delete-sale-btn', $render());
        app(SaleController::class)->destroy($sale);
        $this->assertTrue(session()->has('error'));
        $this->assertSame(1, Sale::count());
    }

    public function test_owner_cannot_delete_another_business_service_sale(): void
    {
        $sale = $this->serviceSale();
        $sale->business_id = 2;
        $sale->save();
        $this->expectException(HttpException::class);
        app(SaleController::class)->destroy($sale);
    }
}
