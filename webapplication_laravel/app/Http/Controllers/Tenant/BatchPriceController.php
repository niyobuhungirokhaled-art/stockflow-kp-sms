<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PurchaseItem;
use App\Models\Product;
use App\Services\StockFlowKP\BatchPriceService;
use App\Services\StockFlowKP\BatchStockService;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;

class BatchPriceController extends Controller
{
    private function authorizeAccess(): void
    {
        $user = auth()->user();
        abort_unless($user->isBusinessOwner() || $user->hasPermission('manage_purchases'), 403);
    }

    private function branchId(Request $request): ?int
    {
        $user = $request->user();
        // Staff cannot use a query or session branch to cross their assigned branch.
        if (!$user->isBusinessOwner() && $user->branch_id) {
            return (int) $user->branch_id;
        }
        $id = $request->exists('branch_id') ? $request->input('branch_id') : session('branch_id');
        if ($id) {
            abort_unless($user->business->branches()->whereKey($id)->exists(), 403);
            return (int) $id;
        }
        return null;
    }

    private function filteredBatches(Request $request): array
    {
        $this->authorizeAccess();
        if (!$request->exists('q') && $request->exists('qa')) {
            $request->merge(['q' => $request->input('qa')]);
        }
        $request->validate(['q' => ['nullable', 'string', 'max:150'], 'branch_id' => ['nullable', 'integer'], 'view' => ['nullable', 'in:search,changed']]);
        $branchId = $this->branchId($request);
        $branches = $request->user()->business->branches()->where('status', 'active')->get();
        $search = trim((string) $request->input('q', ''));
        $changedOnly = $request->input('view') === 'changed';
        $query = PurchaseItem::with(['purchase.supplier', 'purchase.creator', 'product.unit', 'branch', 'priceAdjustments.creator', 'stockAdjustments.creator'])
            ->where('business_id', $request->user()->business_id)
            ->where(function ($q) {
                $q->whereNull('purchase_id')->orWhereHas('purchase', fn ($p) => $p->where('store_status', 'active'));
            });
        if ($branchId !== null) {
            $query->where('branch_id', $branchId);
        }
        if ($changedOnly) {
            $query->where(function ($q) {
                $q->whereHas('priceAdjustments')->orWhereHas('stockAdjustments');
            });
            $query->orderByDesc('updated_at')->orderByDesc('id');
        }
        if ($search !== '') {
            $query->whereHas('product', function ($q) use ($search) {
                $q->where('name', 'like', '%'.$search.'%')
                    ->orWhere('barcode', $search)->orWhere('sku', $search);
            });
        } elseif (!$changedOnly) {
            $query->whereRaw('1 = 0');
        }
        return [$query, $branches, $branchId, $search, $changedOnly];
    }

