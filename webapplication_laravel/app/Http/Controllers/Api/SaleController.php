<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\StockFlowKP\SaleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\Rule;

class SaleController extends Controller
{
    public function __construct(
        protected SaleService $saleService
    ) {}

    private function requireSalesPermission(string $permission): void
    {
        $user = Auth::user();
        abort_unless($user && ($user->hasPermission('manage_sales') || $user->hasPermission($permission)), 403);
    }

    private function assertBranchAccess($user, $branchId): void
    {
        abort_unless($branchId && ($user->isBusinessOwner() || in_array((int) $branchId, $user->assignedBranchIds(), true)), 403);
    }

    private function accessibleSales($user)
    {
        return Sale::where('business_id', $user->business_id)
            ->when(! $user->isBusinessOwner(), fn ($query) => $query->whereIn('branch_id', $user->assignedBranchIds()));
    }

    /**
     * List all sales for the authenticated user's business.
     */
    public function index(Request $request)
    {
        $this->requireSalesPermission('view_sales');
        $user = Auth::user();
        if ($request->filled('branch_id')) $this->assertBranchAccess($user, $request->input('branch_id'));

        Log::info('📋 API SALES: Listing sales', [
            'user_id' => $user->id,
            'business_id' => $user->business_id,
        ]);

        try {
            $query = \App\Models\Sale::with(['customer', 'branch', 'creator', 'payments', 'items.product', 'items.service', 'returns.items'])
                ->withCount('returns')
                ->withSum('items', 'total_cost')
                ->withSum('items', 'subtotal')
                ->withSum('items', 'profit_amount')
                ->where('business_id', $user->business_id)
                ->when(! $user->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $user->assignedBranchIds()));

            $documentType = $request->input('document_type');
            $returnStatus = $request->input('return_status');
            if ($documentType === 'proforma' || $request->input('payment_status') === 'proforma') {
                $query->proforma();
            } elseif ($returnStatus === 'returned') {
                $query->withoutProforma()->where(function ($returns) {
                    $returns->whereHas('returns')->orWhere('payment_status', 'returned');
                });
            } elseif ($documentType === 'sales_records') {
                $query->withoutProforma()
                    ->whereDoesntHave('returns')
                    ->where(function ($payments) {
                        $payments->whereNull('payment_status')->orWhere('payment_status', '!=', 'returned');
                    });
            }

            if ($user->isSeller()) {
                $query->where('created_by', $user->id);
                if ($user->branch_id) {
                    $query->where('branch_id', $user->branch_id);
                } else {
                    $query->whereRaw('1 = 0');
                }
            } elseif ($request->filled('branch_id')) {
                $query->where('branch_id', $request->branch_id);
            } elseif ($user->branch_id && !$user->isBusinessOwner()) {
                $query->where('branch_id', $user->branch_id);
            }

            if ($request->filled('payment_status') && $request->payment_status !== 'proforma') {
                if ($request->payment_status == 'loan') {
                    $query->whereIn('payment_status', ['due', 'partial']);
                } else {
                    $query->where('payment_status', $request->payment_status);
                }
            }

            if ($request->filled('date_range') && $request->date_range !== 'all') {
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
                        $startDate = $request->input('start_date') ?: $request->input('from_date');
                        $endDate = $request->input('end_date') ?: $request->input('to_date');
                        if ($startDate && $endDate) {
                            $query->whereBetween('sale_date', [$startDate, $endDate]);
                        }
                        break;
                }
            }

            $search = trim((string) $request->input('search', ''));
            if ($search !== '') {
                $term = '%' . addcslashes($search, '%_\\') . '%';
                $query->where(function ($q) use ($term) {
                    $q->where('sale_no', 'like', $term)
                        ->orWhere('note', 'like', $term)
                        ->orWhereHas('customer', fn ($c) => $c->where('name', 'like', $term)->orWhere('phone', 'like', $term))
                        ->orWhereHas('items.product', fn ($p) => $p->where('name', 'like', $term)->orWhere('sku', 'like', $term))
                        ->orWhereHas('items', function ($itemQuery) use ($term) {
                            $itemQuery->where('serial_numbers', 'like', $term)
                                ->orWhereHas('serials.identifiers', fn ($idQuery) => $idQuery->where('identifier', 'like', $term));
                        });
                });
            }

