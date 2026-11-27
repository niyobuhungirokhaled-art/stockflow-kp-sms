<?php

namespace Tests\Unit;

use App\Http\Middleware\EnsureAccountingAccess;
use App\Models\Business;
use App\Models\Permission;
use App\Models\Plan;
use App\Models\Subscription;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class AccountingPermissionBoundaryTest extends TestCase
{
    private function actor(array $permissions, string $plan = 'Enterprise', string $role = 'accountant'): User
    {
        $business = (new Business)->setRelation('activeSubscription',
            (new Subscription(['status' => 'active']))->setRelation('plan', new Plan(['name' => $plan])));

        return (new User(['role' => $role]))->setRelation('business', $business)
            ->setRelation('permissions', collect($permissions)->map(fn ($name) => new Permission(['name' => $name])));
    }

    private function assertAccess($route, User $user, bool $allowed): void
    {
        $request = Request::create('/');
        $request->setRouteResolver(fn () => $route);
        $request->setUserResolver(fn () => $user);
        try {
            $response = app(EnsureAccountingAccess::class)->handle($request, fn () => response('allowed'));
            $this->assertTrue($allowed, $route->getName().' unexpectedly allowed');
            $this->assertSame('allowed', $response->getContent());
        } catch (HttpException $exception) {
            $this->assertFalse($allowed, $route->getName().' unexpectedly denied');
            $this->assertSame(403, $exception->getStatusCode());
        }
    }

    public function test_every_accounting_route_has_an_explicit_permission_and_enforces_it(): void
    {
        $modules = [
            'accounts' => ['view_chart_of_accounts', 'manage_chart_of_accounts'],
            'years' => ['view_financial_periods', 'manage_financial_periods'],
            'opening-balances' => ['view_opening_balances', 'manage_opening_balances'],
            'mappings' => ['view_account_mappings', 'manage_account_mappings'],
            'liabilities' => ['view_liabilities', 'manage_liabilities'],
            'receivables' => ['view_receivables', 'manage_receivables'],
            'journals' => ['view_journal_entries', 'manage_journal_entries'],
            'cash-bank' => ['view_cash_bank', 'manage_cash_bank'],
            'ledger' => ['view_general_ledger', null],
            'payables' => ['view_supplier_payments', 'manage_supplier_payments'],
            'statements' => ['view_financial_statements', null],
        ];
        $count = 0;
        foreach (Route::getRoutes() as $route) {
            if (! str_starts_with($route->getName() ?? '', 'tenant.accounting.')) {
                continue;
            }
            $count++;
            $this->assertContains(EnsureAccountingAccess::class, $route->gatherMiddleware());
            $this->assertContains(\App\Http\Middleware\EnsureAccountingBranchAccess::class, $route->gatherMiddleware());
            $name = substr($route->getName(), strlen('tenant.accounting.'));
            [$module, $action] = explode('.', $name, 2);
            $this->assertArrayHasKey($module, $modules, 'Unmapped accounting module: '.$name);
            [$view, $manage] = $modules[$module];
            $read = in_array($action, ['index', 'show', 'receipt', 'export-pdf', 'export-excel', 'export-zip', 'voucher', 'pdf', 'trial-balance', 'trial-balance.pdf', 'excel'], true);
            $permission = $read ? $view : $manage;
            if ($module === 'years' && str_ends_with($action, 'close')) {
                $permission = 'close_financial_periods';
            } elseif ($module === 'years' && str_ends_with($action, 'reopen')) {
                $permission = 'reopen_financial_periods';
            }
            $permission = match ($name) {
                'journals.reverse' => 'reverse_journal_entries',
                'journals.sync-operations' => 'sync_accounting_operations',
                'cash-bank.transfer' => 'transfer_cash_bank',
                'cash-bank.reconcile' => 'reconcile_cash_bank',
                default => $permission,
            };
            $this->assertNotNull($permission, 'Missing permission for '.$name);
            $this->assertAccess($route, $this->actor([$permission]), true);
            $this->assertAccess($route, $this->actor([]), false);
            $this->assertAccess($route, $this->actor([$permission], 'Professional'), false);
            $this->assertAccess($route, $this->actor([], role: 'business_owner'), true);
            if ($permission !== 'view_chart_of_accounts') {
                $this->assertAccess($route, $this->actor(['view_chart_of_accounts']), false);
            }
            if (! $read) {
                $this->assertAccess($route, $this->actor([$view]), false);
            }
        }
        $this->assertGreaterThan(50, $count);
    }

    public function test_manual_receivable_routes_enforce_view_and_manage_permissions(): void
    {
        foreach (['index', 'show', 'store', 'pay'] as $action) {
            $route = Route::getRoutes()->getByName('tenant.accounting.receivables.'.$action);
            $this->assertNotNull($route);
            $this->assertContains(EnsureAccountingAccess::class, $route->gatherMiddleware());
            $this->assertContains(\App\Http\Middleware\EnsureAccountingBranchAccess::class, $route->gatherMiddleware());
            $permission = in_array($action, ['index', 'show'], true) ? 'view_receivables' : 'manage_receivables';
            $this->assertAccess($route, $this->actor([$permission]), true);
            $this->assertAccess($route, $this->actor([]), false);
            $this->assertAccess($route, $this->actor([$permission], 'Professional'), false);
            $this->assertAccess($route, $this->actor(['manage_receivables']), true);
            if (in_array($action, ['store', 'pay'], true)) {
                $this->assertAccess($route, $this->actor(['view_receivables']), false);
            }
        }
    }

    public function test_financial_permissions_do_not_grant_unrelated_or_more_sensitive_actions(): void
    {
        foreach ([
            'manage_chart_of_accounts' => ['journals.store', 'payables.pay', 'opening-balances.store', 'mappings.update', 'statements.index'],
            'manage_journal_entries' => ['journals.reverse', 'journals.sync-operations', 'payables.pay', 'liabilities.store', 'ledger.index'],
            'close_financial_periods' => ['journals.reverse', 'years.reopen'],
            'manage_cash_bank' => ['cash-bank.transfer', 'cash-bank.reconcile', 'journals.index'],
            'view_cash_bank' => ['journals.index', 'journals.export-excel'],
        ] as $permission => $routes) {
            foreach ($routes as $name) {
                $route = Route::getRoutes()->getByName('tenant.accounting.'.$name);
                $this->assertNotNull($route);
                $this->assertAccess($route, $this->actor([$permission]), false);
            }
        }
    }
}