    public function index(Request $request)
    {
        [$query, $branches, $branchId, $search, $changedOnly] = $this->filteredBatches($request);
        $batches = $query->orderBy('created_at')->orderBy('id')->paginate(20)->withQueryString();
        $productsWithoutBatches = collect();
        if ($search !== '' && !$changedOnly) {
            $businessId = $request->user()->business_id;
            $productsWithoutBatches = Product::with('unit')
                ->where('business_id', $businessId)
                ->where(function ($query) use ($search) {
                    $query->where('name', 'like', '%'.$search.'%')
                        ->orWhere('barcode', $search)->orWhere('sku', $search);
                })
                ->when($branchId !== null, function ($query) use ($branchId, $businessId) {
                    $query->where(function ($query) use ($branchId, $businessId) {
                        $query->where('branch_id', $branchId)
                            ->orWhereHas('stocks', fn ($stock) => $stock->where('business_id', $businessId)->where('branch_id', $branchId));
                    });
                })
                ->whereDoesntHave('purchaseItems', fn ($batch) => $batch->inInventory()
                    ->where('business_id', $businessId)
                    ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId)))
                ->withSum(['stocks as available_stock' => fn ($stock) => $stock->where('business_id', $businessId)
                    ->when($branchId !== null, fn ($query) => $query->where('branch_id', $branchId))], 'quantity')
                ->orderBy('name')->paginate(20, ['*'], 'products_page')->withQueryString();
        }
        return view('tenant.purchases.batch-prices', compact('batches', 'branches', 'branchId', 'search', 'changedOnly', 'productsWithoutBatches'));
    }

    public function pdf(Request $request)
    {
        [$query, $branches, $branchId, $search, $changedOnly] = $this->filteredBatches($request);
        $batches = $query->orderBy('created_at')->orderBy('id')->get();
        $business = $request->user()->business;
        $branchName = $branchId !== null ? $branches->firstWhere('id', $branchId)?->name : null;
        $generatedAt = now()->timezone('Africa/Nairobi');

        return Pdf::loadView('tenant.purchases.batch-changes-pdf', compact(
            'batches', 'business', 'branchId', 'branchName', 'search', 'generatedAt', 'changedOnly'
        ))->setPaper('a4')->download('batch-changes-'.$generatedAt->format('Y-m-d-His').'.pdf');
    }

    public function update(Request $request, int $batch, BatchPriceService $service)
    {
        $this->authorizeAccess();
        $data = $request->validate([
            'new_price' => ['required', 'numeric', 'min:0', 'max:999999999999.999999', 'decimal:0,6'],
            'expected_price' => ['required', 'numeric', 'min:0'],
            'reason' => ['required', 'string', 'max:1000', 'regex:/\S/u'],
            'branch_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:150'],
            'view' => ['nullable', 'in:search,changed'],
        ]);
        $branchId = $this->branchId($request);
        $service->update($batch, (int) $request->user()->business_id, $branchId, (int) $request->user()->id, $data);
        return redirect()->route('tenant.purchases.batch-prices.index', [
            'q' => $request->input('q'), 'branch_id' => $branchId, 'view' => $request->input('view'),
        ])->with('success', __('batch_prices.saved'));
    }
    public function updateStock(Request $request, int $batch, BatchStockService $service)
    {
        $this->authorizeAccess();
        $data = $request->validate([
            'new_quantity' => ['required', 'numeric', 'min:0', 'max:999999999.999', 'decimal:0,3'],
            'expected_quantity' => ['required', 'numeric', 'min:0', 'decimal:0,3'],
            'expected_stock_price' => ['required', 'numeric', 'min:0'],
            'stock_reason_type' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Models\BatchStockAdjustment::REASON_TYPES))],
            'stock_reason' => ['required', 'string', 'max:1000', 'regex:/\S/u'],
            'branch_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:150'],
            'view' => ['nullable', 'in:search,changed'],
        ]);
        $branchId = $this->branchId($request);
        $service->update($batch, (int) $request->user()->business_id, $branchId, (int) $request->user()->id, $data);
        return redirect()->route('tenant.purchases.batch-prices.index', [
            'q' => $request->input('q'), 'branch_id' => $branchId, 'view' => $request->input('view'),
        ])->with('success', __('batch_prices.stock_saved'));
    }

    public function updateStockReason(Request $request, int $batch, int $adjustment, BatchStockService $service)
    {
        $this->authorizeAccess();
        $data = $request->validate([
            'stock_reason_type' => ['required', \Illuminate\Validation\Rule::in(array_keys(\App\Models\BatchStockAdjustment::REASON_TYPES))],
            'stock_reason' => ['required', 'string', 'max:1000', 'regex:/\S/u'],
            'expected_reason' => ['required', 'string', 'max:2000'],
            'branch_id' => ['nullable', 'integer'],
            'q' => ['nullable', 'string', 'max:150'],
            'view' => ['nullable', 'in:search,changed'],
        ]);
        $branchId = $this->branchId($request);
        $service->updateReason($batch, $adjustment, (int) $request->user()->business_id, $branchId, (int) $request->user()->id, $data);
        return redirect()->route('tenant.purchases.batch-prices.index', [
            'q' => $request->input('q'), 'branch_id' => $branchId, 'view' => $request->input('view'),
        ])->with('success', __('batch_prices.reason_saved'));
    }

}
