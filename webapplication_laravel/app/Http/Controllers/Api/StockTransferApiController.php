<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\PurchaseItem;
use App\Services\StockFlowKP\StockService;
use App\Services\Tenant\Accounting\StockTransferJournalService;
use App\Services\StockFlowKP\TransferUnitService;
use App\Services\StockFlowKP\TransferExpenseService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;

class StockTransferApiController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {}

    /**
     * Display a listing of stock transfers.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            $business = $user->business;

            $query = StockTransfer::with(['fromBranch', 'toBranch', 'sender', 'receiver', 'canceller', 'items.product.unit'])
                ->where('business_id', $business->id);

            // Filter by branch if user is not owner
            if (!$user->isBusinessOwner() && $user->branch_id) {
                $userBranch = $user->branch_id;
                $query->where(function ($q) use ($userBranch) {
                    $q->where('from_branch_id', $userBranch)
                      ->orWhere('to_branch_id', $userBranch);
                });
            }

            if ($request->filled('from_branch_id')) {
                $query->where('from_branch_id', $request->from_branch_id);
            }

            if ($request->filled('to_branch_id')) {
                $query->where('to_branch_id', $request->to_branch_id);
            }

            if ($request->filled('status') && $request->status !== 'all') {
                $query->where('status', $request->status);
            }

            if ($request->filled('search')) {
                $search = $request->search;
                $query->where(function ($q) use ($search) {
                    $q->where('transfer_number', 'like', "%{$search}%")
                      ->orWhere('notes', 'like', "%{$search}%");
                });
            }

            $perPage = $request->get('per_page', 20);
            $transfers = $query->latest('id')->paginate($perPage);

            // Stats
            $statsQuery = StockTransfer::where('business_id', $business->id);
            if (!$user->isBusinessOwner() && $user->branch_id) {
                $statsQuery->where(function ($q) use ($user) {
                    $q->where('from_branch_id', $user->branch_id)
                      ->orWhere('to_branch_id', $user->branch_id);
                });
            }

            $stats = [
                'total_transfers' => (clone $statsQuery)->count(),
                'pending_count' => (clone $statsQuery)->whereIn('status', ['pending', 'in_transit'])->count(),
                'completed_count' => (clone $statsQuery)->where('status', 'completed')->count(),
                'total_sent_quantity' => (float)(clone $statsQuery)->where('status', 'completed')->sum('total_sent_quantity'),
            ];

            return response()->json([
                'success' => true,
                'message' => 'Stock transfers retrieved successfully',
                'data' => [
                    'transfers' => $transfers->items(),
                    'current_page' => $transfers->currentPage(),
                    'last_page' => $transfers->lastPage(),
                    'total' => $transfers->total(),
                    'stats' => $stats,
                ]
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error retrieving stock transfers: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Get branches and available products for creating a transfer.
     */
    public function createData(Request $request): JsonResponse
    {
        try {
            $user = auth()->user();
            $business = $user->business;
            $branches = $business->branches()->where('status', 'active')->get();

            $fromBranchId = $request->get('from_branch_id') ?: ($user->isBusinessOwner() ? ($branches->first()->id ?? null) : $user->branch_id);

            $products = [];
            if ($fromBranchId) {
                $products = Product::where('business_id', $business->id)
                    ->where('status', 'active')
                    ->where('product_type', '!=', 'ingredient')
                    ->with(['category', 'unit', 'purchaseUnit'])
                    ->get()
                    ->map(function ($product) use ($fromBranchId, $business) {
                        $stock = DB::table('product_stocks')
                            ->where('business_id', $business->id)
                            ->where('branch_id', $fromBranchId)
                            ->where('product_id', $product->id)
                            ->value('quantity') ?? 0;

                        $product->available_stock = (float) $stock;
                        return $product;
                    })
                    ->filter(function ($product) {
                        return $product->available_stock > 0;
                    })
                    ->values();
            }

            return response()->json([
                'success' => true,
                'data' => [
                    'branches' => $branches,
                    'from_branch_id' => $fromBranchId,
                    'products' => $products,
                ]
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error fetching create data: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Store a newly created stock transfer.
     */
    public function store(Request $request): JsonResponse
    {
        $user = auth()->user();
        $business = $user->business;

        $validated = $request->validate([
            'from_branch_id' => 'required|exists:branches,id',
            'to_branch_id' => 'required|exists:branches,id|different:from_branch_id',
            'shipping_cost' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:1000',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|exists:products,id',
            'items.*.quantity' => 'required|numeric|gt:0',
            'items.*.unit_id' => 'nullable|integer',
        ]);

        try {
            $transfer = DB::transaction(function () use ($validated, $user, $business) {
                app(StockTransferJournalService::class)->lockBusiness($user);
                $fromBranch = Branch::where('business_id', $business->id)->findOrFail($validated['from_branch_id']);
                $toBranch = Branch::where('business_id', $business->id)->findOrFail($validated['to_branch_id']);

                $datePrefix = now()->format('Ymd');
                $latestId = StockTransfer::where('business_id', $business->id)->max('id') ?? 0;
                $transferNumber = 'TRF-' . $datePrefix . '-' . str_pad($latestId + 1, 4, '0', STR_PAD_LEFT);

                $totalItems = 0;
                $totalSentQuantity = 0;
                $totalCost = 0;
                $transferItemsData = [];

                foreach ($validated['items'] as $index => $itemData) {
                    $product = Product::where('business_id', $business->id)->findOrFail($itemData['product_id']);
                    $normalized = app(TransferUnitService::class)->normalize($product, $itemData, "items.$index");
                    $qty = $normalized['quantity_sent'];

                    $reduceResult = $this->stockService->reduceStock(
                        product: $product,
                        quantity: $qty,
                        type: 'transfer_out',
                        referenceType: StockTransfer::class,
                        referenceId: null,
                        note: "Uhamisho wa Stock ({$transferNumber}) kwenda " . $toBranch->name,
                        branchId: $fromBranch->id
                    );

                    $unitCost = $reduceResult['unit_cost'] ?? $product->buy_price;
                    $itemTotalCost = $reduceResult['total_cost'] ?? ($unitCost * $qty);

                    $totalItems++;
                    $totalSentQuantity += $qty;
                    $totalCost += $itemTotalCost;

                    $transferItemsData[] = array_merge($normalized, [
                        'product_id' => $product->id,
                        'quantity_sent' => $qty,
                        'quantity_received' => null,
                        'unit_cost' => $unitCost,
                        'total_cost' => $itemTotalCost,
                    ]);
                }

                $transfer = StockTransfer::create([
                    'business_id' => $business->id,
                    'transfer_number' => $transferNumber,
                    'from_branch_id' => $fromBranch->id,
                    'to_branch_id' => $toBranch->id,
                    'status' => 'in_transit',
                    'total_items' => $totalItems,
                    'total_sent_quantity' => $totalSentQuantity,
                    'total_received_quantity' => 0,
                    'total_cost' => $totalCost,
                    'shipping_cost' => (float)($validated['shipping_cost'] ?? 0),
                    'notes' => $validated['notes'] ?? null,
                    'created_by' => $user->id,
                    'dispatched_at' => now(),
                ]);

                foreach ($transferItemsData as $itemData) {
                    $itemData['stock_transfer_id'] = $transfer->id;
                    StockTransferItem::create($itemData);
                }

                app(TransferExpenseService::class)->recordShippingCost($transfer);
                app(StockTransferJournalService::class)->dispatch($user, $transfer);

                return $transfer;
            });

            $transfer->load(['fromBranch', 'toBranch', 'sender', 'items.product.unit']);

            return response()->json([
                'success' => true,
                'message' => "Stock Transfer {$transfer->transfer_number} created and dispatched successfully.",
                'data' => $transfer,
            ], 201);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Display the specified stock transfer.
     */
    public function show($id): JsonResponse
    {
        try {
            $user = auth()->user();
            $transfer = StockTransfer::where('business_id', $user->business_id)
                ->with(['fromBranch', 'toBranch', 'sender', 'receiver', 'canceller', 'items.product.unit', 'items.product.category'])
                ->findOrFail($id);

            return response()->json([
                'success' => true,
                'data' => $transfer,
            ]);
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Stock transfer not found: ' . $e->getMessage(),
            ], 404);
        }
    }

    /**
     * Mark stock transfer as received at target branch.
     */
    public function receive(Request $request, $id): JsonResponse
    {
        $user = auth()->user();
        $transfer = StockTransfer::where('business_id', $user->business_id)->findOrFail($id);

        if (!in_array($transfer->status, ['pending', 'in_transit'])) {
            return response()->json([
                'success' => false,
                'message' => 'Transfer cannot be received because status is ' . strtoupper($transfer->status),
            ], 422);
        }

        try {
            DB::transaction(function () use ($transfer, $request, $user) {
                app(StockTransferJournalService::class)->lockBusiness($user);
                $transfer = StockTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
                if (! in_array($transfer->status, ['pending', 'in_transit'])) {
                    throw new Exception('Transfer cannot be received.');
                }
                $transfer->load('items.product', 'fromBranch', 'toBranch');
                $request->validate(['items' => 'sometimes|array', 'items.*' => 'nullable|numeric|min:0']);
                $itemsInput = $request->input('items', []); // Map of item_id => received_qty
                $totalReceivedQty = 0;

                foreach ($transfer->items as $item) {
                    $alreadyReceived = (float) ($item->quantity_received ?? 0);
                    $receivedQty = isset($itemsInput[$item->id])
                        ? (float)$itemsInput[$item->id]
                        : (float)$item->quantity_sent;

                    if ($receivedQty < 0) {
                        throw new Exception("Received quantity cannot be negative for product: " . $item->product->name);
                    }

                    if ($receivedQty > (float) $item->quantity_sent) {
                        throw new Exception('Received quantity exceeds sent quantity.');
                    }
                    if ($receivedQty < $alreadyReceived) {
                        throw new Exception('Received quantity cannot be less than the quantity already received.');
                    }
                    $receivedNow = round($receivedQty - $alreadyReceived, 3);
                    if ($receivedNow > 0) {
                        $item->product->validateQuantity($receivedNow, "items.{$item->id}");
                    }

                    $item->update([
                        'quantity_received' => $receivedQty,
                    ]);

                    $totalReceivedQty += $receivedQty;

                    if ($receivedNow > 0) {
                        // Add stock to target branch
                        $this->stockService->addStock(
                            product: $item->product,
                            quantity: $receivedNow,
                            cost: $item->unit_cost,
                            type: 'transfer_in',
                            referenceType: StockTransfer::class,
                            referenceId: $transfer->id,
                            note: "Kupokea Uhamisho wa Stock ({$transfer->transfer_number}) kutoka " . $transfer->fromBranch->name,
                            branchId: $transfer->to_branch_id
                        );
                    }
                }

                $transfer->update([
                    'status' => round($totalReceivedQty, 3) >= (float) $transfer->total_sent_quantity ? 'completed' : 'in_transit',
                    'total_received_quantity' => $totalReceivedQty,
                    'received_by' => $user->id,
                    'received_at' => now(),
                ]);
            });

            $transfer->load(['fromBranch', 'toBranch', 'sender', 'receiver', 'items.product.unit']);

            return response()->json([
                'success' => true,
                'message' => "Stock Transfer {$transfer->transfer_number} received successfully.",
                'data' => $transfer,
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Cancel stock transfer and return stock to origin branch.
     */
    public function cancel(Request $request, $id): JsonResponse
    {
        $user = auth()->user();
        $transfer = StockTransfer::where('business_id', $user->business_id)->findOrFail($id);

        if (!in_array($transfer->status, ['pending', 'in_transit'])) {
            return response()->json([
                'success' => false,
                'message' => 'Transfer cannot be cancelled.',
            ], 422);
        }

        $validated = $request->validate([
            'rejection_reason' => 'nullable|string|max:500',
        ]);

        try {
            DB::transaction(function () use ($transfer, $validated, $user) {
                app(StockTransferJournalService::class)->lockBusiness($user);
                $transfer = StockTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
                if (! in_array($transfer->status, ['pending', 'in_transit'])) {
                    throw new Exception('Transfer cannot be cancelled.');
                }
                $transfer->load('items.product', 'fromBranch', 'toBranch');

                foreach ($transfer->items as $item) {
                    $remaining = round(max(0, (float) $item->quantity_sent - (float) $item->quantity_received), 3);
                    if ($remaining <= 0) {
                        continue;
                    }
                    $this->stockService->addStock(
                        product: $item->product,
                        quantity: $remaining,
                        cost: $item->unit_cost,
                        type: 'transfer_cancel',
                        referenceType: StockTransfer::class,
                        referenceId: $transfer->id,
                        note: "Kughairi Uhamisho wa Stock ({$transfer->transfer_number}) kwenda " . $transfer->toBranch->name,
                        branchId: $transfer->from_branch_id
                    );
                }

                $transfer->update([
                    'status' => 'cancelled',
                    'rejection_reason' => $validated['rejection_reason'] ?? 'Cancelled by supervisor',
                    'cancelled_by' => $user->id,
                    'cancelled_at' => now(),
                ]);
            });

            $transfer->load(['fromBranch', 'toBranch', 'sender', 'canceller', 'items.product.unit']);

            return response()->json([
                'success' => true,
                'message' => "Stock Transfer {$transfer->transfer_number} cancelled and stock returned to origin branch.",
                'data' => $transfer,
            ]);

        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Download PDF for a stock transfer.
     */
    public function downloadPdf(Request $request, $id)
    {
        try {
            $user = auth()->user();
            if (!$user && $request->has('token')) {
                $user = \App\Models\User::whereHas('tokens', function ($q) use ($request) {
                    $q->where('token', hash('sha256', $request->query('token')));
                })->first();
            }

            if (!$user) {
                return response()->json(['message' => 'Unauthenticated'], 401);
            }

            $transfer = StockTransfer::where('business_id', $user->business_id)->findOrFail($id);
            $transfer->load(['fromBranch', 'toBranch', 'sender', 'receiver', 'canceller', 'items.product.unit']);
            $currency = business_setting('currency', 'TZS');

            $pdf = Pdf::loadView('tenant.stock_transfers.pdf', compact('transfer', 'currency'));
            return $pdf->download('stock_transfer_' . $transfer->transfer_number . '.pdf');
        } catch (Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error generating PDF: ' . $e->getMessage(),
            ], 500);
        }
    }
}
