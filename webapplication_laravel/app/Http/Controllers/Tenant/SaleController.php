<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\Tenant\SalesExport;
use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Customer;
use App\Services\StockFlowKP\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Barryvdh\DomPDF\Facade\Pdf;
use SimpleSoftwareIO\QrCode\Facades\QrCode;
use Maatwebsite\Excel\Facades\Excel;

class SaleController extends Controller
{
    private const POS_CATALOG_PAGE_SIZE = 48;

    public function __construct(
        protected SaleService $saleService
    ) {}

    public function edit(Sale $sale, \App\Services\StockFlowKP\SaleEditingService $editing)
    {
        $actor = Auth::user();
        $editing->authorize($actor, $sale);
        $sale->load(['items.product', 'items.service', 'customer', 'branch']);
        $customers = Customer::where('business_id', $actor->business_id)->orderBy('name')->get(['id', 'name']);
        $version = $editing->version($sale);

        return view('tenant.sales.edit', compact('sale', 'customers', 'version'));
    }

    public function update(Request $request, Sale $sale, \App\Services\StockFlowKP\SaleEditingService $editing)
    {
        $sale = $editing->update($request->user(), $sale, $request->all());

        return redirect()->route('tenant.sales.show', $sale)->with('success', __('messages.sale_edit_saved'));
    }

