<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnforceReportPermissions
{
    public function handle(Request $request, Closure $next)
    {
        $action = substr($request->route()->getName(), strlen('tenant.reports.'));
        $section = explode('.', $action)[0];
        $permission = match ($section) {
            'consolidated' => 'view_consolidated_reports',
            'sales', 'returns' => 'view_sales_reports',
            'inventory', 'adjustments' => 'view_inventory_reports',
            'purchases' => 'view_purchase_reports',
            'expenses', 'expense-analysis' => 'view_expense_reports',
            'profit', 'profit-loss' => 'view_profit_loss',
            'hotel' => 'view_occupancy_reports',
            default => 'view_reports',
        };
        $user = $request->user();
        abort_unless($user && ($user->hasPermission('view_reports') || $user->hasPermission($permission)), 403);

        return $next($request);
    }
}
