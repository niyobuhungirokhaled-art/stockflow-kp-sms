<div>
@php
    $canSetUpSerials = auth()->user()?->isBusinessOwner() && auth()->user()?->business?->supportsSerialTracking($selectedBranch);
    $canEditPrices = auth()->user()?->isBusinessOwner()
        || auth()->user()?->hasPermission('manage_inventory')
        || auth()->user()?->hasPermission('edit_products')
        || auth()->user()?->isManager();
    $canEditBatchPrices = auth()->user()?->isBusinessOwner()
        || auth()->user()?->hasPermission('manage_purchases');
@endphp
<!-- Filters Card Row -->
<div class="inventory-filter-card card border-0 shadow-sm mb-3 rounded-4" style="background: #fff; border: 1px solid #f0f2f5;">
    <div class="card-body p-3">
        <form wire:submit.prevent="performSearch" id="inventoryFilterForm" class="inventory-filter-form">
            <div class="inventory-filter-fields">
                <!-- Search Product -->
                <div class="inventory-filter-field inventory-search-field">
                    <span class="text-muted fw-semibold text-nowrap" style="font-size: 13.5px;">{{ __('messages.search_product') }}:</span>
                    <div class="input-group flex-grow-1">
                        <span class="input-group-text bg-transparent border-end-0 rounded-start-pill border-secondary-subtle px-3" style="height: 36px;"><i class="bi bi-search text-muted"></i></span>
                        <input type="text" wire:model="search" wire:keydown.enter.prevent="performSearch" id="inventoryLiveSearch" class="form-control form-control-sm border-start-0 rounded-end-pill border-secondary-subtle px-3" style="height: 36px;" placeholder="{{ __('messages.search_placeholder') }}" autocomplete="off">
                    </div>
                </div>

                <!-- Category -->
                <div class="inventory-filter-field inventory-category-field">
                    <span class="text-muted fw-semibold text-nowrap" style="font-size: 13.5px;">{{ __('messages.category') }}:</span>
                    <div class="d-flex align-items-center gap-2 flex-grow-1">
                        <div class="flex-grow-1">
                            <select wire:model.live="selectedCategory" id="inventoryLiveCategory" class="form-select form-select-sm border border-secondary-subtle rounded-pill px-3" style="height: 36px; cursor: pointer;">
                                <option value="">{{ __('messages.all_categories') }}</option>
                                @foreach($categories as $category)
                                <option value="{{ $category->id }}">
                                    {{ $category->name }}
                                </option>
                                @endforeach
                            </select>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-circle d-flex align-items-center justify-content-center p-0" style="width: 32px; height: 32px; flex-shrink: 0;" data-bs-toggle="modal" data-bs-target="#createCategoryModal" title="Add Category">
                            <i class="bi bi-plus-lg"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Filter Actions -->
            <div class="inventory-filter-actions d-flex align-items-center gap-2">
                <button type="submit" wire:loading.attr="disabled" class="btn btn-primary rounded-pill px-4 d-flex align-items-center gap-2" style="background-color: #1264f4; border-color: #1264f4; font-weight: 600; height: 36px; font-size: 13px;">
                    <span wire:loading.remove wire:target="performSearch"><i class="bi bi-search"></i></span>
                    <span wire:loading wire:target="performSearch" class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                    {{ __('messages.search') }}
                </button>
                <button type="button" wire:click="resetFilters" class="btn btn-outline-primary rounded-pill px-4 d-flex align-items-center gap-2" style="border: 1px solid #1264f4; color: #1264f4; font-weight: 600; height: 36px; font-size: 13px; transition: all 0.2s;" onmouseover="this.style.backgroundColor='#1264f4'; this.style.color='#fff';" onmouseout="this.style.backgroundColor='transparent'; this.style.color='#1264f4';">
                    <i class="bi bi-funnel"></i> {{ __('messages.reset_filter') }}
                </button>
            </div>
        </form>
    </div>