    public function index(Request $request)
    {
        $user = Auth::user();
        $business = $user->business;

        $query = Sale::with(['customer', 'branch', 'creator', 'order.user', 'payments'])
            ->where('business_id', $business->id);

        $selectedSeller = null;
        if ($request->filled('created_by')) {
            $request->validate(['created_by' => ['integer', 'min:1']]);
            $selectedSeller = \App\Models\User::where('business_id', $business->id)
                ->where('role', '!=', 'super_admin')->findOrFail($request->integer('created_by'));
            $query->where('created_by', $selectedSeller->id);
            if (! $user->isBusinessOwner()) {
                $query->whereIn('branch_id', $user->assignedBranchIds());
            }
        }

        $isProformaList = $request->input('document_type') === 'proforma'
            || $request->input('payment_status') === 'proforma';
        $isProformaList ? $query->proforma() : $query->withoutProforma();
        $isReturnedList = !$isProformaList && $request->input('return_status') === 'returned';
        if ($isReturnedList) {
            $query->where(function ($returns) {
                $returns->whereHas('returns')->orWhere('payment_status', 'returned');
            });
        } elseif (!$isProformaList) {
            $query->withoutFullyReturned();
        }

        abort_if($isProformaList && $request->filled('export'), 422, 'Export sales from Sales Records. Print individual proforma invoices from their actions.');

        if ($user->isSeller()) {
            $query->where('created_by', $user->id);
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        if ($request->filled('payment_status')) {
            if ($request->payment_status == 'loan') {
                $query->whereIn('payment_status', ['due', 'partial']);
            } else {
                $query->where('payment_status', $request->payment_status);
            }
        }

        if ($request->has('has_tax')) {
            if ($request->has_tax == 'yes') {
                $query->where('tax', '>', 0);
            } elseif ($request->has_tax == 'no') {
                $query->where(function ($q) {
                    $q->whereNull('tax')->orWhere('tax', 0);
                });
            }
        }

        $tableSearchInput = trim((string) ($request->input('search') ?: $request->input('customer_name', '')));
        if ($tableSearchInput !== '') {
            $tableSearch = '%' . addcslashes($tableSearchInput, '%_\\') . '%';
            $tableSearchTerms = collect(preg_split('/\s+/', $tableSearchInput))
                ->filter(fn ($term) => mb_strlen($term) >= 2)
                ->map(fn ($term) => '%' . addcslashes($term, '%_\\') . '%')
                ->values();

            $applySmartTextFilter = function ($textQuery, string $column, bool $allowSoundex = false) use ($tableSearch, $tableSearchInput, $tableSearchTerms) {
                $textQuery->where($column, 'like', $tableSearch);

                foreach ($tableSearchTerms as $term) {
                    $textQuery->orWhere($column, 'like', $term);
                }

                if ($allowSoundex && mb_strlen($tableSearchInput) >= 3) {
                    $textQuery->orWhereRaw("SOUNDEX({$column}) = SOUNDEX(?)", [$tableSearchInput]);
                }
            };

            $query->where(function ($q) use ($applySmartTextFilter, $tableSearch, $tableSearchInput) {
                $q->where('sale_no', 'like', $tableSearch)
                ->orWhere('note', 'like', $tableSearch)
                ->orWhereHas('customer', function ($customerQuery) use ($applySmartTextFilter) {
                    $customerQuery->where(function ($nameQuery) use ($applySmartTextFilter) {
                        $applySmartTextFilter($nameQuery, 'name', true);
                    });
                })
                ->orWhereHas('order', function ($orderQuery) use ($applySmartTextFilter) {
                    $orderQuery->where(function ($nameQuery) use ($applySmartTextFilter) {
                        $applySmartTextFilter($nameQuery, 'customer_name', true);
                    })
                        ->orWhereHas('user', function ($userQuery) use ($applySmartTextFilter) {
                            $userQuery->where(function ($nameQuery) use ($applySmartTextFilter) {
                                $applySmartTextFilter($nameQuery, 'name', true);
                            });
                        });
                })
                ->orWhereHas('branch', function ($branchQuery) use ($applySmartTextFilter) {
                    $branchQuery->where(function ($nameQuery) use ($applySmartTextFilter) {
                        $applySmartTextFilter($nameQuery, 'name');
                    });
                })
                ->orWhereHas('items.product', function ($productQuery) use ($applySmartTextFilter) {
                    $productQuery->where(function ($nameQuery) use ($applySmartTextFilter) {
                        $applySmartTextFilter($nameQuery, 'name');
                    });
                })
                ->orWhereHas('items.service', function ($serviceQuery) use ($applySmartTextFilter) {
                    $serviceQuery->where(function ($nameQuery) use ($applySmartTextFilter) {
                        $applySmartTextFilter($nameQuery, 'name');
                    });
                })
                ->orWhereHas('items', function ($itemQuery) use ($tableSearch) {
                    $itemQuery->where('serial_numbers', 'like', $tableSearch)
                        ->orWhereHas('serials.identifiers', function ($idQuery) use ($tableSearch) {
                            $idQuery->where('identifier', 'like', $tableSearch);
                        });
                });

                if (preg_match('/walk|walk-in|walkin|guest|mteja|kawaida|customer/i', $tableSearchInput)) {
                    $q->orWhereNull('customer_id')
                        ->orWhere('customer_id', 0);
                }

                if (is_numeric($tableSearchInput)) {
                    $amount = (float) $tableSearchInput;
                    $q->orWhere('total', $amount)
                        ->orWhere('paid_amount', $amount)
                        ->orWhere('due_amount', $amount);
                }
            });
        }

        $selectedBranchId = $user->isSeller()
            ? $user->branch_id
            : ($request->has('branch_id') ? $request->branch_id : session('branch_id'));
        if ($selectedBranchId) {
            $query->where('branch_id', $selectedBranchId);
        } elseif ($user->branch_id && !$user->isBusinessOwner()) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('date_range')) {
            switch ($request->date_range) {
                case 'today':
                    $query->whereDate('sale_date', now());
                    break;
                case 'yesterday':
                    $query->whereDate('sale_date', now()->subDay());
                    break;
                case 'this_week':
                    $query->whereBetween('sale_date', [now()->startOfWeek(), now()->endOfWeek()]);
                    break;
                case 'last_7_days':
                    $query->whereBetween('sale_date', [now()->subDays(6)->startOfDay(), now()->endOfDay()]);
                    break;
                case 'this_month':
                    $query->whereMonth('sale_date', now()->month)->whereYear('sale_date', now()->year);
                    break;
                case 'last_month':
                    $query->whereMonth('sale_date', now()->subMonth()->month)->whereYear('sale_date', now()->subMonth()->year);
                    break;
                case 'last_30_days':
                    $query->whereBetween('sale_date', [now()->subDays(29)->startOfDay(), now()->endOfDay()]);
                    break;
                case 'this_year':
                    $query->whereYear('sale_date', now()->year);
                    break;
                case 'custom':
                    $request->validate([
                        'start_date' => ['nullable', 'date_format:Y-m-d'],
                        'end_date' => ['nullable', 'date_format:Y-m-d', ...($request->filled('start_date') ? ['after_or_equal:start_date'] : [])],
                    ]);
                    $query->when($request->filled('start_date'), fn ($q) => $q->whereDate('sale_date', '>=', $request->start_date))
                        ->when($request->filled('end_date'), fn ($q) => $q->whereDate('sale_date', '<=', $request->end_date));
                    break;
            }
        }

        if ($request->input('view') === 'daily_paid' && ! $isProformaList && ! $isReturnedList) {
            $dailyPaid = (clone $query)
                ->selectRaw('DATE(sale_date) as sale_day, SUM(COALESCE(paid_amount, 0)) as paid_total')
                ->groupByRaw('DATE(sale_date)')
                ->orderByDesc('sale_day')
                ->get()
                ->groupBy(fn ($day) => \Carbon\Carbon::parse($day->sale_day)->format('Y-m'));

            return view('tenant.sales.daily-paid', compact('dailyPaid'));
        }

        $selectedReturnDate = null;
        $returnedDateGroups = null;
        if ($isReturnedList) {
            $request->validate(['return_date' => ['nullable', 'date_format:Y-m-d']]);
            $selectedReturnDate = $request->input('return_date');
            if ($selectedReturnDate) {
                $query->whereDate('sale_date', $selectedReturnDate);
            } elseif (! $request->filled('export')) {
                $dailySales = (clone $query)->select(['sales.id', 'sales.sale_date'])
                    ->withSum('returns', 'return_value');
                $returnedDateGroups = DB::query()->fromSub($dailySales, 'returned_daily_sales')
                    ->selectRaw('DATE(sale_date) as sale_day, COUNT(*) as sales_count, SUM(COALESCE(returns_sum_return_value, 0)) as returned_value')
                    ->groupByRaw('DATE(sale_date)')->orderByDesc('sale_day')
                    ->paginate(15, ['*'], 'days_page')->appends($request->except('page'));
            }
        }

        if ($request->input('export') === 'excel') {
            $period = $request->input('date_range') === 'custom'
                ? ($request->filled('start_date') ? \Carbon\Carbon::parse($request->start_date)->format('d M Y') : 'Beginning')
                    .' to '.($request->filled('end_date') ? \Carbon\Carbon::parse($request->end_date)->format('d M Y') : 'Present')
                : ($request->filled('date_range') ? ucfirst(str_replace('_', ' ', $request->date_range)) : 'All dates');
            if ($selectedReturnDate) {
                $period = \Carbon\Carbon::parse($selectedReturnDate)->format('d M Y');
            }
            $exportFilters = collect([
                $request->filled('payment_status') ? 'Status: '.$request->payment_status : null,
                in_array($request->input('has_tax'), ['yes', 'no'], true) ? 'Tax: '.$request->has_tax : null,
                $tableSearchInput !== '' ? 'Search: '.$tableSearchInput : null,
            ])->filter()->implode('    |    ');
            return Excel::download(
                new SalesExport((clone $query)->with(['items.product', 'items.service', 'returns.items', 'creator'])
                    ->orderByDesc('sale_date')->latest()->orderByDesc('id'), [
                        'business' => $business->name,
                        'title' => $isReturnedList ? 'RETURNED SALES REPORT' : 'SALES REPORT',
                        'period' => $period,
                        'branch' => $selectedBranchId ? $business->branches()->find($selectedBranchId)?->name ?? 'Selected branch' : 'All accessible branches',
                        'seller' => $selectedSeller?->name,
                        'currency' => business_setting('currency', 'TZS'),
                        'filters' => $exportFilters,
                    ]),
                'sales_records_' . now()->format('Ymd_His') . '.xlsx'
            );
        }

        $totalSalesAmount = (clone $query)->sum('total');
        $totalPaidAmount = (clone $query)->sum('paid_amount');
        $totalDueAmount = (clone $query)->sum('due_amount');
        $netSalesAmount = (clone $query)->sum(DB::raw('total - COALESCE(tax, 0)'));
        $totalTaxAmount = (clone $query)->sum('tax');
        $totalAdditionalCharges = (clone $query)->sum('additional_charges');

        $totalQuantitySold = \App\Models\SaleItem::whereIn('sale_id', (clone $query)->select('id'))->sum('quantity');
        $totalReturnedQuantity = \App\Models\SaleReturnItem::whereHas('saleReturn', function ($returnQuery) use ($query) {
            $returnQuery->whereIn('sale_id', (clone $query)->select('id'));
        })->sum('quantity');
        $totalQuantitySold = max(0, (float) $totalQuantitySold - (float) $totalReturnedQuantity);

        if ($request->has('export') && $request->export === 'pdf') {
            $salesForExport = (clone $query)
                ->with(['items.product.unit', 'items.service', 'returns.items'])
                ->withSum('items', 'profit_amount')
                ->withSum('items', 'total_cost')
                ->withSum('items', 'subtotal')
                ->orderByDesc('sale_date')->latest()->get();
            
            $taxCollected = (clone $query)->sum('tax');
            $addCharges   = (clone $query)->sum('additional_charges');
            $discounts    = (clone $query)->sum('discount');
            $paidAmount   = (clone $query)->sum('paid_amount');
            $dueAmount    = (clone $query)->sum('due_amount');

            $itemProfit = \App\Models\SaleItem::whereIn('sale_id', (clone $query)->select('id'))->sum('profit_amount');
            $returnedProfit = $salesForExport->sum(fn ($sale) => $sale->returns->flatMap->items
                ->sum(fn ($item) => (float) $item->return_value - ((float) $item->quantity * (float) $item->unit_cost)));
            $profitCharges = (clone $query)->sum(DB::raw(\App\Models\Sale::profitAdditionalChargesSql()));
            $itemGrossProfit = $itemProfit - $discounts + $profitCharges - $returnedProfit;

            $summary = [
                'gross_sales'        => $totalSalesAmount,
                'net_sales'          => $netSalesAmount,
                'tax_collected'      => $taxCollected,
                'additional_charges' => $addCharges,
                'discounts'          => $discounts,
                'amount_paid'        => $paidAmount,
                'received_amount'    => $paidAmount,
                'outstanding_balance'=> $dueAmount,
                'due_amount'         => $dueAmount,
                'item_gross_profit'  => $itemGrossProfit,
            ];
            
            $filters = $request->all();
            
            $pdf = Pdf::loadView('tenant.reports.exports.sales_pdf', [
                'sales' => $salesForExport,
                'summary' => $summary,
                'filters' => $filters,
                'business' => $business
            ])->setPaper('a4', 'landscape');
            
            return $pdf->stream('sales_records_' . now()->format('Ymd_His') . '.pdf');
        }

        $sales = $query->with(['items.product', 'items.service', 'returns.items'])
            ->withSum('items', 'profit_amount')
            ->withSum('items', 'total_cost')
            ->withSum('items', 'subtotal')
            ->latest()
            ->paginate(15)
            ->appends($request->query());
        $branches = $business->branches()
            ->where('status', 'active')
            ->when($user->isSeller(), fn ($branchQuery) => $branchQuery->whereKey($user->branch_id))
            ->get();

        return view('tenant.sales.index', compact('sales', 'totalSalesAmount', 'totalPaidAmount', 'totalDueAmount', 'netSalesAmount', 'totalTaxAmount', 'totalAdditionalCharges', 'totalQuantitySold', 'branches', 'isProformaList', 'isReturnedList', 'selectedSeller', 'returnedDateGroups', 'selectedReturnDate'));
    }

