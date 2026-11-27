<?php

namespace Tests\Feature;

use App\Http\Controllers\Api\SaleController;
use App\Models\{Permission, User};
use App\Services\StockFlowKP\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\Support\StockLifecycleTestCase;

class SalesApiSecurityTest extends StockLifecycleTestCase
{
    private function staff(array $permissions): void
    {
        $user = new User(['business_id' => 1, 'branch_id' => 1, 'role' => 'seller']);
        $user->id = 99;
        $user->setRelation('permissions', collect(array_map(fn ($name) => new Permission(['name' => $name]), $permissions)));
        $this->actingAs($user);
    }

    public function test_creation_requires_permission_and_assigned_branch(): void
    {
        $controller = app(SaleController::class);
        $this->staff([]);
        try {
            $controller->store(Request::create('/', 'POST', ['branch_id' => 1]));
            $this->fail('Permission was not checked');
        } catch (HttpException $e) { $this->assertSame(403, $e->getStatusCode()); }
        $this->staff(['create_sales']);
        try {
            $controller->store(Request::create('/', 'POST', ['branch_id' => 2]));
            $this->fail('Branch was not checked');
        } catch (HttpException $e) { $this->assertSame(403, $e->getStatusCode()); }
    }

    public function test_payment_and_invoice_require_permissions(): void
    {
        $controller = app(SaleController::class);
        $this->staff([]);
        foreach (['addPayment', 'invoice'] as $method) {
            try {
                $controller->$method(Request::create('/'), 1);
                $this->fail('Permission was not checked');
            } catch (HttpException $e) { $this->assertSame(403, $e->getStatusCode()); }
        }
    }

    public function test_sale_details_invoice_and_payment_cannot_access_another_branch(): void
    {
        DB::table('sales')->insert(['id' => 55, 'business_id' => 1, 'branch_id' => 2, 'sale_no' => 'OTHER-BRANCH', 'sale_date' => '2026-01-01']);
        $this->staff(['view_sales', 'edit_sales']);
        $controller = app(SaleController::class);
        $this->assertSame(404, $controller->show(55)->getStatusCode());
        foreach (['invoice', 'addPayment'] as $method) {
            try {
                $controller->$method(Request::create('/'), 55);
                $this->fail('Cross-branch access was accepted');
            } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
                $this->assertNotEmpty($e->getModel());
            }
        }
    }

    public function test_customer_must_belong_to_the_business(): void
    {
        DB::table('customers')->insert(['id' => 123, 'business_id' => 2, 'name' => 'Other business']);
        try {
            app(SaleService::class)->create(['branch_id' => 1, 'customer_id' => 123, 'items' => [
                ['product_id' => $this->wire->id, 'quantity' => 1, 'price' => 2000],
            ]]);
            $this->fail('Cross-business customer was accepted');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('customer_id', $e->errors());
        }
    }
}
