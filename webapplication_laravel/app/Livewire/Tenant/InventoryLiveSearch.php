<?php

namespace App\Livewire\Tenant;

use App\Models\Category;
use App\Models\Product;
use App\Services\Tenant\InventoryBatchPriceAlerts;
use App\Services\Tenant\Reports\InventoryValueService;
use Illuminate\Support\Facades\DB;
use Livewire\Component;
use Livewire\WithPagination;

class InventoryLiveSearch extends Component
{
    use WithPagination;

    public int|string|null $selectedBranch = null;
    public int|string|null $selectedCategory = null;
    public ?string $search = '';
    public string $stockStatus = '';
    public bool $isFoodMenu = false;
    public bool $hasExternalOrderPermission = false;
    public bool $belowCostOnly = false;

    protected string $paginationTheme = 'bootstrap';

    public function mount(
        int|string|null $selectedBranch = null,
        int|string|null $selectedCategory = null,
        ?string $search = null,
        ?string $stockStatus = '',
        bool $isFoodMenu = false,
        bool $hasExternalOrderPermission = false
    ): void {
        $this->selectedBranch = $selectedBranch;
        $this->selectedCategory = $selectedCategory ?: null;
        $this->search = (string) ($search ?? '');
        $this->stockStatus = (string) ($stockStatus ?? '');
        $this->isFoodMenu = $isFoodMenu;
        $this->hasExternalOrderPermission = $hasExternalOrderPermission;
    }

    public function performSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedSelectedCategory(): void
    {
        $this->selectedCategory = $this->selectedCategory ?: null;
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->search = '';
        $this->selectedCategory = null;
        $this->stockStatus = '';
        $this->belowCostOnly = false;
        $this->resetPage();
    }

    public function toggleBelowCost(): void
    {
        $this->belowCostOnly = ! $this->belowCostOnly;
        $this->resetPage();
    }

    private function activeBatchPriceQuery(int $businessId, int $branchId): \Illuminate\Database\Query\Builder
    {
        return InventoryValueService::activeBatchPrice($businessId, $branchId);
    }

    private function productsQuery(\Illuminate\Database\Query\Builder $activeBatchPriceSubQuery)
    {
        $business = auth()->user()->business;
        $branchId = $this->selectedBranch;

        $stockSubQuery = DB::table('product_stocks')
            ->select(
                'product_id',
                DB::raw('SUM(quantity) as available_stock'),
                DB::raw('MAX(CASE WHEN is_stock_correct = 1 THEN 1 ELSE 0 END) as is_stock_correct'),
                DB::raw('MAX(stock_checked_at) as stock_checked_at')
            )
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->groupBy('product_id');

        $wacSubQuery = DB::table('purchase_items')
            ->select(
                'product_id',
                DB::raw('SUM(remaining_qty * COALESCE(stock_buy_price, buy_price)) / NULLIF(SUM(remaining_qty), 0) as wac_price')
            )
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('remaining_qty', '>', 0)
            ->groupBy('product_id');

        $query = Product::with(['category', 'unit', 'purchaseUnit', 'activeRecipe', 'descriptions' => function ($q) use ($branchId) {
            $q->where('branch_id', $branchId)->orWhereNull('branch_id');
        }])
            ->leftJoinSub($stockSubQuery, 'ps', 'products.id', '=', 'ps.product_id')
            ->leftJoinSub($wacSubQuery, 'wac', 'products.id', '=', 'wac.product_id')
            ->leftJoinSub(InventoryBatchPriceAlerts::batches((int) $business->id, (int) $branchId), 'price_alerts', 'products.id', '=', 'price_alerts.product_id')
            ->addSelect([
                'active_batch_buy_price' => $activeBatchPriceSubQuery,
            ])
            ->where('products.business_id', $business->id)
            ->where('products.status', 'active')
            ->where('products.product_type', '!=', 'ingredient')
            ->where(function ($q) use ($branchId) {
                $q->where('products.branch_id', $branchId)
                    ->orWhereExists(function ($sub) use ($branchId) {
                        $sub->select(DB::raw(1))
                            ->from('product_stocks')
                            ->whereColumn('product_stocks.product_id', 'products.id')
                            ->where('product_stocks.branch_id', $branchId)
                            ->where('product_stocks.quantity', '>', 0);
                    });
            });

        if ($this->selectedCategory) {
            $query->where('products.category_id', $this->selectedCategory);
        }

        $search = trim((string) $this->search);
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('products.name', 'like', "%{$search}%")
                    ->orWhere('products.sku', 'like', "%{$search}%")
                    ->orWhere('products.barcode', 'like', "%{$search}%");
            });
        }

        if ($this->belowCostOnly) {
            $query->where('price_alerts.loss_batch_count', '>', 0);
        }

        if ($this->stockStatus === 'low_stock') {
            $query->whereRaw('COALESCE(ps.available_stock, 0) <= products.stock_alert_level');
        }

        return $query;
    }

    public function render()
    {
        $business = auth()->user()->business;
        $activeBatchPriceSubQuery = $this->activeBatchPriceQuery(
            (int) $business->id,
            (int) $this->selectedBranch
        );
        $baseQuery = $this->productsQuery($activeBatchPriceSubQuery);

        $totalValue = InventoryValueService::total($baseQuery, $activeBatchPriceSubQuery);

        $totalStockQty = (clone $baseQuery)
            ->sum(DB::raw('COALESCE(ps.available_stock, 0)'));

        $correctStockCount = (clone $baseQuery)
            ->where('ps.is_stock_correct', 1)
            ->count('products.id');

        $belowCostProductCount = (clone $baseQuery)
            ->where('price_alerts.loss_batch_count', '>', 0)->count('products.id');

        $products = $baseQuery
            ->addSelect([
                'products.*',
                DB::raw('COALESCE(ps.available_stock, 0) as available_stock'),
                DB::raw('COALESCE(ps.is_stock_correct, 0) as is_stock_correct'),
                DB::raw('ps.stock_checked_at as stock_checked_at'),
                DB::raw('COALESCE(wac.wac_price, products.buy_price) as average_buy_price'),
                DB::raw('products.sell_price as current_sell_price'),
                DB::raw('COALESCE(price_alerts.loss_batch_count, 0) as loss_batch_count'),
                'price_alerts.highest_loss_buy_price',
            ])
            ->orderBy('products.id')
            ->paginate(15);

        return view('livewire.tenant.inventory-live-search', [
            'products' => $products,
            'categories' => Category::where('business_id', $business->id)->get(),
            'selectedBranch' => $this->selectedBranch,
            'selectedCategory' => $this->selectedCategory,
            'totalValue' => $totalValue,
            'totalStockQty' => $totalStockQty,
            'correctStockCount' => $correctStockCount,
            'belowCostProductCount' => $belowCostProductCount,
            'notCorrectStockCount' => $products->total() - $correctStockCount,
            'isFoodMenu' => $this->isFoodMenu,
            'hasExternalOrderPermission' => $this->hasExternalOrderPermission,
        ]);
    }
}
