<?php

namespace App\Services\Tenant\Reports;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class PurchaseReportService extends BaseReportService
{
    /**
     * Get Purchase Report Summary metrics.
     */
    public function getPurchaseReportSummary(array $filters): array
    {
        $businessId = auth()->user()->business_id;

        $purchasesQuery = Purchase::query()->where('purchases.business_id', $businessId);
        $this->applyFilters($purchasesQuery, $filters, 'purchases.purchase_date');

        $purchasesAgg = (clone $purchasesQuery)->select([
            DB::raw('COALESCE(SUM(purchases.total), 0) as gross_purchases'),
            DB::raw('COALESCE(SUM(purchases.total - COALESCE(purchases.tax, 0)), 0) as net_purchases'),
            DB::raw('COALESCE(SUM(purchases.tax), 0) as tax_paid'),
            DB::raw('COALESCE(SUM(purchases.discount), 0) as discounts_received'),
            DB::raw('COALESCE(SUM(purchases.paid_amount), 0) as amount_paid'),
            DB::raw('COALESCE(SUM(purchases.due_amount), 0) as outstanding_due'),
            DB::raw('COUNT(purchases.id) as purchases_count'),
        ])->first();

        $itemsQuery = DB::table('purchase_items')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->where('purchases.business_id', $businessId);
        $this->applyFilters($itemsQuery, $filters, 'purchases.purchase_date');

        $itemsAgg = $itemsQuery->select([
            DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as total_units_purchased'),
            DB::raw('COALESCE(SUM(purchase_items.remaining_qty), 0) as remaining_units_in_stock'),
            DB::raw('COALESCE(SUM(purchase_items.quantity - purchase_items.remaining_qty), 0) as sold_units'),
        ])->first();

        return [
            'gross_purchases' => (float) ($purchasesAgg->gross_purchases ?? 0),
            'net_purchases' => (float) ($purchasesAgg->net_purchases ?? 0),
            'tax_paid' => (float) ($purchasesAgg->tax_paid ?? 0),
            'discounts_received' => (float) ($purchasesAgg->discounts_received ?? 0),
            'amount_paid' => (float) ($purchasesAgg->amount_paid ?? 0),
            'outstanding_due' => (float) ($purchasesAgg->outstanding_due ?? 0),
            'purchases_count' => (int) ($purchasesAgg->purchases_count ?? 0),
            'total_units_purchased' => (float) ($itemsAgg->total_units_purchased ?? 0),
            'remaining_units_in_stock' => (float) ($itemsAgg->remaining_units_in_stock ?? 0),
            'sold_units' => (float) ($itemsAgg->sold_units ?? 0),
        ];
    }

    /**
     * Get Paginated Purchases list.
     */
    public function getPurchaseReport(array $filters)
    {
        $businessId = auth()->user()->business_id;

        $query = Purchase::with([
            'supplier:id,name',
            'branch:id,name',
            'creator:id,name',
            'items.product:id,name,sku'
        ])->where('purchases.business_id', $businessId);

        $this->applyFilters($query, $filters, 'purchases.purchase_date');

        return $query->latest('purchases.purchase_date')
            ->latest('purchases.id')
            ->paginate($filters['per_page'] ?? 15)
            ->appends($filters);
    }

    /**
     * Get Purchased Products analysis.
     */
    public function getPurchasedProducts(array $filters)
    {
        $businessId = auth()->user()->business_id;

        $query = DB::table('purchase_items')
            ->join('purchases', 'purchases.id', '=', 'purchase_items.purchase_id')
            ->leftJoin('products', 'products.id', '=', 'purchase_items.product_id')
            ->where('purchases.business_id', $businessId);

        $this->applyFilters($query, $filters, 'purchases.purchase_date');

        return $query->select(
            'purchase_items.product_id',
            'products.name as product_name',
            'products.sku as product_sku',
            DB::raw('COALESCE(SUM(purchase_items.quantity), 0) as quantity_purchased'),
            DB::raw('COALESCE(SUM(purchase_items.remaining_qty), 0) as remaining_units'),
            DB::raw('COALESCE(SUM(purchase_items.quantity - purchase_items.remaining_qty), 0) as units_sold'),
            DB::raw('COALESCE(SUM(purchase_items.subtotal), 0) as total_purchase_cost'),
            DB::raw('CASE WHEN SUM(purchase_items.quantity) > 0 THEN SUM(purchase_items.subtotal) / SUM(purchase_items.quantity) ELSE 0 END as avg_buy_price')
        )
            ->groupBy('purchase_items.product_id', 'products.name', 'products.sku')
            ->orderByDesc('quantity_purchased')
            ->take(10)
            ->get();
    }

