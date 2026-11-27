<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Expense;
use App\Services\Tenant\Accounting\AccountingAccess;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ExpenseAnalysisController extends Controller
{
    public function index(Request $request, AccountingAccess $access)
    {
        $user = $request->user();
        abort_unless($access->availableTo($user), 403);

        $branches = Branch::where('business_id', $user->business_id)
            ->when(! $user->isBusinessOwner(), fn ($q) => $q->whereIn('id', $user->assignedBranchIds()))
            ->where('status', 'active')->orderBy('name')->get();
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'branch_id' => ['nullable', 'integer', Rule::in($branches->modelKeys())],
        ]);
        $from = $filters['from'] ?? now()->startOfMonth()->toDateString();
        $to = $filters['to'] ?? now()->toDateString();
        if ($from > $to) {
            throw \Illuminate\Validation\ValidationException::withMessages(['to' => __('validation.after_or_equal', ['attribute' => __('expense_analysis.to'), 'date' => __('expense_analysis.from')])]);
        }
        $branchId = $filters['branch_id'] ?? null;
        $query = Expense::reportingCosts()->where('business_id', $user->business_id)
            ->whereNull('reversed_at')
            ->where('expense_date', '>=', $from)->where('expense_date', '<', \Carbon\Carbon::parse($to)->addDay()->toDateString())
            ->when(! $user->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $user->assignedBranchIds()))
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $categories = (clone $query)->select('category')->selectRaw('SUM(amount) as total, COUNT(*) as count')
            ->groupBy('category')->orderByDesc('total')->get();
        $total = (float) $categories->sum('total');
        $count = (int) $categories->sum('count');
        $start = \Carbon\Carbon::parse($from)->startOfDay();
        $end = \Carbon\Carbon::parse($to)->startOfDay();
        $daily = $start->diffInDays($end) <= 62;
        $dailyTotals = (clone $query)->select('expense_date')->selectRaw('SUM(amount) as total')
            ->groupBy('expense_date')->orderBy('expense_date')->get();
        $trend = $dailyTotals->groupBy(fn ($row) => \Carbon\Carbon::parse($row->expense_date)->format($daily ? 'Y-m-d' : 'Y-m'))
            ->map(fn ($rows) => (float) $rows->sum('total'));
        $periodStart = $daily ? $start->copy() : $start->copy()->startOfMonth();
        $periodEnd = $daily ? $end->copy() : $end->copy()->startOfMonth();
        if ($daily || $periodStart->diffInMonths($periodEnd) <= 36) {
            $filled = collect();
            for ($day = $periodStart->copy(); $day->lte($periodEnd); $daily ? $day->addDay() : $day->addMonth()) {
                $key = $day->format($daily ? 'Y-m-d' : 'Y-m');
                $filled->put($key, $trend->get($key, 0.0));
            }
            $trend = $filled;
        }
        $expenses = (clone $query)->with('branch:id,name')->orderByDesc('expense_date')->orderByDesc('id')
            ->paginate(15)->withQueryString();

        return view('tenant.reports.expense-analysis', compact('branches', 'from', 'to', 'branchId', 'categories', 'total', 'count', 'expenses', 'trend', 'daily'));
    }
}
