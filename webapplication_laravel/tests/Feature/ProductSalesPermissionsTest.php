<?php

namespace Tests\Feature;

use App\Http\Middleware\EnforceProductSalesPermissions;
use App\Models\{Permission, User};
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class ProductSalesPermissionsTest extends TestCase
{
    public static function accessCases(): array
    {
        return [
            ['tenant.inventory.index', 'GET', [], false],
            ['tenant.inventory.index', 'GET', ['view_inventory', 'adjust_stock'], false],
            ['tenant.inventory.index', 'GET', ['view_products'], true],
            ['tenant.inventory.index', 'GET', ['manage_products'], true],
            ['tenant.products.create', 'GET', ['view_products'], false],
            ['tenant.products.store', 'POST', ['create_product'], true],
            ['tenant.products.destroy', 'DELETE', ['view_products'], false],
            ['tenant.products.destroy', 'DELETE', ['delete_product'], true],
            ['tenant.inventory.quick-update-price', 'POST', ['view_products'], false],
            ['tenant.inventory.quick-update-price', 'POST', ['edit_product'], true],
            ['tenant.categories_units.index', 'GET', ['view_products'], false],
            ['tenant.sales.index', 'GET', [], false],
            ['tenant.sales.index', 'GET', ['create_sales', 'view_reports'], false],
            ['tenant.sales.index', 'GET', ['view_sales'], true],
            ['tenant.sales.create', 'GET', ['view_sales'], false],
            ['tenant.sales.store', 'POST', ['create_sales'], true],
            ['tenant.sales.catalog.products', 'GET', ['create_sales'], true],
            ['tenant.sales.destroy', 'DELETE', ['view_sales'], false],
            ['tenant.sales.destroy', 'DELETE', ['delete_sales'], true],
            ['tenant.sales.payments.store', 'POST', ['view_sales'], false],
            ['tenant.sales.payments.store', 'POST', ['edit_sales'], true],
            ['tenant.sales.edit', 'GET', ['view_sales'], false],
            ['tenant.sales.edit', 'GET', ['edit_sales'], true],
            ['tenant.sales.update', 'PUT', ['view_sales'], false],
            ['tenant.sales.update', 'PUT', ['edit_sales'], true],
            ['tenant.sales.store', 'POST', ['manage_sales'], true],
        ];
    }

    /** @dataProvider accessCases */
    public function test_seller_access_requires_the_permission_for_the_action(string $name, string $method, array $permissions, bool $allowed): void
    {
        $user = (new User)->forceFill(['role' => 'seller']);
        $user->setRelation('permissions', collect($permissions)->map(fn ($name) => (new Permission)->forceFill(['name' => $name])));
        $request = Request::create('/test', $method);
        $request->setUserResolver(fn () => $user);
        $request->setRouteResolver(fn () => (new Route($method, '/test', fn () => null))->name($name));
        if (!$allowed) {
            $this->expectException(HttpException::class);
            $this->expectExceptionCode(0);
        }
        $response = (new EnforceProductSalesPermissions)->handle($request, fn () => response('', 204));
        $this->assertSame(204, $response->getStatusCode());
    }

    public function test_shared_product_and_sales_routes_enforce_permissions(): void
    {
        foreach (['tenant.inventory.index', 'tenant.products.store', 'tenant.sales.index', 'tenant.sales.store'] as $name) {
            $route = app('router')->getRoutes()->getByName($name);
            $this->assertContains(EnforceProductSalesPermissions::class, $route->gatherMiddleware());
        }
    }
}
