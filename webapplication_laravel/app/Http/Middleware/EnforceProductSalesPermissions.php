<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnforceProductSalesPermissions
{
    public function handle(Request $request, Closure $next)
    {
        $name = $request->route()?->getName() ?? '';
        $permissions = $this->permissions($name, $request->method());
        if ($permissions !== null) {
            $user = $request->user();
            abort_unless($user && collect($permissions)->contains(fn ($permission) => $user->hasPermission($permission)), 403);
        }

        return $next($request);
    }

    private function permissions(string $name, string $method): ?array
    {
        if (str_starts_with($name, 'tenant.sales.')) {
            $action = substr($name, strlen('tenant.sales.'));
            $permission = match (true) {
                in_array($action, ['create', 'store', 'catalog.products', 'catalog.customers', 'download-template'], true),
                    str_starts_with($action, 'import') => 'create_sales',
                in_array($action, ['destroy', 'bulk-delete', 'delete-all'], true) => 'delete_sales',
                $action === 'returns.store' => 'return_sales',
                in_array($action, ['edit', 'update', 'convert-proforma', 'payments.create', 'payments.store'], true) => 'edit_sales',
                !in_array($method, ['GET', 'HEAD'], true) => 'edit_sales',
                default => 'view_sales',
            };

            return ['manage_sales', $permission];
        }

        if (preg_match('/^tenant\.(categories_units|categories|units)\./', $name)) {
            return ['manage_products', 'manage_categories'];
        }

        if (preg_match('/^tenant\.(inventory|products)\./', $name)) {
            $action = substr($name, strpos($name, '.', strlen('tenant.')) + 1);
            $permission = match (true) {
                in_array($action, ['destroy', 'bulk-delete', 'delete-all'], true) => 'delete_product',
                in_array($action, ['create', 'store', 'quick-store', 'download-template', 'import', 'import-view', 'import-progress'], true) => 'create_product',
                in_array($action, ['stock-status', 'reconcile', 'mark-selected-correct'], true) => 'adjust_stock',
                in_array($action, ['edit', 'update', 'quick-update-price', 'quick-update-barcode', 'edit-description', 'description', 'update-from-excel', 'download-products-template', 'serial-setup', 'serial-setup.store', 'serials.record'], true) => 'edit_product',
                !in_array($method, ['GET', 'HEAD'], true) => 'edit_product',
                default => 'view_products',
            };

            return ['manage_products', $permission];
        }

        return null;
    }
}
