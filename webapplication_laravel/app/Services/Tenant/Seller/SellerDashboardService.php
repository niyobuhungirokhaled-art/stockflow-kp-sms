<?php

namespace App\Services\Tenant\Seller;

use App\Models\Business;
use App\Models\Customer;
use App\Models\Sale;
use App\Models\ServiceRequest;
use App\Services\Tenant\Reports\SalesReportService;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class SellerDashboardService
{
    protected $salesReportService;

    public function __construct(SalesReportService $salesReportService)
    {
        $this->salesReportService = $salesReportService;
    }

    /**
     * Get statistics for the seller's dashboard today.
     * 
     * KPI Scoping Semantics:
     * - Tenant Scoped: All metrics filter by business_id.
     * - Branch Scoped: When branchId is provided, metrics filter by branch_id.
     * - Timezone Safe: Uses business-local timezone for current calendar date comparison.
     */
    public function getStats(int $userId, int $businessId, ?int $branchId): array
    {
        // 1. Resolve business-local timezone & date
        $business = Business::find($businessId);
        $timezone = function_exists('business_setting') 
            ? business_setting('timezone', config('app.timezone', 'Africa/Dar_es_Salaam'))
            : ($business?->timezone ?? config('app.timezone', 'Africa/Dar_es_Salaam'));

        $today = Carbon::now($timezone)->toDateString();

        $filters = [
            'date_range' => 'today',
            'created_by' => $userId,
            'branch_id' => $branchId
        ];

        $todaySalesCount = Sale::where('business_id', $businessId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('created_by', $userId)
            ->whereDate('created_at', $today)
            ->count();

        $todayPaidAmount = Sale::where('business_id', $businessId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('created_by', $userId)
            ->whereDate('created_at', $today)
            ->sum('paid_amount');

        $todayServices = ServiceRequest::where('business_id', $businessId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('created_by', $userId)
            ->whereDate('created_at', $today)
            ->count();

        return [
            'today_sales' => $this->salesReportService->getSummary($filters)['total_amount'] ?? 0.00,
            'today_paid_amount' => (float) $todayPaidAmount,
            'today_sales_count' => $todaySalesCount,
            'today_services' => $todayServices,
            'total_customers' => Customer::where('business_id', $businessId)->count(),
        ];
    }

    /**
     * Get recent POS transactions for the seller.
     */
    public function getRecentTransactions(int $userId, int $businessId, int $limit = 10, ?int $branchId = null): Collection
    {
        $transactions = collect();

        Sale::where('business_id', $businessId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('created_by', $userId)
            ->latest()
            ->take($limit)
            ->get()
            ->each(function ($sale) use ($transactions) {
                $transactions->push([
                    'type' => 'Sale',
                    'no' => $sale->sale_no,
                    'customer' => $sale->customer->name ?? 'Walk-in',
                    'total' => (float)$sale->total,
                    'status' => $sale->payment_status,
                    'date' => $sale->created_at
                ]);
            });

        ServiceRequest::where('business_id', $businessId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('created_by', $userId)
            ->latest()
            ->take($limit)
            ->get()
            ->each(function ($service) use ($transactions) {
                $transactions->push([
                    'type' => 'Service',
                    'no' => $service->request_number,
                    'customer' => $service->customer->name ?? 'Walk-in',
                    'total' => (float) $service->final_customer_cost,
                    'status' => $service->status,
                    'date' => $service->created_at
                ]);
            });

        return $transactions->sortByDesc('date')->take($limit);
    }
}
