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

class SaleController extends Controller
{
    public function __construct(
        protected SaleService $saleService
    ) {}

    /**
     * List all sales for the authenticated user's business.
     */
    public function index(Request $request)
    {
        $user = Auth::user();

        Log::info('📋 API SALES: Listing sales', [
            'user_id' => $user->id,
            'business_id' => $user->business_id,
        ]);

        try {
            $query = \App\Models\Sale::with(['customer', 'branch', 'creator', 'payments'])
                ->where('business_id', $user->business_id);

            if ($request->filled('branch_id')) {
                $query->where('branch_id', $request->branch_id);
            }

            if ($request->filled('payment_status')) {
                if ($request->payment_status == 'loan') {
                    $query->whereIn('payment_status', ['due', 'partial']);
                } else {
                    $query->where('payment_status', $request->payment_status);
                }
            }

            // Calculate Stats
            $stats = [
                'total_sales_amount' => (clone $query)->sum('total'),
                'net_sales_amount' => (clone $query)->sum(\Illuminate\Support\Facades\DB::raw('total - COALESCE(tax, 0)')),
                'total_quantity_sold' => \App\Models\SaleItem::whereHas('sale', function ($q) use ($user, $request) {
                    $q->where('business_id', $user->business_id);
                    if ($request->filled('branch_id')) {
                        $q->where('branch_id', $request->branch_id);
                    }
                })->sum('quantity'),
            ];

            $sales = $query->latest()->paginate($request->get('per_page', 15));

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
        $user = Auth::user();
        $business = $user->business;
        $branchId = $request->get('branch_id') ?: $user->branch_id;

        Log::info('📋 API SALES: Fetching create data', [
            'user_id' => $user->id,
            'branch_id' => $branchId,
        ]);

        try {
            $branches = $business->branches()->where('status', 'active')->get(['id', 'name']);

            $customers = \App\Models\Customer::where('business_id', $user->business_id)
                ->where('status', 'active')
                ->orderBy('name')
                ->get(['id', 'name', 'phone']);

            $products = \App\Models\Product::where('business_id', $user->business_id)
                ->when($branchId, fn($q) => $q->where('branch_id', $branchId))
                ->where('status', 'active')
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
        $user = Auth::user();

        Log::info('📋 API SALES: Creating new sale', [
            'user_id' => $user->id,
            'business_id' => $user->business_id,
        ]);

        $validated = $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
            'customer_id' => ['nullable', 'exists:customers,id'],
            'sale_no' => ['nullable', 'string', 'max:255'],
            'sale_date' => ['required', 'date'],
            'discount' => ['nullable', 'numeric', 'min:0'],
            'tax' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'payment_method' => ['nullable', 'string', 'in:cash,bank,mobile_money'],
            'sale_status' => ['nullable', 'string', 'max:50'],
            'note' => ['nullable', 'string'],

            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'exists:products,id'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0'],
            'items.*.price' => ['required', 'numeric', 'gte:0'],
        ]);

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
                'data' => $sale->load(['customer', 'branch', 'items.product', 'creator']),
            ], 201);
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
        $user = Auth::user();

        Log::info('📋 API SALES: Fetching sale details', [
            'sale_id' => $id,
            'user_id' => $user->id,
        ]);

        try {
            $sale = \App\Models\Sale::where('business_id', $user->business_id)
                ->with(['customer', 'branch', 'items.product', 'creator', 'payments'])
                ->findOrFail($id);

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

    /**
     * Add a payment to a sale.
     */
    public function addPayment(Request $request, $id)
    {
        $user = Auth::user();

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
            $sale = \App\Models\Sale::where('business_id', $user->business_id)->findOrFail($id);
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
        $user = Auth::user();

        try {
            $sale = \App\Models\Sale::where('business_id', $user->business_id)
                ->with(['customer', 'branch', 'items.product', 'creator'])
                ->findOrFail($id);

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
        $user = Auth::user();

        Log::info('📋 API SALES: Deleting sale', [
            'sale_id' => $id,
            'user_id' => $user->id,
        ]);

        try {
            $sale = \App\Models\Sale::where('business_id', $user->business_id)
                ->with(['items.product'])
                ->findOrFail($id);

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
