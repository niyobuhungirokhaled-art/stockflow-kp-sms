<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ServiceRequestController;
use App\Models\{AccountingAccount, Plan, Sale, ServiceRequest, Subscription};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB, Schema};
use Illuminate\Validation\ValidationException;
use Tests\Support\StockLifecycleTestCase;

class ServiceRequestSalesWorkflowTest extends StockLifecycleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->travelTo(\Carbon\Carbon::parse('2026-11-13 12:00:00'));
        auth()->user()->business->setRelation('activeSubscription',
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => 'Enterprise'])));
        auth()->user()->business->setRelation('branches', collect());
        DB::table('users')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Owner']);
        Schema::table('services', function (Blueprint $table) {
            $table->decimal('price', 15, 2)->default(10000);
            $table->decimal('cost', 15, 2)->default(0);
        });
        DB::table('services')->insert(['id' => 1, 'business_id' => 1, 'name' => 'Repair']);
        (require database_path('migrations/2026_05_23_215219_create_service_requests_table.php'))->up();
        Schema::table('service_requests', function (Blueprint $table) {
            $table->decimal('service_price', 15, 2)->nullable();
            $table->decimal('labour_cost', 15, 2)->nullable();
            $table->decimal('complexity_multiplier', 8, 2)->default(1);
        });
        foreach (['2026_07_13_075001_create_service_request_products_table.php',
            '2026_10_27_100000_create_accounting_accounts_table.php',
            '2026_10_27_110000_create_accounting_calendar_tables.php',
            '2026_10_27_120000_create_accounting_journals_tables.php',
            '2026_10_27_140000_create_accounting_account_mappings_table.php'] as $migration) {
            (require database_path('migrations/'.$migration))->up();
        }
        Schema::table('service_request_products', function (Blueprint $table) {
            $table->unsignedBigInteger('input_unit_id')->nullable();
            $table->string('input_unit_name')->nullable();
            $table->decimal('input_quantity', 15, 3)->nullable();
            $table->decimal('input_price', 18, 6)->nullable();
            $table->decimal('conversion_factor', 18, 6)->nullable();
        });
    }

    private function createRequest(string $status): ServiceRequest
    {
        // The guest-folio integration is independent of sale creation.
        $controller = \Mockery::mock(ServiceRequestController::class)->makePartial()->shouldAllowMockingProtectedMethods();
        $controller->shouldReceive('handleCompletionEvents')->once();
        $controller->store(Request::create('/', 'POST', [
            'service_id' => 1, 'status' => $status, 'priority' => 'medium',
            'requested_date' => '2026-11-13', 'service_price' => 10000, 'labour_cost' => 0,
        ]));

        return ServiceRequest::latest('id')->firstOrFail();
    }

    public function test_completed_creation_creates_a_sale_once_and_pending_creation_does_not(): void
    {
        $this->createRequest('pending');
        $this->assertSame(0, Sale::count());
        $job = $this->createRequest('completed');
        $sale = Sale::withoutProforma()->sole();
        $this->assertSame($job->id, $sale->service_request_id);
        $this->assertSame('10000.00', $sale->total);
        $this->assertSame('10000.00', $sale->due_amount);
        $this->assertNull($job->createSaleFromRequest());
        $this->assertSame(1, Sale::count());
    }

    public function test_completion_reloads_material_flags_after_sale_and_does_not_consume_twice(): void
    {
        $job = $this->createRequest('pending');
        app(\App\Services\StockFlowKP\StockService::class)->addStock($this->wire, 5, 100, branchId: 1);
        DB::table('service_request_products')->insert([
            'service_request_id' => $job->id, 'business_id' => 1, 'branch_id' => 1,
            'product_id' => $this->wire->id, 'quantity' => 1, 'unit_cost' => 100,
            'unit_price' => 200, 'is_billable' => true, 'stock_deducted' => false,
        ]);
        // Match the controller: products are loaded before invoice creation updates the pivots.
        $job->load('products');
        $job->update(['status' => 'completed']);
        $job->createSaleFromRequest();
        $this->assertFalse((bool) $job->products->first()->pivot->stock_deducted);
        $stock = DB::table('product_stocks')->where('product_id', $this->wire->id)->sum('quantity');
        $movements = DB::table('stock_movements')->count();
        $controller = new class extends ServiceRequestController {
            public function complete(ServiceRequest $job, int $productId): void
            {
                $this->handleCompletionEvents($job, $productId);
            }
        };
        $controller->complete($job, $this->wire->id);
        $controller->complete($job, $this->wire->id);
        $this->assertTrue((bool) $job->products->first()->pivot->stock_deducted);
        $this->assertEquals($stock, DB::table('product_stocks')->where('product_id', $this->wire->id)->sum('quantity'));
        $this->assertSame($movements, DB::table('stock_movements')->count());
    }

    public function test_completed_request_can_be_deleted_without_deleting_its_sale(): void
    {
        $job = $this->createRequest('completed');
        $sale = $job->sales()->sole();

        $response = (new ServiceRequestController)->destroy($job);

        $this->assertSame(302, $response->getStatusCode());
        $this->assertDatabaseMissing('service_requests', ['id' => $job->id]);
        $this->assertDatabaseHas('sales', ['id' => $sale->id]);
    }

    public function test_only_the_request_business_owner_can_delete_it(): void
    {
        $job = $this->createRequest('completed');
        $owner = auth()->user();

        foreach (['manager', 'seller'] as $role) {
            $owner->role = $role;
            try {
                (new ServiceRequestController)->destroy($job);
                $this->fail('Staff must not be able to delete service requests.');
            } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
                $this->assertSame(403, $error->getStatusCode());
            }
            $this->assertDatabaseHas('service_requests', ['id' => $job->id]);
        }

        $owner->role = 'business_owner';
        $job->business_id = 2;
        try {
            (new ServiceRequestController)->destroy($job);
            $this->fail('An owner must not delete another business request.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $error) {
            $this->assertSame(403, $error->getStatusCode());
        }
        $this->assertDatabaseHas('service_requests', ['id' => $job->id]);
    }

    public function test_request_payments_update_the_same_sale_and_post_to_the_selected_channels(): void
    {
        $job = $this->createRequest('completed');
        foreach (['cash' => '1110', 'bank_transfer' => '1121', 'mobile_money' => '1131'] as $method => $code) {
            $response = (new ServiceRequestController)->recordPayment(Request::create('/', 'POST', [
                'amount' => 2000, 'method' => $method,
            ]), $job);
            $this->assertFalse(session()->has('errors'));
            $this->assertSame(302, $response->getStatusCode());
            $this->assertSame($method, $job->sales()->sole()->payments()->latest('id')->firstOrFail()->method);
            $account = AccountingAccount::where('code', $code)->sole();
            $this->assertEquals(2000, DB::table('accounting_journal_lines')->where('account_id', $account->id)->sum('debit'));
        }
        $this->assertSame(1, Sale::count());
        $this->assertSame('6000.00', $job->sales()->sole()->paid_amount);
        $this->assertSame('4000.00', $job->sales()->sole()->due_amount);
    }

    public function test_enterprise_payment_requires_an_explicit_valid_method(): void
    {
        $job = $this->createRequest('completed');
        foreach ([null, '', 'invalid', 'card', 'cheque', 'other'] as $method) {
            try {
                (new ServiceRequestController)->recordPayment(Request::create('/', 'POST', ['amount' => 2000, 'method' => $method]), $job);
                $this->fail('Payment without a valid method was accepted.');
            } catch (ValidationException $error) {
                $this->assertArrayHasKey('method', $error->errors());
            }
        }
        $this->assertSame(0, $job->sales()->sole()->payments()->count());
        $this->assertSame('10000.00', $job->sales()->sole()->due_amount);
    }

    public function test_payment_selector_requires_a_choice_and_preserves_the_submitted_method(): void
    {
        request()->setLaravelSession(app('session.store'));
        $render = fn () => view('tenant.service-requests.partials.payment-method', [
            'paymentMethodId' => 'test-method', 'errors' => new \Illuminate\Support\ViewErrorBag,
        ])->render();
        $html = $render();
        $this->assertMatchesRegularExpression('/<select[^>]*name="method"[^>]*required>/', $html);
        $this->assertMatchesRegularExpression('/<option value="" disabled selected>/', $html);
        foreach (['cash', 'bank_transfer', 'mobile_money'] as $method) {
            $this->assertStringContainsString('value="'.$method.'"', $html);
        }
        $this->assertStringNotContainsString('value="card"', $html);
        $this->assertStringNotContainsString('value="cheque"', $html);
        session()->flashInput(['method' => 'mobile_money']);
        $this->assertMatchesRegularExpression('/<option value="mobile_money" selected>/', $render());
    }
}
