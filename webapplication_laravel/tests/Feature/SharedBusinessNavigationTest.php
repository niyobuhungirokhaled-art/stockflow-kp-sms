<?php

namespace Tests\Feature;

use App\Http\Controllers\Tenant\ReportController;
use App\Models\{Business, Permission, Plan, Subscription, User};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Tests\TestCase;

class SharedBusinessNavigationTest extends TestCase
{
    public function test_workspace_tasks_menu_is_available_to_all_enterprise_team_roles(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        \Illuminate\Support\Facades\DB::purge('sqlite');
        \Illuminate\Support\Facades\Schema::create('orders', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->string('status');
        });
        \Illuminate\Support\Facades\Schema::create('purchases', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id(); $table->unsignedBigInteger('business_id'); $table->string('purchase_no')->nullable();
            $table->string('store_status'); $table->decimal('total'); $table->decimal('paid_amount');
        });
        foreach (['business_owner', 'seller', 'accountant', 'store_keeper', 'technician', 'manager', 'waiter', 'receptionist'] as $role) {
            $this->actor($role, []);
            $html = view('layouts.partials.business.sidebar')->render();
            $this->assertStringContainsString(route('tenant.workspace-tasks.index'), $html);
        }
        $user = $this->actor('seller', []);
        $user->business->activeSubscription->setRelation('plan', new Plan(['name' => 'Professional']));
        $this->assertStringNotContainsString(route('tenant.workspace-tasks.index'), view('layouts.partials.business.sidebar')->render());
    }

    private function actor(string $role, array $permissions): User
    {
        $business = (new Business)->forceFill(['id' => 1, 'name' => 'Demo', 'type' => 'pos']);
        $business->setRelation('settings', null);
        $business->setRelation('category', null);
        $business->setRelation('branches', collect());
        $business->setRelation('activeSubscription', (new Subscription(['status' => 'active']))
            ->setRelation('plan', new Plan(['name' => 'Enterprise'])));
        $user = (new User)->forceFill(['id' => 1, 'name' => 'Demo User', 'business_id' => 1, 'role' => $role]);
        $user->setRelation('business', $business);
        $user->setRelation('branch', null);
        $user->setRelation('permissions', collect($permissions)->map(fn ($name) => (new Permission)->forceFill(['name' => $name])));
        $this->actingAs($user);
        $this->app['request']->setLaravelSession($this->app['session']->driver());

        return $user;
    }

    private function dashboard(array $data = []): string
    {
        $source = str_replace("@extends('layouts.business')", '', file_get_contents(resource_path('views/tenant/dashboard.blade.php')));

        return Blade::render($source."\n@yield('content')\n@stack('scripts')", array_merge([
            'isGuestLounge' => false,
            'summary' => ['sales' => ['total_amount' => 987654321], 'profit' => ['net_profit' => 876543219]],
            'salesTrend' => collect([(object) ['date' => 'SECRET_CHART_DATE', 'total_sales' => 987654321]]),
        ], $data));
    }

    public function test_sidebar_uses_permissions_for_sellers_and_other_staff(): void
    {
        foreach (['seller', 'accountant', 'store_keeper'] as $role) {
            $this->actor($role, ['view_dashboard', 'view_products']);
            $html = view('layouts.partials.business.sidebar')->render();
            $this->assertStringContainsString(route('tenant.dashboard'), $html);
            $this->assertStringContainsString(route('tenant.inventory.index'), $html);
            $this->assertStringNotContainsString(route('tenant.expenses.index'), $html);
            $this->assertStringNotContainsString(route('tenant.sales.create'), $html);
            $this->assertStringNotContainsString(url('/seller/dashboard'), $html);
        }
    }

    public function test_manual_receivables_menu_requires_its_own_permission(): void
    {
        $this->actor('accountant', ['view_receivables']);
        $html = view('layouts.partials.business.sidebar')->render();
        $this->assertStringContainsString(route('tenant.accounting.receivables.index'), $html);
        $this->actor('accountant', ['view_general_ledger']);
        $html = view('layouts.partials.business.sidebar')->render();
        $this->assertStringNotContainsString(route('tenant.accounting.receivables.index'), $html);
    }

    public function test_inventory_only_dashboard_does_not_expose_sales_profit_or_chart_data(): void
    {
        $this->actor('seller', ['view_dashboard', 'view_products']);
        $html = $this->dashboard();
        $this->assertStringNotContainsString(__('dashboard_due.title'), $html);
        $this->assertStringNotContainsString('987,654,321', $html);
        $this->assertStringNotContainsString('876,543,219', $html);
        $this->assertStringNotContainsString('SECRET_CHART_DATE', $html);
        $this->assertStringNotContainsString(route('tenant.expenses.create'), $html);
    }

    public function test_legacy_inventory_and_report_permissions_do_not_show_product_or_sales_menus(): void
    {
        $this->actor('seller', ['view_dashboard', 'view_inventory', 'adjust_stock', 'view_reports']);
        $html = view('layouts.partials.business.sidebar')->render();
        $this->assertStringNotContainsString(route('tenant.inventory.index'), $html);
        $this->assertStringNotContainsString(route('tenant.sales.index'), $html);
        $this->assertStringNotContainsString(route('tenant.sales.create'), $html);
        $dashboard = $this->dashboard();
        $this->assertStringNotContainsString(__('messages.low_stock_alert'), strip_tags($dashboard));
        $this->assertStringNotContainsString('987,654,321', $dashboard);
    }

    public function test_owner_retains_dashboard_totals_and_shortcuts(): void
    {
        $this->actor('business_owner', []);
        $html = $this->dashboard();
        $this->assertStringContainsString('987,654,321', $html);
        $this->assertStringContainsString('876,543,219', $html);
        $this->assertStringContainsString('SECRET_CHART_DATE', $html);
        $this->assertStringContainsString(route('tenant.expenses.create'), $html);
    }

    public function test_dashboard_displays_job_title_instead_of_role_when_available(): void
    {
        $user = $this->actor('business_owner', []);
        $user->job_title = 'Director of Procurement';

        $html = $this->dashboard();

        $this->assertStringContainsString('Director of Procurement', $html);
        $this->assertStringNotContainsString(__('messages.business_owner'), $html);
    }

    public function test_sales_permission_does_not_grant_access_to_profit(): void
    {
        $this->actor('seller', ['view_dashboard', 'view_sales']);
        $html = $this->dashboard();
        $this->assertStringContainsString('987,654,321', $html);
        $this->assertStringNotContainsString('876,543,219', $html);
        $this->assertStringNotContainsString(route('tenant.products.create'), $html);
        $this->assertStringNotContainsString(route('tenant.sales.create'), $html);
    }

    public function test_outstanding_sales_card_uses_sales_permission_and_branch_link(): void
    {
        $this->actor('seller', ['view_dashboard', 'view_sales']);
        $html = $this->dashboard(['customerSalesDue' => 1234.5, 'filters' => ['branch_id' => 12]]);
        $this->assertStringContainsString(__('dashboard_due.title'), $html);
        $this->assertStringContainsString('1,234.50', $html);
        $this->assertStringContainsString(route('tenant.sales.due', ['branch_id' => 12]), $html);
    }

    public function test_staff_only_sees_the_report_menu_they_are_assigned(): void
    {
        $user = $this->actor('seller', ['view_dashboard', 'view_purchase_reports']);
        $html = view('layouts.partials.business.sidebar')->render();
        $this->assertStringContainsString('id="sidebar-reports-group"', $html);
        $this->assertStringContainsString(route('tenant.reports.purchases'), $html);

        $user->business->activeSubscription->plan->name = 'Basic';
        $html = view('layouts.partials.business.sidebar')->render();
        $this->assertStringContainsString(route('tenant.reports.purchases'), $html);
        foreach (['sales', 'inventory', 'expenses', 'profit-loss'] as $report) {
            $this->assertStringNotContainsString(route('tenant.reports.'.$report), $html);
        }
    }

    public function test_enterprise_reports_replace_profit_loss_and_respect_finance_and_hr_permissions(): void
    {
        $user = $this->actor('accountant', ['view_reports', 'view_general_ledger', 'view_financial_statements', 'view_payroll', 'view_employee_salaries', 'view_employee_loans']);
        $html = view('layouts.partials.business.sidebar')->render();
        $this->assertStringContainsString(route('tenant.accounting.ledger.bank-statement'), $html);
        $this->assertStringContainsString('id="finance-reports-submenu"', $html);
        $this->assertStringContainsString('id="hr-reports-submenu"', $html);
        $this->assertStringContainsString(__('hr.salary_report'), $html);
        $this->assertStringContainsString(__('hr.payroll_report'), $html);
        $this->assertStringContainsString(e(__('hr.employee_loans_report')), $html);
        $this->assertStringNotContainsString(route('tenant.reports.profit-loss'), $html);

        $user->business->activeSubscription->plan->name = 'Basic';
        $html = view('layouts.partials.business.sidebar')->render();
        $this->assertStringContainsString(route('tenant.reports.profit-loss'), $html);
        $this->assertStringNotContainsString(route('tenant.accounting.ledger.bank-statement'), $html);
        $this->assertStringNotContainsString('id="finance-reports-submenu"', $html);
        $this->assertStringNotContainsString('id="hr-reports-submenu"', $html);

        $this->actor('accountant', ['view_reports']);
        $html = view('layouts.partials.business.sidebar')->render();
        $this->assertStringNotContainsString(route('tenant.accounting.ledger.bank-statement'), $html);
        $this->assertStringNotContainsString('id="finance-reports-submenu"', $html);
        $this->assertStringNotContainsString('id="hr-reports-submenu"', $html);
    }

    public function test_missing_dashboard_permission_returns_landing_without_loading_reports(): void
    {
        $this->actor('seller', []);
        $view = app(ReportController::class)->dashboard(Request::create('/tenant/dashboard'));
        $this->assertSame('tenant.dashboard', $view->name());
        $this->assertTrue($view->getData()['dashboardRestricted']);
        $html = $this->dashboard($view->getData());
        $this->assertStringContainsString(__('messages.dashboard_permission_required'), $html);
        $this->assertStringNotContainsString('SECRET_CHART_DATE', $html);
    }

    public function test_duplicate_seller_routes_are_removed_and_shared_routes_exist(): void
    {
        foreach (app('router')->getRoutes() as $route) {
            $this->assertFalse(str_starts_with($route->getName() ?? '', 'seller.'));
            $this->assertFalse(str_starts_with($route->uri(), 'seller/'));
        }
        foreach (['tenant.dashboard', 'tenant.sales.index', 'tenant.sales.create', 'tenant.customers.index', 'tenant.profile.edit'] as $name) {
            $this->assertTrue(\Illuminate\Support\Facades\Route::has($name));
        }
    }

    public function test_seller_cannot_select_another_branch_on_shared_dashboard(): void
    {
        $user = $this->actor('seller', ['view_dashboard']);
        $user->branch_id = 10;
        $request = Request::create('/tenant/dashboard', 'GET', ['branch_id' => 11]);
        $request->setLaravelSession($this->app['session']->driver());
        $this->expectException(\Symfony\Component\HttpKernel\Exception\HttpException::class);
        app(ReportController::class)->dashboard($request);
    }
    public function test_loan_requests_are_accessible_outside_the_collapsed_hr_menu(): void
    {
        $this->actor('seller', ['view_employee_loans', 'view_payroll']);
        $html = view('layouts.partials.business.sidebar')->render();
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $links = $xpath->query('//a[@href="'.route('tenant.hr.loans.index').'"][not(ancestor::*[contains(@class, "collapse")])]');
        $this->assertCount(1, $links);
        $this->assertSame(0, $xpath->query('ancestor::*[contains(@class, "collapse")]', $links->item(0))->length);
        $this->assertStringContainsString(__('hr.loan_requests'), $links->item(0)->textContent);
        $user = $this->actor('seller', []);
        $ownMenu = view('layouts.partials.business.sidebar')->render();
        $this->assertStringContainsString(route('tenant.hr.loans.index'), $ownMenu);
        $this->assertStringContainsString(__('hr.my_loan_requests'), $ownMenu);
        $this->assertStringNotContainsString(route('tenant.accounting.employee-loans.index'), $ownMenu);
        $user->business->activeSubscription->setRelation('plan', new Plan(['name' => 'Professional']));
        $this->assertStringNotContainsString(route('tenant.hr.loans.index'), view('layouts.partials.business.sidebar')->render());
    }

    public function test_pending_loan_notification_counts_only_visible_pending_requests(): void
    {
        config(['database.default' => 'sqlite', 'database.connections.sqlite.database' => ':memory:']);
        \Illuminate\Support\Facades\DB::purge('sqlite');
        \Illuminate\Support\Facades\Schema::create('employee_loans', function (\Illuminate\Database\Schema\Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('status');
        });
        \Illuminate\Support\Facades\DB::table('employee_loans')->insert([
            ['business_id' => 1, 'branch_id' => 10, 'status' => 'pending_approval'],
            ['business_id' => 1, 'branch_id' => 10, 'status' => 'pending_approval'],
            ['business_id' => 1, 'branch_id' => 10, 'status' => 'active'],
            ['business_id' => 1, 'branch_id' => 10, 'status' => 'completed'],
            ['business_id' => 1, 'branch_id' => 10, 'status' => 'rejected'],
            ['business_id' => 1, 'branch_id' => 11, 'status' => 'pending_approval'],
            ['business_id' => 2, 'branch_id' => 10, 'status' => 'pending_approval'],
        ]);
        $user = $this->actor('accountant', ['disburse_employee_loans']);
        $user->branch_id = 10;
        $user->setRelation('managedBranches', collect());
        $badgeCount = function () {
            $dom = new \DOMDocument;
            @$dom->loadHTML(view('layouts.partials.business.sidebar')->render());
            $xpath = new \DOMXPath($dom);
            $loanBadge = $xpath->query('//a[@href="'.route('tenant.accounting.employee-loans.index').'"]/small[contains(@class, "sf-badge-danger") and not(contains(@style, "display:none"))]');
            $groupBadge = $xpath->query('//a[@href="#sidebar-accounting-group"]/small');
            return [$loanBadge->length ? trim($loanBadge->item(0)->textContent) : null,
                $groupBadge->length ? trim($groupBadge->item(0)->textContent) : null];
        };
        $this->assertSame(['2', '2'], $badgeCount());
        \Illuminate\Support\Facades\DB::table('employee_loans')->where('business_id', 1)->where('branch_id', 10)
            ->where('status', 'pending_approval')->update(['status' => 'active']);
        $this->assertSame([null, null], $badgeCount());
        $this->actor('accountant', ['view_employee_loans']);
        $this->assertStringNotContainsString(route('tenant.accounting.employee-loans.index'), view('layouts.partials.business.sidebar')->render());
    }

}
