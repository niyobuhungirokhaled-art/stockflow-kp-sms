<?php

namespace App\Services\Tenant\Seller;

use App\Models\Sale;
use App\Models\ServiceRecord;
use App\Models\Customer;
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
     */
    public function getStats(int $userId, int $businessId, ?int $branchId): array
    {
        $filters = [
            'date_range' => 'today',
            'created_by' => $userId,
            'branch_id' => $branchId
        ];

        return [
            'today_sales' => $this->salesReportService->getSummary($filters)['total_amount'],
            'today_service_revenue' => ServiceRecord::where('business_id', $businessId)
                ->where('user_id', $userId)
                ->whereDate('service_date', Carbon::today())
                ->sum('total'),
            'today_services' => ServiceRecord::where('business_id', $businessId)
                ->where('user_id', $userId)
                ->whereDate('service_date', Carbon::today())
                ->count(),
            'total_customers' => Customer::where('business_id', $businessId)->count(),
        ];
    }

    /**
     * Get recent transactions (Sale & Service) for the seller.
     */
    public function getRecentTransactions(int $userId, int $businessId, int $limit = 10): Collection
    {
        $transactions = collect();

        Sale::where('business_id', $businessId)
            ->where('created_by', $userId)
            ->latest()
            ->take($limit)
            ->get()
            ->each(function ($sale) use ($transactions) {
                $transactions->push([
                    'type' => 'Sale',
                    'no' => $sale->sale_no,
                    'customer' => $sale->customer->name ?? 'Walk-in',
                    'total' => $sale->total,
                    'status' => $sale->payment_status,
                    'date' => $sale->created_at
                ]);
            });

        ServiceRecord::where('business_id', $businessId)
            ->where('user_id', $userId)
            ->latest()
            ->take($limit)
            ->get()
            ->each(function ($service) use ($transactions) {
                $transactions->push([
                    'type' => 'Service',
                    'no' => $service->id,
                    'customer' => $service->customer->name ?? 'Walk-in',
                    'total' => $service->total,
                    'status' => $service->due_amount > 0 ? 'partial' : 'paid',
                    'date' => $service->created_at
                ]);
            });

        return $transactions->sortByDesc('date')->take($limit);
    }
}
