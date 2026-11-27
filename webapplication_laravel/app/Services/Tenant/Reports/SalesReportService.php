<?php

namespace App\Services\Tenant\Reports;

use App\Models\Sale;
use App\Models\SaleItem;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class SalesReportService extends BaseReportService
{
    /**
     * Get Sales Report Summary metrics matching exact financial formulas.
     */
    public function getSalesReportSummary(array $filters): array
    {
        $businessId = auth()->user()->business_id;

        $salesQuery = Sale::query()->where('sales.business_id', $businessId);
        $this->excludeReturnedSales($this->excludeProformas($salesQuery));
        $this->applyFilters($salesQuery, $filters, 'sales.sale_date');

        $salesAgg = (clone $salesQuery)->select([
            DB::raw('COALESCE(SUM(sales.total), 0) as gross_sales'),
            DB::raw('COALESCE(SUM(sales.total - COALESCE(sales.tax, 0)), 0) as net_sales'),
            DB::raw('COALESCE(SUM(sales.tax), 0) as tax_collected'),
            DB::raw('COALESCE(SUM(sales.discount), 0) as discounts'),
            DB::raw('COALESCE(SUM(sales.paid_amount), 0) as amount_paid'),
            DB::raw('COALESCE(SUM(sales.due_amount), 0) as outstanding_balance'),
            DB::raw('COALESCE(SUM(sales.additional_charges), 0) as additional_charges'),
            DB::raw('COALESCE(SUM(' . Sale::profitAdditionalChargesSql() . '), 0) as profit_additional_charges'),
            DB::raw('COUNT(sales.id) as transactions_count'),
        ])->first();

        $itemsQuery = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->where('sales.business_id', $businessId);
        $this->joinReturnedItems($itemsQuery);
        $this->excludeReturnedSales($this->excludeProformas($itemsQuery));
        $this->applyFilters($itemsQuery, $filters, 'sales.sale_date');

        $itemsAgg = $itemsQuery->select([
            DB::raw('COALESCE(SUM(sale_items.quantity - COALESCE(returned_items.quantity, 0)), 0) as items_sold'),
            DB::raw('COALESCE(SUM(sale_items.total_cost - COALESCE(returned_items.cost, 0)), 0) as cogs'),
            DB::raw('COALESCE(SUM(sale_items.profit_amount - COALESCE(returned_items.value, 0) + COALESCE(returned_items.cost, 0)), 0) as item_gross_profit'),
        ])->first();

        return [
            'gross_sales' => (float) ($salesAgg->gross_sales ?? 0),
            'net_sales' => (float) ($salesAgg->net_sales ?? 0),
            'tax_collected' => (float) ($salesAgg->tax_collected ?? 0),
            'discounts' => (float) ($salesAgg->discounts ?? 0),
            'additional_charges' => (float) ($salesAgg->additional_charges ?? 0),
            'amount_paid' => (float) ($salesAgg->amount_paid ?? 0),
            'outstanding_balance' => (float) ($salesAgg->outstanding_balance ?? 0),
            'transactions_count' => (int) ($salesAgg->transactions_count ?? 0),
            'items_sold' => (float) ($itemsAgg->items_sold ?? 0),
            'cogs' => (float) ($itemsAgg->cogs ?? 0),
            'item_gross_profit' => (float) (($itemsAgg->item_gross_profit ?? 0) - ($salesAgg->discounts ?? 0) + ($salesAgg->profit_additional_charges ?? 0)),
        ];
    }

    /**
     * Backward-compatible getSummary method.
     */
    public function getSummary($filters)
    {
        $summary = $this->getSalesReportSummary($filters);
        return [
            'total_amount' => $summary['gross_sales'],
            'gross_sales' => $summary['gross_sales'],
            'net_sales' => $summary['net_sales'],
            'paid_amount' => $summary['amount_paid'],
            'due_amount' => $summary['outstanding_balance'],
            'total_tax' => $summary['tax_collected'],
            'total_profit' => $summary['item_gross_profit'],
            'count' => $summary['transactions_count'],
        ];
    }

    /**
     * Get Paginated Sales Transactions list.
     */
    private function salesReportQuery(array $filters)
    {
        $businessId = auth()->user()->business_id;

        $query = Sale::with([
            'customer:id,name',
            'branch:id,name',
            'creator:id,name',
            'items.product:id,name,sku,unit_id',
            'items.product.unit:id,name,short_name',
            'items.service:id,name',
        ])
        ->withSum('items', 'total_cost')
        ->withSum('items', 'subtotal')
        ->withSum('items', 'profit_amount')
        ->where('sales.business_id', $businessId);

        $this->excludeReturnedSales($this->excludeProformas($query));
        $this->applyFilters($query, $filters, 'sales.sale_date');

        return $query;
    }

    public function getSalesReport(array $filters)
    {
        return $this->salesReportQuery($filters)->latest('sales.sale_date')
            ->latest('sales.id')
            ->paginate($filters['per_page'] ?? 15)
            ->appends($filters);
    }

    /** Flat item rows keep export memory independent of invoice and result sizes. */
    public function getSalesExportRows(array $filters): \Illuminate\Support\LazyCollection
    {
        $returnedItems = DB::table('sale_return_items')->selectRaw('sale_item_id, SUM(quantity) as quantity')
            ->groupBy('sale_item_id');
        $returnedSales = DB::table('sale_return_items as ri')
            ->join('sale_returns as r', 'r.id', '=', 'ri.sale_return_id')
            ->selectRaw('r.sale_id, SUM(ri.return_value - ri.quantity * ri.unit_cost) as returned_profit')
            ->groupBy('r.sale_id');
        return DB::query()->fromSub($this->salesReportQuery($filters)->toBase(), 'report_sales')
            ->leftJoin('sale_items as item', 'item.sale_id', '=', 'report_sales.id')
            ->leftJoinSub($returnedItems, 'returned_item', fn ($join) => $join->on('returned_item.sale_item_id', '=', 'item.id'))
            ->leftJoinSub($returnedSales, 'returned_sale', fn ($join) => $join->on('returned_sale.sale_id', '=', 'report_sales.id'))
            ->leftJoin('products as product', 'product.id', '=', 'item.product_id')
            ->leftJoin('units as unit', 'unit.id', '=', 'product.unit_id')
            ->leftJoin('services as service', 'service.id', '=', 'item.service_id')
            ->leftJoin('customers as customer', 'customer.id', '=', 'report_sales.customer_id')
            ->leftJoin('branches as branch', 'branch.id', '=', 'report_sales.branch_id')
            ->select([
                'report_sales.id', 'report_sales.sale_no', 'report_sales.sale_date',
                'report_sales.total', 'report_sales.paid_amount', 'report_sales.due_amount',
                'report_sales.discount', 'report_sales.additional_charges', 'report_sales.service_request_id',
                DB::raw('COALESCE(report_sales.items_sum_profit_amount, 0) - COALESCE(returned_sale.returned_profit, 0) as items_sum_profit_amount'),
                'customer.name as customer_name', 'branch.name as branch_name',
                'product.name as product_name', 'service.name as service_name',
                'unit.short_name as unit_short_name', 'unit.name as unit_name',
                DB::raw('item.quantity - COALESCE(returned_item.quantity, 0) as quantity'),
                DB::raw('CASE WHEN item.input_quantity IS NULL THEN NULL ELSE item.input_quantity - COALESCE(returned_item.quantity, 0) / COALESCE(NULLIF(item.conversion_factor, 0), 1) END as input_quantity'),
                'item.input_unit_name', 'item.conversion_factor',
            ])
            ->orderByDesc('report_sales.sale_date')->orderByDesc('report_sales.id')->orderBy('item.id')
            ->lazy(500);
    }

    /**
     * Alias for getSalesReport.
     */
    public function getSales($filters)
    {
        return $this->getSalesReport($filters);
    }

    /**
     * Get Product Sales Analysis (Top Selling Products).
     */
    public function getSalesByProduct(array $filters, bool $rankByRevenue = false)
    {
        $businessId = auth()->user()->business_id;

        $query = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->leftJoin('products', 'products.id', '=', 'sale_items.product_id')
            ->leftJoin('services', 'services.id', '=', 'sale_items.service_id')
            ->where('sales.business_id', $businessId);
        $this->joinReturnedItems($query);

        $this->excludeReturnedSales($this->excludeProformas($query));
        $this->applyFilters($query, $filters, 'sales.sale_date');
        if ($rankByRevenue) {
            $query->whereNotNull('sale_items.product_id');
        }

        return $query->select(
            'sale_items.product_id',
            DB::raw('COALESCE(products.name, services.name) as product_name'),
            'sale_items.service_id',
            'products.sku as product_sku',
            DB::raw('MIN(sales.id) as example_sale_id'),
            DB::raw('COALESCE(SUM(sale_items.quantity - COALESCE(returned_items.quantity, 0)), 0) as quantity_sold'),
            DB::raw('COALESCE(SUM(sale_items.quantity - COALESCE(returned_items.quantity, 0)), 0) as total_quantity'),
            DB::raw('COALESCE(SUM(sale_items.subtotal - COALESCE(returned_items.quantity, 0) * sale_items.price), 0) as sales_value'),
            DB::raw('COALESCE(SUM(sale_items.subtotal - COALESCE(returned_items.quantity, 0) * sale_items.price), 0) as total_revenue'),
            DB::raw('COALESCE(SUM(sale_items.total_cost - COALESCE(returned_items.cost, 0)), 0) as total_cost'),
            DB::raw('COALESCE(SUM(sale_items.profit_amount - COALESCE(returned_items.value, 0) + COALESCE(returned_items.cost, 0)), 0) as item_gross_profit'),
            DB::raw('CASE WHEN SUM(sale_items.quantity - COALESCE(returned_items.quantity, 0)) > 0 THEN SUM(sale_items.subtotal - COALESCE(returned_items.quantity, 0) * sale_items.price) / SUM(sale_items.quantity - COALESCE(returned_items.quantity, 0)) ELSE 0 END as avg_selling_price')
        )
            ->groupBy('sale_items.product_id', 'sale_items.service_id', 'products.name', 'services.name', 'products.sku')
            ->havingRaw('SUM(sale_items.quantity - COALESCE(returned_items.quantity, 0)) > 0')
            ->orderByDesc($rankByRevenue ? 'total_revenue' : 'quantity_sold')
            ->take(10)
            ->get();
    }

    /**
     * Get Sales Trend Chart Data.
     */
    public function getSalesTrend(array $filters)
    {
        $businessId = auth()->user()->business_id;

        $query = Sale::where('sales.business_id', $businessId);
        $this->excludeReturnedSales($this->excludeProformas($query));
        $this->applyFilters($query, $filters, 'sales.sale_date');

        $range = $filters['date_range'] ?? 'this_month';

        if ($range === 'today') {
            return $query->select(
                DB::raw("DATE_FORMAT(created_at, '%H:00') as label"),
                DB::raw('COALESCE(SUM(total), 0) as gross_sales'),
                DB::raw('COALESCE(SUM(total - COALESCE(tax, 0)), 0) as net_sales'),
                DB::raw('COALESCE(SUM(tax), 0) as tax_collected'),
                DB::raw('COUNT(id) as orders_count')
            )
                ->groupBy('label')
                ->orderBy('label')
                ->get();
        }

        return $query->select(
            DB::raw('DATE(sale_date) as label'),
            DB::raw('DATE(sale_date) as date'),
            DB::raw('COALESCE(SUM(total), 0) as gross_sales'),
            DB::raw('COALESCE(SUM(total), 0) as total_sales'),
            DB::raw('COALESCE(SUM(total - COALESCE(tax, 0)), 0) as net_sales'),
            DB::raw('COALESCE(SUM(total - COALESCE(due_amount, 0)), 0) as total_amount'),
            DB::raw('COALESCE(SUM(tax), 0) as tax_collected'),
            DB::raw('COUNT(id) as orders_count')
        )
            ->groupBy('label', 'date')
            ->orderBy('label')
            ->get();
    }

    /**
     * Get Branch Performance breakdown.
     */
    public function getSalesByBranch(array $filters)
    {
        $businessId = auth()->user()->business_id;

        $query = DB::table('sales')
            ->join('branches', 'branches.id', '=', 'sales.branch_id')
            ->where('sales.business_id', $businessId);

        $this->excludeReturnedSales($this->excludeProformas($query));
        $this->applyFilters($query, $filters, 'sales.sale_date');

        return $query->select(
            'branches.id as branch_id',
            'branches.name as branch_name',
            DB::raw('COUNT(sales.id) as transactions_count'),
            DB::raw('COALESCE(SUM(sales.total), 0) as gross_sales'),
            DB::raw('COALESCE(SUM(sales.total - COALESCE(sales.tax, 0)), 0) as net_sales'),
            DB::raw('COALESCE(SUM(sales.tax), 0) as tax_collected'),
            DB::raw('COALESCE(SUM(sales.paid_amount), 0) as paid_amount'),
            DB::raw('COALESCE(SUM(sales.due_amount), 0) as outstanding_balance')
        )
            ->groupBy('branches.id', 'branches.name')
            ->orderByDesc('net_sales')
            ->get();
    }

    /**
     * Get Seller Performance breakdown.
     */
    public function getSalesBySeller(array $filters)
    {
        $businessId = auth()->user()->business_id;

        $sellerItems = DB::table('sale_items');
        $this->joinReturnedItems($sellerItems);
        $sellerItems->select('sale_items.sale_id', DB::raw('SUM(sale_items.quantity - COALESCE(returned_items.quantity, 0)) as items_sold'))
            ->groupBy('sale_items.sale_id');

        $query = DB::table('sales')
            ->join('users', 'users.id', '=', 'sales.created_by')
            ->leftJoinSub(
                $sellerItems, 'seller_items',
                fn ($join) => $join->on('seller_items.sale_id', '=', 'sales.id')
            )
            ->where('sales.business_id', $businessId);

        $this->excludeReturnedSales($this->excludeProformas($query));
        $this->applyFilters($query, $filters, 'sales.sale_date');

        return $query->select(
            'users.id as user_id',
            'users.name as seller_name',
            DB::raw('COUNT(DISTINCT sales.id) as transactions_count'),
            DB::raw('COALESCE(SUM(seller_items.items_sold), 0) as items_sold'),
            DB::raw('COALESCE(SUM(sales.total - COALESCE(sales.tax, 0)), 0) as net_sales'),
            DB::raw('COALESCE(SUM(sales.paid_amount), 0) as amount_paid')
        )
            ->groupBy('users.id', 'users.name')
            ->orderByDesc('net_sales')
            ->get();
    }

    /**
     * Get Payment Analysis Breakdown.
     */
    public function getPaymentSummary(array $filters): array
    {
        $businessId = auth()->user()->business_id;

        $query = Sale::query()->where('sales.business_id', $businessId);
        $this->excludeReturnedSales($this->excludeProformas($query));
        $this->applyFilters($query, $filters, 'sales.sale_date');

        $statusBreakdown = (clone $query)->select(
            'payment_status',
            DB::raw('COUNT(*) as count'),
            DB::raw('COALESCE(SUM(total), 0) as total_amount'),
            DB::raw('COALESCE(SUM(paid_amount), 0) as paid_amount'),
            DB::raw('COALESCE(SUM(due_amount), 0) as due_amount')
        )
            ->groupBy('payment_status')
            ->get()
            ->keyBy('payment_status');

        $methodQuery = DB::table('payments')
            ->join('sales', function ($join) {
                $join->on('payments.payable_id', '=', 'sales.id')
                    ->where('payments.payable_type', '=', Sale::class);
            })
            ->where('sales.business_id', $businessId);

        $this->excludeReturnedSales($this->excludeProformas($methodQuery));
        $this->applyFilters($methodQuery, $filters, 'sales.sale_date');

        $byMethod = $methodQuery->select(
            'payments.method',
            DB::raw('COALESCE(SUM(payments.amount), 0) as total_amount'),
            DB::raw('COUNT(payments.id) as count')
        )
            ->groupBy('payments.method')
            ->orderByDesc('total_amount')
            ->get();

        return [
            'status_breakdown' => $statusBreakdown,
            'by_method' => $byMethod,
        ];
    }
}
