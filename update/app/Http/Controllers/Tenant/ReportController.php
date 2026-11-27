<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\Tenant\Reports\SalesReportService;
use App\Services\Tenant\Reports\ProfitReportService;
use App\Services\Tenant\Reports\InventoryReportService;
use App\Services\Tenant\Reports\ExpenseReportService;
use App\Services\Tenant\Reports\ServiceReportService;
use App\Models\Sale;
use App\Models\ServiceRecord;
use App\Models\Customer;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\ProfitExport;
use App\Exports\InventoryExport;
use App\Exports\ServiceExport;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    protected $salesService;
    protected $profitService;
    protected $inventoryService;
    protected $expenseService;
    protected $serviceReportService;

    public function __construct(
        SalesReportService $salesService,
        ProfitReportService $profitService,
        InventoryReportService $inventoryService,
        ExpenseReportService $expenseService,
        ServiceReportService $serviceReportService
    ) {
        $this->salesService = $salesService;
        $this->profitService = $profitService;
        $this->inventoryService = $inventoryService;
        $this->expenseService = $expenseService;
        $this->serviceReportService = $serviceReportService;
    }

    public function dashboard(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        // Standard Admin Dashboard
        $filters = ['date_range' => 'this_month'];

        // Filter by branch ONLY if user is NOT a business owner OR if a branch is explicitly requested
        // If a business owner has a branch_id assigned, we still want to show business-wide stats on dashboard by default
        if ($user->branch_id && !$user->isBusinessOwner()) {
            $filters['branch_id'] = $user->branch_id;
        }

        if ($request->filled('branch_id')) {
            $filters['branch_id'] = $request->branch_id;
        }

        $summary = [
            'sales' => $this->salesService->getSummary($filters),
            'profit' => $this->profitService->getProfitSummary($filters),
            'expenses' => $this->expenseService->getExpenseSummary($filters),
            'inventory' => $this->inventoryService->getInventorySummary(),
            'services' => $this->serviceReportService->getSummary($filters),
        ];
        return view('tenant.dashboard', compact('summary'));
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();
        if (empty($filters['date_range'])) {
            $filters['date_range'] = 'today';
        }

        // If business owner and no branch specified, show all
        if ($user->branch_id && !$user->isBusinessOwner() && empty($filters['branch_id'])) {
            $filters['branch_id'] = $user->branch_id;
        }

        $summary = [
            'sales' => $this->salesService->getSummary($filters),
            'profit' => $this->profitService->getProfitSummary($filters),
            'expenses' => $this->expenseService->getExpenseSummary($filters),
            'inventory' => $this->inventoryService->getInventorySummary(),
            'top_products' => $this->salesService->getSalesByProduct($filters),
        ];

        $branches = auth()->user()->business->branches;

        return view('tenant.reports.index', compact('summary', 'branches', 'filters'));
    }

    public function profit(Request $request)
    {
        $filters = $request->all();
        $profitData = $this->profitService->getProfitSummary($filters);
        $branches = auth()->user()->business->branches;

        return view('tenant.reports.profit', compact('profitData', 'branches', 'filters'));
    }

    public function apiProfit(Request $request)
    {
        $filters = $request->all();
        $profitData = $this->profitService->getProfitSummary($filters);
        $topSellingProducts = $this->salesService->getSalesByProduct($filters);
        $branches = auth()->user()->business->branches;

        return response()->json([
            'profit_data' => $profitData,
            'top_selling_products' => $topSellingProducts,
            'branches' => $branches,
        ]);
    }

    public function apiSales(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();

      
        if (empty($filters['date_range'])) {
            $filters['date_range'] = 'today';
        }
            // If not a business owner, restrict to their branch
        if (!$user->isBusinessOwner()) {
            $filters['branch_id'] = $user->branch_id;
        } 
        // If business owner, they can see everything by default, 
        // but if they pass a branch_id, it will be used by the service.

        $summary = $this->salesService->getSummary($filters);
        $trend = $this->salesService->getSalesTrend($filters);
        $productBreakdown = $this->salesService->getSalesByProduct($filters);
        $statusBreakdown = $this->salesService->getStatusBreakdown($filters);
        $customerBreakdown = $this->salesService->getSalesByCustomer($filters);
        $sales = $this->salesService->getSales($filters);

        $branches = $user->business->branches;

        return response()->json([
            'status' => 'success',
            'data' => [
                'summary' => $summary,
                'trend' => $trend,
                'product_breakdown' => $productBreakdown,
                'status_breakdown' => $statusBreakdown,
                'customer_breakdown' => $customerBreakdown,
                'sales' => $sales,
                'branches' => $branches,
                'filters' => $filters
            ]
        ]);
    }

    public function apiExpenses(Request $request)
    {
      $filters = $request->all();
      $summary = $this->expenseService->getExpenseSummary($filters);
      $categoryBreakdown = $this->expenseService->getExpensesByCategory($filters);
      $branches = auth()->user()->business->branches;

      return response()->json([
        'summary' => $summary,
        'category_breakdown' => $categoryBreakdown,
        'branches' => $branches,
      ]);
    }

    public function apiAdjustments(Request $request)
    {
      $filters = $request->all();
      $movements = $this->inventoryService->getAdjustmentMovements($filters);
      
      return response()->json([
        'message' => 'Adjustments retrieved successfully',
        'data'    => $movements
      ]);
    }

    public function apiSummary(Request $request)
    {
        $user = auth()->user();
        $businessId = $user->business_id;
        $branchId = $request->get('branch_id') ?: $user->branch_id;
        $filterUserId = $request->get('user_id');

        $filters = ['date_range' => 'today'];
        if ($branchId) {
            $filters['branch_id'] = $branchId;
        }
        if ($filterUserId) {
            $filters['created_by'] = $filterUserId;
        }

     
        $serviceFilters = $filters;
        if ($filterUserId) {
            $serviceFilters['user_id'] = $filterUserId;
            unset($serviceFilters['created_by']);
        }
        $serviceSummary = $this->serviceReportService->getSummary($serviceFilters);

      
        $salesSummary = $this->salesService->getSummary($filters);

        $pendingCount = \App\Models\Sale::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->when($filterUserId, fn($q) => $q->where('created_by', $filterUserId))
            ->where('due_amount', '>', 0)
            ->count();

        // 4. Recent Activities
        // Combine sales and service records
        $recentSales = \App\Models\Sale::with(['customer', 'branch'])
            ->where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->when($filterUserId, fn($q) => $q->where('created_by', $filterUserId))
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($sale) {
                return [
                    'type' => 'product',
                    'id' => $sale->id,
                    'title' => $sale->customer?->name ?? 'Walk-in Customer',
                    'total' => (float)$sale->total,
                    'date' => $sale->sale_date ? $sale->sale_date->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                    'subtitle' => $sale->branch?->name ?? 'Main Branch',
                ];
            });

        // 5. Subscription Info
        $business = $user->business;
        $subscription = $business->activeSubscription()->with('plan')->first();
        $daysRemaining = 0;
        if ($subscription && ($subscription->end_date || $subscription->trial_ends_at)) {
            $endDate = ($subscription->status === 'trial') ? $subscription->trial_ends_at : $subscription->end_date;
            $daysRemaining = now()->diffInDays($endDate, false);
        }

        $recentServices = \App\Models\ServiceRecord::with(['service', 'branch'])
            ->where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->when($filterUserId, fn($q) => $q->where('user_id', $filterUserId))
            ->latest()
            ->take(5)
            ->get()
            ->map(function ($record) {
                return [
                    'type' => 'service',
                    'id' => $record->id,
                    'title' => $record->service?->name ?? 'Unknown Service',
                    'total' => (float)$record->total,
                    'date' => $record->service_date ? $record->service_date->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                    'subtitle' => $record->branch?->name ?? 'Main Branch',
                ];
            });

        $activities = $recentSales->concat($recentServices)
            ->sortByDesc('date')
            ->take(10)
            ->values();

        // 5. Low Stock Products
        $productQuantities = \Illuminate\Support\Facades\DB::table('product_stocks')
            ->where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->select('product_id', \Illuminate\Support\Facades\DB::raw('SUM(quantity) as total_quantity'))
            ->groupBy('product_id');

        $lowStock = \App\Models\Product::where('business_id', $businessId)
            ->leftJoinSub($productQuantities, 'pq', function ($join) {
                $join->on('products.id', '=', 'pq.product_id');
            })
            ->whereRaw('COALESCE(pq.total_quantity, 0) <= products.stock_alert_level')
            ->select('products.id', 'products.name', 'products.sku', 'products.stock_alert_level', \Illuminate\Support\Facades\DB::raw('COALESCE(pq.total_quantity, 0) as stock_quantity'))
            ->get();

        return response()->json([
            'status' => 'success',
            'data' => [
                'service_sales' => (float)$serviceSummary['total_amount'],
                'product_sales' => (float)$salesSummary['total_amount'],
                'pending_payments' => (int)$pendingCount,
                'recent_activities' => $activities,
                'low_stock_products' => $lowStock,
                'currency' => $user->business->setting?->currency ?? 'USD',
                'subscription_days_remaining' => $daysRemaining,
                'subscription_plan_name' => $subscription?->plan?->name ?? $business->plan?->name ?? 'Starter Plan',
            ]
        ]);
    }

    public function profitExportExcel(Request $request)
    {
        $filters = $request->all();
        $profitData = $this->profitService->getProfitSummary($filters);

        return Excel::download(new ProfitExport($profitData, $filters), 'profit_report_' . now()->format('Y_m_d') . '.xlsx');
    }

    public function profitExportPdf(Request $request)
    {
        $filters = $request->all();
        $profitData = $this->profitService->getProfitSummary($filters);

        // Add branch name to filters for the PDF header
        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        $pdf = Pdf::loadView('tenant.reports.exports.profit_pdf', compact('profitData', 'filters'));
        return $pdf->download('profit_report_' . now()->format('Y_m_d') . '.pdf');
    }

    public function inventory(Request $request)
    {
        $filters = $request->all();
        $summary = $this->inventoryService->getInventorySummary($filters);
        $products = $this->inventoryService->getInventoryProducts($filters);
        $branches = auth()->user()->business->branches;

        return view('tenant.reports.inventory', compact('summary', 'products', 'branches', 'filters'));
    }

    public function inventoryExportExcel(Request $request)
    {
        $filters = $request->all();
        $summary = $this->inventoryService->getInventorySummary($filters);
        $products = $this->inventoryService->getInventoryProducts($filters);

        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        return Excel::download(new InventoryExport($products, $summary, $filters), 'inventory_report_' . now()->format('Y_m_d') . '.xlsx');
    }

    public function inventoryExportPdf(Request $request)
    {
        $filters = $request->all();
        $summary = $this->inventoryService->getInventorySummary($filters);
        $products = $this->inventoryService->getInventoryProducts($filters);

        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        $pdf = Pdf::loadView('tenant.reports.exports.inventory_pdf', compact('summary', 'products', 'filters'));
        return $pdf->download('inventory_report_' . now()->format('Y_m_d') . '.pdf');
    }

    public function expenses(Request $request)
    {
        $filters = $request->all();
        $summary = $this->expenseService->getExpenseSummary($filters);
        $categoryBreakdown = $this->expenseService->getExpensesByCategory($filters);
        $branches = auth()->user()->business->branches;

        return view('tenant.reports.expenses', compact('summary', 'categoryBreakdown', 'branches', 'filters'));
    }

    public function services(Request $request)
    {
        $filters = $request->all();
        $business = auth()->user()->business;

        $query = \App\Models\ServiceRecord::where('service_records.business_id', $business->id);

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['date_range'])) {
            // Basic date range logic
            if ($filters['date_range'] == 'today') {
                $query->whereDate('service_date', today());
            } elseif ($filters['date_range'] == 'this_month') {
                $query->whereMonth('service_date', now()->month);
            }
            // ... add more if needed
        }

        $records = $query->with(['service', 'customer', 'branch'])->latest()->get();

        $summary = [
            'total_count' => $records->count(),
            'total_revenue' => $records->sum('total'),
            'total_paid' => $records->sum('paid_amount'),
            'total_due' => $records->sum('due_amount'),
        ];

        $serviceBreakdown = $records->groupBy('service_id')->map(function ($group) {
            return [
                'name' => $group->first()->service->name,
                'count' => $group->count(),
                'revenue' => $group->sum('total'),
            ];
        })->sortByDesc('revenue');

        $branches = $business->branches;

        return view('tenant.reports.services', compact('summary', 'serviceBreakdown', 'records', 'branches', 'filters'));
    }

    public function servicesExportExcel(Request $request)
    {
        $filters = $request->all();
        $this->getServicesData($filters, $records, $summary, $serviceBreakdown);

        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        return Excel::download(new ServiceExport($records, $summary, $serviceBreakdown, $filters), 'service_report_' . now()->format('Y_m_d') . '.xlsx');
    }

    public function servicesExportPdf(Request $request)
    {
        $filters = $request->all();
        $this->getServicesData($filters, $records, $summary, $serviceBreakdown);

        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        $pdf = Pdf::loadView('tenant.reports.exports.services_pdf', compact('records', 'summary', 'serviceBreakdown', 'filters'));
        return $pdf->download('service_report_' . now()->format('Y_m_d') . '.pdf');
    }

    public function adjustments(Request $request)
    {
        $filters = $request->all();
        $movements = $this->inventoryService->getAdjustmentMovements($filters);
        $branches = auth()->user()->business->branches;

        return view('tenant.reports.adjustments', compact('movements', 'branches', 'filters'));
    }

    private function getServicesData($filters, &$records, &$summary, &$serviceBreakdown)
    {
        $business = auth()->user()->business;
        $query = \App\Models\ServiceRecord::where('service_records.business_id', $business->id);

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['date_range'])) {
            if ($filters['date_range'] == 'today') {
                $query->whereDate('service_date', today());
            } elseif ($filters['date_range'] == 'this_month') {
                $query->whereMonth('service_date', now()->month);
            }
        }

        $records = $query->with(['service', 'customer', 'branch'])->latest()->get();

        $summary = [
            'total_count' => $records->count(),
            'total_revenue' => $records->sum('total'),
            'total_paid' => $records->sum('paid_amount'),
            'total_due' => $records->sum('due_amount'),
        ];

        $serviceBreakdown = $records->groupBy('service_id')->map(function ($group) {
            return [
                'name' => $group->first()->service?->name ?? 'N/A',
                'count' => $group->count(),
                'revenue' => $group->sum('total'),
            ];
        })->sortByDesc('revenue');
    }

    public function apiExecutivePulse(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();
        if (empty($filters['date_range'])) {
            $filters['date_range'] = 'today';
        }

        if (!$user->isBusinessOwner()) {
            $filters['branch_id'] = $user->branch_id;
        }

        // 1. Profit & Loss Summary
        $profit = $this->profitService->getProfitSummary($filters);

        // 2. Cash Flow (Paid vs Due) - Combined Products & Services
        $salesSummary = $this->salesService->getSummary($filters);
        $serviceSummary = $this->serviceReportService->getSummary($filters);

        $combinedCashCollected = (float)$salesSummary['paid_amount'] + (float)$serviceSummary['paid_amount'];
        $combinedTotalDue = (float)$salesSummary['due_amount'] + (float)$serviceSummary['due_amount'];

        // 3. Inventory Valuation & Low Stock
        $inventorySummary = $this->inventoryService->getInventorySummary($filters);
        $lowStockProducts = $this->inventoryService->getInventoryProducts(array_merge($filters, ['status' => 'low_stock']));
        $outOfStockProducts = $this->inventoryService->getInventoryProducts(array_merge($filters, ['status' => 'out_of_stock']));

        // 4. Staff Performance (Top Seller) - Combined Product & Service Sales
        $productSalesQuery = \App\Models\Sale::where('sales.business_id', $user->business_id)
            ->when($filters['branch_id'] ?? null, fn($q) => $q->where('sales.branch_id', $filters['branch_id']))
            ->select('created_by', 'total', 'id');
        $this->salesService->applyFilters($productSalesQuery, $filters, 'sale_date');

        $serviceSalesQuery = \App\Models\ServiceRecord::where('business_id', $user->business_id)
            ->when($filters['branch_id'] ?? null, fn($q) => $q->where('branch_id', $filters['branch_id']))
            ->select('user_id as created_by', 'total', 'id');
        $this->serviceReportService->applyFilters($serviceSalesQuery, $filters, 'service_date');

        // Use a subquery to combine both
        $combinedSales = $productSalesQuery->toBase()->unionAll($serviceSalesQuery->toBase());

        $topSeller = DB::table(DB::raw("({$combinedSales->toSql()}) as combined"))
            ->mergeBindings($combinedSales)
            ->join('users', 'users.id', '=', 'combined.created_by')
            ->select('users.name', DB::raw('SUM(combined.total) as total_sales'), DB::raw('COUNT(*) as sales_count'))
            ->groupBy('users.id', 'users.name')
            ->orderBy('total_sales', 'desc')
            ->first();

        // 5. Dead Stock (30 days no sale)
        $deadStock = $this->inventoryService->getDeadStock($filters, 30);

        return response()->json([
            'status' => 'success',
            'data' => [
                'profit_data' => $profit,
                'net_profit' => (float)$profit['net_profit'],
                'gross_profit' => (float)$profit['gross_profit'],
                'cash_collected' => $combinedCashCollected,
                'total_due' => $combinedTotalDue,
                'inventory_valuation' => (float)$inventorySummary['total_stock_value'],
                'low_stock_count' => (int)$inventorySummary['low_stock_count'],
                'out_of_stock_count' => (int)$inventorySummary['out_of_stock_count'],
                'low_stock_products' => $lowStockProducts,
                'out_of_stock_products' => $outOfStockProducts,
                'top_seller' => $topSeller,
                'dead_stock_count' => $deadStock->count(),
                'dead_stock_products' => $deadStock,
                'currency' => $user->business->setting?->currency ?? 'USD',
                'period' => $filters['date_range']
            ]
        ]);
    }

    public function apiInventory(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();

        if (empty($filters['date_range'])) {
            $filters['date_range'] = 'today';
        }

        if (!$user->isBusinessOwner()) {
            $filters['branch_id'] = $user->branch_id;
        }

        $summary = $this->inventoryService->getInventorySummary($filters);
        $products = $this->inventoryService->getInventoryProducts($filters);
        $branches = $user->business->branches;

        return response()->json([
            'status' => 'success',
            'data' => [
                'summary' => $summary,
                'items' => $products,
                'branches' => $branches,
                'filters' => $filters
            ]
        ]);
    }
}
