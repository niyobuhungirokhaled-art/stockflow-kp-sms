<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\CustomerController;
use App\Http\Middleware\CheckSubscription;
use App\Http\Middleware\EnsureHasBranch;
use App\Models\Business;
use App\Models\Permission;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class CustomerDueInvoiceTest extends TestCase
{
    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        DB::purge('sqlite');
        $this->withoutMiddleware([CheckSubscription::class, EnsureHasBranch::class]);
        Schema::create('businesses', function (Blueprint $t) {
            $t->id();
            $t->string('name');
        });
        Schema::create('branches', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->string('name');
            $t->string('status')->default('active');
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('branch_id');
            $t->string('name');
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('branch_id');
            $t->string('status');
        });
        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('business_id');
            $t->unsignedBigInteger('branch_id');
            $t->unsignedBigInteger('customer_id');
            $t->unsignedBigInteger('created_by')->default(1);
            $t->string('sale_no');
            $t->date('sale_date');
            $t->string('sale_status')->nullable();
            $t->string('payment_status')->nullable();
            foreach (['total', 'paid_amount', 'due_amount', 'subtotal', 'discount', 'tax', 'additional_charges', 'round_off'] as $column) {
                $t->decimal($column, 14, 2)->default(0);
            }
        });
        foreach (['products', 'services'] as $table) {
            Schema::create($table, function (Blueprint $t) {
                $t->id();
                $t->string('name');
            });
        }
        Schema::create('sale_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sale_id');
            $t->unsignedBigInteger('product_id')->nullable();
            $t->unsignedBigInteger('service_id')->nullable();
            $t->decimal('quantity', 14, 3);
            $t->decimal('price', 14, 2);
            $t->decimal('subtotal', 14, 2);
            $t->string('input_unit_name')->nullable();
            $t->decimal('conversion_factor', 14, 3)->default(1);
        });
        Schema::create('sale_return_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('sale_item_id');
            $t->decimal('quantity', 14, 3);
        });
        DB::table('businesses')->insert([['id' => 1, 'name' => 'Test Shop'], ['id' => 2, 'name' => 'Other Shop']]);
        DB::table('branches')->insert([
            ['id' => 10, 'business_id' => 1, 'name' => 'Main'],
            ['id' => 11, 'business_id' => 1, 'name' => 'Second'],
            ['id' => 20, 'business_id' => 2, 'name' => 'Other'],
        ]);
        DB::table('customers')->insert([
            ['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Asha'],
            ['id' => 2, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Juma'],
            ['id' => 3, 'business_id' => 2, 'branch_id' => 20, 'name' => 'Other Customer'],
        ]);
        $business = Business::find(1)->setRelation('settings', (new Setting)->forceFill(['low_stock_notification' => false]))
            ->setRelation('category', null)->setRelation('activeSubscription', null);
        $this->owner = (new User)->forceFill(['id' => 1, 'business_id' => 1, 'branch_id' => 10, 'name' => 'Owner', 'role' => 'business_owner'])
            ->setRelation('business', $business);
        $this->actingAs($this->owner);
        $this->sale('DUE-ONE', ['total' => 100.50, 'due_amount' => 100.50]);
        $this->sale('PARTIAL', ['branch_id' => 11, 'total' => 200.25, 'paid_amount' => 50.10, 'due_amount' => 150.15]);
        $this->sale('PAID', ['total' => 30, 'paid_amount' => 30, 'due_amount' => 0]);
        $this->sale('QUOTE-STATUS', ['sale_status' => 'proforma', 'due_amount' => 400]);
        $this->sale('QUOTE-PAYMENT', ['payment_status' => 'proforma', 'due_amount' => 500]);
        $this->sale('CANCELLED', ['sale_status' => 'cancelled', 'due_amount' => 500]);
        $this->sale('DRAFT', ['sale_status' => 'draft', 'due_amount' => 500]);
        $this->sale('OTHER-CUSTOMER', ['customer_id' => 2, 'due_amount' => 600]);
        $this->sale('OTHER-BUSINESS', ['business_id' => 2, 'branch_id' => 20, 'due_amount' => 700]);
    }

    private function sale(string $number, array $overrides): void
    {
        DB::table('sales')->insert(array_replace([
            'business_id' => 1, 'branch_id' => 10, 'customer_id' => 1, 'created_by' => 1,
            'sale_no' => $number, 'sale_date' => '2026-11-01', 'sale_status' => 'completed', 'payment_status' => 'due',
            'total' => 0, 'paid_amount' => 0, 'due_amount' => 0,
        ], $overrides));
    }

    public function test_invoice_collects_only_customer_due_sales_and_preserves_original_records(): void
    {
        $before = DB::table('sales')->orderBy('id')->get()->toJson();
        $this->get('/tenant/customers/1/due-invoice')->assertOk()
            ->assertViewHas('sales', fn ($sales) => $sales->pluck('sale_no')->all() === ['DUE-ONE', 'PARTIAL'])
            ->assertViewHas('totals', ['total' => 300.75, 'paid_amount' => 50.10, 'due_amount' => 250.65])
            ->assertSee('250.65')->assertSee('Asha')->assertDontSee('OTHER-BUSINESS');
        $this->assertSame($before, DB::table('sales')->orderBy('id')->get()->toJson());
    }

    public function test_customer_list_balance_matches_invoice_and_branch_filter(): void
    {
        $controller = app(CustomerController::class);
        $data = $controller->index(Request::create('/tenant/customers'))->getData();
        $this->assertEquals(250.65, $data['customers']->firstWhere('id', 1)->outstanding_due);
        $data = $controller->index(Request::create('/tenant/customers', 'GET', ['branch_id' => 10]))->getData();
        $this->assertEquals(100.50, $data['customers']->firstWhere('id', 1)->outstanding_due);
        $this->get('/tenant/customers/1/due-invoice?branch_id=10')->assertOk()
            ->assertViewHas('totals', fn ($totals) => $totals['due_amount'] === 100.50)
            ->assertDontSee('PARTIAL');
    }

    public function test_pdf_download_contains_valid_pdf_bytes(): void
    {
        $response = $this->get('/tenant/customers/1/due-invoice?download=1')->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringContainsString('attachment;', $response->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertStringEndsWith('%%EOF', trim($response->getContent()));
    }

    public function test_other_tenant_and_other_tenant_branch_are_rejected(): void
    {
        $this->getJson('/tenant/customers/3/due-invoice')->assertForbidden();
        $this->getJson('/tenant/customers/1/due-invoice?branch_id=20')->assertForbidden();
    }

    public function test_user_needs_sales_read_permission(): void
    {
        $this->owner->role = 'seller';
        $this->owner->setRelation('permissions', collect());
        $this->getJson('/tenant/customers/1/due-invoice')->assertForbidden();
        $this->owner->setRelation('permissions', collect([new Permission(['name' => 'view_sales'])]));
        $this->get('/tenant/customers/1/due-invoice')->assertOk()->assertDontSee('PARTIAL');
        $this->getJson('/tenant/customers/1/due-invoice?branch_id=11')->assertForbidden();
        $this->get('/tenant/customers/1/due-invoice?download=1')->assertOk()->assertHeader('Content-Type', 'application/pdf');
    }

    public function test_seller_cannot_include_another_sellers_sales_in_the_same_branch(): void
    {
        $this->sale('OTHER-SELLER', ['created_by' => 2, 'due_amount' => 900]);
        $this->owner->role = 'seller';
        $this->owner->setRelation('permissions', collect([new Permission(['name' => 'view_sales'])]));
        $this->get('/tenant/customers/1/due-invoice')->assertOk()
            ->assertViewHas('sales', fn ($sales) => $sales->pluck('sale_no')->all() === ['DUE-ONE']);
    }

    public function test_payment_updates_and_empty_invoice_are_reflected_immediately(): void
    {
        DB::table('sales')->whereIn('sale_no', ['DUE-ONE', 'PARTIAL'])->update(['due_amount' => 0]);
        $this->get('/tenant/customers/1/due-invoice')->assertOk()
            ->assertViewHas('sales', fn ($sales) => $sales->isEmpty())
            ->assertSee(__('customer_invoice.empty'));
    }

    public function test_legacy_sales_and_partially_returned_sales_use_their_current_balance(): void
    {
        $this->sale('LEGACY', ['sale_status' => null, 'payment_status' => null, 'total' => 20.20, 'due_amount' => 20.20]);
        $this->sale('RETURNED', ['payment_status' => 'returned', 'total' => 40, 'paid_amount' => 10, 'due_amount' => 30]);
        $this->get('/tenant/customers/1/due-invoice')->assertOk()
            ->assertViewHas('totals', fn ($totals) => $totals['due_amount'] === 300.85)
            ->assertSee('LEGACY')->assertSee('RETURNED');
    }

    public function test_invoice_and_due_sales_use_business_layout_and_keep_navigation_branch(): void
    {
        $this->get('/tenant/customers/1/due-invoice?branch_id=10')->assertOk()
            ->assertSee('class="sf-shell"', false)->assertSee('class="sf-topbar"', false)
            ->assertSee(route('tenant.customers.due-sales', ['customer' => 1, 'branch_id' => 10]))
            ->assertSee('due-invoice-preview');
        $saleId = DB::table('sales')->where('sale_no', 'DUE-ONE')->value('id');
        $this->get('/tenant/customers/1/due-sales?branch_id=10')->assertOk()
            ->assertViewIs('tenant.customers.due-sales')
            ->assertSee('class="sf-shell"', false)->assertSee('class="sf-topbar"', false)
            ->assertSee(route('tenant.sales.show', $saleId))
            ->assertSee('DUE-ONE')->assertDontSee('PARTIAL')->assertDontSee('QUOTE-STATUS')
            ->assertSee('100.50')
            ->assertSee(route('tenant.customers.due-invoice', ['customer' => 1, 'branch_id' => 10]));
    }

    public function test_print_view_contains_document_without_business_shell(): void
    {
        $this->get('/tenant/customers/1/due-invoice?branch_id=10&print=1')->assertOk()
            ->assertViewIs('tenant.customers.due-invoice-print')
            ->assertSee('DUE-ONE')->assertDontSee('PARTIAL')
            ->assertDontSee('class="sf-shell"', false)->assertSee('window.print()', false);
    }

    public function test_due_sales_page_has_the_same_permission_and_tenant_boundaries(): void
    {
        $this->getJson('/tenant/customers/3/due-sales')->assertForbidden();
        $this->getJson('/tenant/customers/1/due-sales?branch_id=20')->assertForbidden();
        $this->owner->role = 'seller';
        $this->owner->setRelation('permissions', collect());
        $this->getJson('/tenant/customers/1/due-sales')->assertForbidden();
        $this->owner->setRelation('permissions', collect([new Permission(['name' => 'view_sales'])]));
        $this->get('/tenant/customers/1/due-sales')->assertOk()->assertDontSee('PARTIAL');
        $this->getJson('/tenant/customers/1/due-sales?branch_id=11')->assertForbidden();
    }

    public function test_sales_flow_after_summary_with_original_dates_items_and_compact_pdf(): void
    {
        $saleId = DB::table('sales')->where('sale_no', 'DUE-ONE')->value('id');
        DB::table('products')->insert(['id' => 1, 'name' => 'Attached Fabric']);
        DB::table('sales')->where('id', $saleId)->update(['subtotal' => 100.50, 'sale_date' => '2026-10-05']);
        DB::table('sale_items')->insert([
            'sale_id' => $saleId, 'product_id' => 1, 'quantity' => 2, 'price' => 50.25, 'subtotal' => 100.50, 'input_unit_name' => 'Meter',
        ]);
        foreach (['', '?print=1'] as $suffix) {
            $response = $this->get('/tenant/customers/1/due-invoice'.$suffix)->assertOk();
            $dom = new \DOMDocument;
            @$dom->loadHTML($response->getContent());
            $xpath = new \DOMXPath($dom);
            $summary = $xpath->query('//main[contains(@class, "invoice")]')->item(0);
            $this->assertStringContainsString('250.65', $summary->textContent);
            $this->assertStringNotContainsString('Attached Fabric', $summary->textContent);
            $this->assertStringNotContainsString('DUE-ONE', $summary->textContent);
            $this->assertCount(1, $xpath->query('//section[contains(@class, "invoice-details")]//table'));
            $this->assertCount(1, $xpath->query('//table[contains(@class, "due-sales-table")]/thead'));
            $attachments = $xpath->query('//table[contains(@class, "due-sales-table")]/tbody[contains(@class, "sale-attachment")]');
            $this->assertCount(2, $attachments);
            $first = $attachments->item(0)->textContent;
            $this->assertStringContainsString('DUE-ONE', $first);
            $this->assertStringContainsString('05 Oct 2026', $first);
            $this->assertStringContainsString('Attached Fabric', $first);
            $this->assertStringContainsString('50.25', $first);
            $this->assertStringContainsString('100.50', $first);
            $this->assertStringContainsString('Meter', $first);
            $this->assertStringContainsString('PARTIAL', $attachments->item(1)->textContent);
        }
        $pdf = $this->get('/tenant/customers/1/due-invoice?download=1')->assertOk()->getContent();
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $pdf), 'One summary page followed by a shared details page for short sales.');
        $filtered = $this->get('/tenant/customers/1/due-invoice?branch_id=10&download=1')->assertOk()->getContent();
        $this->assertSame(2, preg_match_all('/\/Type\s*\/Page\b/', $filtered));
    }

    public function test_attached_sale_removes_returned_items_and_keeps_fractional_sale_units(): void
    {
        $saleId = DB::table('sales')->where('sale_no', 'DUE-ONE')->value('id');
        DB::table('products')->insert([['id' => 1, 'name' => 'Remaining Fabric'], ['id' => 2, 'name' => 'Fully Returned Fabric']]);
        DB::table('sales')->where('id', $saleId)->update(['subtotal' => 12000, 'total' => 7500, 'due_amount' => 7500]);
        DB::table('sale_items')->insert([
            ['id' => 1, 'sale_id' => $saleId, 'product_id' => 1, 'quantity' => 2000, 'price' => 5, 'subtotal' => 10000, 'input_unit_name' => 'Roll', 'conversion_factor' => 1000],
            ['id' => 2, 'sale_id' => $saleId, 'product_id' => 2, 'quantity' => 1, 'price' => 2000, 'subtotal' => 2000, 'input_unit_name' => 'Piece', 'conversion_factor' => 1],
        ]);
        DB::table('sale_return_items')->insert([['sale_item_id' => 1, 'quantity' => 500], ['sale_item_id' => 2, 'quantity' => 1]]);
        $this->get('/tenant/customers/1/due-invoice?print=1')->assertOk()
            ->assertSee('Remaining Fabric')->assertSee('1.5')->assertSee('Roll')->assertSee('7,500.00')
            ->assertDontSee('Fully Returned Fabric');
        $this->assertEquals(2000, DB::table('sale_items')->where('id', 1)->value('quantity'));
    }
}
