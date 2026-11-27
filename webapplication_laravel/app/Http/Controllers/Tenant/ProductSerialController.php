<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Product;
use Illuminate\Http\Request;

class ProductSerialController extends Controller
{
    private function authorizeSetup(Request $request, Product $product): void
    {
        $user = $request->user();
        abort_unless($user->isBusinessOwner(), 403);
        abort_unless((int) $product->business_id === (int) $user->business_id, 404);
        $branchId = $request->integer('branch_id') ?: session('branch_id') ?: $product->branch_id;
        abort_unless($user->business->supportsSerialTracking($branchId), 403);
    }

    public function updatePurchaseDevice(Request $request, \App\Models\Purchase $purchase, \App\Models\ProductSerial $serial, \App\Services\StockFlowKP\SerialTrackingService $tracking)
    {
        $user = $request->user();
        abort_unless($user->isBusinessOwner() || $user->hasPermission('manage_purchases'), 403);
        abort_unless((int) $purchase->business_id === (int) $user->business_id, 404);
        abort_unless((int) $serial->business_id === (int) $purchase->business_id, 404);
        if (!$user->isBusinessOwner() && $user->branch_id) {
            abort_unless((int) $purchase->branch_id === (int) $user->branch_id, 403);
        }
        $validated = $request->validate(['identifiers' => 'required|string|max:1100']);
        $tracking->updatePurchaseDevice($purchase, $serial, $validated['identifiers']);
        return redirect()->route('tenant.purchases.show', $purchase)->with('success', __('serial_tracking.identifiers_updated'));
    }

    public function setup(Request $request, Product $product)
    {
        $this->authorizeSetup($request, $product);
        $branchId = $request->integer('branch_id') ?: session('branch_id') ?: $product->branch_id;
        if ($product->track_serials) return redirect()->route('tenant.products.serials', ['product' => $product, 'branch_id' => $branchId]);
        $batches = $product->purchaseItems()->where('business_id', $request->user()->business_id)
            ->where('remaining_qty', '>', 0)
            ->where(fn ($q) => $q->whereNull('purchase_id')->orWhereHas('purchase', fn ($p) => $p->where('store_status', 'active')))
            ->with(['purchase', 'branch'])->orderBy('branch_id')->orderBy('id')->get();
        return view('tenant.products.serial-setup', compact('product', 'batches', 'branchId'));
    }

    public function storeSetup(Request $request, Product $product, \App\Services\StockFlowKP\SerialTrackingService $tracking)
    {
        $this->authorizeSetup($request, $product);
        $validated = $request->validate([
            'batches' => 'required|array|min:1|max:1000',
            'batches.*' => 'required|array',
            'batches.*.expected_quantity' => 'required|numeric|min:0',
            'batches.*.serial_entries' => 'nullable|string|max:2100000',
            'batches.*.devices' => 'nullable|array|max:10000',
            'batches.*.devices.*' => 'required|array',
            'batches.*.devices.*.identifier' => 'required|string|max:100',
            'batches.*.devices.*.additional_identifiers' => 'nullable|string|max:1000',
        ]);
        $tracking->onboardExistingStock($request->user()->business, $product, $validated['batches']);
        return redirect()->route('tenant.products.serials', $product)->with('success', __('serial_tracking.setup_saved'));
    }

    public function index(Request $request, Product $product)
    {
        $user = $request->user();
        abort_unless($user->isBusinessOwner() || $user->hasPermission('view_inventory') || $user->hasPermission('manage_sales'), 403);
        abort_unless((int) $product->business_id === (int) $user->business_id && $product->track_serials, 404);
        $filters = $request->validate([
            'search' => 'nullable|string|max:100', 'status' => 'nullable|in:in_stock,sold',
            'branch_id' => 'nullable|integer',
        ]);
        $branchId = $user->isBusinessOwner() ? ($filters['branch_id'] ?? session('branch_id')) : $user->branch_id;
        abort_if(!$user->isBusinessOwner() && !$branchId, 403);
        $baseQuery = $product->serials()->where('business_id', $user->business_id)
            ->when($branchId, fn ($q) => $q->where('branch_id', $branchId));

        $totalCount = (clone $baseQuery)->count();
        $inStockCount = (clone $baseQuery)->where('status', 'in_stock')->count();
        $soldCount = (clone $baseQuery)->where('status', 'sold')->count();

        $serials = (clone $baseQuery)
            ->with(['identifiers', 'purchaseItem.purchase.supplier', 'saleItem.sale'])
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when(trim($filters['search'] ?? ''), fn ($q, $search) => $q->whereHas('identifiers', fn ($i) => $i->where('identifier', 'like', "%{$search}%")))
            ->orderByRaw("CASE WHEN status = 'in_stock' THEN 0 ELSE 1 END")
            ->latest('id')
            ->paginate(30)
            ->withQueryString();

        return view('tenant.products.serials', compact('product', 'serials', 'branchId', 'totalCount', 'inStockCount', 'soldCount'));
    }

    public function recordSerial(Request $request, Product $product)
    {
        $user = $request->user();
        abort_unless($user->isBusinessOwner() || $user->hasPermission('manage_inventory'), 403);
        abort_unless((int) $product->business_id === (int) $user->business_id, 404);

        $branchId = $request->integer('branch_id') ?: session('branch_id') ?: $product->branch_id;
        abort_unless($user->business->supportsSerialTracking($branchId), 403);

        $validated = $request->validate([
            'identifier' => 'required|string|max:100',
            'additional_identifiers' => 'nullable|string|max:1000',
        ]);

        $primary = strtoupper(trim($validated['identifier']));
        $additional = trim((string) ($validated['additional_identifiers'] ?? ''));
        $extra = $additional === '' ? [] : array_map(fn ($v) => strtoupper(trim($v)), explode(',', $additional));
        $allIdentifiers = array_unique(array_merge([$primary], array_filter($extra)));

        $existing = \App\Models\ProductSerialIdentifier::where('business_id', $user->business_id)
            ->whereIn('identifier', $allIdentifiers)
            ->first();

        if ($existing) {
            return back()->withErrors(['identifier' => "IMEI/Serial '{$existing->identifier}' tayari ipo kwenye mfumo."])->withInput();
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($user, $product, $branchId, $allIdentifiers) {
            if (!$product->track_serials) {
                $product->update(['track_serials' => true]);
            }

            $serial = \App\Models\ProductSerial::create([
                'business_id' => $user->business_id,
                'branch_id' => $branchId,
                'product_id' => $product->id,
                'purchase_item_id' => null,
                'sale_item_id' => null,
                'status' => 'in_stock',
            ]);

            foreach ($allIdentifiers as $ident) {
                $serial->identifiers()->create([
                    'business_id' => $user->business_id,
                    'identifier' => $ident,
                ]);
            }
        });

        return back()->with('success', 'IMEI / Serial imerekodiwa kikamilifu!');
    }
}
