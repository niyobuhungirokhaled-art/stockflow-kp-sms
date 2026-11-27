<?php

namespace App\Services\Tenant\Reports;

use App\Models\ServiceRequest;
use Illuminate\Support\Facades\DB;

class ServiceReportService extends BaseReportService
{
    public function getSummary(array $filters)
    {
        $businessId = auth()->user()->business_id;
        $query = ServiceRequest::where('business_id', $businessId)
                    ->where('payment_status', '!=', 'due')
                    ->where('status', 'completed');

        if (!empty($filters['user_id'])) {
            $query->whereHas('technicians', function($q) use ($filters) {
                $q->where('users.id', $filters['user_id']);
            });
            unset($filters['user_id']);
        }

        if (!empty($filters['created_by'])) {
            $query->whereHas('technicians', function($q) use ($filters) {
                $q->where('users.id', $filters['created_by']);
            });
            unset($filters['created_by']);
        }

        $query = $this->applyFilters($query, $filters, 'requested_date');
        
        $requests = $query->with(['service', 'tools'])->get();

        return [
            'total_count' => $requests->count(),
            'total_amount' => $requests->sum('paid_amount'),
            'paid_amount' => $requests->sum('paid_amount'),
            'due_amount' => $requests->sum('due_amount'),
        ];
    }
}
