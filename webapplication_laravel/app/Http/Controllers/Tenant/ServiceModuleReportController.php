<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Services\Tenant\Reports\ServiceModuleReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class ServiceModuleReportController extends Controller
{
    public function index(Request $request, ServiceModuleReportService $reports)
    {
        $user = $request->user();
        abort_unless($user->isBusinessOwner() || $user->hasPermission('view_reports'), 403);
        $businessId = $user->business_id;
        $filters = $request->validate([
            'report' => ['nullable', Rule::in(ServiceModuleReportService::TYPES)],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
            'start_date' => ['nullable', 'date_format:Y-m-d'],
            'end_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:start_date'],
            'status' => ['nullable', 'string', 'max:40'],
            'export' => ['nullable', Rule::in(['csv', 'pdf'])],
        ]);
        $type = $filters['report'] ?? 'requests';
        $restrictedBranch = !$user->isBusinessOwner() ? $user->branch_id : null;
        // A branch-assigned employee cannot widen scope through the URL or session.
        $branchId = $restrictedBranch ?: ($request->has('branch_id') ? ($filters['branch_id'] ?? null) : session('branch_id'));
        if ($branchId) {
            abort_unless(Branch::where('business_id', $businessId)->whereKey($branchId)->exists(), 403);
        }
        $filters['branch_id'] = $branchId;
        $statuses = match ($type) {
            'services', 'categories' => ['1', '0'],
            'requests' => ['pending', 'in_progress', 'completed', 'cancelled'],
            'commissions' => ['unpaid', 'paid'],
            'transfers' => ['pending', 'approved', 'rejected', 'completed'],
            default => [],
        };
        if (!empty($filters['status']) || ($filters['status'] ?? null) === '0') {
            abort_unless(in_array($filters['status'], $statuses, true), 422);
        }
        $available = $type !== 'commissions' || Schema::hasTable('service_staff_commissions');
        $branches = Branch::where('business_id', $businessId)->when($restrictedBranch, fn ($q) => $q->whereKey($restrictedBranch))->get();
        $columns = $totals = [];
        $count = 0;
        $rows = null;
        if ($available) {
            ['query' => $query, 'numeric' => $numeric] = $reports->query($type, $businessId, $branchId ? (int) $branchId : null, $filters);
            $count = (clone $query)->count();
            // Column names are taken from the explicit projection, including empty reports.
            $columns = $reports->columns($query);
            foreach ($numeric as $column) {
                $totals[$column] = DB::query()->fromSub(clone $query, 'report_totals')->sum($column);
            }
            $rows = $query->orderByDesc('date');
        }
        $data = compact('type', 'filters', 'statuses', 'branches', 'available', 'columns', 'totals', 'count');
        if ($request->input('export') === 'csv' && $available) {
            return response()->streamDownload(function () use ($rows, $columns) {
                $file = fopen('php://output', 'w');
                fputcsv($file, array_map(fn ($c) => __('service_reports.' . $c), $columns));
                foreach ($rows->cursor() as $row) {
                    fputcsv($file, array_map(function ($value) {
                        // Prevent spreadsheet formulas in user-provided names and notes.
                        return is_string($value) && preg_match('/^[=+@\-\t\r\n]/', $value) ? "'" . $value : $value;
                    }, array_values((array) $row)));
                }
                fclose($file);
            }, 'service-' . $type . '.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
        }
        if ($request->input('export') === 'pdf' && $available) {
            return Pdf::loadView('tenant.reports.service-module.pdf', $data + ['rows' => $rows->get()])->setPaper('a4', 'landscape')->download('service-' . $type . '.pdf');
        }
        return view('tenant.reports.service-module.index', $data + ['rows' => $rows?->paginate(25)->withQueryString()]);
    }
}
