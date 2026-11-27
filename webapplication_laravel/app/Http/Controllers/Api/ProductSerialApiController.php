<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Http\Controllers\Tenant\ProductSerialController;
use App\Models\ProductSerial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductSerialApiController extends Controller
{
    public function index(Request $request, Product $product): JsonResponse
    {
        $user = $request->user();
        abort_unless((int) $product->business_id === (int) $user->business_id, 404);
        abort_unless($user->isBusinessOwner() || $user->hasPermission('view_inventory') || $user->hasPermission('manage_inventory') || $user->hasPermission('manage_sales') || $user->hasPermission('create_sales'), 403);
        $filters = $request->validate([
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $user->business_id)],
            'status' => 'nullable|in:in_stock,sold', 'search' => 'nullable|string|max:100',
        ]);
        $branchId = $user->isBusinessOwner()
            ? ($filters['branch_id'] ?? $user->branch_id ?? $product->branch_id)
            : $user->branch_id;
        abort_if(!$user->isBusinessOwner() && !$branchId, 403);
        $supports = $product->track_serials || $user->business->supportsSerialTracking($branchId);
        abort_unless($supports, 403);
        $base = $product->serials()->where('business_id', $user->business_id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));
        $serials = (clone $base)->with(['identifiers', 'purchaseItem.purchase.supplier', 'saleItem.sale.customer'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when(trim($filters['search'] ?? ''), fn ($q, $search) => $q->whereHas('identifiers', fn ($i) => $i->where('identifier', 'like', "%{$search}%")))
            ->latest('id')->get();
        // Compare devices with each remaining purchase batch, independently of list filters.
        $batches = $product->purchaseItems()->where('business_id', $user->business_id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId))
            ->where('remaining_qty', '>', 0)
            ->where(fn ($q) => $q->whereNull('purchase_id')->orWhereHas('purchase', fn ($p) => $p->where('store_status', 'active')))
            ->get(['id', 'remaining_qty']);
        $registeredByBatch = (clone $base)->where('status', 'in_stock')
            ->selectRaw('purchase_item_id, COUNT(*) as device_count')->groupBy('purchase_item_id')->pluck('device_count', 'purchase_item_id');
        $expected = (float) $batches->sum('remaining_qty');
        $missing = (float) $batches->sum(fn ($batch) => max(0, (float) $batch->remaining_qty - (int) ($registeredByBatch[$batch->id] ?? 0)));
        $registered = (clone $base)->where('status', 'in_stock')->count();
        $canSetup = $user->isBusinessOwner() && !$product->track_serials && $product->tracksInventory()
            && $missing > 0 && !$product->serials()->exists();
        return response()->json([
            'status' => 'success', 'branch_id' => $branchId,
            'product' => ['id' => $product->id, 'name' => $product->name, 'sku' => $product->sku,
                'track_serials' => (bool) $product->track_serials, 'supports_tracking' => $supports,
                'can_setup' => $canSetup,
                'stock_quantity' => $expected, 'registered_quantity' => $registered,
                'missing_quantity' => $missing, 'tracking_complete' => $expected > 0 && $missing === 0.0 && $registered === (int) $expected],
            'total_count' => (clone $base)->count(), 'in_stock_count' => (clone $base)->where('status', 'in_stock')->count(),
            'sold_count' => (clone $base)->where('status', 'sold')->count(),
            'data' => $serials->map(fn ($serial) => [
                'id' => $serial->id, 'product_id' => $serial->product_id, 'purchase_item_id' => $serial->purchase_item_id,
                'branch_id' => $serial->branch_id, 'status' => $serial->status,
                'created_at' => $serial->created_at?->toIso8601String(),
                'secondary_identifier' => $serial->identifiers->skip(1)->first()?->identifier,
                'identifiers' => $serial->identifiers->pluck('identifier')->values(),
                'primary_identifier' => $serial->identifiers->first()?->identifier ?? '',
                'purchase_no' => $serial->purchaseItem?->purchase?->purchase_no,
                'supplier_name' => $serial->purchaseItem?->purchase?->supplier?->name,
                'buying_price' => $serial->purchaseItem?->effective_buy_price,
                'sale_no' => $serial->saleItem?->sale?->sale_no, 'sale_id' => $serial->saleItem?->sale_id,
                'customer_name' => $serial->saleItem?->sale?->customer?->name,
                'sale_date' => $serial->saleItem?->sale?->sale_date?->toIso8601String(),
            ]),
        ]);
    }

    public function setup(Request $request, Product $product): JsonResponse
    {
        abort_unless($request->user()->isBusinessOwner(), 403);
        abort_unless((int) $product->business_id === (int) $request->user()->business_id, 404);
        abort_if($product->track_serials || $product->serials()->exists(), 422, 'Device tracking is already set up. Receive new devices through a purchase.');
        $view = app(ProductSerialController::class)->setup($request, $product);
        abort_if($view->getData()['batches']->isEmpty(), 422, 'There is no remaining purchase stock to register.');
        return response()->json(['status' => 'success', 'batches' => $view->getData()['batches']->map(fn ($batch) => [
            'id' => $batch->id, 'branch_id' => $batch->branch_id, 'branch_name' => $batch->branch?->name,
            'purchase_no' => $batch->purchase?->purchase_no, 'remaining_quantity' => (float) $batch->remaining_qty,
            'buying_price' => $batch->effective_buy_price,
        ])]);
    }

    public function store(Request $request, Product $product): JsonResponse
    {
        // The same batch-balanced, atomic setup is used by web and Flutter.
        app(ProductSerialController::class)->storeSetup($request, $product, app(\App\Services\StockFlowKP\SerialTrackingService::class));
        return response()->json(['status' => 'success', 'message' => 'Device identifiers saved. Stock quantities and costs are unchanged.'], 201);
    }

    public function updateIdentifier(Request $request, ProductSerial $serial): JsonResponse
{
    $user = $request->user();
    abort_unless((int) $serial->business_id === (int) $user->business_id, 404);
    
    $validated = $request->validate([
        'identifier' => ['required', 'string', 'max:100', Rule::unique('product_serial_identifiers', 'identifier')->where('business_id', $user->business_id)->ignore($serial->id, 'product_serial_id')],
    ]);

    // Sasisha namba kuu ya kwanza (Primary identifier)
    $primary = $serial->identifiers()->orderBy('id')->first();
    if ($primary) {
        $primary->update(['identifier' => $validated['identifier']]);
    } else {
        $serial->identifiers()->create([
            'business_id' => $user->business_id,
            'identifier' => $validated['identifier'],
            'type' => 'serial',
        ]);
    }

    return response()->json([
        'status' => 'success',
        'message' => 'IMEI / Serial number updated successfully.',
    ]);
}
}
