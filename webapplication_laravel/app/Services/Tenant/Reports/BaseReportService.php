<?php

namespace App\Services\Tenant\Reports;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class BaseReportService
{
    public function excludeProformas($query, string $prefix = 'sales.')
    {
        return $query
            ->where(function ($q) use ($prefix) {
                $q->whereNull($prefix . 'sale_status')
                    ->orWhere($prefix . 'sale_status', '!=', 'proforma');
            })
            ->where(function ($q) use ($prefix) {
                $q->whereNull($prefix . 'payment_status')
                    ->orWhere($prefix . 'payment_status', '!=', 'proforma');
            });
    }

    public function excludeReturnedSales($query, string $prefix = 'sales.')
    {
        return $query
            ->where(function ($sales) use ($prefix) {
                $sales->whereNull($prefix . 'payment_status')
                    ->orWhere($prefix . 'payment_status', '!=', 'returned');
            });
    }

    protected function joinReturnedItems($query)
    {
        $returned = DB::table('sale_return_items')
            ->selectRaw('sale_item_id, SUM(quantity) as quantity, SUM(return_value) as value, SUM(quantity * unit_cost) as cost')
            ->groupBy('sale_item_id');

        return $query->leftJoinSub($returned, 'returned_items', fn ($join) => $join->on('returned_items.sale_item_id', '=', 'sale_items.id'));
    }

    public function applyFilters($query, array $filters, string $dateColumn = 'sales.sale_date')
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

        if (!empty($filters['customer_id'])) {
            $query->where($prefix . 'customer_id', $filters['customer_id']);
        }

        if (!empty($filters['payment_status']) && $filters['payment_status'] !== 'all') {
            $status = $filters['payment_status'];
            if ($status === 'unpaid') {
                $query->where(function ($q) use ($prefix) {
                    $q->where($prefix . 'payment_status', 'unpaid')
                      ->orWhere($prefix . 'payment_status', 'due');
                });
            } else {
                $query->where($prefix . 'payment_status', $status);
            }
        }

        if (!empty($filters['sale_status']) && $filters['sale_status'] !== 'all') {
            $query->where($prefix . 'sale_status', $filters['sale_status']);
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
                case 'this_year':
                    $query->whereYear($dateColumn, Carbon::now()->year);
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

        $taxFilter = $filters['tax_status'] ?? $filters['has_tax'] ?? null;
        if (!empty($taxFilter) && $taxFilter !== 'all') {
            if (in_array($taxFilter, ['with_tax', 'yes'])) {
                $query->where($prefix . 'tax', '>', 0);
            } elseif (in_array($taxFilter, ['without_tax', 'no'])) {
                $query->where(function ($q) use ($prefix) {
                    $q->whereNull($prefix . 'tax')->orWhere($prefix . 'tax', 0);
                });
            }
        }

        if (!empty($filters['supplier_id'])) {
            $query->where($prefix . 'supplier_id', $filters['supplier_id']);
        }

        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $status = $filters['status'];
            if ($status === 'unpaid') {
                $query->where(function ($q) use ($prefix) {
                    $q->where($prefix . 'status', 'unpaid')
                      ->orWhere($prefix . 'status', 'due');
                });
            } else {
                $query->where($prefix . 'status', $status);
            }
        }

        if (!empty($filters['search'])) {
            $searchTerm = '%' . trim($filters['search']) . '%';
            $query->where(function ($q) use ($prefix, $searchTerm) {
                $q->where($prefix . 'sale_no', 'like', $searchTerm)
                  ->orWhere($prefix . 'purchase_no', 'like', $searchTerm)
                  ->orWhereExists(function ($sub) use ($prefix, $searchTerm) {
                      $sub->select(DB::raw(1))
                          ->from('customers')
                          ->whereRaw('customers.id = ' . $prefix . 'customer_id')
                          ->where('customers.name', 'like', $searchTerm);
                  })
                  ->orWhereExists(function ($sub) use ($prefix, $searchTerm) {
                      $sub->select(DB::raw(1))
                          ->from('suppliers')
                          ->whereRaw('suppliers.id = ' . $prefix . 'supplier_id')
                          ->where('suppliers.name', 'like', $searchTerm);
                  })
                  ->orWhereExists(function ($sub) use ($prefix, $searchTerm) {
                      $sub->select(DB::raw(1))
                          ->from('sale_items')
                          ->join('products', 'products.id', '=', 'sale_items.product_id')
                          ->whereRaw('sale_items.sale_id = ' . $prefix . 'id')
                          ->where(function ($pQuery) use ($searchTerm) {
                              $pQuery->where('products.name', 'like', $searchTerm)
                                     ->orWhere('products.sku', 'like', $searchTerm);
                          });
                  })
                  ->orWhereExists(function ($sub) use ($prefix, $searchTerm) {
                      $sub->select(DB::raw(1))
                          ->from('purchase_items')
                          ->join('products', 'products.id', '=', 'purchase_items.product_id')
                          ->whereRaw('purchase_items.purchase_id = ' . $prefix . 'id')
                          ->where(function ($pQuery) use ($searchTerm) {
                              $pQuery->where('products.name', 'like', $searchTerm)
                                     ->orWhere('products.sku', 'like', $searchTerm);
                          });
                  });
            });
        }

        return $query;
    }
}
