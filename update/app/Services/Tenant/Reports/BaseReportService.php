<?php

namespace App\Services\Tenant\Reports;

use Illuminate\Database\Eloquent\Builder;
use Carbon\Carbon;

class BaseReportService
{
    public function applyFilters($query, array $filters, string $dateColumn = 'sale_date')
    {
        $prefix = '';
        if (str_contains($dateColumn, '.')) {
            $parts = explode('.', $dateColumn);
            array_pop($parts);
            $prefix = implode('.', $parts) . '.';
        }

        if (!empty($filters['branch_id'])) {
            $query->where($prefix . 'branch_id', $filters['branch_id']);
        }

        if (!empty($filters['created_by'])) {
            $query->where($prefix . 'created_by', $filters['created_by']);
        }

        if (!empty($filters['user_id'])) {
            $query->where($prefix . 'user_id', $filters['user_id']);
        }

        if (!empty($filters['date_range'])) {
            switch ($filters['date_range']) {
                case 'today':
                    $query->whereDate($dateColumn, Carbon::today());
                    break;
                case 'yesterday':
                    $query->whereDate($dateColumn, Carbon::yesterday());
                    break;
                case 'this_week':
                    $query->whereBetween($dateColumn, [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
                    break;
                case 'this_month':
                    $query->whereMonth($dateColumn, Carbon::now()->month)
                        ->whereYear($dateColumn, Carbon::now()->year);
                    break;
                case 'last_month':
                    $query->whereMonth($dateColumn, Carbon::now()->subMonth()->month)
                        ->whereYear($dateColumn, Carbon::now()->subMonth()->year);
                    break;
                case 'custom':
                    if (!empty($filters['from_date'])) {
                        $query->whereDate($dateColumn, '>=', $filters['from_date']);
                    }
                    if (!empty($filters['to_date'])) {
                        $query->whereDate($dateColumn, '<=', $filters['to_date']);
                    }
                    break;
            }
        }

        if (!empty($filters['has_tax'])) {
            if ($filters['has_tax'] == 'yes') {
                $query->where($prefix . 'tax', '>', 0);
            } elseif ($filters['has_tax'] == 'no') {
                $query->where(function ($q) use ($prefix) {
                    $q->whereNull($prefix . 'tax')->orWhere($prefix . 'tax', 0);
                });
            }
        }

        return $query;
    }
}
