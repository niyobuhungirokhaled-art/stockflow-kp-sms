<?php

namespace App\Services\StockFlowKP;

use App\Models\Business;
use App\Models\User;
use App\Models\Payment;
use Illuminate\Support\Facades\Cache;

class BusinessService extends BaseService
{
    public function getAll($perPage = 10, $search = null)
    {
        $query = Business::with(['activeSubscription', 'plan', 'owner'])
            ->withCount(['products', 'sales', 'users', 'branches', 'serviceRecords', 'services'])
            ->latest();

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $businesses = $query->paginate($perPage);

        // Enhance with Last Activity Hint
        $businesses->through(function ($business) {
            $activityDates = [
                $business->updated_at,
                \App\Models\Sale::where('business_id', $business->id)->max('created_at'),
                \App\Models\Product::where('business_id', $business->id)->max('updated_at'),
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
