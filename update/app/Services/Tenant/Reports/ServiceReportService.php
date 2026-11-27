<?php

namespace App\Services\Tenant\Reports;

use App\Models\ServiceRecord;
use Illuminate\Support\Facades\DB;

class ServiceReportService extends BaseReportService
{
    public function getSummary(array $filters)
    {
        $businessId = auth()->user()->business_id;
        $query = ServiceRecord::where('business_id', $businessId);

        $query = $this->applyFilters($query, $filters, 'service_date');

        return [
            'total_count' => $query->count(),
            'total_amount' => $query->sum('total') ?? 0,
            'paid_amount' => $query->sum('paid_amount') ?? 0,
            'due_amount' => $query->sum('due_amount') ?? 0,
        ];
    }
}