    public function due(Request $request)
    {
        $user = Auth::user();
        $business = $user->business;

        $query = Sale::with(['customer', 'branch', 'creator', 'payments'])
            ->where('business_id', $business->id)
            ->outstanding();

        if ($user->isSeller()) {
            $query->where('created_by', $user->id);
            if ($user->branch_id) {
                $query->where('branch_id', $user->branch_id);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        $selectedBranchId = $user->isSeller()
            ? $user->branch_id
            : ($request->has('branch_id') ? $request->branch_id : session('branch_id'));
        if ($selectedBranchId) {
            $query->where('branch_id', $selectedBranchId);
        } elseif ($user->branch_id && ! $user->isBusinessOwner()) {
            $query->where('branch_id', $user->branch_id);
        }

        if ($request->filled('status') && in_array($request->status, ['due', 'partial'], true)) {
            $query->where('payment_status', $request->status);
        }

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $like = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($q) use ($like, $search) {
                $q->where('sale_no', 'like', $like)
                    ->orWhereHas('customer', function ($customerQuery) use ($like) {
                        $customerQuery->where('name', 'like', $like)
                            ->orWhere('phone', 'like', $like);
                    })
                    ->orWhereHas('branch', fn ($b) => $b->where('name', 'like', $like));

                if (is_numeric($search)) {
                    $q->orWhere('due_amount', (float) $search)
                        ->orWhere('total', (float) $search);
                }
            });
        }

        if ($request->filled('date_range')) {
            switch ($request->date_range) {
                case 'today':
                    $query->whereDate('sale_date', now());
                    break;
                case 'yesterday':
                    $query->whereDate('sale_date', now()->subDay());
                    break;
                case 'this_week':
                    $query->whereBetween('sale_date', [now()->startOfWeek(), now()->endOfWeek()]);
                    break;
                case 'last_7_days':
                    $query->whereBetween('sale_date', [now()->subDays(6)->startOfDay(), now()->endOfDay()]);
                    break;
                case 'this_month':
                    $query->whereMonth('sale_date', now()->month)->whereYear('sale_date', now()->year);
                    break;
                case 'last_month':
                    $query->whereMonth('sale_date', now()->subMonth()->month)->whereYear('sale_date', now()->subMonth()->year);
                    break;
                case 'last_30_days':
                    $query->whereBetween('sale_date', [now()->subDays(29)->startOfDay(), now()->endOfDay()]);
                    break;
                case 'this_year':
                    $query->whereYear('sale_date', now()->year);
                    break;
            }
        }

        $summaryRow = (clone $query)->selectRaw('
            COUNT(*) as invoices_count,
            COALESCE(SUM(total), 0) as total_billed,
            COALESCE(SUM(paid_amount), 0) as total_collected,
            COALESCE(SUM(due_amount), 0) as total_due,
            SUM(CASE WHEN payment_status = "due" THEN 1 ELSE 0 END) as unpaid_count,
            SUM(CASE WHEN payment_status = "partial" THEN 1 ELSE 0 END) as partial_count,
            COUNT(DISTINCT customer_id) as customers_count
        ')->first();

        $now = now()->startOfDay();
        $aging = [
            '0_7' => (float) (clone $query)->whereDate('sale_date', '>=', $now->copy()->subDays(7))->sum('due_amount'),
            '8_30' => (float) (clone $query)->whereDate('sale_date', '<', $now->copy()->subDays(7))->whereDate('sale_date', '>=', $now->copy()->subDays(30))->sum('due_amount'),
            '31_plus' => (float) (clone $query)->whereDate('sale_date', '<', $now->copy()->subDays(30))->sum('due_amount'),
        ];

        $sort = $request->input('sort', 'newest');
        if ($sort === 'oldest') {
            $query->orderBy('sale_date', 'asc')->orderBy('id', 'asc');
        } elseif ($sort === 'due_desc') {
            $query->orderByDesc('due_amount')->orderByDesc('sale_date')->orderByDesc('id');
        } else {
            $query->orderByDesc('sale_date')->orderByDesc('id');
        }

        $sales = $query->paginate(15)->appends($request->query());

        $branches = $business->branches()
            ->where('status', 'active')
            ->when($user->isSeller(), fn ($branchQuery) => $branchQuery->whereKey($user->branch_id))
            ->when(! $user->isBusinessOwner() && ! $user->isSeller(), fn ($branchQuery) => $branchQuery->whereIn('id', $user->assignedBranchIds()))
            ->get();

        return view('tenant.sales.due', compact(
            'sales',
            'summaryRow',
            'aging',
            'branches',
            'selectedBranchId',
            'sort'
        ));
    }

    public function create(Request $request)
    {
        $business = Auth::user()->business;
        $branchId = $request->get('branch_id') ?: session('branch_id');

        $branches = $business->branches()->where('status', 'active')->get();

        if (!$branchId) {
            $branchId = Auth::user()->branch_id ?? ($branches->where('is_main', true)->first()->id ?? ($branches->first()->id ?? null));
        }

        if (!$branchId && $branches->count() > 1) {
            return view('tenant.inventory.select_branch', [
                'branches' => $branches,
                'target_route' => 'tenant.sales.create',
                'title' => 'Select Branch for Sale',
                'subtitle' => 'Please select a branch from which inventory will be sold.',
                'button_label' => 'Select Branch'
            ]);
        }

        if (!$branchId && $branches->count() === 1) {
            $branchId = $branches->first()->id;
        }

        if (!$branchId) {
            return redirect()
                ->route('tenant.sales.index')
                ->with('error', 'No active branches found.');
        }

        $currentBranch = $branches->firstWhere('id', (int) $branchId);
        if (!$currentBranch) {
            abort(403, 'Invalid branch selected.');
        }

        $products = $this->posProductsQuery($business->id, (int) $branchId)
            ->orderBy('products.name')
            ->get();

        $this->loadPosDeviceIdentifiers($products, $business->id, (int) $branchId);
        $categoryCounts = $products->countBy('category_id');
        $productCount = $products->count();
        $categories = $categoryCounts->isNotEmpty()
            ? \App\Models\Category::where('business_id', $business->id)
                ->whereIn('id', $categoryCounts->keys())
                ->orderBy('name')
                ->get(['id', 'name'])
            : collect();
        $categories->each(function ($category) use ($categoryCounts) {
            $category->products_count = (int) $categoryCounts->get($category->id, 0);
        });

        $selectedCustomer = old('customer_id')
            ? Customer::where('business_id', $business->id)
                ->where('status', 'active')
                ->find(old('customer_id'))
            : null;

        $services = \App\Models\Service::where('business_id', $business->id)
            ->where(function($q) use ($branchId) {
                $q->where('branch_id', $branchId)->orWhereNull('branch_id');
            })
            ->where('status', true)
            ->get(['id', 'name', 'price', 'cost', 'image']);

        return view('tenant.sales.create', compact(
            'products',
            'productCount',
            'services',
            'categories',
            'branchId',
            'branches',
            'currentBranch',
            'selectedCustomer'
        ));
    }

    public function catalogProducts(Request $request)
    {
        $businessId = (int) Auth::user()->business_id;
        $validated = $request->validate([
            'branch_id' => [
                'required',
                'integer',
                Rule::exists('branches', 'id')->where(
                    fn ($query) => $query->where('business_id', $businessId)->where('status', 'active')
                ),
            ],
            'page' => ['nullable', 'integer', 'min:1'],
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:30'],
            'available_only' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['name_asc', 'name_desc', 'price_asc', 'price_desc'])],
        ]);