            if ($request->filled('branch_id') && $user->business?->supportsSerialTracking((int) $request->branch_id)) {
                // Keep serial_numbers loaded on items
            }

            $statsQuery = (clone $query)
                ->withoutProforma()
                ->whereDoesntHave('returns')
                ->where(function ($payments) {
                    $payments->whereNull('payment_status')->orWhere('payment_status', '!=', 'returned');
                });

            $totalQuantitySold = \App\Models\SaleItem::whereIn('sale_id', (clone $statsQuery)->select('id'))->sum('quantity');
            $totalReturnedQuantity = \App\Models\SaleReturnItem::whereHas('saleReturn', function ($returnQuery) use ($statsQuery) {
                $returnQuery->whereIn('sale_id', (clone $statsQuery)->select('id'));
            })->sum('quantity');

            // Calculate Stats
            $stats = [
                'total_sales_amount' => (clone $statsQuery)->sum('total'),
                'net_sales_amount' => (clone $statsQuery)->sum(\Illuminate\Support\Facades\DB::raw('total - COALESCE(tax, 0)')),
                'total_quantity_sold' => max(0, (float) $totalQuantitySold - (float) $totalReturnedQuantity),
            ];

            $sales = $query->orderByDesc('sale_date')->latest()->paginate($request->get('per_page', 15));

            Log::info('✅ API SALES: Listed successfully', [
                'total_in_page' => count($sales->items()),
                'sales_dates' => collect($sales->items())->map(fn($s) => $s->sale_date)->toArray(),
            ]);

