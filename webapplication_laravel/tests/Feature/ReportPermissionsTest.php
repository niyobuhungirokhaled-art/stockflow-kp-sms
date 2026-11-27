<?php

namespace Tests\Feature;

use App\Http\Middleware\EnforceReportPermissions;
use App\Models\{Permission, User};
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ReportPermissionsTest extends TestCase
{
    public static function reports(): array
    {
        return [
            ['consolidated', 'view_consolidated_reports'],
            ['sales', 'view_sales_reports'],
            ['inventory', 'view_inventory_reports'],
            ['purchases', 'view_purchase_reports'],
            ['expenses', 'view_expense_reports'],
            ['profit', 'view_profit_loss'],
        ];
    }

    private function access(string $action, array $permissions): int
    {
        $user = (new User)->forceFill(['role' => 'seller']);
        $user->setRelation('permissions', collect($permissions)->map(fn ($name) => (new Permission)->forceFill(['name' => $name])));
        $request = Request::create('/test');
        $request->setUserResolver(fn () => $user);
        $request->setRouteResolver(fn () => (new Route('GET', '/test', fn () => null))->name('tenant.reports.'.$action));
        try {
            return (new EnforceReportPermissions)->handle($request, fn () => response('', 204))->getStatusCode();
        } catch (HttpException $exception) {
            return $exception->getStatusCode();
        }
    }

    /** @dataProvider reports */
    public function test_report_and_exports_require_their_own_permission(string $section, string $permission): void
    {
        foreach ([$section, $section.'.export-pdf', $section.'.export-excel'] as $action) {
            $this->assertSame(403, $this->access($action, []));
            $this->assertSame(403, $this->access($action, ['view_dashboard', 'view_products', 'view_sales']));
            $this->assertSame(204, $this->access($action, [$permission]));
            $this->assertSame(204, $this->access($action, ['view_reports']));
        }
    }

    public function test_sales_reports_do_not_grant_profit_or_consolidated_access(): void
    {
        $this->assertSame(403, $this->access('profit-loss', ['view_sales_reports']));
        $this->assertSame(403, $this->access('consolidated', ['view_sales_reports']));
        $this->assertSame(403, $this->access('index', ['view_sales_reports']));
        foreach (['tenant.reports.sales', 'tenant.reports.profit-loss', 'tenant.reports.consolidated.export-pdf'] as $name) {
            $this->assertContains(EnforceReportPermissions::class, app('router')->getRoutes()->getByName($name)->gatherMiddleware());
        }
    }
}