        $user = Auth::user();
        $branchId = (int) $validated['branch_id'];
        if ($user->isSeller() && (int) $user->branch_id !== $branchId) {
            abort(403, 'Invalid branch selected.');
        }

        $query = $this->posProductsQuery($businessId, $branchId);
        if (($validated['category'] ?? null) === 'services') {
            $query->whereRaw('1 = 0');
        } elseif (!empty($validated['category']) && $validated['category'] !== 'all') {
            $query->where('products.category_id', (int) $validated['category']);
        }

        $search = trim($validated['search'] ?? '');
        if ($search !== '') {
            $term = '%' . addcslashes($search, '%_\\') . '%';
            $query->where(function ($products) use ($term, $businessId, $branchId) {
                $products->where('products.name', 'like', $term)
                    ->orWhere('products.sku', 'like', $term)
                    ->orWhere('products.barcode', 'like', $term)
                    ->orWhereHas('serials', function ($serialQuery) use ($term, $businessId, $branchId) {
                        $serialQuery->where('business_id', $businessId)
                            ->where('branch_id', $branchId)
                            ->where('status', 'in_stock')
                            ->whereHas('identifiers', fn ($idQuery) => $idQuery->where('identifier', 'like', $term));
                    });
            });
        }

        if ($request->boolean('available_only')) {
            $query->where(function ($availableQuery) {
                $availableQuery->where('products.is_service', true)
                    ->orWhere('branch_stock.quantity', '>', 0);
            });
        }