</div>

@if(!$isFoodMenu)
<div class="d-flex align-items-center flex-wrap gap-3 mb-3" role="status" aria-live="polite">
    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2">
        <i class="bi bi-check-circle me-1" aria-hidden="true"></i> Correct: {{ number_format($correctStockCount) }}
    </span>
    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-3 py-2">
        <i class="bi bi-x-circle me-1" aria-hidden="true"></i> Not Correct: {{ number_format($notCorrectStockCount) }}
    </span>
</div>
@endif

<!-- Inventory List Card -->
@if($stockStatus === 'low_stock')
<div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 rounded-3" role="status">
    <div>
        <i class="bi bi-exclamation-triangle-fill me-2" aria-hidden="true"></i>
        <strong>{{ __('messages.low_stock') }} Filter Active:</strong> Showing {{ number_format($products->total()) }} product(s) at or below stock alert level.
    </div>
    <button type="button" wire:click="resetFilters" class="btn btn-sm btn-outline-dark fw-semibold">
        Show All Inventory
    </button>
</div>
@endif
@if($belowCostProductCount > 0 || $belowCostOnly)
<button type="button" wire:click="toggleBelowCost" wire:loading.attr="disabled" wire:target="toggleBelowCost"
    class="alert alert-warning d-flex align-items-start flex-wrap gap-2 mb-3 w-100 text-start"
    aria-pressed="{{ $belowCostOnly ? 'true' : 'false' }}">
    <i class="bi bi-exclamation-triangle-fill" aria-hidden="true"></i>
    <span>{{ __('inventory_prices.alert', ['count' => number_format($belowCostProductCount)]) }}</span>
    <span class="fw-semibold text-decoration-underline ms-auto">{{ __('inventory_prices.'.($belowCostOnly ? 'show_all' : 'view_products')) }} <i class="bi bi-arrow-right" aria-hidden="true"></i></span>
</button>
@endif
<style>
    .inventory-list-card {
        overflow: visible !important;
    }

    .inventory-table-wrap {
        overflow-x: auto;
        overflow-y: visible;
    }

    .inventory-action-dropdown .dropdown-menu {
        z-index: 1060;
    }

    @media (min-width: 992px) {
        .inventory-table-wrap {
            overflow: visible;
        }
    }
</style>
{{-- Keep the bulk form separate from row forms so browser parsing and Livewire morphing agree. --}}
<form action="{{ route('tenant.inventory.bulk-delete') }}" method="POST" id="bulkDeleteForm" onsubmit="return confirm('Je, una uhakika unataka kufuta au kuweka INACTIVE bidhaa zilizochaguliwa?');">
    @csrf
    @method('DELETE')