            return response()->json([
                'status' => 'success',
                'success' => true,
                'message' => 'Sales retrieved successfully',
                'data' => $sales,
                'stats' => $stats,
            ]);
        } catch (\Exception $e) {
            Log::error('❌ API SALES: Error listing sales', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Error retrieving sales',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get data for creating a new sale.
     */
    public function createData(Request $request)
    {
        $this->requireSalesPermission('create_sales');
        $user = Auth::user();
        $business = $user->business;
        $branchId = $request->get('branch_id') ?: $user->branch_id;
        if ($branchId || ! $user->isBusinessOwner()) $this->assertBranchAccess($user, $branchId);

        Log::info('📋 API SALES: Fetching create data', [
            'user_id' => $user->id,
            'branch_id' => $branchId,
        ]);

        try {
            $branches = $business->branches()->where('status', 'active')
                ->when(! $user->isBusinessOwner(), fn ($q) => $q->whereIn('branches.id', $user->assignedBranchIds()))
                ->get(['id', 'name']);

            $customers = \App\Models\Customer::where('business_id', $user->business_id)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'phone']);

            $products = \App\Models\Product::where('business_id', $user->business_id)
                ->where('status', 'active')
                ->where('product_type', '!=', 'ingredient')
                ->when($branchId, function ($q) use ($branchId) {
                    $q->where(function ($sq) use ($branchId) {
                        $sq->where('branch_id', $branchId)
                           ->orWhereNull('branch_id')
                           ->orWhereExists(function ($sub) use ($branchId) {
                               $sub->select(\Illuminate\Support\Facades\DB::raw(1))
                                   ->from('product_stocks')
                                   ->whereColumn('product_stocks.product_id', 'products.id')
                                   ->where('product_stocks.branch_id', $branchId);
                           });
                    });
                })
                ->with(['stocks' => function ($q) use ($branchId) {
                    if ($branchId) {
                        $q->where('branch_id', $branchId);
                    }
                }])
                ->get();

            return response()->json([
                'status' => 'success',
                'success' => true,
                'data' => [
                    'branches' => $branches,
                    'customers' => $customers,
                    'products' => $products,
                    'branch_id' => $branchId,
                    'business_id' => $user->business_id,
                ],
            ]);
        } catch (\Exception $e) {
            Log::error('❌ API SALES: Error fetching create data', [
                'error' => $e->getMessage(),
            ]);

            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Error fetching sale creation data',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created sale in storage.
     */
    public function store(Request $request)
    {
        $this->requireSalesPermission('create_sales');
        $user = Auth::user();
        if ($request->filled('branch_id')) $this->assertBranchAccess($user, $request->input('branch_id'));

        Log::info('📋 API SALES: Creating new sale', [
            'user_id' => $user->id,
            'business_id' => $user->business_id,
        ]);

        $validated = $request->validate([
            'branch_id' => ['required', Rule::exists('branches', 'id')->where('business_id', $user->business_id)],
            'customer_id' => ['nullable', Rule::exists('customers', 'id')->where('business_id', $user->business_id)],
            'service_request_id' => ['nullable', 'exists:service_requests,id'],
            'sale_no' => ['nullable', 'string', 'max:255'],
            'client_request_id' => ['nullable', 'string', 'max:100'],
            'sale_date' => ['required', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'additional_charges' => ['nullable', 'numeric', 'min:0'],
            'round_off' => ['nullable', 'numeric', 'between:-1000,1000'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'in:cash,bank,mobile_money,unpaid,proforma'],
            'sale_status' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'exists:products,id'],
            'items.*.service_id' => ['nullable', 'exists:services,id'],
            'items.*.serial_numbers' => ['nullable', 'string', 'max:2100000'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.unit_id' => ['nullable', 'integer'],
            'items.*.price' => ['required', 'numeric', 'gte:0'],
        ]);

        if (($validated['paid_amount'] ?? 0) > 0 && in_array($validated['payment_method'] ?? null, ['unpaid', 'proforma'], true)) {
            throw \Illuminate\Validation\ValidationException::withMessages(['payment_method' => 'Choose a payment method for a paid amount.']);
        }

        try {
            $sale = $this->saleService->create($validated);

            Log::info('✅ API SALES: Created successfully', [
                'sale_id' => $sale->id,
                'sale_no' => $sale->sale_no,
            ]);

            return response()->json([
                'status' => 'success',
                'success' => true,
                'message' => 'Sale created successfully',
                'data' => $sale,
            ], 201);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['message' => $e->getMessage(), 'errors' => $e->errors()], 422);
        } catch (\Exception $e) {
            Log::error('❌ API SALES: Error creating sale', [
                'error' => $e->getMessage(),
                'user_id' => $user->id,
            ]);

            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Error creating sale',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Display the specified sale.
     */
    public function show($id)
    {
        $this->requireSalesPermission('view_sales');
        $user = Auth::user();

        Log::info('📋 API SALES: Fetching sale details', [
            'sale_id' => $id,
            'user_id' => $user->id,
        ]);

        try {
            $sale = $this->accessibleSales($user)
                ->with(['customer', 'branch', 'items.product', 'creator', 'payments'])
                ->findOrFail($id);
            $this->loadReturnDetails($sale);

            Log::info('✅ API SALES: Sale data fetched', [
                'items_count' => count($sale->items),
                'first_item_product' => count($sale->items) > 0 ? data_get($sale->items[0], 'product.name', 'N/A') : 'N/A',
            ]);

            return response()->json([
                'status' => 'success',
                'success' => true,
                'data' => $sale,
            ]);
        } catch (\Exception $e) {
            Log::error('❌ API SALES: Error fetching sale details', [
                'error' => $e->getMessage(),
                'sale_id' => $id,
            ]);
            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Sale not found',
            ], 404);
        }
    }

    private function loadReturnDetails(Sale $sale): Sale
    {
        $sale->load([
            'items' => fn ($query) => $query->withSum('returns as returned_quantity', 'quantity'),
            'items.product.unit', 'items.service', 'returns.items',
        ]);
        $isProforma = $sale->sale_status === 'proforma' || $sale->payment_status === 'proforma';
        foreach ($sale->items as $item) {
            $item->returnable_quantity = !$isProforma && $item->product?->tracksInventory()
                ? max(0, (float) $item->quantity - (float) $item->returned_quantity)
                : 0;
            $item->return_unit = $item->product?->unit?->short_name ?? $item->product?->unit?->name ?? 'pcs';
            $item->return_allows_decimal = $item->product?->acceptsDecimalQuantity() ?? false;
        }

        return $sale;
    }

    public function returnItems(Request $request, $id)
    {
        $user = Auth::user();
        abort_unless($user->isBusinessOwner() || $user->hasPermission('return_sales'), 403);
        $sale = $this->accessibleSales($user)
            ->findOrFail($id);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*' => ['required', 'numeric', 'min:0'],
            'refund_method' => ['required', 'in:cash,bank,mobile_money,cheque'],
            'reason' => ['required', 'in:customer_did_not_like,wrong_item,damaged_item,quality_issue,other'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);

        $saleReturn = $this->saleService->returnItems(
            $sale, $validated['items'], $validated['refund_method'],
            $validated['reason'], $validated['note'] ?? null, $user->id
        );

        return response()->json([
            'success' => true,
            'status' => 'success',
            'message' => 'Sale items returned successfully.',
            'data' => $this->loadReturnDetails($sale->refresh()->load(['customer', 'branch', 'creator', 'payments'])),
            'return' => $saleReturn,
        ], 201);
    }

    /**
     * Add a payment to a sale.
     */
    public function addPayment(Request $request, $id)
    {
        $this->requireSalesPermission('edit_sales');
        $user = Auth::user();
        $sale = $this->accessibleSales($user)->findOrFail($id);

        Log::info('📋 API SALES: Recording payment', [
            'sale_id' => $id,
            'user_id' => $user->id,
        ]);

        $validated = $request->validate([
            'amount' => ['required', 'numeric', 'gt:0'],
            'method' => ['required', 'string', 'max:50'],
            'paid_at' => ['required', 'date'],
            'reference' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string'],
        ]);

        try {
            $this->saleService->recordPayment($sale, $validated);

            Log::info('✅ API SALES: Payment recorded successfully', [
                'sale_id' => $id,
            ]);

            return response()->json([
                'status' => 'success',
                'success' => true,
                'message' => 'Payment recorded successfully',
                'data' => $sale->refresh()->load(['payments']),
            ]);
        } catch (\Exception $e) {
            Log::error('❌ API SALES: Error recording payment', [
                'error' => $e->getMessage(),
                'sale_id' => $id,
            ]);

            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Error recording payment',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Generate and stream the sale invoice PDF.
     */
    public function invoice(Request $request, $id)
    {
        $this->requireSalesPermission('view_sales');
        $user = Auth::user();
        $sale = $this->accessibleSales($user)->with(['customer', 'branch', 'items.product', 'creator'])->findOrFail($id);

        try {
            $business = $user->business;
            $settings = $business->setting;

            $logo = null;
            if ($business->logo && \Illuminate\Support\Facades\Storage::disk('public')->exists($business->logo)) {
                $logo = base64_encode(\Illuminate\Support\Facades\Storage::disk('public')->get($business->logo));
                $logo = 'data:image/png;base64,' . $logo;
            }

            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('tenant.sales.invoice', compact('sale', 'settings', 'logo'));

            return $pdf->stream('Invoice-' . $sale->sale_no . '.pdf');
        } catch (\Exception $e) {
            Log::error('❌ API SALES: Error generating invoice', [
                'error' => $e->getMessage(),
                'sale_id' => $id,
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'Error generating invoice',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Remove the specified sale from storage.
     */
    public function destroy($id)
    {
        $this->requireSalesPermission('delete_sales');
        $user = Auth::user();
        $sale = $this->accessibleSales($user)->with(['items.product'])->findOrFail($id);

        Log::info('📋 API SALES: Deleting sale', [
            'sale_id' => $id,
            'user_id' => $user->id,
        ]);

        try {
            $this->saleService->delete($sale);

            Log::info('✅ API SALES: Sale deleted successfully', [
                'sale_id' => $id,
            ]);

            return response()->json([
                'status' => 'success',
                'success' => true,
                'message' => 'Sale deleted and stock reversed successfully',
            ]);
        } catch (\Exception $e) {
            Log::error('❌ API SALES: Error deleting sale', [
                'error' => $e->getMessage(),
                'sale_id' => $id,
            ]);

            return response()->json([
                'status' => 'error',
                'success' => false,
                'message' => 'Error deleting sale',
                'error' => $e->getMessage(),
            ], 500);
        }
    }
}
