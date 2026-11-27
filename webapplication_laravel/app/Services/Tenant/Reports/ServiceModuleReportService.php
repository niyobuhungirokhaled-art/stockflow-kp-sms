<?php

namespace App\Services\Tenant\Reports;

use Illuminate\Database\Query\Builder;
use Illuminate\Support\Facades\DB;

class ServiceModuleReportService
{
    public const TYPES = ['services', 'categories', 'images', 'requests', 'sales', 'commissions', 'tools', 'movements', 'transfers'];

    /** Every report is scoped at its owning table before any joins or filters. */
    public function query(string $type, int $businessId, ?int $branchId, array $filters = []): array
    {
        $table = match ($type) {
            'services' => 'services', 'categories' => 'service_categories', 'images' => 'service_images',
            'requests' => 'service_requests', 'sales' => 'sale_items',
            'commissions' => 'service_staff_commissions', 'tools' => 'branch_tools',
            'movements' => 'branch_tool_stock_movements', 'transfers' => 'branch_tool_transfers',
        };
        $q = DB::table($table . ' as r');
        $owner = 'r';
        $date = 'r.created_at';
        $numeric = [];
        switch ($type) {
            case 'services':
                $q->leftJoin('service_categories as c', 'c.id', '=', 'r.service_category_id');
                $columns = ['r.name as service', 'c.name as category', 'r.cost as price', 'r.status', 'r.created_at as date'];
                break;
            case 'categories':
                // Categories belong to the business; a branch filter includes categories with applicable services.
                if ($branchId) {
                    $q->whereExists(function ($sub) use ($businessId, $branchId) {
                        $sub->selectRaw('1')->from('services as s')->whereColumn('s.service_category_id', 'r.id')
                            ->where('s.business_id', $businessId)->where(fn ($b) => $b->where('s.branch_id', $branchId)->orWhereNull('s.branch_id'));
                    });
                }
                $columns = ['r.name as category', 'r.description', 'r.status', 'r.created_at as date'];
                break;
            case 'images':
                $q->join('services as s', 's.id', '=', 'r.service_id');
                $owner = 's';
                $columns = ['s.name as service', 'r.image_path', 'r.is_primary', 'r.created_at as date'];
                break;
            case 'requests':
                $q->leftJoin('services as s', 's.id', '=', 'r.service_id')->leftJoin('customers as c', 'c.id', '=', 'r.customer_id');
                $payments = DB::table('sales as sale')->where('sale.business_id', $businessId);
                $this->excludeProforma($payments);
                if ($branchId) {
                    $payments->where('sale.branch_id', $branchId);
                }
                $payments->select('sale.service_request_id')->selectRaw('SUM(sale.total) as sales_amount, SUM(sale.paid_amount) as paid_amount')
                    ->groupBy('sale.service_request_id');
                $q->leftJoinSub($payments, 'payments', 'payments.service_request_id', '=', 'r.id');
                $q->selectRaw('COALESCE(payments.sales_amount, 0) as sales_amount');
                $q->selectRaw('COALESCE(payments.paid_amount, 0) as paid_amount');
                $q->selectRaw('CASE WHEN COALESCE(payments.sales_amount, 0) > COALESCE(payments.paid_amount, 0) THEN COALESCE(payments.sales_amount, 0) - COALESCE(payments.paid_amount, 0) ELSE 0 END as due_amount');
                $numeric = ['sales_amount', 'paid_amount', 'due_amount'];
                $date = 'r.requested_date';
                $columns = ['r.request_number', 's.name as service', 'c.name as customer', 'r.status', 'r.priority', 'r.requested_date as date', 'r.target_date'];
                break;
            case 'sales':
                $q->join('sales as sale', 'sale.id', '=', 'r.sale_id')->join('services as s', 's.id', '=', 'r.service_id');
                $owner = 'sale';
                $date = 'sale.sale_date';
                $this->excludeProforma($q);
                $columns = ['sale.sale_no', 's.name as service', 'sale.sale_date as date', 'r.quantity', 'r.price', 'r.subtotal', 'r.total_cost', 'r.profit_amount'];
                $numeric = ['quantity', 'subtotal', 'total_cost', 'profit_amount'];
                break;
            case 'commissions':
                $q->join('sales as sale', 'sale.id', '=', 'r.sale_id')->leftJoin('services as s', 's.id', '=', 'r.service_id')->leftJoin('users as u', 'u.id', '=', 'r.staff_id');
                $q->where('sale.business_id', $businessId);
                $this->excludeProforma($q);
                $date = 'sale.sale_date';
                $columns = ['sale.sale_no', 's.name as service', 'u.name as staff', 'sale.sale_date as date', 'r.service_amount', 'r.commission_type', 'r.commission_rate', 'r.commission_amount', 'r.payout_status', 'r.paid_at'];
                $numeric = ['service_amount', 'commission_amount'];
                break;
            case 'tools':
                $columns = ['r.name as tool', 'r.code', 'r.type', 'r.unit', 'r.condition', 'r.stock_quantity', 'r.cost_price', 'r.created_at as date'];
                break;
            case 'movements':
                $q->leftJoin('branch_tools as t', 't.id', '=', 'r.branch_tool_id');
                $columns = ['t.name as tool', 'r.type', 'r.source', 'r.quantity', 'r.before_quantity', 'r.after_quantity', 'r.note', 'r.created_at as date'];
                break;
            case 'transfers':
                $q->leftJoin('branch_tools as t', 't.id', '=', 'r.branch_tool_id')->leftJoin('branches as f', 'f.id', '=', 'r.from_branch_id')->leftJoin('branches as dest', 'dest.id', '=', 'r.to_branch_id');
                $columns = ['t.name as tool', 'f.name as from_branch', 'dest.name as to_branch', 'r.quantity', 'r.status', 'r.created_at as date'];
                if ($branchId) {
                    $q->where(fn ($b) => $b->where('r.from_branch_id', $branchId)->orWhere('r.to_branch_id', $branchId));
                }
                break;
        }
        $q->where($owner . '.business_id', $businessId);
        if ($branchId && !in_array($type, ['categories', 'transfers'], true)) {
            $q->where(function ($b) use ($owner, $branchId, $type) {
                $b->where($owner . '.branch_id', $branchId);
                if (in_array($type, ['services', 'images'], true)) {
                    $b->orWhereNull($owner . '.branch_id');
                }
            });
        }
        if (!empty($filters['start_date'])) {
            $q->whereDate($date, '>=', $filters['start_date']);
        }
        if (!empty($filters['end_date'])) {
            $q->whereDate($date, '<=', $filters['end_date']);
        }
        if (isset($filters['status']) && $filters['status'] !== '') {
            $q->where('r.' . ($type === 'commissions' ? 'payout_status' : 'status'), $filters['status']);
        }
        $q->addSelect($columns);
        return ['query' => $q, 'numeric' => $numeric];
    }

    public function columns(Builder $query): array
    {
        return array_map(function ($column) use ($query) {
            $sql = is_string($column) ? $column : $column->getValue($query->getGrammar());
            return preg_replace('/^.*(?: as |\\.)/', '', $sql);
        }, $query->columns);
    }

    private function excludeProforma(Builder $query): void
    {
        foreach (['sale_status', 'payment_status'] as $column) {
            $query->where(fn ($q) => $q->whereNull('sale.' . $column)->orWhere('sale.' . $column, '!=', 'proforma'));
        }
    }
}
