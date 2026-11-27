<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Services\Tenant\Reports\SalesReportService;
use App\Services\Tenant\Reports\PurchaseReportService;
use App\Services\Tenant\Reports\ProfitReportService;
use App\Services\Tenant\Reports\InventoryReportService;
use App\Services\Tenant\Reports\InventoryValueService;
use App\Services\Tenant\Reports\ExpenseReportService;
use App\Services\Tenant\Reports\ServiceReportService;
use App\Models\Sale;
use App\Models\Customer;
use Carbon\Carbon;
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

    public function consolidatedDashboard(Request $request)
    {
        $user = auth()->user();
        abort_unless($user->isBusinessOwner() || ($user->isManager() && $user->hasPermission('view_dashboard')), 403);
        $branches = $user->business->branches()->where('status', 'active')->get();
        if ($branches->count() < 2) {
            $request->session()->forget('dashboard_consolidated');
            return redirect()->route('tenant.dashboard');
        }
        $request->validate([
            'date_range' => 'nullable|in:today,yesterday,this_week,this_month,last_month,custom',
            'start_date' => 'required_if:date_range,custom|nullable|date',
            'end_date' => 'required_if:date_range,custom|nullable|date|after_or_equal:start_date',
        ]);
        app()->setLocale($request->get('lang', 'en'));
        $data = $this->getConsolidatedReportData($request);
        $data = array_merge($data, $this->onlineBranchUsers($user));
        $request->session()->put('dashboard_consolidated', true);
        $data['expenseReminders'] = app(\App\Services\Tenant\Accounting\DeferredExpenseService::class)->reminders($user);
        return view('tenant.dashboard_consolidated', $data);
    }

    private function onlineBranchUsers(\App\Models\User $user): array
    {
        if (! $user->isBusinessOwner() || ! $user->business_id || ! \Illuminate\Support\Facades\Schema::hasColumn('users', 'last_seen_at')) {
            return [
                'onlineBranchUsers' => collect(),
                'totalBusinessUsersCount' => 0,
            ];
        }

        $baseQuery = \App\Models\User::query()
            ->where('business_id', $user->business_id)
            ->where('status', 'active')
            ->whereNotIn('role', ['super_admin', 'customer']);

        $totalBusinessUsersCount = (clone $baseQuery)->count();
        $relations = ['branch:id,name'];
        if (\Illuminate\Support\Facades\Schema::hasTable('branch_user')) {
            $relations[] = 'managedBranches:id,name';
        }

        $onlineBranchUsers = (clone $baseQuery)
            ->with($relations)
            ->where('last_seen_at', '>=', now()->subMinutes(5))
            ->orderByDesc('last_seen_at')
            ->get(['id', 'business_id', 'branch_id', 'name', 'role', 'job_title', 'profile_image', 'last_seen_at']);

        return compact('onlineBranchUsers', 'totalBusinessUsersCount');
    }

    public function dashboard(Request $request)
    {
        $user = auth()->user();
        if (!$user->hasPermission('view_dashboard')) {
            return view('tenant.dashboard', ['dashboardRestricted' => true, 'isGuestLounge' => false]);
        }

        if ($request->session()->get('dashboard_consolidated')) {
            $user = auth()->user();
            if (($user->isBusinessOwner() || ($user->isManager() && $user->hasPermission('view_dashboard')))
                && $user->business->branches()->where('status', 'active')->count() > 1) {
                return redirect()->route('tenant.dashboard.consolidated');
            }
            $request->session()->forget('dashboard_consolidated');
        }
        $user = auth()->user();
        $business = $user->business;

        // Standard Admin Dashboard - Date Range Filter (Default: this_month)
        $selectedDateRange = $request->get('date_range', 'this_month');
        $validRanges = ['today', 'yesterday', 'this_week', 'this_month', 'last_month', 'this_year', 'all'];
        if (!in_array($selectedDateRange, $validRanges)) {
            $selectedDateRange = 'this_month';
        }
        $filters = ['date_range' => $selectedDateRange];

        // Filter by branch from session if available
        if (session()->has('branch_id')) {
            $filters['branch_id'] = session('branch_id');
        } elseif ($user->branch_id && !$user->isBusinessOwner()) {
            $filters['branch_id'] = $user->branch_id;
        }

        if (!$user->isBusinessOwner() && !$user->isManager()) {
            abort_unless($user->branch_id, 403, 'No branch has been assigned to your account.');
            abort_if($request->filled('branch_id') &&
                (!is_scalar($request->branch_id) || (string) $request->branch_id !== (string) $user->branch_id),
                403, 'You cannot access this branch.');
            $filters['branch_id'] = $user->branch_id;
        } elseif ($request->filled('branch_id')) {
            $filters['branch_id'] = $request->branch_id;
        }

        if (isset($filters['branch_id'])) {
            $request->validate(['branch_id' => 'nullable|integer']);
            abort_unless($business->branches()->whereKey($filters['branch_id'])->exists(), 403);
        }

        $businessId = $business->id ?? 0;
        $branchId = $filters['branch_id'] ?? null;
        $salesFilters = $filters;
        if ($user->isSeller()) {
            $salesFilters['created_by'] = $user->id;
        }

        $summary = [
            'sales' => $this->salesService->getSummary($salesFilters),
            'profit' => $this->profitService->getProfitSummary($filters),
            'expenses' => $this->expenseService->getExpenseSummary($filters),
            'inventory' => $this->inventoryService->getInventorySummary($filters),
            'services' => $this->serviceReportService->getSummary($filters),
        ];

        // New Month Intelligence & Sales Comparatives
        $locale = app()->getLocale();
        $now = now()->locale($locale);
        $isNewMonth = $now->day <= 7;
        $currentMonthName = $now->translatedFormat('F Y');
        $currentMonthShort = $now->translatedFormat('M');
        $previousMonthName = $now->copy()->subMonth()->locale($locale)->translatedFormat('F Y');
        $previousMonthShort = $now->copy()->subMonth()->locale($locale)->translatedFormat('M');

        // This Month sales explicitly
        $thisMonthSalesFilter = array_merge($salesFilters, ['date_range' => 'this_month']);
        $thisMonthSales = ($selectedDateRange === 'this_month')
            ? $summary['sales']
            : $this->salesService->getSummary($thisMonthSalesFilter);

        // Last Month sales
        $lastMonthSalesFilter = array_merge($salesFilters, ['date_range' => 'last_month']);
        $lastMonthSales = ($selectedDateRange === 'last_month')
            ? $summary['sales']
            : $this->salesService->getSummary($lastMonthSalesFilter);

        // Today's sales
        $todaySalesFilter = array_merge($salesFilters, ['date_range' => 'today']);
        $todaySales = ($selectedDateRange === 'today')
            ? $summary['sales']
            : $this->salesService->getSummary($todaySalesFilter);

        // All Time Total Sales
        $allTimeSalesTotal = Sale::withoutProforma()->withoutFullyReturned()
            ->where('business_id', $businessId)
            ->when($user->isSeller(), fn($q) => $q->where('created_by', $user->id))
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->sum('total');

        $thisMonthSalesCount = Sale::withoutProforma()->withoutFullyReturned()
            ->where('business_id', $businessId)
            ->when($user->isSeller(), fn($q) => $q->where('created_by', $user->id))
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereMonth('sale_date', $now->month)
            ->whereYear('sale_date', $now->year)
            ->count();

        $salesCount = Sale::withoutProforma()->withoutFullyReturned()->where('business_id', $businessId)
            ->when($user->isSeller(), fn($q) => $q->where('created_by', $user->id))
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->count();

        $customersCount = Customer::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->count();

        $customerSalesDue = Sale::outstanding()->withoutFullyReturned()->where('business_id', $businessId)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->when($user->isSeller(), fn ($q) => $q->where('created_by', $user->id))
            ->sum('due_amount');

        $ordersCount = \App\Models\Order::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->count();

        $salesTrend = $this->salesService->getSalesTrend($salesFilters);

        $salesByChannel = DB::table('payments')
            ->where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->select('method', DB::raw('SUM(amount) as total'))
            ->groupBy('method')
            ->get();

        $allLowStockProducts = $this->inventoryService->getInventoryProducts(array_merge($filters, ['status' => 'low_stock']));
        $lowStockCount = $allLowStockProducts->count();
        $lowStockProducts = $allLowStockProducts->take(5);

        $recentOrders = Sale::withoutProforma()->withoutFullyReturned()->with(['customer:id,name', 'branch:id,name', 'creator:id,name'])
            ->where('business_id', $businessId)
            ->when($user->isSeller(), fn($q) => $q->where('created_by', $user->id))
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->latest('sale_date')
            ->take(10)
            ->get();

        $topSellingProducts = $this->salesService->getSalesByProduct($salesFilters)->take(5);

        // Build activities
        $recentActivities = collect();
        
        $recentSales = Sale::withoutProforma()->withoutFullyReturned()->where('business_id', $businessId)
            ->when($user->isSeller(), fn($q) => $q->where('created_by', $user->id))
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->take(5)
            ->get();
        foreach ($recentSales as $sale) {
            $recentActivities->push([
                'type' => 'sale',
                'title' => 'New Sale - #' . $sale->sale_no,
                'description' => 'Sale of TZS ' . number_format($sale->total) . ' created.',
                'time' => $sale->created_at,
                'icon' => 'fa-shopping-cart',
                'color' => 'primary'
            ]);
        }

        $recentExpenses = \App\Models\Expense::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->latest()
            ->take(5)
            ->get();
        foreach ($recentExpenses as $expense) {
            $recentActivities->push([
                'type' => 'expense',
                'title' => 'Expense Recorded',
                'description' => ($expense->title ?? 'Expense') . ': TZS ' . number_format($expense->amount),
                'time' => $expense->created_at,
                'icon' => 'fa-wallet',
                'color' => 'danger'
            ]);
        }
        $recentActivities = $recentActivities->sortByDesc('time')->take(5)->values();

        $adjustmentMovementsQuery = \App\Models\StockMovement::with(['product:id,name,sku,image', 'creator:id,name', 'branch:id,name'])
            ->where('business_id', $businessId)
            ->financialLosses();
        $this->profitService->applyFilters($adjustmentMovementsQuery, $filters, 'created_at');
        $adjustmentMovements = $adjustmentMovementsQuery->latest()->get();

        $branches = $business->branches ?? collect();
        $subscription = $business->activeSubscription()->with('plan')->first();
        $planName = $subscription?->plan?->name ?? $business->plan?->name ?? 'Free Plan';
        $subscriptionExpiresAt = $subscription?->status === 'trial'
            ? $subscription->trial_ends_at
            : $subscription?->end_date;
        $subscriptionDaysRemaining = $subscriptionExpiresAt
            ? (int) now()->startOfDay()->diffInDays($subscriptionExpiresAt->copy()->startOfDay(), false)
            : null;

        // Check if category is Guest & Lounge Management or Hotel
        $isGuestLounge = false;
        if ($business) {
            $business->loadMissing('category');
            $isGuestLounge = $business->isHotel();
        }

        $selectedDateFilter = $request->get('date', 'today');
        if ($selectedDateFilter === 'today') {
            $targetDate = now()->toDateString();
            $targetDateLabel = 'Today (' . now()->format('d M Y') . ')';
        } elseif ($selectedDateFilter === 'yesterday') {
            $targetDate = now()->subDay()->toDateString();
            $targetDateLabel = 'Yesterday (' . now()->subDay()->format('d M Y') . ')';
        } else {
            $targetDate = \Carbon\Carbon::parse($selectedDateFilter)->toDateString();
            $targetDateLabel = \Carbon\Carbon::parse($selectedDateFilter)->format('d M Y');
        }

        $hotelRooms = collect();
        $roomsCount = 0;
        $occupiedRoomsCount = 0;
        $availableRoomsCount = 0;
        $maintenanceRoomsCount = 0;
        $occupancyRate = 0;
        $todayCheckIns = 0;
        $todayCheckOuts = 0;
        $activeGuestsCount = 0;
        $monthlyRevenue = 0;
        $todayRevenue = 0;
        $yesterdayRevenue = 0;
        $thisWeekRevenue = 0;
        $thisYearRevenue = 0;
        $revenueBySource = [];
        $recentReservations = collect();
        $reservationsTrend = collect();

        if ($isGuestLounge) {
            $hotelRooms = \App\Models\Room::with('roomType')
                ->where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->get();
            
            $roomsCount = $hotelRooms->count();
            
            $liveOccupiedCount = $hotelRooms->where('status', 'occupied')->count();
            
            $activeCheckedInCount = \App\Models\ReservationHotel::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereIn('status', ['checked_in', 'occupied'])
                ->with('rooms')
                ->get()
                ->pluck('rooms')
                ->flatten()
                ->pluck('id')
                ->unique()
                ->count();

            $targetDateOccupiedCount = \App\Models\ReservationHotel::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereDate('check_in_date', '<=', $targetDate)
                ->whereDate('check_out_date', '>=', $targetDate)
                ->whereIn('status', ['checked_in', 'occupied'])
                ->with('rooms')
                ->get()
                ->pluck('rooms')
                ->flatten()
                ->pluck('id')
                ->unique()
                ->count();

            $occupiedRoomsCount = max($liveOccupiedCount, $activeCheckedInCount, $targetDateOccupiedCount);

            $maintenanceRoomsCount = $hotelRooms->where('status', 'maintenance')->count();
            $availableRoomsCount = max(0, $roomsCount - $occupiedRoomsCount - $maintenanceRoomsCount);
            $occupancyRate = $roomsCount > 0 ? round(($occupiedRoomsCount / $roomsCount) * 100, 1) : 0;

            $todayCheckIns = \App\Models\ReservationHotel::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereDate('check_in_date', $targetDate)
                ->count();
            
            $todayCheckOuts = \App\Models\ReservationHotel::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereDate('check_out_date', $targetDate)
                ->count();
                
            $activeGuestsCount = \App\Models\ReservationHotel::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereIn('status', ['pending', 'checked_in'])
                ->sum(DB::raw('adults + children'));

            // Helper to compute Guest Folio extra revenue (laundry, food & beverage, room service, minibar, extra bed, damage, etc.)
            $getFolioExtraRevenue = function ($startDate, $endDate = null) use ($businessId, $branchId) {
                $query = \App\Models\GuestFolioItem::where('business_id', $businessId)
                    ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                    ->where('status', \App\Models\GuestFolioItem::STATUS_POSTED)
                    ->where(function($q) {
                        $q->where('category', '!=', \App\Models\GuestFolioItem::CATEGORY_ROOM_CHARGE)
                          ->orWhereHas('guestFolio', function($folioQ) {
                              $folioQ->whereNull('reservation_id');
                          });
                    });

                if ($endDate) {
                    $query->whereBetween('created_at', [$startDate, $endDate]);
                } else {
                    $query->whereDate('created_at', $startDate);
                }

                $charges = (clone $query)->whereIn('entry_type', [\App\Models\GuestFolioItem::TYPE_CHARGE, \App\Models\GuestFolioItem::TYPE_ADJUSTMENT])->sum('total_amount');
                $discounts = (clone $query)->where('entry_type', \App\Models\GuestFolioItem::TYPE_DISCOUNT)->sum('total_amount');

                return max(0, (float)$charges - (float)$discounts);
            };

            $todayReservationRev = \App\Models\ReservationHotel::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->where(function($q) use ($targetDate) {
                    $q->whereDate('created_at', $targetDate)
                      ->orWhereDate('check_in_date', $targetDate);
                })
                ->sum('total_amount');
            $todayFolioRev = $getFolioExtraRevenue($targetDate);
            $todayRevenue = $todayReservationRev + $todayFolioRev;

            $yesterdayDate = \Carbon\Carbon::parse($targetDate)->subDay()->toDateString();
            $yesterdayReservationRev = \App\Models\ReservationHotel::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->where(function($q) use ($yesterdayDate) {
                    $q->whereDate('created_at', $yesterdayDate)
                      ->orWhereDate('check_in_date', $yesterdayDate);
                })
                ->sum('total_amount');
            $yesterdayFolioRev = $getFolioExtraRevenue($yesterdayDate);
            $yesterdayRevenue = $yesterdayReservationRev + $yesterdayFolioRev;

            $thisWeekReservationRev = \App\Models\ReservationHotel::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])
                ->sum('total_amount');
            $thisWeekFolioRev = $getFolioExtraRevenue(now()->startOfWeek(), now()->endOfWeek());
            $thisWeekRevenue = $thisWeekReservationRev + $thisWeekFolioRev;

            $monthlyReservationRev = \App\Models\ReservationHotel::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->sum('total_amount');
            $monthlyFolioRev = $getFolioExtraRevenue(now()->startOfMonth(), now()->endOfMonth());
            $monthlyRevenue = $monthlyReservationRev + $monthlyFolioRev;

            $thisYearReservationRev = \App\Models\ReservationHotel::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereYear('created_at', now()->year)
                ->sum('total_amount');
            $thisYearFolioRev = $getFolioExtraRevenue(now()->startOfYear(), now()->endOfYear());
            $thisYearRevenue = $thisYearReservationRev + $thisYearFolioRev;

            $posSalesRev = \App\Models\Sale::where('business_id', $businessId)
                ->withoutProforma()
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->sum('total');

            $totalSourceRev = $monthlyRevenue + $posSalesRev;
            $roomPct = $totalSourceRev > 0 ? round(($monthlyRevenue / $totalSourceRev) * 100) : ($monthlyRevenue > 0 ? 100 : 0);
            $restPct = $totalSourceRev > 0 ? (100 - $roomPct) : 0;

            $revenueBySource = [
                'total' => $totalSourceRev,
                'room_bookings' => $monthlyReservationRev,
                'guest_folios' => $monthlyFolioRev,
                'room_pct' => $roomPct,
                'restaurant' => $posSalesRev,
                'rest_pct' => $restPct,
            ];

            $recentReservations = \App\Models\ReservationHotel::with(['guest', 'rooms'])
                ->where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->latest()
                ->take(5)
                ->get();

            // Populate recent hotel activities
            foreach ($recentReservations as $res) {
                $recentActivities->push([
                    'type' => 'hotel_booking',
                    'title' => 'Reservation - #' . $res->booking_number,
                    'description' => 'Guest: ' . ($res->guest->full_name ?? 'Guest') . ' | Total: TZS ' . number_format($res->total_amount),
                    'time' => $res->created_at,
                    'icon' => 'fa-hotel',
                    'color' => 'success'
                ]);
            }
            $recentActivities = $recentActivities->sortByDesc('time')->take(5)->values();

            $reservationsTrend = DB::table('reservationshotel')
                ->where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->where('created_at', '>=', now()->subDays(30)->startOfDay())
                ->select(DB::raw('DATE(created_at) as date'), DB::raw('COUNT(*) as count'), DB::raw('SUM(total_amount) as total'))
                ->groupBy('date')
                ->get();
            $dirtyRoomsCount = $hotelRooms->where('status', 'dirty')->count();
            $housekeepingPending = \App\Models\HousekeepingTask::where('business_id', $businessId)->where('status', 'pending')->count();
            $housekeepingInProgress = \App\Models\HousekeepingTask::where('business_id', $businessId)->where('status', 'in_progress')->count();
            $maintenancePending = \App\Models\MaintenanceRequest::where('business_id', $businessId)->where('status', 'pending')->count();
            $maintenanceInProgress = \App\Models\MaintenanceRequest::where('business_id', $businessId)->where('status', 'in_progress')->count();
            
            $todayMaintenanceCost = \App\Models\MaintenanceRequest::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereDate('created_at', $targetDate)
                ->get()
                ->sum(function($item) {
                    $actual = (float) $item->actual_cost;
                    $estimated = (float) $item->estimated_cost;
                    return ($actual > 0) ? $actual : $estimated;
                });

            $monthlyMaintenanceCost = \App\Models\MaintenanceRequest::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->whereMonth('created_at', now()->month)
                ->whereYear('created_at', now()->year)
                ->get()
                ->sum(function($item) {
                    $actual = (float) $item->actual_cost;
                    $estimated = (float) $item->estimated_cost;
                    return ($actual > 0) ? $actual : $estimated;
                });

            $todayNetHotelProfit = $todayRevenue - $todayMaintenanceCost;
            $monthlyNetHotelProfit = $monthlyRevenue - $monthlyMaintenanceCost;

            $maintenanceByCategory = DB::table('maintenance_requests')
                ->where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->select(DB::raw('category, COUNT(*) as count, SUM(IF(actual_cost > 0, actual_cost, estimated_cost)) as total_cost'))
                ->groupBy('category')
                ->get();

            $maintenanceTrend = DB::table('maintenance_requests')
                ->where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->where('created_at', '>=', now()->subDays(30)->startOfDay())
                ->select(DB::raw('DATE(created_at) as date, COUNT(*) as count, SUM(IF(actual_cost > 0, actual_cost, estimated_cost)) as total_cost'))
                ->groupBy('date')
                ->get();

            $myHousekeepingTasks = \App\Models\HousekeepingTask::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->when(!$user->isBusinessOwner() && !$user->hasPermission('manage_housekeeping'), fn($q) => $q->where('assigned_to', $user->id))
                ->whereIn('status', ['pending', 'in_progress'])
                ->with('room')
                ->latest()
                ->get();

            $myMaintenanceRequests = \App\Models\MaintenanceRequest::where('business_id', $businessId)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->when(!$user->isBusinessOwner() && !$user->hasPermission('manage_maintenance'), fn($q) => $q->where('assigned_to', $user->id))
                ->whereIn('status', ['pending', 'in_progress'])
                ->with('room')
                ->latest()
                ->get();

            $userRole = $user->role;
        } else {
            $dirtyRoomsCount = 0;
            $housekeepingPending = 0;
            $housekeepingInProgress = 0;
            $maintenancePending = 0;
            $maintenanceInProgress = 0;
            $todayMaintenanceCost = 0;
            $monthlyMaintenanceCost = 0;
            $todayNetHotelProfit = 0;
            $monthlyNetHotelProfit = 0;
            $maintenanceByCategory = collect();
            $maintenanceTrend = collect();
            $myHousekeepingTasks = collect();
            $myMaintenanceRequests = collect();
            $userRole = $user->role;
        }

        $expenseReminders = app(\App\Services\Tenant\Accounting\DeferredExpenseService::class)
            ->reminders($user, ! empty($filters['branch_id']) ? (int) $filters['branch_id'] : null);

        return view('tenant.dashboard', compact(
            'expenseReminders',
            'summary',
            'salesCount',
            'customersCount',
            'customerSalesDue',
            'ordersCount',
            'salesTrend',
            'salesByChannel',
            'lowStockProducts',
            'lowStockCount',
            'recentOrders',
            'topSellingProducts',
            'recentActivities',
            'adjustmentMovements',
            'branches',
            'planName',
            'subscription',
            'subscriptionExpiresAt',
            'subscriptionDaysRemaining',
            'filters',
            'isGuestLounge',
            'hotelRooms',
            'roomsCount',
            'occupiedRoomsCount',
            'availableRoomsCount',
            'maintenanceRoomsCount',
            'occupancyRate',
            'todayCheckIns',
            'todayCheckOuts',
            'activeGuestsCount',
            'monthlyRevenue',
            'todayRevenue',
            'yesterdayRevenue',
            'thisWeekRevenue',
            'thisYearRevenue',
            'revenueBySource',
            'selectedDateFilter',
            'targetDateLabel',
            'targetDate',
            'recentReservations',
            'reservationsTrend',
            'dirtyRoomsCount',
            'housekeepingPending',
            'housekeepingInProgress',
            'maintenancePending',
            'maintenanceInProgress',
            'todayMaintenanceCost',
            'monthlyMaintenanceCost',
            'todayNetHotelProfit',
            'monthlyNetHotelProfit',
            'maintenanceByCategory',
            'maintenanceTrend',
            'myHousekeepingTasks',
            'myMaintenanceRequests',
            'userRole',
            'isNewMonth',
            'currentMonthName',
            'currentMonthShort',
            'previousMonthName',
            'previousMonthShort',
            'thisMonthSales',
            'lastMonthSales',
            'todaySales',
            'allTimeSalesTotal',
            'thisMonthSalesCount'
        ) + $this->onlineBranchUsers($user));
    }

    public function hotelReport(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $businessId = $business->id ?? 0;
        $branchId = session('branch_id') ?: ($user->branch_id && !$user->isBusinessOwner() ? $user->branch_id : $request->get('branch_id'));

        $dateRange = $request->get('date_range', 'this_month');
        $startDate = null;
        $endDate = null;

        if ($dateRange === 'today') {
            $startDate = now()->startOfDay();
            $endDate = now()->endOfDay();
        } elseif ($dateRange === 'yesterday') {
            $startDate = now()->subDay()->startOfDay();
            $endDate = now()->subDay()->endOfDay();
        } elseif ($dateRange === 'this_week') {
            $startDate = now()->startOfWeek();
            $endDate = now()->endOfWeek();
        } elseif ($dateRange === 'this_month') {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        } elseif ($dateRange === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date)->startOfDay();
            $endDate = \Carbon\Carbon::parse($request->end_date)->endOfDay();
        } else {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        }

        // 1. Reservation Revenue Data
        $reservationsQuery = \App\Models\ReservationHotel::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['guest', 'rooms.roomType']);

        $reservations = $reservationsQuery->latest()->get();

        $totalReservationsCount = $reservations->count();
        $totalReservationRevenue = (float) $reservations->sum('total_amount');
        $totalPaidAmount = (float) $reservations->sum('paid_amount');
        $totalPendingBalance = max(0, $totalReservationRevenue - $totalPaidAmount);

        // 2. Guest Folio Extra Revenue (Fixed relationship name: folio)
        $folioExtraQuery = \App\Models\GuestFolioItem::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('status', \App\Models\GuestFolioItem::STATUS_POSTED)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where(function($q) {
                $q->where('category', '!=', \App\Models\GuestFolioItem::CATEGORY_ROOM_CHARGE)
                  ->orWhereHas('folio', function($folioQ) {
                      $folioQ->whereNull('reservation_id');
                  });
            });
        $folioCharges = (clone $folioExtraQuery)->whereIn('entry_type', [\App\Models\GuestFolioItem::TYPE_CHARGE, \App\Models\GuestFolioItem::TYPE_ADJUSTMENT])->sum('total_amount');
        $folioDiscounts = (clone $folioExtraQuery)->where('entry_type', \App\Models\GuestFolioItem::TYPE_DISCOUNT)->sum('total_amount');
        $folioExtraRevenue = max(0, (float)$folioCharges - (float)$folioDiscounts);

        $totalHotelRevenue = $totalReservationRevenue + $folioExtraRevenue;

        // 3. Maintenance Expenses (P&L expense strictly uses completed & actual spent cost)
        $maintenanceQuery = \App\Models\MaintenanceRequest::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['room.roomType', 'assignedStaff', 'reporter']);

        $maintenanceRequests = $maintenanceQuery->latest()->get();

        $totalMaintenanceCount = $maintenanceRequests->count();
        $totalMaintenanceCost = (float) $maintenanceRequests
            ->where('status', 'completed')
            ->sum(fn($item) => (float) $item->actual_cost);

        $actualMaintenanceCost = (float) $maintenanceRequests->sum(fn($item) => (float) $item->actual_cost);
        $estimatedMaintenanceCost = (float) $maintenanceRequests->sum(fn($item) => (float) $item->estimated_cost);

        // 4. Kitchen COGS / Actual Ingredient Consumption
        $ingredientUsageQuery = \App\Models\ProductionActualUsage::query()
            ->whereHas('ingredientProduct', function ($q) use ($businessId) {
                $q->where('business_id', $businessId);
            })
            ->when($branchId, function ($q) use ($branchId) {
                $q->whereHas('kitchenProductionBatch', fn($batchQuery) => $batchQuery->where('branch_id', $branchId));
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['ingredientProduct.unit', 'kitchenProductionBatch']);

        $ingredientUsages = $ingredientUsageQuery->latest()->get();
        $productionUsageCost = (float) $ingredientUsages->sum('total_cost');
        $totalIngredientUsageCost = $productionUsageCost;

        // Food COGS (P&L) from delivered food orders
        $foodCogsQuery = \App\Models\FoodOrderItem::query()
            ->whereHas('foodOrder', function ($q) use ($businessId, $branchId, $startDate, $endDate) {
                $q->where('business_id', $businessId)
                  ->where('status', \App\Models\FoodOrder::STATUS_DELIVERED);

                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }

                $q->whereBetween('created_at', [$startDate, $endDate]);
            });

        $foodCogs = (float) $foodCogsQuery->sum('total_cost');

        // Finished Food Inventory value remaining in kitchen
        $finishedFoodInventory = max(0, $productionUsageCost - $foodCogs);

        // Ingredient Purchases (Inventory Acquisition, NOT COGS)
        $ingredientPurchaseQuery = \App\Models\PurchaseItem::query()
            ->whereHas('product', function ($q) use ($businessId) {
                $q->where('business_id', $businessId)->whereIn('product_type', ['ingredient', 'both']);
            })
            ->when($branchId, function ($q) use ($branchId) {
                $q->whereHas('purchase', fn($purchaseQuery) => $purchaseQuery->where('branch_id', $branchId));
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['product.unit', 'purchase.supplier']);

        $ingredientPurchases = $ingredientPurchaseQuery->latest()->get();
        $totalIngredientPurchaseCost = (float) $ingredientPurchases->sum('subtotal');

        // Current Raw Ingredient Stock Valuation in Store
        $totalInventoryValuation = (float) \App\Models\InventoryStockBatch::forBusiness($businessId)
            ->when($branchId, fn($q) => $q->forBranch($branchId))
            ->available()
            ->whereHas('product', function ($q) use ($businessId) {
                $q->where('business_id', $businessId)->whereIn('product_type', ['ingredient', 'both']);
            })
            ->selectRaw('SUM(quantity_remaining * unit_cost) as val')
            ->value('val') ?? 0.00;

        // Food Spoilage / Waste Losses (P&L Expense)
        $spoilageWastes = \App\Models\ProductionBatchWaste::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereBetween('recorded_at', [$startDate, $endDate])
            ->with(['batch', 'product.unit', 'user'])
            ->latest()
            ->get();

        $foodSpoilageCost = (float) $spoilageWastes->sum('total_cost');

        // COGS in P&L = Food COGS (Sold Food)
        $totalIngredientCost = $foodCogs;

        // Operating Expenses = Maintenance + Food COGS + Food Spoilage/Waste
        $totalOperatingExpenses = $totalMaintenanceCost + $foodCogs + $foodSpoilageCost;

        // Financial Margins
        $grossProfit = $totalHotelRevenue - $foodCogs;
        $operatingProfit = $totalHotelRevenue - $totalOperatingExpenses;
        $netHotelProfit = $operatingProfit;
        $profitMargin = $totalHotelRevenue > 0 ? round(($netHotelProfit / $totalHotelRevenue) * 100, 1) : 0;

        // 5. Historical Occupancy Rate & Room Nights Calculation
        $totalRooms = \App\Models\Room::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->count();

        $periodDays = max(1, (int) ceil($startDate->startOfDay()->diffInDays($endDate->startOfDay()) + 1));
        $totalAvailableRoomNights = $totalRooms * $periodDays;

        $overlappingReservations = \App\Models\ReservationHotel::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereNotIn('status', ['cancelled'])
            ->where('check_in_date', '<=', $endDate->format('Y-m-d'))
            ->where('check_out_date', '>=', $startDate->format('Y-m-d'))
            ->with('rooms')
            ->get();

        $totalOccupiedRoomNights = 0;
        foreach ($overlappingReservations as $res) {
            $resIn = \Carbon\Carbon::parse($res->check_in_date)->startOfDay();
            $resOut = \Carbon\Carbon::parse($res->check_out_date)->startOfDay();
            if ($resOut->equalTo($resIn)) {
                $resOut->addDay();
            }

            $overlapStart = $resIn->greaterThan($startDate) ? $resIn : $startDate->copy()->startOfDay();
            $overlapEnd = $resOut->lessThan($endDate) ? $resOut : $endDate->copy()->startOfDay();

            if ($overlapStart->lessThan($overlapEnd)) {
                $nights = max(1, $overlapStart->diffInDays($overlapEnd));
                $roomsCount = max(1, $res->rooms->count());
                $totalOccupiedRoomNights += ($nights * $roomsCount);
            }
        }

        $occupancyRate = $totalAvailableRoomNights > 0 ? round(($totalOccupiedRoomNights / $totalAvailableRoomNights) * 100, 1) : 0;
        $adr = $totalOccupiedRoomNights > 0 ? round($totalReservationRevenue / $totalOccupiedRoomNights, 2) : 0;
        $revPar = $totalAvailableRoomNights > 0 ? round($totalReservationRevenue / $totalAvailableRoomNights, 2) : 0;

        $occupiedRoomsCount = \App\Models\Room::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('status', 'occupied')
            ->count();

        // Detailed Guest Folio Items Ledger
        $folioItems = \App\Models\GuestFolioItem::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('status', \App\Models\GuestFolioItem::STATUS_POSTED)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['folio.guest', 'room'])
            ->latest()
            ->get();

        return view('tenant.reports.hotel', compact(
            'reservations',
            'maintenanceRequests',
            'folioItems',
            'ingredientUsages',
            'ingredientPurchases',
            'spoilageWastes',
            'foodSpoilageCost',
            'totalInventoryValuation',
            'productionUsageCost',
            'foodCogs',
            'finishedFoodInventory',
            'totalIngredientCost',
            'totalIngredientUsageCost',
            'totalIngredientPurchaseCost',
            'totalOperatingExpenses',
            'grossProfit',
            'operatingProfit',
            'totalReservationsCount',
            'totalReservationRevenue',
            'folioExtraRevenue',
            'totalHotelRevenue',
            'totalPaidAmount',
            'totalPendingBalance',
            'totalMaintenanceCount',
            'totalMaintenanceCost',
            'actualMaintenanceCost',
            'estimatedMaintenanceCost',
            'netHotelProfit',
            'profitMargin',
            'totalRooms',
            'occupiedRoomsCount',
            'periodDays',
            'totalAvailableRoomNights',
            'totalOccupiedRoomNights',
            'occupancyRate',
            'adr',
            'revPar',
            'dateRange',
            'startDate',
            'endDate'
        ));
    }

    public function hotelExportPdf(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $businessId = $business->id ?? 0;
        $branchId = session('branch_id') ?: ($user->branch_id && !$user->isBusinessOwner() ? $user->branch_id : $request->get('branch_id'));

        $dateRange = $request->get('date_range', 'this_month');
        $startDate = null;
        $endDate = null;

        if ($dateRange === 'today') {
            $startDate = now()->startOfDay();
            $endDate = now()->endOfDay();
        } elseif ($dateRange === 'yesterday') {
            $startDate = now()->subDay()->startOfDay();
            $endDate = now()->subDay()->endOfDay();
        } elseif ($dateRange === 'this_week') {
            $startDate = now()->startOfWeek();
            $endDate = now()->endOfWeek();
        } elseif ($dateRange === 'this_month') {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        } elseif ($dateRange === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date)->startOfDay();
            $endDate = \Carbon\Carbon::parse($request->end_date)->endOfDay();
        } else {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        }

        $reservations = \App\Models\ReservationHotel::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['guest', 'rooms.roomType'])
            ->latest()
            ->get();

        $totalReservationsCount = $reservations->count();
        $totalReservationRevenue = (float) $reservations->sum('total_amount');
        $totalPaidAmount = (float) $reservations->sum('paid_amount');
        $totalPendingBalance = max(0, $totalReservationRevenue - $totalPaidAmount);

        // Guest Folio Extra Revenue
        $folioExtraQueryPdf = \App\Models\GuestFolioItem::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('status', \App\Models\GuestFolioItem::STATUS_POSTED)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->where(function($q) {
                $q->where('category', '!=', \App\Models\GuestFolioItem::CATEGORY_ROOM_CHARGE)
                  ->orWhereHas('folio', function($folioQ) {
                      $folioQ->whereNull('reservation_id');
                  });
            });
        $folioChargesPdf = (clone $folioExtraQueryPdf)->whereIn('entry_type', [\App\Models\GuestFolioItem::TYPE_CHARGE, \App\Models\GuestFolioItem::TYPE_ADJUSTMENT])->sum('total_amount');
        $folioDiscountsPdf = (clone $folioExtraQueryPdf)->where('entry_type', \App\Models\GuestFolioItem::TYPE_DISCOUNT)->sum('total_amount');
        $folioExtraRevenue = max(0, (float)$folioChargesPdf - (float)$folioDiscountsPdf);

        $totalHotelRevenue = $totalReservationRevenue + $folioExtraRevenue;

        // Detailed Guest Folio Items Ledger for PDF
        $folioItems = \App\Models\GuestFolioItem::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('status', \App\Models\GuestFolioItem::STATUS_POSTED)
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['folio.guest', 'room'])
            ->latest()
            ->get();

        $maintenanceRequests = \App\Models\MaintenanceRequest::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['room.roomType', 'assignedStaff', 'reporter'])
            ->latest()
            ->get();

        $totalMaintenanceCount = $maintenanceRequests->count();
        $totalMaintenanceCost = (float) $maintenanceRequests
            ->where('status', 'completed')
            ->sum(fn($item) => (float) $item->actual_cost);

        $actualMaintenanceCost = (float) $maintenanceRequests->sum(fn($item) => (float) $item->actual_cost);
        $estimatedMaintenanceCost = (float) $maintenanceRequests->sum(fn($item) => (float) $item->estimated_cost);

        // Kitchen Ingredient Costs for PDF Export
        $ingredientUsageQueryPdf = \App\Models\ProductionActualUsage::query()
            ->whereHas('ingredientProduct', function($q) use ($businessId) {
                $q->where('business_id', $businessId);
            })
            ->when($branchId, function($q) use ($branchId) {
                $q->whereHas('kitchenProductionBatch', fn($bQ) => $bQ->where('branch_id', $branchId));
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['ingredientProduct.unit']);

        $ingredientUsages = $ingredientUsageQueryPdf->latest()->get();
        $productionUsageCost = (float) $ingredientUsages->sum('total_cost');
        $totalIngredientUsageCost = $productionUsageCost;

        $foodCogsQueryPdf = \App\Models\FoodOrderItem::query()
            ->whereHas('foodOrder', function ($q) use ($businessId, $branchId, $startDate, $endDate) {
                $q->where('business_id', $businessId)
                  ->where('status', \App\Models\FoodOrder::STATUS_DELIVERED);

                if ($branchId) {
                    $q->where('branch_id', $branchId);
                }

                $q->whereBetween('created_at', [$startDate, $endDate]);
            });

        $foodCogs = (float) $foodCogsQueryPdf->sum('total_cost');
        $finishedFoodInventory = max(0, $productionUsageCost - $foodCogs);

        $ingredientPurchaseQueryPdf = \App\Models\PurchaseItem::query()
            ->whereHas('product', function($q) use ($businessId) {
                $q->where('business_id', $businessId)->whereIn('product_type', ['ingredient', 'both']);
            })
            ->when($branchId, function($q) use ($branchId) {
                $q->whereHas('purchase', fn($pQ) => $pQ->where('branch_id', $branchId));
            })
            ->whereBetween('created_at', [$startDate, $endDate])
            ->with(['product.unit', 'purchase.supplier']);

        $ingredientPurchases = $ingredientPurchaseQueryPdf->latest()->get();
        $totalIngredientPurchaseCost = (float) $ingredientPurchases->sum('subtotal');

        $totalInventoryValuation = (float) \App\Models\InventoryStockBatch::forBusiness($businessId)
            ->when($branchId, fn($q) => $q->forBranch($branchId))
            ->available()
            ->whereHas('product', function ($q) use ($businessId) {
                $q->where('business_id', $businessId)->whereIn('product_type', ['ingredient', 'both']);
            })
            ->selectRaw('SUM(quantity_remaining * unit_cost) as val')
            ->value('val') ?? 0.00;

        $spoilageWastes = \App\Models\ProductionBatchWaste::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereBetween('recorded_at', [$startDate, $endDate])
            ->with(['batch', 'product.unit', 'user'])
            ->latest()
            ->get();

        $foodSpoilageCost = (float) $spoilageWastes->sum('total_cost');

        $totalIngredientCost = $foodCogs;
        $totalOperatingExpenses = $totalMaintenanceCost + $foodCogs + $foodSpoilageCost;

        $grossProfit = $totalHotelRevenue - $foodCogs;
        $operatingProfit = $totalHotelRevenue - $totalOperatingExpenses;
        $netHotelProfit = $operatingProfit;
        $profitMargin = $totalHotelRevenue > 0 ? round(($operatingProfit / $totalHotelRevenue) * 100, 1) : 0;

        $totalRooms = \App\Models\Room::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->count();

        $periodDays = max(1, (int) ceil($startDate->startOfDay()->diffInDays($endDate->startOfDay()) + 1));
        $totalAvailableRoomNights = $totalRooms * $periodDays;

        $overlappingReservations = \App\Models\ReservationHotel::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->whereNotIn('status', ['cancelled'])
            ->where('check_in_date', '<=', $endDate->format('Y-m-d'))
            ->where('check_out_date', '>=', $startDate->format('Y-m-d'))
            ->with('rooms')
            ->get();

        $totalOccupiedRoomNights = 0;
        foreach ($overlappingReservations as $res) {
            $resIn = \Carbon\Carbon::parse($res->check_in_date)->startOfDay();
            $resOut = \Carbon\Carbon::parse($res->check_out_date)->startOfDay();
            if ($resOut->equalTo($resIn)) {
                $resOut->addDay();
            }

            $overlapStart = $resIn->greaterThan($startDate) ? $resIn : $startDate->copy()->startOfDay();
            $overlapEnd = $resOut->lessThan($endDate) ? $resOut : $endDate->copy()->startOfDay();

            if ($overlapStart->lessThan($overlapEnd)) {
                $nights = max(1, $overlapStart->diffInDays($overlapEnd));
                $roomsCount = max(1, $res->rooms->count());
                $totalOccupiedRoomNights += ($nights * $roomsCount);
            }
        }

        $occupancyRate = $totalAvailableRoomNights > 0 ? round(($totalOccupiedRoomNights / $totalAvailableRoomNights) * 100, 1) : 0;
        $adr = $totalOccupiedRoomNights > 0 ? round($totalReservationRevenue / $totalOccupiedRoomNights, 2) : 0;
        $revPar = $totalAvailableRoomNights > 0 ? round($totalReservationRevenue / $totalAvailableRoomNights, 2) : 0;

        $occupiedRoomsCount = \App\Models\Room::where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->where('status', 'occupied')
            ->count();

        $currency = business_setting('currency', 'TZS');

        $pdf = Pdf::loadView('tenant.reports.exports.hotel_pdf', compact(
            'business',
            'dateRange',
            'startDate',
            'endDate',
            'reservations',
            'folioItems',
            'maintenanceRequests',
            'ingredientUsages',
            'ingredientPurchases',
            'spoilageWastes',
            'foodSpoilageCost',
            'totalInventoryValuation',
            'productionUsageCost',
            'foodCogs',
            'finishedFoodInventory',
            'totalIngredientCost',
            'totalIngredientUsageCost',
            'totalIngredientPurchaseCost',
            'totalOperatingExpenses',
            'grossProfit',
            'operatingProfit',
            'totalReservationsCount',
            'totalReservationRevenue',
            'folioExtraRevenue',
            'totalHotelRevenue',
            'totalPaidAmount',
            'totalPendingBalance',
            'totalMaintenanceCount',
            'totalMaintenanceCost',
            'actualMaintenanceCost',
            'estimatedMaintenanceCost',
            'netHotelProfit',
            'profitMargin',
            'totalRooms',
            'occupiedRoomsCount',
            'periodDays',
            'totalAvailableRoomNights',
            'totalOccupiedRoomNights',
            'occupancyRate',
            'adr',
            'revPar',
            'currency'
        ))->setPaper('a4', 'landscape');

        return $pdf->download('hotel_financial_report_' . now()->format('Y_m_d') . '.pdf');
    }

    public function index(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $filters = $request->all();
        if (empty($filters['date_range'])) {
            $filters['date_range'] = 'this_month';
        }

        // If business owner and no branch specified, show all, but respect session branch
        if (session()->has('branch_id')) {
            $filters['branch_id'] = session('branch_id');
        } elseif ($user->branch_id && !$user->isBusinessOwner() && empty($filters['branch_id'])) {
            $filters['branch_id'] = $user->branch_id;
        }

        $summary = [
            'sales' => $this->salesService->getSummary($filters),
            'profit' => $this->profitService->getProfitSummary($filters),
            'expenses' => $this->expenseService->getExpenseSummary($filters),
            'inventory' => $this->inventoryService->getInventorySummary(),
            'top_products' => $this->salesService->getSalesByProduct($filters),
        ];

        $branches = $business->branches;
        $businessId = $business->id;
        $branchId = $filters['branch_id'] ?? null;

        $salesTrend = $this->salesService->getSalesTrend($filters);
        $sellerPerformance = $this->salesService->getSalesBySeller($filters)->take(8);
        $topProducts = $summary['top_products']->take(8);

        $activeTrend = $salesTrend->filter(fn ($item) => (float) ($item->gross_sales ?? $item->total_sales ?? 0) > 0)->values();
        $bestSalesPoint = $activeTrend->sortByDesc(fn ($item) => (float) ($item->gross_sales ?? $item->total_sales ?? 0))->first();
        $quietSalesPoint = $activeTrend->sortBy(fn ($item) => (float) ($item->gross_sales ?? $item->total_sales ?? 0))->first();
        $bestSeller = $sellerPerformance->first();
        $bestProduct = $this->salesService->getSalesByProduct($filters, true)->first();
        $bestSupplier = app(PurchaseReportService::class)->getPurchaseBySupplier($filters)
            ->filter(fn ($supplier) => $supplier->supplier_id !== null)
            ->sortByDesc('gross_purchases')
            ->first();
        $today = Carbon::today();
        [$periodStart, $periodEnd] = match ($filters['date_range']) {
            'today' => [$today->copy(), $today->copy()],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
            'this_week' => [$today->copy()->startOfWeek(), $today->copy()],
            'last_month' => [$today->copy()->subMonth()->startOfMonth(), $today->copy()->subMonth()->endOfMonth()],
            default => [$today->copy()->startOfMonth(), $today->copy()],
        };
        $periodLabel = $periodStart->format('d M Y') . ($periodStart->isSameDay($periodEnd) ? '' : ' – ' . $periodEnd->format('d M Y'));

        $stockQuery = DB::table('product_stocks')
            ->join('products', 'products.id', '=', 'product_stocks.product_id')
            ->where('product_stocks.business_id', $businessId)
            ->where('products.is_service', false)
            ->where('products.status', 'active')
            ->when($branchId, fn ($query) => $query->where('product_stocks.branch_id', $branchId));

        $lastSoldSub = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->select('sale_items.product_id', DB::raw('MAX(sales.sale_date) as last_sold_at'))
            ->where('sales.business_id', $businessId)
            ->where(function ($query) {
                $query->whereNull('sales.sale_status')->orWhere('sales.sale_status', '!=', 'proforma');
            })
            ->where(function ($query) {
                $query->whereNull('sales.payment_status')->orWhere('sales.payment_status', '!=', 'proforma');
            })
            ->when($branchId, fn ($query) => $query->where('sales.branch_id', $branchId))
            ->whereNotNull('sale_items.product_id')
            ->groupBy('sale_items.product_id');
        $this->salesService->excludeReturnedSales($lastSoldSub);

        $periodSoldSub = DB::table('sale_items')
            ->join('sales', 'sales.id', '=', 'sale_items.sale_id')
            ->select('sale_items.product_id', DB::raw('COALESCE(SUM(sale_items.quantity), 0) as period_quantity_sold'))
            ->where('sales.business_id', $businessId)
            ->where(function ($query) {
                $query->whereNull('sales.sale_status')->orWhere('sales.sale_status', '!=', 'proforma');
            })
            ->where(function ($query) {
                $query->whereNull('sales.payment_status')->orWhere('sales.payment_status', '!=', 'proforma');
            })
            ->when($branchId, fn ($query) => $query->where('sales.branch_id', $branchId));

        $this->applyReportDateFilter($periodSoldSub, $filters, 'sales.sale_date');
        $this->salesService->excludeReturnedSales($periodSoldSub);

        $periodSoldSub->whereNotNull('sale_items.product_id')
            ->groupBy('sale_items.product_id');

        $slowMovingProducts = $stockQuery
            ->leftJoinSub($lastSoldSub, 'last_sales', fn ($join) => $join->on('last_sales.product_id', '=', 'products.id'))
            ->leftJoinSub($periodSoldSub, 'period_sales', fn ($join) => $join->on('period_sales.product_id', '=', 'products.id'))
            ->select(
                'products.id',
                'products.name',
                'products.sku',
                DB::raw('COALESCE(SUM(product_stocks.quantity), 0) as stock_on_hand'),
                DB::raw('COALESCE(MAX(period_sales.period_quantity_sold), 0) as period_quantity_sold'),
                DB::raw('MAX(last_sales.last_sold_at) as last_sold_at'),
                DB::raw('DATEDIFF(CURDATE(), COALESCE(MAX(last_sales.last_sold_at), MIN(products.created_at))) as days_without_sale')
            )
            ->groupBy('products.id', 'products.name', 'products.sku')
            ->havingRaw('stock_on_hand > 0')
            ->orderByRaw('period_quantity_sold ASC')
            ->orderByDesc('days_without_sale')
            ->take(8)
            ->get();
        $productToPush = $slowMovingProducts->first(fn ($product) => (float) $product->stock_on_hand > 1
            && (float) $product->period_quantity_sold <= 0
            && (int) $product->days_without_sale >= 30);

        $reportProducts = \App\Models\Product::query()
            ->where('business_id', $businessId)
            ->whereIn('id', $topProducts->pluck('product_id')->merge($slowMovingProducts->pluck('id'))->filter()->unique())
            ->with(['unit', 'purchaseUnit'])
            ->get()
            ->keyBy('id');

        $adviceCards = [
            [
                'title' => __('messages.best_sales_day'),
                'value' => $bestSalesPoint ? ($bestSalesPoint->date ?? $bestSalesPoint->label) : __('messages.no_sales_yet'),
                'note' => $bestSalesPoint ? business_setting('currency', 'TZS') . ' ' . number_format((float) ($bestSalesPoint->gross_sales ?? $bestSalesPoint->total_sales ?? 0), 0) : __('messages.no_activity_selected_period'),
                'icon' => 'bi-graph-up-arrow',
                'tone' => '#059669',
            ],
            [
                'title' => __('messages.lowest_sales_day'),
                'value' => $quietSalesPoint ? ($quietSalesPoint->date ?? $quietSalesPoint->label) : __('messages.no_sales_yet'),
                'note' => $quietSalesPoint ? business_setting('currency', 'TZS') . ' ' . number_format((float) ($quietSalesPoint->gross_sales ?? $quietSalesPoint->total_sales ?? 0), 0) : __('messages.no_activity_selected_period'),
                'icon' => 'bi-arrow-down-right-circle',
                'tone' => '#dc2626',
            ],
            [
                'title' => __('messages.top_salesperson'),
                'value' => $bestSeller->seller_name ?? __('messages.no_seller_yet'),
                'note' => $bestSeller ? business_setting('currency', 'TZS') . ' ' . number_format((float) $bestSeller->net_sales, 0) : __('messages.no_seller_sales_found'),
                'icon' => 'bi-person-check',
                'tone' => '#1264f4',
            ],
            [
                'title' => __('messages.product_to_push'),
                'value' => $productToPush->name ?? __('messages.no_product_to_push'),
                'note' => $productToPush ? __('messages.in_stock_count', ['count' => number_format((float) $productToPush->stock_on_hand, 0)]) : __('messages.no_promo_candidate'),
                'icon' => 'bi-megaphone',
                'tone' => '#d97706',
            ],
        ];

        return view('tenant.reports.index', compact(
            'summary',
            'branches',
            'filters',
            'salesTrend',
            'sellerPerformance',
            'topProducts',
            'slowMovingProducts',
            'reportProducts',
            'adviceCards',
            'bestProduct',
            'bestSupplier',
            'periodLabel'
        ));
    }

    private function applyReportDateFilter($query, array $filters, string $dateColumn)
    {
        switch ($filters['date_range'] ?? 'this_month') {
            case 'today':
                $query->whereDate($dateColumn, Carbon::today());
                break;
            case 'yesterday':
                $query->whereDate($dateColumn, Carbon::yesterday());
                break;
            case 'this_week':
                $query->whereBetween($dateColumn, [Carbon::now()->startOfWeek(), Carbon::now()->endOfWeek()]);
                break;
            case 'last_month':
                $query->whereMonth($dateColumn, Carbon::now()->subMonth()->month)
                    ->whereYear($dateColumn, Carbon::now()->subMonth()->year);
                break;
            case 'this_month':
            default:
                $query->whereMonth($dateColumn, Carbon::now()->month)
                    ->whereYear($dateColumn, Carbon::now()->year);
                break;
        }

        return $query;
    }

    public function salesReport(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;

        $filters = $request->all();

        if (empty($filters['date_range'])) {
            $filters['date_range'] = 'this_month';
        }

        if (session()->has('branch_id') && empty($filters['branch_id'])) {
            $filters['branch_id'] = session('branch_id');
        } elseif ($user->branch_id && !$user->isBusinessOwner()) {
            $filters['branch_id'] = $user->branch_id;
        }

        $summary = $this->salesService->getSalesReportSummary($filters);
        $profitSummary = $this->profitService->getProfitSummary(array_merge($filters, ['report_type' => 'sales']));
        $sales = $this->salesService->getSalesReport($filters);
        $topProducts = $this->salesService->getSalesByProduct($filters);
        $salesTrend = $this->salesService->getSalesTrend($filters);
        $branchPerformance = $this->salesService->getSalesByBranch($filters);
        $sellerPerformance = $this->salesService->getSalesBySeller($filters);
        $paymentSummary = $this->salesService->getPaymentSummary($filters);
        $bestProduct = $this->salesService->getSalesByProduct($filters, true)->first();
        $bestSeller = $sellerPerformance->first();
        $periodLabel = $this->salesReportPeriodLabel($filters);

        $branches = $business->branches ?? collect();
        $sellers = \App\Models\User::where('business_id', $business->id)->get(['id', 'name']);
        $customers = \App\Models\Customer::where('business_id', $business->id)->get(['id', 'name']);

        return view('tenant.reports.sales', compact(
            'filters',
            'summary',
            'profitSummary',
            'sales',
            'topProducts',
            'salesTrend',
            'branchPerformance',
            'sellerPerformance',
            'paymentSummary',
            'bestProduct',
            'bestSeller',
            'periodLabel',
            'branches',
            'sellers',
            'customers'
        ));
    }

    public function salesExportPdf(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token && $token->tokenable) {
                auth()->setUser($token->tokenable);
            }
        }

        $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }
        $business = $user->business;

        $filters = $request->all();

        if (empty($filters['date_range'])) {
            $filters['date_range'] = 'this_month';
        }

        if (session()->has('branch_id') && empty($filters['branch_id'])) {
            $filters['branch_id'] = session('branch_id');
        } elseif ($user->branch_id && !$user->isBusinessOwner()) {
            $filters['branch_id'] = $user->branch_id;
        }

        // Export every matching row; screen pagination must never limit the PDF.
        if (function_exists('set_time_limit')) {
            set_time_limit(300);
        }
        $summary = $this->salesService->getSalesReportSummary($filters);
        $rows = $this->salesService->getSalesExportRows($filters);
        $profitSummary = $this->profitService->getProfitSummary(array_merge($filters, ['report_type' => 'sales']));
        $topProduct = $this->salesService->getSalesByProduct($filters, true)->first();
        $topSeller = $this->salesService->getSalesBySeller($filters)->first();
        $allBranches = empty($filters['branch_id']) || $filters['branch_id'] === 'all';
        $branchName = $allBranches ? 'All branches' : ($business->branches()->find($filters['branch_id'])?->name ?? 'Selected branch');
        $period = $this->salesReportPeriodLabel($filters);
        $pdf = app(\App\Services\Tenant\Reports\SalesPdfExporter::class)->render($rows, $summary, [
            'business' => $business->name ?? 'Business',
            'currency' => business_setting('currency', 'TZS'),
            'period' => $period,
            'branch' => $branchName,
            'all_branches' => $allBranches,
            'prepared_by' => $user->name,
            'generated_at' => now()->format('d M Y, H:i'),
            'net_profit' => $profitSummary['net_profit'],
            'expenses' => $profitSummary['expenses'],
            'adjustment_losses' => $profitSummary['adjustment_losses'],
            'profit_share_enabled' => (bool) business_setting('profit_share_enabled', 0),
            'profit_share_percentage' => (float) business_setting('profit_share_percentage', 0),
            'top_product' => $topProduct?->product_name,
            'top_product_revenue' => (float) ($topProduct?->total_revenue ?? 0),
            'top_seller' => $topSeller?->seller_name,
            'top_seller_sales' => (float) ($topSeller?->net_sales ?? 0),
        ]);

        return response($pdf, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="sales_report_' . now()->format('Ymd_His') . '.pdf"',
        ]);
    }

    private function salesReportPeriodLabel(array $filters): string
    {
        if (($filters['date_range'] ?? 'this_month') === 'custom') {
            $from = $filters['from_date'] ?? $filters['start_date'] ?? null;
            $to = $filters['to_date'] ?? $filters['end_date'] ?? null;

            return ($from ? Carbon::parse($from)->format('d M Y') : 'Start') . ' to '
                . ($to ? Carbon::parse($to)->format('d M Y') : 'present');
        }

        $today = Carbon::today();
        [$start, $end] = match ($filters['date_range'] ?? 'this_month') {
            'today' => [$today->copy(), $today->copy()],
            'yesterday' => [$today->copy()->subDay(), $today->copy()->subDay()],
            'this_week' => [$today->copy()->startOfWeek(), $today->copy()],
            'last_month' => [$today->copy()->subMonth()->startOfMonth(), $today->copy()->subMonth()->endOfMonth()],
            default => [$today->copy()->startOfMonth(), $today->copy()],
        };

        return $start->format('d M Y') . ($start->isSameDay($end) ? '' : ' to ' . $end->format('d M Y'));
    }

    public function purchasesReport(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $filters = $request->all();

        if (empty($filters['date_range'])) {
            $filters['date_range'] = 'this_month';
        }

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->branch_id && !$user->isBusinessOwner() ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $query = \App\Models\Purchase::where('business_id', $business->id)->with(['supplier', 'branch', 'items']);

        // Branch filter
        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        } elseif ($user->branch_id && !$user->isBusinessOwner()) {
            $query->where('branch_id', $user->branch_id);
        }

        // Supplier filter
        if (!empty($filters['supplier_id'])) {
            $query->where('supplier_id', $filters['supplier_id']);
        }

        // Status filter
        if (!empty($filters['status']) && $filters['status'] !== 'all') {
            $query->where('status', $filters['status']);
        }

        // Search filter
        if (!empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('purchase_no', 'like', "%{$search}%")
                  ->orWhereHas('supplier', function ($sq) use ($search) {
                      $sq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        // Date range filter
        $now = \Carbon\Carbon::now();
        switch ($filters['date_range']) {
            case 'today':
                $query->whereDate('purchase_date', $now->toDateString());
                break;
            case 'yesterday':
                $query->whereDate('purchase_date', $now->copy()->subDay()->toDateString());
                break;
            case 'this_week':
                $query->whereBetween('purchase_date', [$now->copy()->startOfWeek()->toDateString(), $now->copy()->endOfWeek()->toDateString()]);
                break;
            case 'this_month':
                $query->whereBetween('purchase_date', [$now->copy()->startOfMonth()->toDateString(), $now->copy()->endOfMonth()->toDateString()]);
                break;
            case 'last_month':
                $lastMonth = $now->copy()->subMonth();
                $query->whereBetween('purchase_date', [$lastMonth->startOfMonth()->toDateString(), $lastMonth->endOfMonth()->toDateString()]);
                break;
            case 'custom':
                if (!empty($filters['from_date']) && !empty($filters['to_date'])) {
                    $query->whereBetween('purchase_date', [$filters['from_date'], $filters['to_date']]);
                }
                break;
        }

        // Summary calculations
        $summaryQuery = clone $query;
        $summary = [
            'total_purchases' => (float) $summaryQuery->sum('total'),
            'paid_amount' => (float) $summaryQuery->sum('paid_amount'),
            'due_amount' => (float) $summaryQuery->sum('due_amount'),
            'count' => $summaryQuery->count(),
        ];

        $purchases = $query->latest('purchase_date')->latest('id')->paginate(15)->withQueryString();
        $branches = $business->branches ?? collect();
        $suppliers = \App\Models\Supplier::where('business_id', $business->id)->get(['id', 'name']);

        return view('tenant.reports.purchases', compact('filters', 'summary', 'purchases', 'branches', 'suppliers'));
    }

    public function profit(Request $request)
    {
        $user = auth()->user();
        $filters = array_replace(['date_range' => 'this_month'], $request->all());

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->isSeller() || (!$user->isBusinessOwner() && $user->branch_id) ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $profitData = $this->profitService->getProfitSummary($filters);
        $branches = $user->business->branches;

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
        $this->syncOrphanOrders($user);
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
        $this->syncOrphanOrders($user);
        $businessId = $user->business_id;
        $branchId = $request->filled('branch_id') ? $request->get('branch_id') : (session()->has('branch_id') ? session('branch_id') : ($user->isBusinessOwner() ? null : $user->branch_id));
        $filterUserId = $request->get('user_id');

        $filters = ['date_range' => $request->get('date_range', 'this_month')];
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
        $profitSummary = $this->profitService->getProfitSummary($filters);
        $expenseSummary = $this->expenseService->getExpenseSummary($filters);
        $inventorySummary = $this->inventoryService->getInventorySummary($filters);

        $purchasesQuery = \App\Models\Purchase::where('business_id', $businessId);
        if ($branchId) {
            $purchasesQuery->where('branch_id', $branchId);
        }
        $purchasesSummary = [
            'total_amount' => (float)(clone $purchasesQuery)->sum('total'),
            'paid_amount' => (float)(clone $purchasesQuery)->sum('paid_amount'),
            'due_amount' => (float)(clone $purchasesQuery)->sum('due_amount'),
            'count' => (int)(clone $purchasesQuery)->count(),
        ];

        $pendingCount = \App\Models\Sale::withoutProforma()->where('business_id', $businessId)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->when($filterUserId, fn($q) => $q->where('created_by', $filterUserId))
            ->where('due_amount', '>', 0)
            ->count();

        // 4. Recent Activities
        // Combine sales and service records
        $recentSales = \App\Models\Sale::withoutProforma()->with(['customer', 'branch'])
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

        $recentServices = \App\Models\ServiceRequest::with(['service', 'branch'])
            ->where('business_id', $businessId)
            ->where('payment_status', '!=', 'due')
            ->where('status', 'completed')
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->when($filterUserId, fn($q) => $q->whereHas('technicians', fn($tq) => $tq->where('users.id', $filterUserId)))
            ->latest('created_at')
            ->take(5)
            ->get()
            ->map(function ($request) {
                return [
                    'type' => 'service',
                    'id' => $request->id,
                    'title' => $request->service?->name ?? 'Unknown Service',
                    'total' => (float)$request->paid_amount,
                    'date' => $request->requested_date ? $request->requested_date->format('Y-m-d H:i') : now()->format('Y-m-d H:i'),
                    'subtitle' => $request->branch?->name ?? 'Main Branch',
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
                'sales' => $salesSummary,
                'inventory' => $inventorySummary,
                'purchases' => $purchasesSummary,
                'expenses' => $expenseSummary,
                'profit' => $profitSummary,
                'service_sales' => (float)$serviceSummary['total_amount'],
                'product_sales' => (float)$salesSummary['total_amount'],
                'pending_payments' => (int)$pendingCount,
                'recent_activities' => $activities,
                'low_stock_products' => $lowStock,
                'currency' => $user->business->setting?->currency ?? 'TZS',
                'subscription_days_remaining' => $daysRemaining,
                'subscription_plan_name' => $subscription?->plan?->name ?? $business->plan?->name ?? 'Starter Plan',
            ]
        ]);
    }

    public function profitExportExcel(Request $request)
    {
        $filters = array_replace(['date_range' => 'this_month'], $request->all());
        $profitData = $this->profitService->getProfitSummary($filters);

        return Excel::download(new ProfitExport($profitData, $filters), 'profit_report_' . now()->format('Y_m_d') . '.xlsx');
    }

    public function profitExportPdf(Request $request)
    {
        $filters = array_replace(['date_range' => 'this_month'], $request->all());
        $profitData = $this->profitService->getProfitSummary($filters);

        // Add branch name to filters for the PDF header
        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        $pdf = Pdf::loadView('tenant.reports.exports.profit_pdf', compact('profitData', 'filters'));
        return $pdf->download('profit_report_' . now()->format('Y_m_d') . '.pdf');
    }

    public function profitBreakdownPdf(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        
        $filters = ['date_range' => 'this_month'];
        if (session()->has('branch_id')) {
            $filters['branch_id'] = session('branch_id');
        } elseif ($user->branch_id && !$user->isBusinessOwner()) {
            $filters['branch_id'] = $user->branch_id;
        }
        if ($request->filled('branch_id')) {
            $filters['branch_id'] = $request->branch_id;
        }

        $businessId = $business->id ?? 0;
        $branchId = $filters['branch_id'] ?? null;

        $profitSummary = $this->profitService->getProfitSummary($filters);
        
        $adjustmentMovementsQuery = \App\Models\StockMovement::with(['product:id,name,sku,image', 'creator:id,name', 'branch:id,name'])
            ->where('business_id', $businessId)
            ->financialLosses();
        $this->profitService->applyFilters($adjustmentMovementsQuery, $filters, 'created_at');
        $adjustmentMovements = $adjustmentMovementsQuery->latest()->get();

        $currency = $business->currency_symbol ?? 'TZS';
        $currentProfit = ($profitSummary['revenue'] ?? 0) - ($profitSummary['cogs'] ?? 0) - ($profitSummary['expenses'] ?? 0) - ($profitSummary['adjustment_losses'] ?? 0);

        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        $pdf = Pdf::loadView('tenant.reports.exports.profit_breakdown_pdf', compact(
            'profitSummary',
            'adjustmentMovements',
            'currency',
            'currentProfit',
            'filters',
            'business'
        ));

        return $pdf->download('profit_loss_breakdown_' . now()->format('Y_m_d') . '.pdf');
    }

    public function inventory(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();
        $filters['status'] = $filters['status'] ?? 'in_stock';

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->isSeller() || (!$user->isBusinessOwner() && $user->branch_id) ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $summary = $this->inventoryService->getInventorySummary($filters);
        $products = $this->inventoryService->getInventoryProducts($filters);
        $branches = $user->business->branches;

        return view('tenant.reports.inventory', compact('summary', 'products', 'branches', 'filters'));
    }

    public function inventoryExportExcel(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();
        $filters['status'] = $filters['status'] ?? 'in_stock';

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->isSeller() || (!$user->isBusinessOwner() && $user->branch_id) ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $summary = $this->inventoryService->getInventorySummary($filters);
        $products = $this->inventoryService->getInventoryProducts($filters);

        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        return Excel::download(new InventoryExport($products, $summary, $filters), 'inventory_report_' . now()->format('Y_m_d') . '.xlsx');
    }

    public function inventoryExportPdf(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token && $token->tokenable) {
                auth()->setUser($token->tokenable);
            }
        }

        $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $filters = $request->all();
        $filters['status'] = $filters['status'] ?? 'in_stock';

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->isSeller() || (!$user->isBusinessOwner() && $user->branch_id) ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $summary = $this->inventoryService->getInventorySummary($filters);
        $products = $this->inventoryService->getInventoryProducts($filters);

        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        $pdf = Pdf::loadView('tenant.reports.exports.inventory_pdf', compact('summary', 'products', 'filters'));
        return $pdf->download('inventory_report_' . now()->format('Y_m_d') . '.pdf');
    }

    public function salesReturns(Request $request)
    {
        $user = auth()->user();
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer'],
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date', 'after_or_equal:start_date'],
        ]);

        $branches = $user->business->branches()->where('status', 'active')->get();
        if (!$user->isBusinessOwner() && $user->branch_id) {
            $filters['branch_id'] = $user->branch_id;
        } elseif (!$request->has('branch_id')) {
            $filters['branch_id'] = session('branch_id');
        }

        if (!empty($filters['branch_id']) && !$branches->contains('id', (int) $filters['branch_id'])) {
            abort(404);
        }

        $baseQuery = DB::table('sale_return_items as sri')
            ->join('sale_returns as sr', 'sr.id', '=', 'sri.sale_return_id')
            ->join('sale_items as si', 'si.id', '=', 'sri.sale_item_id')
            ->leftJoin('products as p', 'p.id', '=', 'si.product_id')
            ->leftJoin('purchase_items as pi', 'pi.id', '=', 'sri.purchase_item_id')
            ->leftJoin('purchases as pu', 'pu.id', '=', 'pi.purchase_id')
            ->leftJoin('suppliers as sup', 'sup.id', '=', 'pu.supplier_id')
            ->join('sales as sa', 'sa.id', '=', 'sr.sale_id')
            ->leftJoin('users as u', 'u.id', '=', 'sr.returned_by')
            ->where('sr.business_id', $user->business_id)
            ->when(!empty($filters['branch_id']), fn ($query) => $query->where('sr.branch_id', $filters['branch_id']))
            ->when(!empty($filters['start_date']), fn ($query) => $query->whereDate('sr.created_at', '>=', $filters['start_date']))
            ->when(!empty($filters['end_date']), fn ($query) => $query->whereDate('sr.created_at', '<=', $filters['end_date']));

        $summary = (clone $baseQuery)
            ->selectRaw('
                COALESCE(SUM(sri.quantity), 0) as returned_quantity,
                COALESCE(SUM(sri.return_value), 0) as returned_value,
                COUNT(DISTINCT sr.id) as return_count,
                COUNT(DISTINCT sr.sale_id) as affected_sales
            ')
            ->first();

        $supplierSummary = (clone $baseQuery)
            ->selectRaw("
                COALESCE(sup.id, 0) as supplier_id,
                COALESCE(sup.name, 'Unknown / legacy supplier') as supplier_name,
                COUNT(DISTINCT sr.id) as return_count,
                COUNT(DISTINCT sr.sale_id) as affected_sales,
                SUM(sri.quantity) as returned_quantity,
                SUM(sri.return_value) as returned_value
            ")
            ->groupBy('sup.id', 'sup.name')
            ->orderByDesc('returned_value')
            ->get();

        $returns = (clone $baseQuery)
            ->select([
                'sr.id as return_id',
                'sr.return_no',
                'sr.created_at as returned_at',
                'sr.refund_method',
                'sr.reason',
                'sr.note',
                'sa.id as sale_id',
                'sa.sale_no',
                'p.name as product_name',
                'sri.quantity',
                'sri.unit_price',
                'sri.return_value',
                'pu.id as purchase_id',
                'pu.purchase_no',
                'sup.name as supplier_name',
                'u.name as returned_by',
            ])
            ->orderByDesc('sr.created_at')
            ->orderByDesc('sri.id')
            ->paginate(25)
            ->withQueryString();

        return view('tenant.reports.returns', compact(
            'filters',
            'branches',
            'summary',
            'supplierSummary',
            'returns'
        ));
    }

    public function productTracingExportPdf(Request $request, $product)
    {
        if (!auth()->check() && $request->has('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token && $token->tokenable) {
                auth()->setUser($token->tokenable);
            }
        }

        $user = auth()->user();

        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        if (!$product instanceof \App\Models\Product) {
            $product = \App\Models\Product::where('business_id', $user->business_id)->findOrFail($product);
        }

        $branchId = $request->get('branch_id') ?: (session('branch_id') ?: ($user->branch_id && !$user->isBusinessOwner() ? $user->branch_id : null));
        $branchName = null;
        if ($branchId && $branchId !== 'all') {
            $branchName = \App\Models\Branch::find($branchId)?->name;
        } else if ($product->branch_id) {
            $branchName = \App\Models\Branch::find($product->branch_id)?->name;
        } else if ($user->branch_id) {
            $branchName = \App\Models\Branch::find($user->branch_id)?->name;
        }

        if (!$branchName) {
            $branchName = 'All Branches';
        }

        $currentStock = (float) \DB::table('product_stocks')
            ->where('product_id', $product->id)
            ->where('business_id', $user->business_id)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->sum('quantity');

        $buyPrice = (float) ($product->buy_price ?? 0);
        $oldestBatchPrice = \DB::table('purchase_items')
            ->where('product_id', $product->id)
            ->where('business_id', $user->business_id)
            ->where('remaining_qty', '>', 0)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
            ->orderBy('id', 'asc')
            ->value('buy_price');

        if ($oldestBatchPrice !== null && (float)$oldestBatchPrice > 0) {
            $buyPrice = (float) $oldestBatchPrice;
        }

        $sellPrice = (float) ($product->sell_price ?? $product->price ?? 0);
        $stockValuation = $currentStock * $buyPrice;

        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $type = $request->get('type');

        $movementsQuery = \App\Models\StockMovement::query()
            ->where('product_id', $product->id)
            ->where('business_id', $user->business_id)
            ->when($branchId, fn($q) => $q->where('branch_id', $branchId));

        if ($startDate) {
            $movementsQuery->whereDate('created_at', '>=', $startDate);
        }

        if ($endDate) {
            $movementsQuery->whereDate('created_at', '<=', $endDate);
        }

        if ($type) {
            if ($type === 'in') {
                $movementsQuery->whereIn('type', ['purchase', 'adjustment_add', 'opening_stock', 'return_in', 'sale_return', 'add']);
            } elseif ($type === 'out') {
                $movementsQuery->whereIn('type', ['sale', 'internal_use', 'adjustment_reduce', 'waste', 'return_out', 'reduce', 'out']);
            } else {
                $movementsQuery->where('type', $type);
            }
        }

        $movements = $movementsQuery
            ->with(['creator:id,name', 'branch:id,name', 'reference'])
            ->latest()
            ->get();

        $pdf = Pdf::loadView('tenant.reports.exports.product_tracing_pdf', compact(
            'product',
            'movements',
            'branchName',
            'currentStock',
            'buyPrice',
            'sellPrice',
            'stockValuation',
            'startDate',
            'endDate'
        ));
        return $pdf->download('product_tracing_' . $product->id . '_' . now()->format('Y_m_d') . '.pdf');
    }

    public function expenses(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->isSeller() || (!$user->isBusinessOwner() && $user->branch_id) ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $summary = $this->expenseService->getExpenseSummary($filters, includePaidPayroll: true);
        $categoryBreakdown = $this->expenseService->getExpensesByCategory($filters, includePaidPayroll: true);
        $branches = $user->business->branches;

        return view('tenant.reports.expenses', compact('summary', 'categoryBreakdown', 'branches', 'filters'));
    }

    public function services(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->isSeller() || (!$user->isBusinessOwner() && $user->branch_id) ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $this->getServicesData($filters, $records, $summary, $serviceBreakdown);
        $branches = $user->business->branches;

        return view('tenant.reports.services', compact('summary', 'serviceBreakdown', 'records', 'branches', 'filters'));
    }

    public function servicesExportExcel(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->isSeller() || (!$user->isBusinessOwner() && $user->branch_id) ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $this->getServicesData($filters, $records, $summary, $serviceBreakdown);

        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        return Excel::download(new ServiceExport($records, $summary, $serviceBreakdown, $filters), 'service_report_' . now()->format('Y_m_d') . '.xlsx');
    }

    public function servicesExportPdf(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->isSeller() || (!$user->isBusinessOwner() && $user->branch_id) ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $this->getServicesData($filters, $records, $summary, $serviceBreakdown);

        if (!empty($filters['branch_id'])) {
            $filters['branch_name'] = \App\Models\Branch::find($filters['branch_id'])?->name;
        }

        $pdf = Pdf::loadView('tenant.reports.exports.services_pdf', compact('records', 'summary', 'serviceBreakdown', 'filters'));
        return $pdf->download('service_report_' . now()->format('Y_m_d') . '.pdf');
    }

    public function adjustments(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->isSeller() || (!$user->isBusinessOwner() && $user->branch_id) ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $movements = $this->inventoryService->getAdjustmentMovements($filters);
        $adjustmentSummary = $this->inventoryService->getAdjustmentSummary($filters);
        $branches = $user->business->branches;

        return view('tenant.reports.adjustments', compact('movements', 'adjustmentSummary', 'branches', 'filters'));
    }

    public function serviceCosts(Request $request)
    {
        $user = auth()->user();
        $filters = $request->all();
        $businessId = $user->business_id;

        if (!$request->has('branch_id')) {
            $defaultBranchId = session('branch_id') ?: ($user->isSeller() || (!$user->isBusinessOwner() && $user->branch_id) ? $user->branch_id : null);
            if ($defaultBranchId) {
                $filters['branch_id'] = $defaultBranchId;
            }
        }

        $query = \App\Models\ServiceRequest::where('business_id', $businessId)->where('status', 'completed');
        
        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['date_range'])) {
            if ($filters['date_range'] == 'today') {
                $query->whereDate('requested_date', today());
            } elseif ($filters['date_range'] == 'this_week') {
                $query->whereBetween('requested_date', [now()->startOfWeek(), now()->endOfWeek()]);
            } elseif ($filters['date_range'] == 'this_month') {
                $query->whereMonth('requested_date', now()->month);
            } elseif ($filters['date_range'] == 'last_month') {
                $query->whereMonth('requested_date', now()->subMonth()->month);
            } elseif ($filters['date_range'] == 'custom') {
                if (!empty($filters['from_date'])) {
                    $query->whereDate('requested_date', '>=', $filters['from_date']);
                }
                if (!empty($filters['to_date'])) {
                    $query->whereDate('requested_date', '<=', $filters['to_date']);
                }
            }
        }

        $serviceRequests = $query->with([
            'tools' => fn ($tools) => $tools->where('type', 'consumable'),
            'service',
        ])->get();
        $materials = collect();

        foreach($serviceRequests as $req) {
            foreach($req->tools as $tool) {
                if ($tool->isConsumable() && ($tool->pivot->quantity_used ?? 0) > 0) {
                    $materials->push((object)[
                        'request_number' => $req->request_number,
                        'service_name' => $req->service->name ?? 'N/A',
                        'tool_name' => $tool->name,
                        'quantity' => $tool->pivot->quantity_used,
                        'cost_price' => $tool->cost_price,
                        'total_cost' => $tool->serviceUsageCost((float) $tool->pivot->quantity_used),
                        'date' => $req->requested_date,
                    ]);
                }
            }
        }

        $branches = auth()->user()->business->branches;
        $totalCost = $materials->sum('total_cost');

        return view('tenant.reports.service-costs', compact('materials', 'filters', 'branches', 'totalCost'));
    }

    private function getServicesData($filters, &$records, &$summary, &$serviceBreakdown)
    {
        $business = auth()->user()->business;
        $query = \App\Models\ServiceRequest::where('business_id', $business->id)
            ->where('payment_status', '!=', 'due')
            ->where('status', 'completed');

        if (!empty($filters['branch_id'])) {
            $query->where('branch_id', $filters['branch_id']);
        }

        if (!empty($filters['date_range'])) {
            if ($filters['date_range'] == 'today') {
                $query->whereDate('requested_date', today());
            } elseif ($filters['date_range'] == 'this_week') {
                $query->whereBetween('requested_date', [now()->startOfWeek(), now()->endOfWeek()]);
            } elseif ($filters['date_range'] == 'this_month') {
                $query->whereMonth('requested_date', now()->month);
            } elseif ($filters['date_range'] == 'last_month') {
                $query->whereMonth('requested_date', now()->subMonth()->month);
            } elseif ($filters['date_range'] == 'custom') {
                if (!empty($filters['from_date'])) {
                    $query->whereDate('requested_date', '>=', $filters['from_date']);
                }
                if (!empty($filters['to_date'])) {
                    $query->whereDate('requested_date', '<=', $filters['to_date']);
                }
            }
        }

        $records = $query->with(['service', 'customer', 'branch', 'tools'])->latest()->get();

        $summary = [
            'total_count' => $records->count(),
            'total_revenue' => $records->sum('paid_amount'),
            'total_paid' => $records->sum('paid_amount'),
            'total_due' => $records->sum('due_amount'),
        ];

        $serviceBreakdown = $records->groupBy('service_id')->map(function ($group) {
            return [
                'name' => $group->first()->service?->name ?? 'N/A',
                'count' => $group->count(),
                'revenue' => $group->sum('paid_amount'),
            ];
        })->sortByDesc('revenue');
    }

    public function apiExecutivePulse(Request $request)
    {
        $user = auth()->user();
        $this->syncOrphanOrders($user);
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
            ->withoutProforma()
            ->when($filters['branch_id'] ?? null, fn($q) => $q->where('sales.branch_id', $filters['branch_id']))
            ->select('created_by', 'total', 'id');
        $this->salesService->applyFilters($productSalesQuery, $filters, 'sale_date');

        $serviceSalesQuery = \App\Models\ServiceRequest::where('service_requests.business_id', $user->business_id)
            ->where('service_requests.payment_status', '!=', 'due')
            ->where('service_requests.status', 'completed')
            ->when($filters['branch_id'] ?? null, fn($q) => $q->where('service_requests.branch_id', $filters['branch_id']))
            ->join('service_request_user', 'service_requests.id', '=', 'service_request_user.service_request_id')
            ->select('service_request_user.user_id as created_by', 'service_requests.paid_amount as total', 'service_requests.id');
        $this->serviceReportService->applyFilters($serviceSalesQuery, $filters, 'service_requests.requested_date');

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

    private function syncOrphanOrders($user)
    {
        try {
            $orphanOrders = \App\Models\Order::with('items')
                ->where('business_id', $user->business_id)
                ->where('payment_status', 'paid')
                ->whereNull('sale_id')
                ->get();
            if ($orphanOrders->count() > 0) {
                $saleService = resolve(\App\Services\StockFlowKP\SaleService::class);
                foreach ($orphanOrders as $order) {
                    try {
                        $items = $order->items->map(function ($item) {
                            return [
                                'product_id' => $item->product_id,
                                'quantity' => $item->quantity,
                                'price' => $item->unit_price,
                            ];
                        })->toArray();

                        $saleData = [
                            'branch_id' => $order->branch_id,
                            'customer_id' => null,
                            'sale_date' => $order->created_at ? $order->created_at->toDateString() : now()->toDateString(),
                            'discount' => 0,
                            'tax' => 0,
                            'paid_amount' => $order->total_amount,
                            'payment_method' => $order->payment_method ?? 'cash',
                            'sale_status' => 'completed',
                            'note' => "Storefront Order: {$order->order_number}\nCustomer: " . ($order->customer_name ?? ($order->user ? $order->user->name : 'Guest')) . "\nPhone: " . ($order->customer_phone ?? ($order->user ? $order->user->phone : 'N/A')),
                            'items' => $items,
                        ];

                        $sale = $saleService->create($saleData);
                        $order->update(['sale_id' => $sale->id]);
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error("Failed to auto-convert orphan order {$order->id}: " . $e->getMessage());
                    }
                }
            }
        } catch (\Exception $e) {
            \Illuminate\Support\Facades\Log::error("Error in syncOrphanOrders: " . $e->getMessage());
        }
    }

    public function apiFastMovingProducts(Request $request)
    {
        try {
            $user = auth()->user();
            $businessId = $user->business_id ?? 0;

            $period = $request->input('period', 'last_30_days');
            $branchId = $request->input('branch_id');

            $endDate = \Carbon\Carbon::now()->endOfDay();
            if ($period === 'today') {
                $startDate = \Carbon\Carbon::now()->startOfDay();
            } elseif ($period === 'yesterday') {
                $startDate = \Carbon\Carbon::yesterday()->startOfDay();
                $endDate = \Carbon\Carbon::yesterday()->endOfDay();
            } elseif ($period === 'last_7_days') {
                $startDate = \Carbon\Carbon::now()->subDays(6)->startOfDay();
            } elseif ($period === 'this_month') {
                $startDate = \Carbon\Carbon::now()->startOfMonth();
            } elseif ($period === 'custom' && $request->filled('from_date') && $request->filled('to_date')) {
                $startDate = \Carbon\Carbon::parse($request->from_date)->startOfDay();
                $endDate = \Carbon\Carbon::parse($request->to_date)->endOfDay();
            } else {
                // last_30_days (default)
                $startDate = \Carbon\Carbon::now()->subDays(29)->startOfDay();
            }

            $daysCount = max(1, $startDate->diffInDays($endDate) + 1);

            // Fetch products belonging to business with category via lightweight DB table query
            $productsQuery = DB::table('products')
                ->leftJoin('categories', 'products.category_id', '=', 'categories.id')
                ->where('products.business_id', $businessId);

            if ($branchId) {
                $productsQuery->where('products.branch_id', $branchId);
            }

            $products = $productsQuery->select(
                'products.id',
                'products.local_id',
                'products.name',
                'products.sku',
                'products.image',
                'products.buy_price',
                'products.sell_price',
                'products.quantity',
                'products.created_at',
                'categories.name as category_name'
            )->get();

            // Aggregate Sales Items in date range with discount, additional charges & COGS
            $salesItemsQuery = DB::table('sale_items')
                ->join('sales', 'sale_items.sale_id', '=', 'sales.id')
                ->leftJoin('products', 'sale_items.product_id', '=', 'products.id')
                ->where('sales.business_id', $businessId)
                ->where('sales.sale_status', '!=', 'cancelled')
                ->where('sales.sale_date', '>=', $startDate->toDateString())
                ->where('sales.sale_date', '<=', $endDate->toDateString());
            $this->salesService->excludeProformas($salesItemsQuery);

            if ($branchId) {
                $salesItemsQuery->where('sales.branch_id', $branchId);
            }

            $itemSubtotalSql = "COALESCE(sale_items.subtotal, sale_items.total, sale_items.quantity * sale_items.price, 0)";
            $itemRatioSql = "CASE WHEN COALESCE(sales.subtotal, 0) > 0 THEN ({$itemSubtotalSql} / sales.subtotal) ELSE 0 END";
            $itemDiscountSql = "({$itemRatioSql} * COALESCE(sales.discount, 0))";
            $itemChargesSql = "({$itemRatioSql} * COALESCE(sales.additional_charges, 0))";
            $itemProfitChargesSql = "({$itemRatioSql} * (" . \App\Models\Sale::profitAdditionalChargesSql() . "))";
            $itemNetSalesSql = "({$itemSubtotalSql} - {$itemDiscountSql} + {$itemChargesSql})";
            $itemCostSql = "COALESCE(sale_items.total_cost, sale_items.quantity * COALESCE(sale_items.cost_price, products.buy_price, 0))";
            $itemProfitSql = "({$itemSubtotalSql} - {$itemDiscountSql} + {$itemProfitChargesSql} - {$itemCostSql})";

            $salesAgg = $salesItemsQuery
                ->select(
                    'sale_items.product_id',
                    DB::raw('SUM(sale_items.quantity) as total_qty'),
                    DB::raw("SUM({$itemNetSalesSql}) as total_sales"),
                    DB::raw("SUM({$itemProfitSql}) as total_profit")
                )
                ->groupBy('sale_items.product_id')
                ->get()
                ->keyBy('product_id');

            // Fetch current stock per product from product_stocks table
            $stockQuery = DB::table('product_stocks')
                ->where('business_id', $businessId);

            if ($branchId) {
                $stockQuery->where('branch_id', $branchId);
            }

            $stockMap = $stockQuery
                ->select('product_id', DB::raw('SUM(quantity) as stock_qty'))
                ->groupBy('product_id')
                ->get()
                ->keyBy('product_id');

            $fastMovingList = [];
            $fastMovingCount = 0;
            $lowStockCount = 0;
            $reorderCount = 0;
            $discountCount = 0;

            $mostProfitable = null;
            $topProfitAmount = -1;

            $now = \Carbon\Carbon::now();

            foreach ($products as $prod) {
                $agg = $salesAgg->get($prod->id);
                $qtySold = $agg ? floatval($agg->total_qty) : 0.0;
                $totalSales = $agg ? round(floatval($agg->total_sales), 2) : 0.0;
                $totalProfit = $agg ? round(floatval($agg->total_profit), 2) : 0.0;

                $buyPrice = floatval($prod->buy_price ?? 0);
                $sellPrice = floatval($prod->sell_price ?? 0);
                $profitPerUnit = $qtySold > 0 ? round($totalProfit / $qtySold, 2) : max(0, $sellPrice - $buyPrice);

                $createdAt = $prod->created_at ? \Carbon\Carbon::parse($prod->created_at) : null;
                $daysInStock = $createdAt ? max(1, intval($createdAt->diffInDays($now))) : $daysCount;

                $isNewProduct = ($daysInStock <= 7);
                $recommendDiscount = ($daysInStock >= 30 && $qtySold == 0 && ($stockMap->get($prod->id) ? floatval($stockMap->get($prod->id)->stock_qty) : floatval($prod->quantity ?? 0)) > 0);
                
                if ($recommendDiscount) {
                    $discountCount++;
                }

                $velocity = round($qtySold / $daysCount, 2);

                $st = $stockMap->get($prod->id);
                $currentStock = $st ? floatval($st->stock_qty) : floatval($prod->quantity ?? 0);

                $stockCoverDays = ($velocity > 0) ? round($currentStock / $velocity, 1) : null;

                // Determine speed status
                if ($velocity >= 1.0) {
                    $status = 'Very Fast';
                    $statusIcon = '🔥';
                    $fastMovingCount++;
                } elseif ($velocity >= 0.3) {
                    $status = 'Fast';
                    $statusIcon = '🟢';
                    $fastMovingCount++;
                } elseif ($velocity >= 0.1) {
                    $status = 'Normal';
                    $statusIcon = '🟡';
                } elseif ($velocity > 0) {
                    $status = 'Slow';
                    $statusIcon = '🐢';
                } else {
                    $status = 'No Sales';
                    $statusIcon = '⚪';
                }

                // Determine reorder status
                if ($currentStock <= 0) {
                    $reorderStatus = 'Out of Stock';
                    $reorderIcon = '🔴';
                    $reorderCount++;
                    $lowStockCount++;
                } elseif ($stockCoverDays !== null && $stockCoverDays < 7) {
                    $reorderStatus = 'Reorder Soon';
                    $reorderIcon = '🔴';
                    $reorderCount++;
                    $lowStockCount++;
                } else {
                    $reorderStatus = 'Stock OK';
                    $reorderIcon = '🟢';
                }

                if ($totalProfit > $topProfitAmount && $qtySold > 0) {
                    $topProfitAmount = $totalProfit;
                    $mostProfitable = [
                        'name' => $prod->name,
                        'total_profit' => $totalProfit,
                        'qty_sold' => $qtySold,
                    ];
                }

                $fastMovingList[] = [
                    'id' => $prod->id,
                    'local_id' => $prod->local_id ?? $prod->id,
                    'name' => $prod->name,
                    'category' => $prod->category_name ?? '',
                    'sku' => $prod->sku ?? '',
                    'image' => $prod->image ?? '',
                    'buy_price' => $buyPrice,
                    'sell_price' => $sellPrice,
                    'profit_per_unit' => $profitPerUnit,
                    'total_profit' => $totalProfit,
                    'qty_sold' => $qtySold,
                    'total_sales' => $totalSales,
                    'current_stock' => $currentStock,
                    'velocity' => $velocity,
                    'days_count' => $daysCount,
                    'stock_cover_days' => $stockCoverDays,
                    'days_in_stock' => $daysInStock,
                    'is_new_product' => $isNewProduct,
                    'recommend_discount' => $recommendDiscount,
                    'status' => $status,
                    'status_icon' => $statusIcon,
                    'reorder_status' => $reorderStatus,
                    'reorder_icon' => $reorderIcon,
                ];
            }

            // Sort by Velocity DESC as default
            usort($fastMovingList, function ($a, $b) {
                return $b['velocity'] <=> $a['velocity'];
            });

            return response()->json([
                'success' => true,
                'summary' => [
                    'period' => $period,
                    'days_count' => $daysCount,
                    'fast_moving_count' => $fastMovingCount,
                    'low_stock_count' => $lowStockCount,
                    'reorder_count' => $reorderCount,
                    'discount_count' => $discountCount,
                    'most_profitable' => $mostProfitable,
                ],
                'data' => $fastMovingList,
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate Fast Moving Products report: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function apiConsolidated(Request $request)
    {
        try {
            $user = auth()->user();
            $business = $user ? $user->business : null;
            if (!$business) {
                return response()->json([
                    'success' => false,
                    'message' => 'Business not found.',
                ], 404);
            }

            $hasMultipleBranches = $business->branches()->where('status', 'active')->count() > 1;

            if (!$hasMultipleBranches) {
                return response()->json([
                    'success' => false,
                    'has_multiple_branches' => false,
                    'message' => __('messages.consolidated_report_requires_multiple_branches') ?? 'Consolidated report is only available for businesses with more than one branch.',
                ], 400);
            }

            $data = $this->getConsolidatedReportData($request);

            return response()->json([
                'success' => true,
                'has_multiple_branches' => true,
                'grand_summary' => $data['grandSummary'],
                'branch_metrics' => $data['branchMetrics'],
                'insights' => $data['insights'] ?? [],
                'filters' => $data['filters'],
            ], 200);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Failed to generate Consolidated Report: ' . $e->getMessage(),
            ], 500);
        }
    }

    public function consolidated(Request $request)
    {
        $business = auth()->user()->business;
        if (!$business || $business->branches()->count() <= 1) {
            return redirect()->route('tenant.reports.profit')
                ->with('error', __('messages.consolidated_report_requires_multiple_branches'));
        }

        app()->setLocale($request->get('lang', 'en'));

        $data = $this->getConsolidatedReportData($request);
        return view('tenant.reports.consolidated', $data);
    }

    public function consolidatedExportPdf(Request $request)
    {
        if (!auth()->check() && $request->has('token')) {
            $token = \Laravel\Sanctum\PersonalAccessToken::findToken($request->token);
            if ($token && $token->tokenable) {
                auth()->setUser($token->tokenable);
            }
        }

        $user = auth()->user();
        if (!$user) {
            return response()->json(['message' => 'Unauthenticated.'], 401);
        }

        $business = $user->business;
        if (!$business || $business->branches()->count() <= 1) {
            if ($request->expectsJson() || $request->has('token')) {
                return response()->json(['message' => __('messages.consolidated_report_requires_multiple_branches')], 400);
            }
            return redirect()->route('tenant.reports.profit')
                ->with('error', __('messages.consolidated_report_requires_multiple_branches'));
        }

        app()->setLocale($request->get('lang', 'en'));

        $data = $this->getConsolidatedReportData($request);
        $pdf = Pdf::loadView('tenant.reports.exports.consolidated_pdf', $data);
        $filename = 'consolidated_report_' . date('Y-m-d') . '.pdf';
        return $pdf->download($filename);
    }

    public function consolidatedExportExcel(Request $request)
    {
        $business = auth()->user()->business;
        if (!$business || $business->branches()->count() <= 1) {
            return redirect()->route('tenant.reports.profit')
                ->with('error', __('messages.consolidated_report_requires_multiple_branches'));
        }

        app()->setLocale($request->get('lang', 'en'));

        $data = $this->getConsolidatedReportData($request);
        $filename = 'consolidated_report_' . date('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($data) {
            $file = fopen('php://output', 'w');
            fputs($file, "\xEF\xBB\xBF");

            $profitShareEnabled = $data['grandSummary']['profit_share_enabled'] ?? false;
            $profitSharePercentage = $data['grandSummary']['profit_share_percentage'] ?? 0;

            $headers = [
                'Rank',
                'Branch Name',
                'Total Revenue (TZS)',
                'Paid Sales (TZS)',
                'Credit / Due Sales (TZS)',
                'COGS (TZS)',
                'Gross Profit (TZS)',
                'Operating Expenses - OPEX (TZS)',
                'Stock Losses / Shrinkage (TZS)',
                'Net Profit (TZS)',
                'Net Margin (%)',
            ];

            if ($profitShareEnabled) {
                $headers[] = 'Profit Share (' . number_format($profitSharePercentage, 1) . '%) (TZS)';
                $headers[] = 'Net Profit After Share (TZS)';
            }

            $headers[] = 'Stock Valuation (TZS)';
            $headers[] = 'Stock Cover (Days)';
            $headers[] = 'Low Stock Items';

            fputcsv($file, $headers);

            $coverMap = $data['insights']['cover'] ?? [];
            foreach ($data['branchMetrics'] as $index => $b) {
                $grossProfit = $b['total_sales'] - $b['cogs'];
                $coverDays = $coverMap[$b['id']] ?? null;
                $row = [
                    $index + 1,
                    $b['name'],
                    number_format($b['total_sales'], 2, '.', ''),
                    number_format($b['paid_sales'], 2, '.', ''),
                    number_format($b['due_sales'], 2, '.', ''),
                    number_format($b['cogs'], 2, '.', ''),
                    number_format($grossProfit, 2, '.', ''),
                    number_format($b['operating_expenses'] ?? 0, 2, '.', ''),
                    number_format($b['adjustment_losses'] ?? 0, 2, '.', ''),
                    number_format($b['net_profit'], 2, '.', ''),
                    number_format($b['margin_percent'], 2, '.', '') . '%',
                ];

                if ($profitShareEnabled) {
                    $row[] = number_format($b['profit_share_amount'], 2, '.', '');
                    $row[] = number_format($b['net_profit_after_share'], 2, '.', '');
                }

                $row[] = number_format($b['stock_value'], 2, '.', '');
                $row[] = $coverDays !== null ? number_format($coverDays, 1, '.', '') : 'N/A';
                $row[] = $b['low_stock_count'];

                fputcsv($file, $row);
            }

            fputcsv($file, []);

            $grandGross = $data['grandSummary']['total_sales'] - $data['grandSummary']['cogs'];
            $totalRow = [
                'TOTAL',
                'All Active Branches',
                number_format($data['grandSummary']['total_sales'], 2, '.', ''),
                number_format($data['grandSummary']['paid_sales'], 2, '.', ''),
                number_format($data['grandSummary']['due_sales'], 2, '.', ''),
                number_format($data['grandSummary']['cogs'], 2, '.', ''),
                number_format($grandGross, 2, '.', ''),
                number_format($data['grandSummary']['operating_expenses'] ?? 0, 2, '.', ''),
                number_format($data['grandSummary']['adjustment_losses'] ?? 0, 2, '.', ''),
                number_format($data['grandSummary']['net_profit'], 2, '.', ''),
                number_format($data['grandSummary']['margin_percent'], 2, '.', '') . '%',
            ];

            if ($profitShareEnabled) {
                $totalRow[] = number_format($data['grandSummary']['profit_share_amount'], 2, '.', '');
                $totalRow[] = number_format($data['grandSummary']['net_profit_after_share'], 2, '.', '');
            }

            $totalRow[] = number_format($data['grandSummary']['stock_value'], 2, '.', '');
            $totalRow[] = '';
            $totalRow[] = $data['grandSummary']['low_stock_count'];

            fputcsv($file, $totalRow);

            // Payment Modes Section
            if (!empty($data['insights']['paymentMatrix'])) {
                fputcsv($file, []);
                fputcsv($file, ['PAYMENT MODES & RECEIVABLES BY BRANCH']);
                fputcsv($file, ['Branch', 'Cash (TZS)', 'Mobile Money (TZS)', 'Bank / POS Card (TZS)', 'Other (TZS)', 'Total Collected (TZS)', 'Period Credit Sales (TZS)', 'Total Outstanding Receivables (TZS)']);
                foreach ($data['insights']['paymentMatrix'] as $pm) {
                    fputcsv($file, [
                        $pm['branch'],
                        number_format($pm['cash'], 2, '.', ''),
                        number_format($pm['mobile_money'], 2, '.', ''),
                        number_format($pm['bank_card'], 2, '.', ''),
                        number_format($pm['other'], 2, '.', ''),
                        number_format($pm['total_collected'], 2, '.', ''),
                        number_format($pm['period_credit'], 2, '.', ''),
                        number_format($pm['outstanding_receivables'], 2, '.', ''),
                    ]);
                }
            }

            // Smart Transfer Suggestions Section
            if (!empty($data['insights']['suggestions'])) {
                fputcsv($file, []);
                fputcsv($file, ['SMART STOCK TRANSFER SUGGESTIONS']);
                fputcsv($file, ['Product', 'From Branch', 'Donor Qty', 'To Branch', 'Receiver Qty', 'Suggested Transfer Qty', 'Estimated Value (TZS)']);
                foreach ($data['insights']['suggestions'] as $sug) {
                    fputcsv($file, [
                        $sug['name'],
                        $sug['from'],
                        $sug['from_available'] ?? '',
                        $sug['to'],
                        $sug['to_available'] ?? '',
                        $sug['quantity'],
                        number_format($sug['estimated_value'] ?? 0, 2, '.', ''),
                    ]);
                }
            }

            // Slow / Dead Stock Section
            if (!empty($data['insights']['slow'])) {
                fputcsv($file, []);
                fputcsv($file, ['SLOW-MOVING & DEAD STOCK (60+ DAYS)']);
                fputcsv($file, ['Branch', 'Product', 'Quantity', 'Days Without Sale', 'Band', 'Stock Value (TZS)']);
                foreach ($data['insights']['slow'] as $sl) {
                    fputcsv($file, [
                        $sl['branch'],
                        $sl['name'],
                        $sl['quantity'],
                        $sl['days'],
                        $sl['days'] >= 90 ? '90+ Days' : '60-89 Days',
                        number_format($sl['stock_value'] ?? 0, 2, '.', ''),
                    ]);
                }
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    protected function getConsolidatedReportData(Request $request)
    {
        $business = auth()->user()->business;
        $businessId = $business->id;

        $setting = DB::table('settings')->where('business_id', $businessId)->first();
        $profitShareEnabled = (bool) ($setting->profit_share_enabled ?? false);
        $profitSharePercentage = (float) ($setting->profit_share_percentage ?? 0);

        $dateRange = $request->get('date_range', 'this_month');
        $startDate = null;
        $endDate = null;

        if ($dateRange === 'today') {
            $startDate = now()->startOfDay();
            $endDate = now()->endOfDay();
        } elseif ($dateRange === 'yesterday') {
            $startDate = now()->subDay()->startOfDay();
            $endDate = now()->subDay()->endOfDay();
        } elseif ($dateRange === 'this_week') {
            $startDate = now()->startOfWeek();
            $endDate = now()->endOfWeek();
        } elseif ($dateRange === 'this_month') {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        } elseif ($dateRange === 'last_month') {
            $startDate = now()->subMonth()->startOfMonth();
            $endDate = now()->subMonth()->endOfMonth();
        } elseif ($dateRange === 'custom' && $request->filled('start_date') && $request->filled('end_date')) {
            $startDate = \Carbon\Carbon::parse($request->start_date)->startOfDay();
            $endDate = \Carbon\Carbon::parse($request->end_date)->endOfDay();
        } else {
            $startDate = now()->startOfMonth();
            $endDate = now()->endOfMonth();
        }

        $branches = $business->branches()->where('status', 'active')->get();

        $branchMetrics = [];

        $grandTotalSales = 0;
        $grandPaidSales = 0;
        $grandDueSales = 0;
        $grandCogs = 0;
        $grandExpenses = 0;
        $grandOperatingExpenses = 0;
        $grandAdjustmentLosses = 0;
        $grandNetProfit = 0;
        $grandStockValue = 0;
        $grandLowStockCount = 0;
        $grandProfitShareAmount = 0;

        foreach ($branches as $branch) {
            $salesQuery = DB::table('sales')
                ->where('business_id', $businessId)
                ->where('branch_id', $branch->id)
                ->where('sale_status', '!=', 'cancelled')
                ->whereBetween('sale_date', [$startDate->format('Y-m-d H:i:s'), $endDate->format('Y-m-d H:i:s')]);
            $this->salesService->excludeProformas($salesQuery, '');

            $paidSales  = (float) $salesQuery->sum('paid_amount');
            $dueSales   = (float) $salesQuery->sum('due_amount');
            $salesCount = $salesQuery->count();

            $profit = $this->profitService->getProfitSummary([
                'branch_id' => $branch->id,
                'date_range' => 'custom',
                'from_date' => $startDate->format('Y-m-d'),
                'to_date' => $endDate->format('Y-m-d'),
                'report_type' => 'all',
            ]);
            $totalSales = $profit['revenue'];
            $cogs = $profit['cogs'];
            $expenses = $profit['expenses'] + $profit['adjustment_losses'];
            $netProfit = $profit['net_profit'];
            $marginPercent = $totalSales > 0 ? ($netProfit / $totalSales) * 100 : 0;

            $profitShareAmount = $profit['profit_share_amount'];
            $netProfitAfterShare = $profit['net_profit_after_share'];

            // Match the current stock and buying price shown in this branch's inventory.
            $inventoryProducts = InventoryValueService::branchProducts($businessId, $branch->id);
            $stockValuation = InventoryValueService::total(
                $inventoryProducts,
                InventoryValueService::activeBatchPrice($businessId, $branch->id)
            );
            $lowStockCount = (clone $inventoryProducts)
                ->whereRaw('COALESCE(ps.available_stock, 0) <= products.stock_alert_level')
                ->count('products.id');

            $branchMetrics[] = [
                'id' => $branch->id,
                'name' => $branch->name,
                'code' => $branch->code ?? '',
                'is_main' => $branch->is_main,
                'sales_count' => $salesCount,
                'total_sales' => $totalSales,
                'paid_sales' => $paidSales,
                'due_sales' => $dueSales,
                'cogs' => $cogs,
                'expenses' => $expenses,
                'operating_expenses' => $profit['expenses'],
                'adjustment_losses' => $profit['adjustment_losses'],
                'net_profit' => $netProfit,
                'margin_percent' => round($marginPercent, 1),
                'profit_share_amount' => $profitShareAmount,
                'net_profit_after_share' => $netProfitAfterShare,
                'stock_value' => $stockValuation,
                'low_stock_count' => $lowStockCount,
            ];

            $grandTotalSales += $totalSales;
            $grandPaidSales += $paidSales;
            $grandDueSales += $dueSales;
            $grandCogs += $cogs;
            $grandExpenses += $expenses;
            $grandOperatingExpenses += $profit['expenses'];
            $grandAdjustmentLosses += $profit['adjustment_losses'];
            $grandNetProfit += $netProfit;
            $grandStockValue += $stockValuation;
            $grandLowStockCount += $lowStockCount;
            $grandProfitShareAmount += $profitShareAmount;
        }

        usort($branchMetrics, function ($a, $b) {
            return $b['net_profit'] <=> $a['net_profit'];
        });

        $grandMarginPercent = $grandTotalSales > 0 ? ($grandNetProfit / $grandTotalSales) * 100 : 0;
        $grandNetProfitAfterShare = $grandNetProfit - $grandProfitShareAmount;

        $grandSummary = [
            'total_sales' => $grandTotalSales,
            'paid_sales' => $grandPaidSales,
            'due_sales' => $grandDueSales,
            'cogs' => $grandCogs,
            'expenses' => $grandExpenses,
            'operating_expenses' => $grandOperatingExpenses,
            'adjustment_losses' => $grandAdjustmentLosses,
            'net_profit' => $grandNetProfit,
            'margin_percent' => round($grandMarginPercent, 1),
            'stock_value' => $grandStockValue,
            'low_stock_count' => $grandLowStockCount,
            'profit_share_enabled' => $profitShareEnabled,
            'profit_share_percentage' => $profitSharePercentage,
            'profit_share_amount' => $grandProfitShareAmount,
            'net_profit_after_share' => $grandNetProfitAfterShare,
        ];

        $filters = [
            'date_range' => $dateRange,
            'start_date' => $startDate ? $startDate->format('Y-m-d') : '',
            'end_date' => $endDate ? $endDate->format('Y-m-d') : '',
        ];

        $insights = app(\App\Services\Tenant\Reports\ConsolidatedInsightsService::class)->build($businessId, $branches, $branchMetrics, $startDate, $endDate);

        return [
            'business' => $business,
            'branches' => $branches,
            'branchMetrics' => $branchMetrics,
            'grandSummary' => $grandSummary,
            'insights' => $insights,
            'filters' => $filters,
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];
    }
}