    /**
     * Get Purchase Trend Chart Data.
     */
    public function getPurchaseTrend(array $filters)
    {
        $businessId = auth()->user()->business_id;

        $query = Purchase::where('purchases.business_id', $businessId);
        $this->applyFilters($query, $filters, 'purchases.purchase_date');

        $range = $filters['date_range'] ?? 'this_month';

        if ($range === 'today') {
            return $query->select(
                DB::raw("DATE_FORMAT(created_at, '%H:00') as label"),
                DB::raw('COALESCE(SUM(total), 0) as gross_purchases'),
                DB::raw('COALESCE(SUM(total - COALESCE(tax, 0)), 0) as net_purchases'),
                DB::raw('COALESCE(SUM(tax), 0) as tax_paid'),
                DB::raw('COUNT(id) as purchases_count')
            )
                ->groupBy('label')
                ->orderBy('label')
                ->get();
        }

        return $query->select(
            DB::raw('DATE(purchase_date) as label'),
            DB::raw('DATE(purchase_date) as date'),
            DB::raw('COALESCE(SUM(total), 0) as gross_purchases'),
            DB::raw('COALESCE(SUM(total - COALESCE(tax, 0)), 0) as net_purchases'),
            DB::raw('COALESCE(SUM(tax), 0) as tax_paid'),
            DB::raw('COUNT(id) as purchases_count')
        )
            ->groupBy('label', 'date')
            ->orderBy('label')
            ->get();
    }

    /**
     * Get Supplier Performance breakdown.
     */
    public function getPurchaseBySupplier(array $filters)
    {
        $businessId = auth()->user()->business_id;

        $query = DB::table('purchases')
            ->leftJoin('suppliers', 'suppliers.id', '=', 'purchases.supplier_id')
            ->where('purchases.business_id', $businessId);

        $this->applyFilters($query, $filters, 'purchases.purchase_date');

        return $query->select(
            'suppliers.id as supplier_id',
            DB::raw("COALESCE(suppliers.name, 'One-time Supplier') as supplier_name"),
            DB::raw('COUNT(purchases.id) as purchases_count'),
            DB::raw('COALESCE(SUM(purchases.total), 0) as gross_purchases'),
            DB::raw('COALESCE(SUM(purchases.total - COALESCE(purchases.tax, 0)), 0) as net_purchases'),
            DB::raw('COALESCE(SUM(purchases.paid_amount), 0) as paid_amount'),
            DB::raw('COALESCE(SUM(purchases.due_amount), 0) as due_amount')
        )
            ->groupBy('suppliers.id', 'suppliers.name')
            ->orderByDesc('net_purchases')
            ->get();
    }

    /**
     * Get Branch Purchase Performance breakdown.
     */
    public function getPurchaseByBranch(array $filters)
    {
        $businessId = auth()->user()->business_id;

        $query = DB::table('purchases')
            ->join('branches', 'branches.id', '=', 'purchases.branch_id')
            ->where('purchases.business_id', $businessId);

        $this->applyFilters($query, $filters, 'purchases.purchase_date');

        return $query->select(
            'branches.id as branch_id',
            'branches.name as branch_name',
            DB::raw('COUNT(purchases.id) as purchases_count'),
            DB::raw('COALESCE(SUM(purchases.total), 0) as gross_purchases'),
            DB::raw('COALESCE(SUM(purchases.total - COALESCE(purchases.tax, 0)), 0) as net_purchases'),
            DB::raw('COALESCE(SUM(purchases.tax), 0) as tax_paid'),
            DB::raw('COALESCE(SUM(purchases.paid_amount), 0) as paid_amount'),
            DB::raw('COALESCE(SUM(purchases.due_amount), 0) as due_amount')
        )
            ->groupBy('branches.id', 'branches.name')
            ->orderByDesc('net_purchases')
            ->get();
    }

    /**
     * Get Purchase Payment Summary.
     */
    public function getPurchasePaymentSummary(array $filters): array
    {
        $businessId = auth()->user()->business_id;

        $query = Purchase::query()->where('purchases.business_id', $businessId);
        $this->applyFilters($query, $filters, 'purchases.purchase_date');

        $statusBreakdown = (clone $query)->select(
            'status',
            DB::raw('COUNT(*) as count'),
            DB::raw('COALESCE(SUM(total), 0) as total_amount'),
            DB::raw('COALESCE(SUM(paid_amount), 0) as paid_amount'),
            DB::raw('COALESCE(SUM(due_amount), 0) as due_amount')
        )
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $methodQuery = DB::table('payments')
            ->join('purchases', function ($join) {
                $join->on('payments.payable_id', '=', 'purchases.id')
                    ->where('payments.payable_type', '=', Purchase::class);
            })
            ->where('purchases.business_id', $businessId);

        $this->applyFilters($methodQuery, $filters, 'purchases.purchase_date');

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
