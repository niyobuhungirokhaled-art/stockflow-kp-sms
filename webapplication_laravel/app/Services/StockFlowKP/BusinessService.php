<?php

namespace App\Services\StockFlowKP;

use App\Models\Business;
use App\Models\User;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;

class BusinessService extends BaseService
{
    public function getAll($perPage = 10, $search = null, $planId = null, $subscriptionGroup = 'all')
    {
        $cutoffDate = now()->subDays(30);

        $inventoryProductScope = function ($q) {
            $q->where('products.status', 'active')
                ->where(function ($typeQuery) {
                    $typeQuery->whereNull('products.product_type')
                        ->orWhere('products.product_type', '!=', 'ingredient');
                })
                ->where(function ($branchScope) {
                    $branchScope->whereExists(function ($sub) {
                        $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                            ->from('branches')
                            ->whereColumn('branches.id', 'products.branch_id')
                            ->whereColumn('branches.business_id', 'products.business_id')
                            ->where('branches.status', 'active');
                    })->orWhereExists(function ($sub) {
                        $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                            ->from('product_stocks')
                            ->join('branches', 'branches.id', '=', 'product_stocks.branch_id')
                            ->whereColumn('product_stocks.product_id', 'products.id')
                            ->whereColumn('branches.business_id', 'products.business_id')
                            ->where('branches.status', 'active')
                            ->where('product_stocks.quantity', '>', 0);
                    });
                });
        };

        $activeSaleScope = function ($q) {
            $q->withoutProforma()
                ->whereDoesntHave('returns')
                ->where(function ($payments) {
                    $payments->whereNull('payment_status')->orWhere('payment_status', '!=', 'returned');
                });
        };

        $query = Business::subscriptionGroup($subscriptionGroup)->with(['activeSubscription.plan', 'plan', 'owner'])
            ->withCount([
                'products' => $inventoryProductScope,
                'sales' => $activeSaleScope,
                'users',
                'branches',
                'serviceRecords',
                'services',
                'sales as recent_sales_count' => function ($q) use ($cutoffDate, $activeSaleScope) {
                    $activeSaleScope($q);
                    $q->where('created_at', '>=', $cutoffDate);
                },
                'products as recent_products_count' => function ($q) use ($cutoffDate, $inventoryProductScope) {
                    $inventoryProductScope($q);
                    $q->where('products.updated_at', '>=', $cutoffDate);
                },
                'serviceRecords as recent_service_records_count' => fn ($q) => $q->where('created_at', '>=', $cutoffDate),
            ])
            ->withMax('sales', 'created_at')
            ->withMax(['products' => $inventoryProductScope], 'updated_at')
            ->withMax('serviceRecords', 'created_at')
            ->orderByDesc('recent_sales_count')
            ->orderByDesc('sales_max_created_at')
            ->orderByDesc('sales_count')
            ->orderByDesc('recent_service_records_count')
            ->orderByDesc('recent_products_count')
            ->orderByDesc('products_max_updated_at')
            ->orderByDesc('products_count')
            ->latest('id');

        if ($planId !== null) {
            $query->where('businesses.plan_id', $planId);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        $businesses = $query->paginate($perPage);

        // Enhance with Last Activity Hint
        $businesses->through(function ($business) {
            $activityDates = [
                $business->updated_at,
                $business->sales_max_created_at,
                $business->products_max_updated_at,
                $business->service_records_max_created_at,
            ];

            $lastActivity = collect($activityDates)->filter()->max();
            $business->last_activity_at = $lastActivity ? \Illuminate\Support\Carbon::parse($lastActivity) : null;
            return $business;
        });

        return $businesses;
    }

    public function getStats()
    {
        return Cache::remember('superadmin.dashboard.stats', 60, function () {

            $stats = Business::selectRaw("
            COUNT(*) as total,
            SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active,
            SUM(CASE WHEN status = 'suspended' THEN 1 ELSE 0 END) as suspended
        ")->first();

            return [
                'totalBusinesses' => (int) $stats->total,
                'activeBusinesses' => (int) $stats->active,
                'suspendedBusinesses' => (int) $stats->suspended,
            ];
        });
    }
    public function create(array $data)
    {
        return Business::create($data);
    }

    public function update(Business $business, array $data)
    {
        $business->update($data);
        return $business;
    }

    public function toggleStatus(Business $business)
    {
        $business->status = $business->status === 'active' ? 'suspended' : 'active';
        $business->save();

        return $business;
    }

    public function getById($id)
    {
        return Business::findOrFail($id);
    }

    public function delete(Business $business)
    {
        return $business->delete();
    }
}
