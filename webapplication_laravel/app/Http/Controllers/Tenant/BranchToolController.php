<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\BranchTool;
use App\Models\Branch;
use App\Exports\Tenant\BranchToolTemplateExport;
use App\Exports\Tenant\BranchToolExport;
use App\Imports\Tenant\BranchToolImport;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class BranchToolController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $business = auth()->user()->business;
        $query = BranchTool::where('business_id', $business->id)->with('branch');

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            if ($request->status === 'on_work') {
                $query->where('type', 'non-consumable')
                      ->whereHas('serviceRequests', function($q) {
                          $q->where('status', 'in_progress')
                            ->whereDate('target_date', '<=', now())
                            ->where('service_request_tools.is_returned', false);
                      });
            }
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $tools = $query->latest()->paginate(15)->withQueryString();
        $branches = $business->branches;

        return view('tenant.branch-tools.index', compact('tools', 'branches'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        $business = auth()->user()->business;
        $branches = $business->branches;

        return view('tenant.branch-tools.create', compact('branches'));
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $business = auth()->user()->business;

        $validated = $request->validate([
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')->where(function($query) use ($business) {
                    $query->where('business_id', $business->id);
                }),
            ],
            'name' => 'required|string|max:255',
            'code' => 'required|string|max:255|unique:branch_tools,code',
            'type' => 'required|in:consumable,non-consumable',
            'unit' => 'required|in:pcs,liters,meters,kg,box',
            'cost_price' => 'required|numeric|min:0',
            'stock_quantity' => 'nullable|integer|min:0',
            'condition' => 'nullable|string|max:255',
        ]);

        $validated['business_id'] = $business->id;

        if ($validated['type'] === 'consumable') {
            $validated['stock_quantity'] = $validated['stock_quantity'] ?? 0;
            $validated['condition'] = 'good';
        } else {
            $validated['stock_quantity'] = 1;
            $validated['condition'] = $validated['condition'] ?? 'good';
        }

        BranchTool::create($validated);

        return redirect()->route('tenant.branch-tools.index')
            ->with('success', 'Branch tool registered successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(BranchTool $branch_tool)
    {
        $business = auth()->user()->business;
        abort_if($branch_tool->business_id !== $business->id, 403);

        $branches = $business->branches;

        return view('tenant.branch-tools.edit', compact('branch_tool', 'branches'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, BranchTool $branch_tool)
    {
        $business = auth()->user()->business;
        abort_if($branch_tool->business_id !== $business->id, 403);

        $validated = $request->validate([
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')->where(function($query) use ($business) {
                    $query->where('business_id', $business->id);
                }),
            ],
            'name' => 'required|string|max:255',
            'code' => [
                'required',
                'string',
                'max:255',
                Rule::unique('branch_tools', 'code')->ignore($branch_tool->id),
            ],
            'type' => 'required|in:consumable,non-consumable',
            'unit' => 'required|in:pcs,liters,meters,kg,box',
            'cost_price' => 'required|numeric|min:0',
            'stock_quantity' => 'nullable|integer|min:0',
            'condition' => 'nullable|string|max:255',
        ]);

        if ($validated['type'] === 'consumable') {
            $validated['stock_quantity'] = $validated['stock_quantity'] ?? 0;
            $validated['condition'] = 'good';
        } else {
            $validated['stock_quantity'] = 1;
            $validated['condition'] = $validated['condition'] ?? 'good';
        }

        $branch_tool->update($validated);

        return redirect()->route('tenant.branch-tools.index')
            ->with('success', 'Branch tool updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(BranchTool $branch_tool)
    {
        $business = auth()->user()->business;
        abort_if($branch_tool->business_id !== $business->id, 403);

        $branch_tool->delete();

        return redirect()->route('tenant.branch-tools.index')
            ->with('success', 'Branch tool deleted successfully.');
    }

    public function downloadTemplate()
    {
        return Excel::download(new BranchToolTemplateExport, 'branch_tool_import_template.xlsx');
    }

    public function exportExcel(Request $request)
    {
        $business = auth()->user()->business;
        $query = BranchTool::where('business_id', $business->id)->with('branch');

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $tools = $query->latest()->get();

        return Excel::download(new BranchToolExport($tools), 'branch_tools_' . date('Ymd_His') . '.xlsx');
    }

    public function exportPdf(Request $request)
    {
        $business = auth()->user()->business;
        $query = BranchTool::where('business_id', $business->id)->with('branch');

        $filters = [
            'branch_name' => 'All Branches',
            'type' => $request->get('type', 'all'),
        ];

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
            $filters['branch_name'] = Branch::find($request->branch_id)?->name ?? 'N/A';
        }
        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('code', 'like', "%{$search}%");
            });
        }

        $tools = $query->latest()->get();

        $pdf = Pdf::loadView('tenant.reports.exports.tools_pdf', compact('tools', 'filters'));
        return $pdf->download('branch_tools_' . date('Ymd_His') . '.pdf');
    }

    public function importExcel(Request $request)
    {
        $business = auth()->user()->business;

        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048'],
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')->where(function($query) use ($business) {
                    $query->where('business_id', $business->id);
                }),
            ],
        ]);

        try {
            Excel::import(new BranchToolImport($request->branch_id), $request->file('file'));

            return redirect()->route('tenant.branch-tools.index')
                ->with('success', 'Branch tools imported successfully.');
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error('BranchToolImport error: ' . $e->getMessage());
            return redirect()->back()
                ->with('error', 'Error during import: ' . $e->getMessage());
        }
    }

    public function costAnalysis(Request $request)
    {
        $business = auth()->user()->business;
        $branches = $business->branches;

        $query = BranchTool::where('business_id', $business->id)->with('branch')
            ->withExists(['serviceRequests as on_work' => fn ($requests) => $requests
                ->where('service_requests.business_id', $business->id)
                ->where('status', 'in_progress')
                ->where('service_request_tools.is_returned', false)]);

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        $tools = $query->latest()->get();

        // Calculate Cost Breakdown
        $totalConsumablesCost = 0;
        $totalNonConsumablesCost = 0;
        $branchCosts = [];

        foreach ($tools as $tool) {
            $branchId = $tool->branch_id;
            $branchName = $tool->branch?->name ?? 'Unknown';

            if (!isset($branchCosts[$branchId])) {
                $branchCosts[$branchId] = [
                    'name' => $branchName,
                    'consumables' => 0,
                    'non_consumables' => 0,
                    'total' => 0,
                ];
            }

            if ($tool->type === 'consumable') {
                $cost = $tool->stock_quantity * $tool->cost_price;
                $totalConsumablesCost += $cost;
                $branchCosts[$branchId]['consumables'] += $cost;
            } else {
                $cost = $tool->cost_price;
                $totalNonConsumablesCost += $cost;
                $branchCosts[$branchId]['non_consumables'] += $cost;
            }

            $branchCosts[$branchId]['total'] += $cost;
        }

        $totalInvestment = $totalConsumablesCost + $totalNonConsumablesCost;

        return view('tenant.branch-tools.cost-analysis', compact(
            'tools',
            'branches',
            'totalConsumablesCost',
            'totalNonConsumablesCost',
            'totalInvestment',
            'branchCosts'
        ));
    }

    public function conditions(Request $request)
    {
        $business = auth()->user()->business;
        $branches = $business->branches;

        $query = BranchTool::where('business_id', $business->id)
            ->where('type', 'non-consumable')
            ->with('branch');

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('condition')) {
            $query->where('condition', $request->condition);
        }

        $this->filterToolsBySearch($query, $request);
        $tools = $query->latest()->get();

        // Calculate counts
        $goodCount = BranchTool::where('business_id', $business->id)->where('type', 'non-consumable')->where('condition', 'good')->count();
        $damagedCount = BranchTool::where('business_id', $business->id)->where('type', 'non-consumable')->where('condition', 'damaged')->count();
        $lostCount = BranchTool::where('business_id', $business->id)->where('type', 'non-consumable')->where('condition', 'lost')->count();

        return view('tenant.branch-tools.conditions', compact(
            'tools',
            'branches',
            'goodCount',
            'damagedCount',
            'lostCount'
        ));
    }

    public function exportConditionsExcel(Request $request)
    {
        $business = auth()->user()->business;
        $query = BranchTool::where('business_id', $business->id)
            ->where('type', 'non-consumable')
            ->with('branch');

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }
        if ($request->filled('condition')) {
            $query->where('condition', $request->condition);
        }

        $this->filterToolsBySearch($query, $request);
        $tools = $query->latest()->get();

        return Excel::download(new BranchToolExport($tools), 'tool_conditions_' . date('Ymd_His') . '.xlsx');
    }

    public function exportConditionsPdf(Request $request)
    {
        $business = auth()->user()->business;
        $query = BranchTool::where('business_id', $business->id)
            ->where('type', 'non-consumable')
            ->with('branch');

        $filters = [
            'branch_name' => 'All Branches',
            'type' => 'Non-Consumable',
        ];

        if ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
            $filters['branch_name'] = Branch::find($request->branch_id)?->name ?? 'N/A';
        }
        if ($request->filled('condition')) {
            $query->where('condition', $request->condition);
        }

        $this->filterToolsBySearch($query, $request);
        $tools = $query->latest()->get();
        $report_title = 'Tool Conditions Report';

        $pdf = Pdf::loadView('tenant.reports.exports.tools_pdf', compact('tools', 'filters', 'report_title'));
        return $pdf->download('tool_conditions_' . date('Ymd_His') . '.pdf');
    }

    protected function filterToolsBySearch(\Illuminate\Database\Eloquent\Builder $query, Request $request): void
    {
        $validated = $request->validate(['search' => 'nullable|string|max:150']);
        $search = trim($validated['search'] ?? '');
        if ($search !== '') {
            $query->where(function ($fields) use ($search) {
                $fields->where('name', 'like', "%{$search}%")
                    ->orWhere('code', 'like', "%{$search}%");
            });
        }
    }

    public function updateCondition(Request $request, BranchTool $branch_tool)
    {
        $business = auth()->user()->business;
        abort_if($branch_tool->business_id !== $business->id, 403);

        $request->validate([
            'condition' => 'required|in:good,damaged,lost',
        ]);

        $branch_tool->update([
            'condition' => $request->condition,
        ]);

        if ($request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => 'Tool condition updated successfully.',
            ]);
        }

        return redirect()->back()->with('success', 'Tool condition updated successfully.');
    }
}