</form>
    <div class="card border-0 shadow-sm rounded-4 inventory-list-card" style="background: #fff; border: 1px solid #f0f2f5;">
        <div class="card-body p-0">
            <div class="inventory-list-toolbar border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2" style="border-color: #f0f2f5;">
                <h5 class="mb-0 fw-bold text-dark">{{ __('messages.inventory_list') }}</h5>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    @if(auth()->user()?->isBusinessOwner())
                    @if(!isset($isFoodMenu) || !$isFoodMenu)
                    <button type="button" class="btn btn-sm btn-outline-success fw-bold rounded-3 px-3 d-flex align-items-center gap-1" onclick="submitSelectedStockCorrect()">
                        <i class="bi bi-check2-all"></i> Mark Selected Correct
                    </button>
                    @endif
                    <button type="button" class="btn btn-sm btn-danger fw-bold rounded-3 px-3 d-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#deleteAllInventoryModal">
                        <i class="bi bi-trash3"></i> Delete All
                    </button>
                    @endif
                    <button type="submit" form="bulkDeleteForm" class="btn btn-sm btn-outline-danger fw-bold rounded-3 px-3 d-flex align-items-center gap-1">
                        <i class="bi bi-trash"></i> {{ __('messages.delete_selected') }}
                    </button>
                </div>
            </div>

            <div class="table-responsive inventory-table-wrap">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: #f8fafc; border-bottom: 1px solid #e6ebf2;">
                        <tr>
                            <th class="ps-4 py-3" style="width: 40px;">
                                <input type="checkbox" id="selectAllCheckbox" class="form-check-input" onclick="toggleSelectAll(this)">
                            </th>
                            <th class="py-3 text-uppercase text-muted fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px; width: 40px;">#</th>
                            <th class="py-3 text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px; width: 60px;">{{ __('messages.image') }}</th>
                            <th class="py-3 text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.product_name') }}</th>
                            @if(!isset($isFoodMenu) || !$isFoodMenu)
                            <th class="py-3 text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.sku_barcode') }}</th>
                            @endif
                            <th class="py-3 text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.category') }}</th>
                            @if(!isset($isFoodMenu) || !$isFoodMenu)
                            <th class="py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.buy_price') }}</th>
                            @endif
                            <th class="py-3 text-uppercase text-muted fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ isset($isFoodMenu) && $isFoodMenu ? __('messages.food_price') : __('messages.sell_price') }}</th>
                            @if(!isset($isFoodMenu) || !$isFoodMenu)
                            <th class="py-3 text-uppercase text-muted fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.stock_qty') }}</th>
                            <th class="py-3 text-uppercase text-muted fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">Stock Status</th>
                            <th class="py-3 text-uppercase text-muted fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.alert_level') }}</th>
                            @endif
                            @if($hasExternalOrderPermission)
                            <th class="py-3 text-uppercase text-muted fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.online') }}</th>
                            @endif
                            <th class="py-3 text-uppercase text-muted fw-bold text-end pe-4" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.action') }}</th>
                        </tr>
                    </thead>
                    <tbody style="border-top: none;">
                        @forelse($products as $product)
                        @php
                            $currentStock = $product->available_stock;
                            $isLow = $currentStock <= $product->stock_alert_level && business_setting('low_stock_notification', true);
                            $badgeBg = $isLow ? '#fdf2f2' : '#e8faf5';
                            $badgeColor = $isLow ? '#ef3340' : '#08a66c';
                            $isStockCorrect = (bool) $product->is_stock_correct;
                            $stockUnitLabel = ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs');
                            $purchaseUnitLabel = ($product->purchaseUnit->short_name ?? null) ?: ($product->purchaseUnit->name ?? '');
                            $unitFactor = (float) ($product->purchase_unit_factor ?? 1);
                            $hasAlternateUnit = $product->purchaseUnit && $product->purchase_unit_id != $product->unit_id && $unitFactor > 0;
                            $alternateSellPrice = $hasAlternateUnit
                                ? $product->purchase_unit_sell_price
                                : null;
                        @endphp
                        <tr wire:key="inventory-product-{{ $product->id }}" style="border-bottom: 1px solid #f0f2f5;">
                            <!-- Checkbox -->
                            <td class="ps-4">
                                <input type="checkbox" form="bulkDeleteForm" name="product_ids[]" value="{{ $product->id }}" class="form-check-input item-checkbox">
                            </td>
                            <!-- Index # -->
                            <td class="text-center fw-bold text-muted small" style="font-size: 12px;">
                                {{ method_exists($products, 'currentPage') ? (($products->currentPage() - 1) * $products->perPage() + $loop->iteration) : $loop->iteration }}
                            </td>
                            <!-- Image -->
                            <td>
                            @if($product->image)
                            <img src="{{ asset('storage/' . $product->image) }}" alt="{{ $product->name }}" class="img-thumbnail rounded-3" style="width: 50px; height: 50px; object-fit: cover; border: 1px solid #e6ebf2;">
                            @else
                            <div class="bg-light rounded-3 d-flex align-items-center justify-content-center text-muted" style="width: 50px; height: 50px; border: 1px solid #e6ebf2;">
                                <i class="bi bi-image text-muted" style="font-size: 18px;"></i>
                            </div>
                            @endif
                        </td>
                        <!-- Product Name -->
                        <td>
                            <div style="font-size: 14.5px;">
                                <strong class="text-dark">{{ $product->name }}</strong>
                                @if($product->track_serials)
                                    <a href="{{ route('tenant.products.serials', ['product' => $product->id, 'branch_id' => $selectedBranch]) }}" class="badge bg-primary-subtle text-primary text-decoration-none">{{ __('serial_tracking.devices') }}</a>
                                @elseif($canSetUpSerials && !$product->is_service)
                                    <a href="{{ route('tenant.products.serial-setup', $product->id) }}" class="badge bg-primary-subtle text-primary text-decoration-none">{{ __('serial_tracking.setup') }}</a>
                                @endif
                                @if($product->activeRecipe)
                                <span class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-2 py-0.5 ms-1" style="font-size: 10px;">
                                    <i class="bi bi-fire me-1"></i> {{ __('messages.recipe') }}
                                </span>
                                @endif
                                <div class="text-muted small" style="margin-top: 2px;">{{ $stockUnitLabel }}</div>
                            </div>
                        </td>
                        <!-- SKU & Barcode -->
                        @if(!isset($isFoodMenu) || !$isFoodMenu)
                        <td>
                            <div style="font-size: 13.5px;" class="fw-medium text-dark">{{ $product->sku ?? 'No SKU' }}</div>
                            <small class="text-muted" style="font-size: 12px;">{{ $product->barcode ?? 'No Barcode' }}</small>
                        </td>
                        @endif
                        <!-- Category -->
                        <td>
                            <span class="badge px-3 py-1.5 rounded-pill bg-light text-dark border fw-medium" style="font-size: 12px; border-color: #e6ebf2;">
                                {{ $product->category->name ?? 'General' }}
                            </span>
                        </td>
                        <!-- Buy Price / Estimated Cost -->
                        @if(!isset($isFoodMenu) || !$isFoodMenu)
                        <td class="text-end">
                            <div class="d-flex align-items-start justify-content-end gap-1">
                                <div>
                                    @include('tenant.inventory.partials.buying-price', ['currency' => business_setting('currency', 'TZS')])
                                    @if($product->activeRecipe)
                                    <small class="d-block text-muted" style="font-size: 10px; font-weight: 500;">
                                        <i class="bi bi-calculator me-1"></i> {{ __('messages.est_production_cost') }}
                                    </small>
                                    @endif
                                </div>
                            </div>
                        </td>
                        @endif
                        <!-- Sell Price -->
                        <td class="text-end">
                            <div class="d-flex align-items-center justify-content-end gap-1">
                                <div>
                                    <span class="fw-bold text-success" style="font-size: 13.5px;">{{ number_format($product->current_sell_price, 2) }}</span>
                                    <span class="small text-muted fw-normal" style="font-size: 11px;">{{ business_setting('currency', 'TZS') }} / {{ $stockUnitLabel }}</span>
                                    @if($hasAlternateUnit)
                                    <small class="d-block text-muted text-nowrap mt-1">{{ $alternateSellPrice !== null ? number_format($alternateSellPrice, 2) : '—' }} {{ business_setting('currency', 'TZS') }} / {{ $purchaseUnitLabel }}</small>
                                    @endif
                                </div>
                                @if($canEditPrices)
                                <button type="button" class="btn btn-sm btn-link text-success p-0 ms-1" data-bs-toggle="modal" data-bs-target="#editPriceModal{{ $product->id }}" title="{{ __('messages.edit_selling_price') }}">
                                    <i class="bi bi-pencil-square fs-6"></i>
                                </button>
                                @endif
                            </div>
                            @if($product->loss_batch_count > 0)
                                <div class="mt-2 text-danger small" data-batch-price-alert="{{ $product->id }}">
                                    <div class="fw-semibold"><i class="bi bi-exclamation-triangle me-1" aria-hidden="true"></i>{{ __('inventory_prices.below_cost') }}</div>
                                    <div>{{ __('inventory_prices.batches', ['count' => $product->loss_batch_count]) }}</div>
                                    <div>{{ __('inventory_prices.highest_cost', ['price' => number_format($product->highest_loss_buy_price, 2).' '.business_setting('currency', 'TZS'), 'unit' => $stockUnitLabel]) }}</div>
                                    <div>{{ __('inventory_prices.loss', ['price' => number_format($product->highest_loss_buy_price - $product->current_sell_price, 2).' '.business_setting('currency', 'TZS'), 'unit' => $stockUnitLabel]) }}</div>
                                    <a class="text-danger text-decoration-underline" href="{{ route('tenant.inventory.history', ['product' => $product->id, 'branch_id' => $selectedBranch]) }}">{{ __('inventory_prices.view_batches') }}</a>
                                    @if($canEditBatchPrices)
                                        <a class="d-block fw-semibold text-danger text-decoration-underline mt-1" href="{{ route('tenant.purchases.batch-prices.index', ['branch_id' => $selectedBranch, 'q' => $product->sku ?: ($product->barcode ?: mb_substr($product->name, 0, 150))]) }}">
                                            <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>{{ __('inventory_prices.edit_batch_price') }}
                                        </a>
                                    @endif
                                </div>
                            @endif
                        </td>
                        <!-- Stock Qty -->
                        @if(!isset($isFoodMenu) || !$isFoodMenu)
                        <td class="text-center">
                            <div class="d-flex align-items-center justify-content-center gap-1">
                                <span class="inventory-state--{{ $isLow ? 'danger' : 'success' }} badge px-3 py-2 rounded-pill fw-semibold" style="background-color: {{ $badgeBg }}; color: {{ $badgeColor }}; font-size: 12px;">
                                    {{ format_quantity($product->available_stock) }} {{ $stockUnitLabel }}
                                </span>
                            </div>
                            @if($hasAlternateUnit)
                            <small class="d-block text-muted text-nowrap mt-1">= {{ format_quantity((float) $currentStock / $unitFactor) }} {{ $purchaseUnitLabel }}</small>
                            @endif
                        </td>
                        <!-- Stock Status -->
                        <td class="text-center">
                            <div class="d-flex flex-column align-items-center gap-1">
                                <span class="inventory-state--{{ $isStockCorrect ? 'success' : 'danger' }} badge px-3 py-2 rounded-pill fw-semibold" style="background-color: {{ $isStockCorrect ? '#e8faf5' : '#fdf2f2' }}; color: {{ $isStockCorrect ? '#08a66c' : '#ef3340' }}; font-size: 11.5px;">
                                    <i class="bi {{ $isStockCorrect ? 'bi-check-circle' : 'bi-x-circle' }} me-1"></i>{{ $isStockCorrect ? 'Correct' : 'Not Correct' }}
                                </span>
                                @if(auth()->user()?->isBusinessOwner())
                                <div class="btn-group btn-group-sm" role="group" aria-label="Mark stock status">
                                    <button type="button" class="btn btn-outline-success px-2 py-0" title="Mark Correct" onclick="submitStockStatus({{ $product->id }}, 1)">
                                        <i class="bi bi-check-lg"></i>
                                    </button>
                                    <button type="button" class="btn btn-outline-danger px-2 py-0" title="Mark Not Correct" onclick="submitStockStatus({{ $product->id }}, 0)">
                                        <i class="bi bi-x-lg"></i>
                                    </button>
                                </div>
                                @endif
                            </div>
                        </td>
                        <!-- Alert Level -->
                        <td class="text-center text-muted fw-medium" style="font-size: 13.5px;">
                            {{ format_quantity($product->stock_alert_level) }} {{ $stockUnitLabel }}
                        </td>
                        @endif
                        <!-- Online Status -->
                        @if($hasExternalOrderPermission)
                        @php
                        $desc = $product->descriptions->where('branch_id', $selectedBranch)->first()
                        ?? $product->descriptions->whereNull('branch_id')->first();
                        @endphp
                        <td class="text-center">
                            @if($desc && $desc->is_online_visible)
                            <span class="inventory-state--success badge px-3 py-2 rounded-pill fw-semibold" style="background-color: #e8faf5; color: #08a66c; font-size: 11.5px;">Visible</span>
                            @else
                            <span class="inventory-state--neutral badge px-3 py-2 rounded-pill fw-semibold" style="background-color: #f2f4f7; color: #667085; font-size: 11.5px;">Hidden</span>
                            @endif
                        </td>
                        @endif
                        <!-- Action -->
                        <td class="text-end pe-4">
                            <div class="dropdown inventory-action-dropdown">
                                <button class="btn btn-link text-secondary p-0 border-0" type="button" data-bs-toggle="dropdown" data-bs-boundary="viewport" aria-expanded="false" style="box-shadow: none;">
                                    <i class="bi bi-three-dots-vertical fs-5"></i>
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end border-0 shadow-sm py-2" style="background-color: #fff; min-width: 170px; border: 1px solid #e6ebf2; border-radius: 10px;">
                                    @if($canSetUpSerials && !$product->track_serials && !$product->is_service)
                                        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('tenant.products.serial-setup', ['product' => $product->id, 'branch_id' => $selectedBranch]) }}" style="font-size: 13px;"><i class="bi bi-upc-scan text-primary"></i>{{ __('serial_tracking.setup') }}</a></li>
                                    @endif
                                    @if($product->track_serials)
                                        <li><a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('tenant.products.serials', ['product' => $product->id, 'branch_id' => $selectedBranch]) }}" style="font-size: 13px;"><i class="bi bi-upc-scan text-primary"></i>{{ __('serial_tracking.devices') }} (IMEI)</a></li>
                                    @endif
                                    @if($canEditPrices)
                                    <li>
                                        <button type="button" class="dropdown-item d-flex align-items-center gap-2 py-2 text-success" data-bs-toggle="modal" data-bs-target="#editPriceModal{{ $product->id }}" style="font-size: 13px;">
                                            <i class="bi bi-tag"></i> Edit prices
                                        </button>
                                    </li>
                                    @endif
                                    @if(!isset($isFoodMenu) || !$isFoodMenu)
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('tenant.inventory.history', [$product->id, 'branch_id' => $selectedBranch]) }}" style="font-size: 13px;">
                                            <i class="bi bi-clock-history text-primary"></i> {{ __('messages.history') ?? 'History' }}
                                        </a>
                                    </li>
                                    @endif

                                    @if($hasExternalOrderPermission)
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('tenant.inventory.edit-description', [$product->id, 'branch_id' => $selectedBranch]) }}" style="font-size: 13px;">
                                            <i class="bi bi-globe text-warning"></i> {{ __('messages.online_info') }}
                                        </a>
                                    </li>
                                    @endif

                                    <li>
                                        <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ isset($isFoodMenu) && $isFoodMenu ? route('tenant.food.edit', $product->id) : route('tenant.products.edit', $product->id) }}" style="font-size: 13px;">
                                            <i class="bi bi-pencil text-info"></i> {{ __('messages.edit') ?? 'Edit' }}
                                        </a>
                                    </li>

                                    <li>
                                        <hr class="dropdown-divider my-1">
                                    </li>
                                    <li>
                                        <form action="{{ route('tenant.products.destroy', $product->id) }}" method="POST" onsubmit="return confirm('{{ __('messages.confirm_delete_product') ?? 'Are you sure you want to delete this product?' }}')">
                                            @csrf
                                            @method('DELETE')
                                            <input type="hidden" name="branch_id" value="{{ $selectedBranch }}">
                                            <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2 py-2" style="font-size: 13px;">
                                                <i class="bi bi-trash"></i> {{ __('messages.delete') ?? 'Delete' }}
                                            </button>
                                        </form>
                                    </li>
                                </ul>
                            </div>
                        </td>
                    </tr>


                    @empty
                    <tr>
                        <td colspan="12" class="text-center py-5 text-muted">
                            <i class="bi bi-box-seam fs-1 opacity-20 mb-3 d-block"></i>
                            <p class="mb-0 fw-medium">{{ __('messages.no_inventory_data') }}</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
                <!-- Footer -->
                <tfoot class="fw-bold" style="background-color: #f8fafc; border-top: 2px solid #e6ebf2;">
                    <tr>
                        <td colspan="{{ isset($isFoodMenu) && $isFoodMenu ? 4 : 5 }}" class="ps-4 py-3 text-uppercase small text-muted" style="font-size: 12px; font-weight: 700; letter-spacing: 0.5px;">{{ __('messages.total') ?? 'TOTAL' }}</td>
                        <td class="text-end pe-4 py-3 text-muted small" colspan="{{ ((isset($isFoodMenu) && $isFoodMenu) ? 3 : 7) + ($hasExternalOrderPermission ? 1 : 0) }}" style="font-size: 13.5px;">
                            @if(!isset($isFoodMenu) || !$isFoodMenu)
                            {{ __('messages.total_inventory_value') }}:
                            <span class="text-primary fs-5" style="color: #1264f4; font-weight: 700;">{{ number_format($totalValue, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                            @endif
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        @if($products->hasPages())
        <div class="card-footer bg-white border-top-0 py-4 d-flex justify-content-between align-items-center">
            <div class="small text-muted fw-medium">
                {{ __('messages.showing') }} {{ $products->firstItem() }} {{ __('messages.to') }} {{ $products->lastItem() }} {{ __('messages.of') }} {{ $products->total() }} {{ __('messages.results') }}
            </div>
            <div>
                {{ $products->links() }}
            </div>
        </div>
        @endif
    </div>
</div>

@if($canEditPrices)
    @foreach($products as $product)
    <div wire:key="inventory-price-modal-{{ $product->id }}" class="modal fade" id="editPriceModal{{ $product->id }}" tabindex="-1" aria-labelledby="editPriceModalLabel{{ $product->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg rounded-4">
                <form action="{{ route('tenant.inventory.quick-update-price', $product->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="branch_id" value="{{ $selectedBranch }}">
                    <div class="modal-header border-bottom p-4">
                        <h5 class="modal-title fw-bold text-dark" id="editPriceModalLabel{{ $product->id }}">
                            <i class="bi bi-tag-fill text-success me-2"></i> Edit selling price for {{ $product->name }}
                        </h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-3">
                            <label for="sell_price_{{ $product->id }}" class="form-label fw-bold text-dark">{{ __('messages.selling_price_customer') }} <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light text-muted fw-bold">{{ business_setting('currency', 'TZS') }}</span>
                                <input type="number" step="0.01" min="0" name="sell_price" id="sell_price_{{ $product->id }}" class="form-control form-control-lg fw-bold text-success" value="{{ $product->current_sell_price !== null ? (float) $product->current_sell_price : '' }}" required>
                            </div>
                            <small class="text-muted mt-1 d-block" style="font-size: 12px;">{{ __('messages.selling_price_help') }}</small>
                        </div>
                    </div>
                    <div class="modal-footer border-top p-3 bg-light rounded-bottom-4">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                        <button type="submit" class="btn btn-success rounded-pill px-4 fw-bold">
                            <i class="bi bi-check-circle me-1"></i> Save selling price
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    @endforeach
@endif
</div>