        $sort = $validated['sort'] ?? 'name_asc';
        if ($sort === 'name_desc') {
            $query->orderByDesc('products.name');
        } elseif ($sort === 'price_asc') {
            $query->orderBy('products.sell_price')->orderBy('products.name');
        } elseif ($sort === 'price_desc') {
            $query->orderByDesc('products.sell_price')->orderBy('products.name');
        } else {
            $query->orderBy('products.name');
        }

        $page = (int) ($validated['page'] ?? 1);
        $pageProducts = $query
            ->offset(($page - 1) * self::POS_CATALOG_PAGE_SIZE)
            ->limit(self::POS_CATALOG_PAGE_SIZE + 1)
            ->get();
        $hasMore = $pageProducts->count() > self::POS_CATALOG_PAGE_SIZE;
        $products = $pageProducts->take(self::POS_CATALOG_PAGE_SIZE);
        $this->loadPosDeviceIdentifiers($products, $businessId, $branchId);

        return response()->json([
            'html' => view('tenant.sales.partials.product-cards', [
                'products' => $products,
                'currency' => business_setting('currency', 'TZS'),
            ])->render(),
            'page' => $page,
            'has_more' => $hasMore,
        ]);
    }

    public function searchCustomers(Request $request)
    {
        $validated = $request->validate([
            'term' => ['nullable', 'string', 'max:100'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $term = trim($validated['term'] ?? '');
        $customers = Customer::query()
            ->where('business_id', Auth::user()->business_id)
            ->where('status', 'active')
            ->when($term !== '', function ($query) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $query->where(function ($customerQuery) use ($like) {
                    $customerQuery->where('name', 'like', $like)
                        ->orWhere('phone', 'like', $like);
                });
            })
            ->orderBy('name')
            ->simplePaginate(20, ['id', 'name', 'phone'], 'page', (int) ($validated['page'] ?? 1));

        return response()->json([
            'results' => $customers->getCollection()->map(fn ($customer) => [
                'id' => $customer->id,
                'text' => $customer->name . ($customer->phone ? ' (' . $customer->phone . ')' : ''),
            ])->values(),
            'pagination' => ['more' => $customers->hasMorePages()],
        ]);
    }

    public function loadPosDeviceIdentifiers(\Illuminate\Database\Eloquent\Collection $products, int $businessId, int $branchId): void
    {
        $products->where('track_serials', true)->load(['serials' => fn ($q) => $q
            ->where('business_id', $businessId)->where('branch_id', $branchId)
            ->where('status', 'in_stock')->with('identifiers')]);
    }

    public function posProductsQuery(int $businessId, int $branchId)
    {
        return Product::query()
            ->leftJoin('product_stocks as branch_stock', function ($join) use ($branchId) {
                $join->on('branch_stock.product_id', '=', 'products.id')
                    ->where('branch_stock.branch_id', '=', $branchId);
            })
            ->leftJoin('units as base_unit', 'base_unit.id', '=', 'products.unit_id')
            ->leftJoin('units as pkg_unit', 'pkg_unit.id', '=', 'products.purchase_unit_id')
            ->select([
                'products.id', 'products.business_id', 'products.branch_id',
                'products.category_id', 'products.unit_id', 'products.purchase_unit_id',
                'products.purchase_unit_factor', 'products.purchase_unit_sell_price',
                'products.track_serials', 'products.allows_decimal', 'products.name', 'products.sku',
                'products.barcode', 'products.sell_price', 'products.is_service',
                'products.image', 'products.product_type', 'products.status',
                DB::raw('COALESCE(branch_stock.quantity, 0) as branch_stock_quantity'),
                DB::raw("COALESCE(NULLIF(base_unit.short_name, ''), base_unit.name, 'pcs') as unit_label"),
                DB::raw("COALESCE(NULLIF(pkg_unit.short_name, ''), pkg_unit.name, '') as purchase_unit_label"),
            ])
            ->where('products.business_id', $businessId)
            ->where('products.status', 'active')
            ->where('products.product_type', '!=', 'ingredient')
            ->where(function ($query) use ($branchId) {
                $query->where('products.branch_id', $branchId)
                    ->orWhereNull('products.branch_id')
                    ->orWhereNotNull('branch_stock.id');
            });
    }

    public function store(Request $request)
    {
        $business = Auth::user()->business;



        $validated = $request->validate([
            'branch_id' => [
                'required',
                Rule::exists('branches', 'id')
                    ->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'customer_id' => [
                'nullable',
                Rule::exists('customers', 'id')->where(fn ($query) => $query->where('business_id', $business->id)),
            ],
            'sale_no' => ['nullable', 'string', 'max:255'],
            'client_request_id' => ['nullable', 'string', 'max:100'],
            'sale_date' => ['required', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'additional_charges' => ['nullable', 'numeric', 'min:0'],
            'round_off' => ['nullable', 'numeric', 'between:-1000,1000'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'max:50'],
            'sale_status' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required_without:items.*.service_id', 'nullable', 'exists:products,id'],
            'items.*.service_id' => ['required_without:items.*.product_id', 'nullable', 'exists:services,id'],
            'items.*.serial_numbers' => ['nullable', 'string', 'max:2100000'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_id' => ['nullable', 'integer'],
            'items.*.price' => ['required', 'numeric', 'gte:0'],
        ]);

        try {
            $sale = $this->saleService->create($validated);

            return redirect()
                ->route('tenant.sales.show', $sale->id)
                ->with('success', 'Sale created successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', $e->getMessage());
        }
    }

    public function show(Sale $sale)
    {
        $user = Auth::user();
        $business = $user->business;

        abort_unless((int) $sale->business_id === (int) $business->id, 404);

        if ($user->isSeller() && (int) $sale->created_by !== (int) $user->id) {
            abort(404);
        }

        $sale->load([
            'customer',
            'branch',
            'items.product',
            'items.returns',
            'creator',
            'payments' => fn ($query) => $query->with('receiver')->orderBy('paid_at')->orderBy('id'),
            'returns.items.saleItem.product',
            'returns.returnedBy',
        ]);

        return view('tenant.sales.show', compact('sale'));
    }

    public function returnItems(Request $request, Sale $sale)
    {
        $user = Auth::user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('return_sales')) {
            return redirect()
                ->back()
                ->with('error', 'Huna ruhusa ya kurejesha bidhaa za mauzo.');
        }

        abort_unless((int) $sale->business_id === (int) $user->business_id, 404);
        if (!$user->isBusinessOwner() && $user->branch_id && (int) $sale->branch_id !== (int) $user->branch_id) {
            abort(404);
        }

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['nullable', 'numeric', 'min:0'],
            'return_units' => ['nullable', 'array'],
            'return_units.*' => ['required', 'in:base,package'],
            'refund_method' => ['required', 'in:cash,bank,mobile_money,cheque'],
            'reason' => ['required', 'in:customer_did_not_like,wrong_item,damaged_item,quality_issue,other'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        try {
            $saleReturn = $this->saleService->returnItems(
                $sale,
                $validated['items'],
                $validated['refund_method'],
                $validated['reason'],
                $validated['note'] ?? null,
                $user->id,
                $validated['return_units'] ?? []
            );

            return redirect()
                ->route('tenant.sales.show', $sale->id)
                ->with('success', "Return {$saleReturn->return_no} recorded. Return value: " . number_format((float) $saleReturn->return_value, 2) . '; refund paid: ' . number_format((float) $saleReturn->refund_amount, 2));
        } catch (\Illuminate\Validation\ValidationException $e) {
            throw $e;
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->withInput()
                ->with('error', 'Error returning sale items: ' . $e->getMessage());
        }
    }

    public function createPayment(Sale $sale)
    {
        $user = Auth::user();
        $isEnterprise = app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user);
        $receivingAccounts = $isEnterprise
            ? app(\App\Services\Tenant\Accounting\ManualReceivableService::class)->receivingAccounts($user, (int) $sale->branch_id)
            : collect();

        return view('tenant.sales.payments.create', compact('sale', 'isEnterprise', 'receivingAccounts'));
    }

    public function addPayment(Request $request, Sale $sale)
    {
        $user = Auth::user();
        $isEnterprise = app(\App\Services\Tenant\Accounting\AccountingAccess::class)->availableTo($user);
        $receivingAccounts = $isEnterprise
            ? app(\App\Services\Tenant\Accounting\ManualReceivableService::class)->receivingAccounts($user, (int) $sale->branch_id)
            : collect();

        $depositRules = ['nullable', 'integer'];
        if ($isEnterprise && $receivingAccounts->isNotEmpty()) {
            $depositRules = ['required', 'integer', Rule::in($receivingAccounts->pluck('id')->all())];
        }

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'string', 'max:50'],
            'paid_at' => ['required', 'date'],
            'deposit_account_id' => $depositRules,
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);

        try {
            $this->saleService->recordPayment($sale, $validated);

            return redirect()
                ->route('tenant.sales.show', $sale->id)
                ->with('success', 'Payment recorded successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', $e->getMessage());
        }
    }

    public function print(Sale $sale)
    {
        $business = Auth::user()->business;

        $sale->load(['customer', 'branch', 'business', 'items.product.category', 'items.service', 'items.returns', 'creator']);
        $settings = $business->settings;
        $invoiceSetting = $business->invoiceSetting;
        $verifyUrl = route('verify.receipt', $sale->id);
        $invoiceQrCode = 'data:image/svg+xml;base64,' . base64_encode(
            QrCode::format('svg')->size(150)->margin(1)->generate($verifyUrl)
        );

        $logo = null;
        foreach (array_filter([$sale->branch?->logo, $business->logo]) as $logoPath) {
            if (Storage::disk('public')->exists($logoPath)) {
                $mime = Storage::disk('public')->mimeType($logoPath);
                $logo = 'data:' . $mime . ';base64,' . base64_encode(Storage::disk('public')->get($logoPath));
                break;
            }
        }

        $signature = null;
        if ($invoiceSetting && $invoiceSetting->digital_signature && Storage::disk('public')->exists($invoiceSetting->digital_signature)) {
            $signature = base64_encode(Storage::disk('public')->get($invoiceSetting->digital_signature));
            $signature = 'data:image/png;base64,' . $signature;
        }

        $stamp = null;
        if ($invoiceSetting && $invoiceSetting->stamp && Storage::disk('public')->exists($invoiceSetting->stamp)) {
            $stamp = base64_encode(Storage::disk('public')->get($invoiceSetting->stamp));
            $stamp = 'data:image/png;base64,' . $stamp;
        }

        $productImages = [];
        foreach ($sale->items->pluck('product')->filter()->unique('id') as $product) {
            if ($product->image && Storage::disk('public')->exists($product->image)) {
                $mime = Storage::disk('public')->mimeType($product->image);
                if (in_array($mime, ['image/jpeg', 'image/png', 'image/gif', 'image/webp'], true)) {
                    $productImages[$product->id] = 'data:' . $mime . ';base64,' . base64_encode(Storage::disk('public')->get($product->image));
                }
            }
        }

        $pdf = Pdf::loadView('tenant.sales.invoice', compact('sale', 'settings', 'invoiceSetting', 'logo', 'signature', 'stamp', 'verifyUrl', 'invoiceQrCode', 'productImages'))
            ->setPaper('a4');
        $pdf->render();
        $dompdf = $pdf->getDomPDF();
        $dompdf->getCanvas()->page_text(510, 819, 'Page {PAGE_NUM} of {PAGE_COUNT}', $dompdf->getFontMetrics()->getFont('Helvetica'), 7, [0.38, 0.47, 0.63]);

        $documentName = ($sale->sale_status === 'proforma' || $sale->payment_status === 'proforma') ? 'Proforma' : 'Invoice';

        $filename = $documentName . '-' . $sale->sale_no . '.pdf';

        return request('download') === 'pdf' ? $pdf->download($filename) : $pdf->stream($filename);
    }

    /**
     * Convert a proforma invoice to a real completed sale.
     */
    public function convertProforma(Request $request, Sale $sale)
    {
        $user = Auth::user();
        if ($sale->business_id !== $user->business_id) {
            abort(403);
        }

        $request->validate([
            'payment_method' => 'nullable|string',
            'paid_amount' => 'nullable|numeric|min:0',
        ]);

        try {
            $oldSaleNo = $sale->sale_no;
            $updatedSale = $this->saleService->convertProformaToSale($sale, $request->all());

            return redirect()
                ->route('tenant.sales.index')
                ->with('success', "Proforma invoice {$oldSaleNo} imebadilishwa kuwa mauzo rasmi ({$updatedSale->sale_no}) kwa mafanikio!");
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Imeshindikana kubadili proforma: ' . $e->getMessage());
        }
    }

    /**
     * Remove the specified sale from storage.
     */
    public function destroy(Sale $sale)
    {
        $user = Auth::user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('delete_sales')) {
            return redirect()
                ->back()
                ->with('error', 'Huna ruhusa ya kufuta mauzo (You do not have permission to delete sales).');
        }

        abort_unless((int) $sale->business_id === (int) $user->business_id, 404);

        if ($user->isSeller() && (int) $sale->created_by !== (int) $user->id) {
            abort(404);
        }

        try {
            $this->saleService->delete($sale);

            return redirect()
                ->route('tenant.sales.index')
                ->with('success', 'Sale deleted successfully.');
        } catch (\Exception $e) {
            return redirect()
                ->back()
                ->with('error', 'Error deleting sale: ' . $e->getMessage());
        }
    }

    /**
     * Delete multiple sales.
     */
    public function bulkDestroy(Request $request)
    {
        $user = Auth::user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('delete_sales')) {
            return redirect()
                ->back()
                ->with('error', 'Huna ruhusa ya kufuta mauzo (You do not have permission to delete sales).');
        }
        $request->validate([
            'sale_ids' => 'required|array',
            'sale_ids.*' => 'integer|exists:sales,id'
        ]);

        $businessId = Auth::user()->business_id;
        $saleIds = $request->sale_ids;

        try {
            DB::beginTransaction();
            $deletedCount = 0;
            foreach ($saleIds as $id) {
                $saleQuery = Sale::where('id', $id)
                    ->where('business_id', $businessId);

                if ($user->isSeller()) {
                    $saleQuery->where('created_by', $user->id);
                }

                $sale = $saleQuery->first();
                
                if ($sale) {
                    $this->saleService->delete($sale);
                    $deletedCount++;
                }
            }
            DB::commit();

            return redirect()
                ->route('tenant.sales.index')
                ->with('success', $deletedCount . ' sales deleted successfully.');
        } catch (\Exception $e) {
            DB::rollBack();
            return redirect()
                ->back()
                ->with('error', 'Error during bulk deletion: ' . $e->getMessage());
        }
    }
}
