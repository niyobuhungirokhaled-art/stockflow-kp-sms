<?php

namespace App\Services\Tenant\Reports;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;

class SalesReportService extends BaseReportService
{
    public function getSummary($filters)
    {
        $businessId = auth()->user()->business_id;
        
        $baseQuery = Sale::where('business_id', $businessId);
        $this->applyFilters($baseQuery, $filters);

        // Fetch aggregate values in a single select query
        $salesData = (clone $baseQuery)->select([
            DB::raw('SUM(total - COALESCE(tax, 0)) as total_amount'),
            DB::raw('SUM(paid_amount) as paid_amount'),
            DB::raw('SUM(due_amount) as due_amount'),
            DB::raw('SUM(tax) as total_tax'),
            DB::raw('COUNT(*) as count')
        ])->first();

        // Optimized Profit Query using Direct INNER JOIN
        $totalProfitQuery = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.business_id', $businessId);
        
        $this->applyFilters($totalProfitQuery, $filters, 'sales.sale_date');

        $totalProfit = $totalProfitQuery->sum('sale_items.profit_amount');

        return [
            'total_amount' => (float) ($salesData->total_amount ?? 0),
            'paid_amount' => (float) ($salesData->paid_amount ?? 0),
            'due_amount' => (float) ($salesData->due_amount ?? 0),
            'total_tax' => (float) ($salesData->total_tax ?? 0),
            'total_profit' => (float) ($totalProfit ?? 0),
            'count' => (int) ($salesData->count ?? 0),
        ];
    }

    public function getSalesTrend($filters)
    {
        $businessId = auth()->user()->business_id;
        $query = Sale::where('business_id', $businessId);
        $this->applyFilters($query, $filters);

        return $query->select(
            DB::raw('DATE(sale_date) as date'),
            DB::raw('SUM(total) as total_sales'),
            DB::raw('SUM(total - due_amount) as total_amount')
        )
            ->groupBy('date')
            ->orderBy('date')
            ->get();
    }

    public function getSalesByProduct($filters)
    {
        $businessId = auth()->user()->business_id;
        
        $query = SaleItem::query()
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->join('products', 'products.id', '=', 'sale_items.product_id')
            ->where('sales.business_id', $businessId);

        $this->applyFilters($query, $filters, 'sales.sale_date');

        return $query->select(
            'sale_items.product_id',
            'products.name as product_name',
            'products.status as status',
            DB::raw('SUM(sale_items.quantity) as total_quantity'),
            DB::raw('SUM(sale_items.subtotal) as total_revenue'),
            DB::raw('SUM(sale_items.profit_amount) as total_profit'),
            DB::raw('(SELECT SUM(quantity) FROM product_stocks WHERE product_id = sale_items.product_id) as stock_level')
        )
            ->groupBy('sale_items.product_id', 'products.name', 'products.status')
            ->orderBy('total_revenue', 'desc')
            ->take(15)
            ->get();
    }

    public function getStatusBreakdown($filters)
    {
        $businessId = auth()->user()->business_id;
        $query = Sale::where('business_id', $businessId);
        $this->applyFilters($query, $filters);

        return $query->select(
            'payment_status',
            DB::raw('COUNT(*) as count'),
            DB::raw('SUM(total) as total')
        )
            ->groupBy('payment_status')
            ->get();
    }

    public function getSalesByCustomer($filters)
    {
        $businessId = auth()->user()->business_id;
        $query = Sale::where('business_id', $businessId)->whereNotNull('customer_id');
        $this->applyFilters($query, $filters);

        return $query->select(
            'customer_id',
            DB::raw('SUM(total) as total_amount'),
            DB::raw('COUNT(*) as sales_count')
        )
            ->with('customer:id,name')
            ->groupBy('customer_id')
            ->orderBy('total_amount', 'desc')
            ->take(10)
            ->get();
    }

    public function getSales($filters)
    {
        $businessId = auth()->user()->business_id;
        $query = Sale::with(['customer:id,name', 'branch:id,name', 'items.product:id,name', 'creator:id,name'])
            ->where('business_id', $businessId);
        
        $this->applyFilters($query, $filters);

        return $query->latest('sale_date')->paginate($filters['per_page'] ?? 15);
    }
}
