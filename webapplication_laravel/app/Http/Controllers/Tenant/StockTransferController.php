<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Product;
use App\Models\StockTransfer;
use App\Models\StockTransferItem;
use App\Models\StockTransferReceipt;
use App\Services\StockFlowKP\StockService;
use App\Services\Tenant\Accounting\StockTransferJournalService;
use App\Services\StockFlowKP\TransferUnitService;
use App\Services\StockFlowKP\TransferExpenseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Barryvdh\DomPDF\Facade\Pdf;
use Exception;

class StockTransferController extends Controller
{
    public function __construct(
        protected StockService $stockService
    ) {}

    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_stock_transfers') && !$user->hasPermission('create_stock_transfer') && !$user->hasPermission('receive_stock_transfer')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branches = $business->branches()->where('status', 'active')->get();

        $query = StockTransfer::with(['fromBranch', 'toBranch', 'sender', 'receiver', 'canceller'])
            ->where('business_id', $business->id);

        // Branch filtering
        $fromBranchId = $request->get('from_branch_id');
        $toBranchId = $request->get('to_branch_id');
        $status = $request->get('status');
        $search = $request->get('search');

        // If not business owner, restrict to user's branch
        if (!$user->isBusinessOwner()) {
            $userBranch = $user->branch_id;
            if ($userBranch) {
                $query->where(function ($q) use ($userBranch) {
                    $q->where('from_branch_id', $userBranch)
                      ->orWhere('to_branch_id', $userBranch);
                });
            }
        }

        if ($fromBranchId) {
            $query->where('from_branch_id', $fromBranchId);
        }

        if ($toBranchId) {
            $query->where('to_branch_id', $toBranchId);
        }

        if ($status && $status !== 'all') {
            $query->where('status', $status);
        }

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('transfer_number', 'like', "%{$search}%")
                  ->orWhere('notes', 'like', "%{$search}%");
            });
        }

        $transfers = $query->latest('id')->paginate(15)->appends($request->query());

        // Stats
        $statsQuery = StockTransfer::where('business_id', $business->id);
        if (!$user->isBusinessOwner() && $user->branch_id) {
            $statsQuery->where(function ($q) use ($user) {
                $q->where('from_branch_id', $user->branch_id)
                  ->orWhere('to_branch_id', $user->branch_id);
            });
        }

        $totalTransfers = (clone $statsQuery)->count();
        $pendingCount = (clone $statsQuery)
            ->where('status', '!=', 'cancelled')
            ->get(['total_sent_quantity', 'total_received_quantity'])
            ->filter(fn ($transfer) => ((float) $transfer->total_sent_quantity - (float) $transfer->total_received_quantity) > 0)
            ->count();
        $completedCount = (clone $statsQuery)->where('status', 'completed')->count();
        $totalSentQuantity = (clone $statsQuery)->where('status', 'completed')->sum('total_sent_quantity');
        $totalReceivedQuantity = (clone $statsQuery)->where('status', 'completed')->sum('total_received_quantity');
        $totalNotReceivedQuantity = (clone $statsQuery)
            ->where('status', '!=', 'cancelled')
            ->get(['total_sent_quantity', 'total_received_quantity'])
            ->sum(fn ($transfer) => max(0, (float) $transfer->total_sent_quantity - (float) $transfer->total_received_quantity));

        return view('tenant.stock_transfers.index', compact(
            'transfers',
            'branches',
            'fromBranchId',
            'toBranchId',
            'status',
            'search',
            'totalTransfers',
            'pendingCount',
            'completedCount',
            'totalSentQuantity',
            'totalReceivedQuantity',
            'totalNotReceivedQuantity'
        ));
    }

    public function create(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_stock_transfer')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branches = $business->branches()->where('status', 'active')->get();

        if ($branches->count() < 2) {
            return redirect()->route('tenant.stock-transfers.index')
                ->with('error', 'Biashara yako lazima iwe na angalau matawi 2 ili kuhamisha bidhaa.');
        }

        $fromBranchId = $request->get('from_branch_id') ?: ($user->isBusinessOwner() ? ($branches->first()->id ?? null) : $user->branch_id);
        
        // Products available in the selected origin branch with stock quantity (> 0)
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

        return view('tenant.stock_transfers.create', compact('branches', 'fromBranchId', 'products'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_stock_transfer')) {
            abort(403, 'Unauthorized access.');
        }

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

                // Generate transfer number: TRF-20260929-0001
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

                    // Reduce stock from origin branch
                    $reduceResult = $this->stockService->reduceStock(
                        product: $product,
                        quantity: $qty,
                        type: 'transfer_out',
                        referenceType: StockTransfer::class,
                        referenceId: null, // Will update after transfer creation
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

            return redirect()->route('tenant.stock-transfers.show', $transfer)
                ->with('success', "Stock Transfer {$transfer->transfer_number} imetengenezwa na kutumwa kikamilifu!");

        } catch (Exception $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(StockTransfer $transfer)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_stock_transfers') && !$user->hasPermission('create_stock_transfer') && !$user->hasPermission('receive_stock_transfer')) {
            abort(403, 'Unauthorized access.');
        }

        if ($transfer->business_id !== $user->business_id) {
            abort(403);
        }

        $transfer->load([
            'fromBranch',
            'toBranch',
            'sender',
            'receiver',
            'canceller',
            'items.product.unit',
            'items.product.category',
            'receipts.receiver',
            'receipts.branch',
            'receipts.items.product.unit',
        ]);
        $currency = business_setting('currency', 'TZS');

        return view('tenant.stock_transfers.show', compact('transfer', 'currency'));
    }

    public function receive(Request $request, StockTransfer $transfer)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('receive_stock_transfer')) {
            abort(403, 'Unauthorized access.');
        }

        if ($transfer->business_id !== $user->business_id) {
            abort(403);
        }

        try {
            DB::transaction(function () use ($transfer, $request, $user) {
                app(StockTransferJournalService::class)->lockBusiness($user);
                $transfer = StockTransfer::whereKey($transfer->id)->lockForUpdate()->firstOrFail();
                $transfer->load('items.product', 'fromBranch', 'toBranch');
                $remainingBeforeReceive = $transfer->items->sum(function ($item) {
                    return max(0, (float) $item->quantity_sent - (float) ($item->quantity_received ?? 0));
                });

                if ($transfer->status === 'cancelled' || $remainingBeforeReceive <= 0) {
                    throw new Exception('Transfer hii haina bidhaa zilizosalia kupokelewa.');
                }

                $totalReceivedQty = 0;
                $batchReceivedQty = 0;
                $receivedLines = [];

                foreach ($transfer->items as $item) {
                    $receivedQtyKey = "received_qty_{$item->id}";
                    $request->validate([$receivedQtyKey => 'nullable|numeric|min:0']);
                    $receivedNow = $request->has($receivedQtyKey) ? (float)$request->input($receivedQtyKey) : 0;
                    $alreadyReceived = (float) ($item->quantity_received ?? 0);
                    $remainingQty = round(max(0, (float) $item->quantity_sent - $alreadyReceived), 3);

                    if ($receivedNow < 0) {
                        throw new Exception("Idadi iliyopokelewa haiwezi kuwa hasi kwa bidhaa: " . $item->product->name);
                    }

                    if ($receivedNow > $remainingQty) {
                        throw new Exception("Umepokea zaidi ya kilichobaki kwa bidhaa: " . $item->product->name);
                    }

                    if ($receivedNow > 0) {
                        $item->product->validateQuantity($receivedNow, $receivedQtyKey);
                    }

                    $newReceivedQty = round($alreadyReceived + $receivedNow, 3);

                    $item->update([
                        'quantity_received' => $newReceivedQty,
                    ]);

                    $totalReceivedQty += $newReceivedQty;
                    $batchReceivedQty += $receivedNow;

                    if ($receivedNow > 0) {
                        $receivedLines[] = [
                            'stock_transfer_item_id' => $item->id,
                            'product_id' => $item->product_id,
                            'quantity_received' => $receivedNow,
                            'unit_cost' => $item->unit_cost ?: ($item->product->buy_price ?? 0),
                            'total_cost' => ($item->unit_cost ?: ($item->product->buy_price ?? 0)) * $receivedNow,
                        ];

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

                if ($batchReceivedQty <= 0) {
                    throw new Exception('Weka angalau quantity moja ya kupokea.');
                }

                $nextBatchNumber = $transfer->receipts()->count() + 1;
                $receipt = StockTransferReceipt::create([
                    'stock_transfer_id' => $transfer->id,
                    'business_id' => $transfer->business_id,
                    'branch_id' => $transfer->to_branch_id,
                    'receipt_number' => $transfer->transfer_number . '-RCV-' . str_pad((string) $nextBatchNumber, 3, '0', STR_PAD_LEFT),
                    'total_received_quantity' => $batchReceivedQty,
                    'received_by' => $user->id,
                    'received_at' => now(),
                ]);

                foreach ($receivedLines as $line) {
                    $receipt->items()->create($line);
                }

                $newStatus = round($totalReceivedQty, 3) >= (float) $transfer->total_sent_quantity
                    ? 'completed'
                    : 'in_transit';

                $transfer->update([
                    'status' => $newStatus,
                    'total_received_quantity' => $totalReceivedQty,
                    'received_by' => $user->id,
                    'received_at' => now(),
                ]);
            });

            return redirect()->route('tenant.stock-transfers.show', $transfer)
                ->with('success', "Batch ya Stock Transfer {$transfer->transfer_number} imepokelewa vizuri.");

        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function cancel(Request $request, StockTransfer $transfer)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('cancel_stock_transfer')) {
            abort(403, 'Unauthorized access.');
        }

        if ($transfer->business_id !== $user->business_id) {
            abort(403);
        }

        if (!in_array($transfer->status, ['pending', 'in_transit'])) {
            return redirect()->back()->with('error', 'Transfer hii haiwezi kughairiwa.');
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

                // Return stock back to origin branch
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

            return redirect()->route('tenant.stock-transfers.show', $transfer)
                ->with('success', "Stock Transfer {$transfer->transfer_number} imeghairiwa na stock imerudishwa Branch ya asili!");

        } catch (Exception $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function downloadPdf(StockTransfer $transfer)
    {
        $user = auth()->user();
        if ($transfer->business_id !== $user->business_id) {
            abort(403);
        }

        $transfer->load(['fromBranch', 'toBranch', 'sender', 'receiver', 'canceller', 'items.product.unit']);
        $currency = business_setting('currency', 'TZS');

        $pdf = Pdf::loadView('tenant.stock_transfers.pdf', compact('transfer', 'currency'));
        return $pdf->download('stock_transfer_' . $transfer->transfer_number . '.pdf');
    }
}
