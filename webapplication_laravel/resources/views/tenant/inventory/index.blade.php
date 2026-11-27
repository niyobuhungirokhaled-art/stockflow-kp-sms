@extends('layouts.business')

@section('title', __('messages.inventory_mgmt'))

@push('styles')
    @include('tenant.inventory.partials.styles')
@endpush

@section('content')
<div class="inventory-page">
<!-- Page Header -->
<div class="inventory-page-header d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <div>
        <h3 class="mb-1 fw-bold text-dark" style="font-size: 26px; letter-spacing: -0.5px;">
            {{ isset($isFoodMenu) && $isFoodMenu ? __('messages.food_menu') : __('messages.inventory_menu') }} - {{ $currentBranch?->name ?? __('messages.change_branch') }}
        </h3>
        <p class="text-muted mb-0" style="font-size: 14px;">
            {{ isset($isFoodMenu) && $isFoodMenu ? __('messages.manage_food_items') : __('messages.manage_stock_branch') }}
        </p>
    </div>
    <div class="inventory-page-actions d-flex align-items-center gap-2 flex-wrap">
        <div class="dropdown">
            <button type="button" id="inventoryAdvancedMenu" class="btn btn-outline-primary rounded-pill px-4 py-2 dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false" style="font-weight: 600; font-size: 13.5px;">
                <i class="bi bi-sliders"></i> Advanced
            </button>
            <ul class="dropdown-menu dropdown-menu-end shadow rounded-3 p-2" aria-labelledby="inventoryAdvancedMenu">
                <li>
                    <a href="{{ isset($isFoodMenu) && $isFoodMenu ? route('tenant.food.index') : route('tenant.inventory.index') }}" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2">
                        <i class="bi bi-arrow-left-right"></i> {{ __('messages.change_branch') }}
                    </a>
                </li>
                <li>
                    <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createCategoryModal">
                        <i class="bi bi-folder-plus"></i> {{ __('messages.add_category') }}
                    </button>
                </li>
                <li>
                    <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createUnitModal">
                        <i class="bi bi-bounding-box-circles"></i> {{ __('messages.add_unit') }}
                    </button>
                </li>
                @if(!isset($isFoodMenu) || !$isFoodMenu)
                <li><hr class="dropdown-divider"></li>
                <li>
                    <a href="{{ route('tenant.inventory.download-products-template', ['branch_id' => $selectedBranch]) }}" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-arrow-down"></i> Download Edit File
                    </a>
                </li>
                <li>
                    <a href="{{ route('tenant.inventory.download-correct-products', ['branch_id' => $selectedBranch]) }}" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-excel"></i> Download Correct Products
                    </a>
                </li>
                <li>
                    <button type="button" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#incorrectProductsModal">
                        <i class="bi bi-file-earmark-arrow-down"></i> {{ __('inventory_corrections.download') }}
                    </button>
                </li>
                @if(auth()->user()->isBusinessOwner())
                <li>
                    <a href="{{ route('tenant.inventory.bulk-images.index', ['branch_id' => $selectedBranch]) }}" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2">
                        <i class="bi bi-images"></i> Bulk Image Upload
                    </a>
                </li>
                @endif
                <li>
                    <a href="{{ route('tenant.bg-remover.index') }}" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2">
                        <i class="bi bi-magic"></i> AI BG Remover
                    </a>
                </li>
                <li>
                    <a href="{{ route('tenant.inventory.import-view', ['branch_id' => $selectedBranch]) }}" class="dropdown-item rounded-2 py-2 d-flex align-items-center gap-2">
                        <i class="bi bi-cloud-arrow-up"></i> {{ __('messages.import_products') }}
                    </a>
                </li>
                @endif
            </ul>
        </div>
        <a href="{{ isset($isFoodMenu) && $isFoodMenu ? route('tenant.food.create', ['branch_id' => $selectedBranch]) : route('tenant.products.create', ['branch_id' => $selectedBranch]) }}" class="btn btn-primary rounded-pill px-4 py-2 d-flex align-items-center gap-2" style="background-color: #1264f4; border-color: #1264f4; font-weight: 600; font-size: 13.5px; box-shadow: 0 1px 2px rgba(16,24,40,0.05); transition: all 0.2s;" onmouseover="this.style.backgroundColor='#0f54d1';" onmouseout="this.style.backgroundColor='#1264f4';">
            <i class="bi bi-plus-lg"></i> {{ isset($isFoodMenu) && $isFoodMenu ? __('messages.add_food') : __('messages.add_product') }}
        </a>
    </div>
</div>

<!-- Summary Cards Row -->
@if(!isset($isFoodMenu) || !$isFoodMenu)
<div class="inventory-summary row g-3 mb-3">
    <!-- Total Products Card -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4" style="background: #fff; border: 1px solid #f0f2f5;">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="inventory-summary-icon--products rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #edf4ff; color: #1264f4; flex-shrink: 0;">
                    <i class="bi bi-boxes fs-3"></i>
                </div>
                <div>
                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.total_products') }}</span>
                    <h3 class="mb-0 fw-extrabold text-dark" style="font-weight: 800; font-size: 24px;">{{ number_format($totalItems) }}</h3>
                    <small class="text-muted d-block" style="font-size: 12px; font-weight: 500; margin-top: 2px;">{{ __('messages.products_in_branch') }}</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Low Stock Alert Card -->
    <div class="col-md-4">
        <a href="{{ route('tenant.inventory.index', array_filter(['branch_id' => $selectedBranch, 'stock_status' => ($stockStatus ?? null) === 'low_stock' ? null : 'low_stock'])) }}" class="text-decoration-none d-block h-100">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: #fff; border: {{ ($stockStatus ?? null) === 'low_stock' ? '2px solid #fd7e14' : '1px solid #f0f2f5' }};">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="inventory-summary-icon--low rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #fff4eb; color: #fd7e14; flex-shrink: 0;">
                        <i class="bi bi-exclamation-triangle fs-4"></i>
                    </div>
                    <div>
                        <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.low_stock') }}</span>
                        <h3 class="mb-0 fw-extrabold text-dark" style="font-weight: 800; font-size: 24px;">{{ number_format($lowStockCount) }}</h3>
                        <small class="text-muted d-block" style="font-size: 12px; font-weight: 500; margin-top: 2px;">{{ __('messages.items_needing_restock') }}</small>
                    </div>
                </div>
            </div>
        </a>
    </div>

    <!-- Inventory Value Card -->
    <div class="col-md-4">
        <div class="card border-0 shadow-sm rounded-4" style="background: #fff; border: 1px solid #f0f2f5;">
            <div class="card-body p-4 d-flex align-items-center gap-3">
                <div class="inventory-summary-icon--value rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #e8faf5; color: #08a66c; flex-shrink: 0;">
                    <i class="bi bi-wallet2 fs-4"></i>
                </div>
                <div>
                    <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.inventory_value') }}</span>
                    <h3 class="mb-0 fw-extrabold text-dark" style="font-weight: 800; font-size: 24px;">{{ number_format($totalValue, 2) }}</h3>
                    <small class="text-muted d-block" style="font-size: 12px; font-weight: 500; margin-top: 2px;">{{ business_setting('currency', 'TZS') }}</small>
                </div>
            </div>
        </div>
    </div>
</div>
@endif

@if(($stockStatus ?? null) === 'low_stock')
<div class="alert alert-warning d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3 rounded-3" role="status">
    <div>
        <i class="bi bi-exclamation-triangle-fill me-2"></i>
        <strong>{{ __('messages.low_stock') }} Filter Active:</strong> Showing {{ number_format($products->total()) }} product(s) at or below stock alert level.
    </div>
    <a href="{{ route('tenant.inventory.index', array_filter(['branch_id' => $selectedBranch])) }}" class="btn btn-sm btn-outline-dark fw-semibold">
        Show All Inventory
    </a>
</div>
@endif

@error('product_ids')
    <div class="alert alert-danger" role="alert">{{ $message }}</div>
@enderror
@error('branch_id')
    <div class="alert alert-danger" role="alert">{{ $message }}</div>
@enderror
@error('batch_size')
    <div class="alert alert-danger" role="alert">{{ $message }}</div>
@enderror
@foreach($errors->get('columns*') as $columnErrors)
    @foreach($columnErrors as $columnError)
        <div class="alert alert-danger" role="alert">{{ $columnError }}</div>
    @endforeach
@endforeach

@if(!isset($isFoodMenu) || !$isFoodMenu)
<div class="modal fade" id="incorrectProductsModal" tabindex="-1" aria-labelledby="incorrectProductsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form class="modal-content" method="GET" action="{{ route('tenant.inventory.download-incorrect-products') }}">
            <input type="hidden" name="branch_id" value="{{ $selectedBranch }}">
            <div class="modal-header">
                <h5 class="modal-title" id="incorrectProductsModalLabel">{{ __('inventory_corrections.download') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('inventory_corrections.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center border rounded p-3 mb-3">
                    <span class="fw-semibold">{{ __('inventory_corrections.total_incorrect') }}</span>
                    <strong class="fs-4 text-warning">{{ number_format($incorrectProductsCount ?? 0) }}</strong>
                </div>
                <p class="text-muted">{{ __('inventory_corrections.help') }}</p>
                <label for="incorrectBatchSize" class="form-label">{{ __('inventory_corrections.batch_size') }}</label>
                <input type="number" id="incorrectBatchSize" name="batch_size" class="form-control" min="1" max="1000" step="1" value="{{ old('batch_size', 100) }}" required aria-describedby="incorrectBatchHelp">
                <div id="incorrectBatchHelp" class="form-text">{{ __('inventory_corrections.batch_help') }}</div>
                <div id="incorrectBatchPreview" class="small fw-semibold mt-2" aria-live="polite"></div>
                <fieldset class="mt-3" aria-describedby="incorrectColumnsHelp">
                    <legend class="form-label fs-6">{{ __('inventory_corrections.columns') }}</legend>
                    <p id="incorrectColumnsHelp" class="form-text mt-0">{{ __('inventory_corrections.columns_help') }}</p>
                    <input type="hidden" name="columns[]" value="product_id">
                    <div class="row g-2">
                        @foreach(\App\Exports\Tenant\ProductStockTemplateExport::COLUMNS as $columnKey => $columnLabel)
                            <div class="col-6">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="incorrectColumn_{{ $columnKey }}"
                                        @if($columnKey === 'product_id')
                                            checked disabled
                                        @else
                                            name="columns[]" value="{{ $columnKey }}"
                                            @checked(in_array($columnKey, old('columns', array_keys(\App\Exports\Tenant\ProductStockTemplateExport::COLUMNS))))
                                        @endif
                                    >
                                    <label class="form-check-label" for="incorrectColumn_{{ $columnKey }}">
                                        {{ $columnLabel }} @if($columnKey === 'product_id')<small>({{ __('inventory_corrections.required') }})</small>@endif
                                    </label>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </fieldset>
                <p class="small mt-3 mb-0">{{ __('inventory_corrections.instructions') }}</p>
            </div>
            <div class="modal-footer">
                <a class="btn btn-outline-primary" href="{{ route('tenant.inventory.import-view', ['branch_id' => $selectedBranch, 'mode' => 'update']) }}">{{ __('inventory_corrections.upload') }}</a>
                <button type="submit" class="btn btn-primary">{{ __('inventory_corrections.download_zip') }}</button>
            </div>
        </form>
    </div>
</div>
@endif

@livewire('tenant.inventory-live-search', [
    'selectedBranch' => $selectedBranch,
    'selectedCategory' => $selectedCategory,
    'search' => request('search', ''),
    'stockStatus' => $stockStatus ?? '',
    'isFoodMenu' => isset($isFoodMenu) && $isFoodMenu,
    'hasExternalOrderPermission' => $hasExternalOrderPermission,
])

@if(auth()->user()?->isBusinessOwner())
<form id="selectedStockCorrectForm" action="{{ route('tenant.inventory.mark-selected-correct') }}" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="branch_id" value="{{ $selectedBranch }}">
</form>
<form id="stockStatusForm" method="POST" class="d-none">
    @csrf
    <input type="hidden" name="branch_id" value="{{ $selectedBranch }}">
    <input type="hidden" name="is_stock_correct" id="stockStatusValue" value="">
</form>
@endif

@if(auth()->user()?->isBusinessOwner())
<div class="modal fade" id="deleteAllInventoryModal" tabindex="-1" aria-labelledby="deleteAllInventoryModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form action="{{ route('tenant.inventory.delete-all') }}" method="POST" onsubmit="return document.getElementById('deleteAllConfirmText').value === 'DELETE ALL';">
                @csrf
                @method('DELETE')
                <input type="hidden" name="branch_id" value="{{ $selectedBranch }}">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold text-danger" id="deleteAllInventoryModalLabel">Delete all inventory</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="text-muted mb-3">
                        This will delete products without history and mark products with history as inactive for this branch.
                    </p>
                    <label class="form-label fw-bold">Type DELETE ALL to confirm</label>
                    <input type="text" name="confirm_text" id="deleteAllConfirmText" class="form-control" autocomplete="off" required>
                </div>
                <div class="modal-footer border-0 pt-0">
                    <button type="button" class="btn btn-light rounded-3 px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger rounded-3 px-4 fw-bold">
                        <i class="bi bi-trash3 me-1"></i> Delete All
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif

<!-- Create Category Modal -->
<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form action="{{ route('tenant.categories.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom p-3 px-4">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2"><i class="bi bi-folder-plus text-primary fs-5"></i>Add Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control rounded-3 py-2" placeholder="Enter category name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Description</label>
                        <textarea name="description" class="form-control rounded-3" rows="3" placeholder="Category description (optional)"></textarea>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold text-dark">Status</label>
                        <select name="status" class="form-select rounded-3 py-2">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 px-4 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background-color: #1264f4; border-color: #1264f4;">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create Unit Modal -->
<div class="modal fade" id="createUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form action="{{ route('tenant.units.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom p-3 px-4">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2"><i class="bi bi-bounding-box-circles text-info fs-5"></i>Add Unit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Unit Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control rounded-3 py-2" placeholder="e.g. Kilogram, Piece, Liter" required>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold text-dark">Short Name (Abbreviation) <span class="text-danger">*</span></label>
                        <input type="text" name="short_name" class="form-control rounded-3 py-2" placeholder="e.g. kg, pcs, L" required>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 px-4 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background-color: #1264f4; border-color: #1264f4;">Save Unit</button>
                </div>
            </form>
        </div>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const input = document.getElementById('incorrectBatchSize');
        const preview = document.getElementById('incorrectBatchPreview');
        if (!input || !preview) return;
        const total = @json((int) ($incorrectProductsCount ?? 0));
        const template = @json(__('inventory_corrections.batch_preview'));
        function updateBatchPreview() {
            const size = Number(input.value);
            if (!Number.isInteger(size) || size < 1 || size > 1000) {
                preview.textContent = '';
                return;
            }
            const full = Math.floor(total / size);
            const last = total % size;
            const batches = [];
            if (full) batches.push(`${full} × ${size}`);
            if (last) batches.push(`1 × ${last}`);
            preview.textContent = template.replace(':total', total).replace(':batches', batches.join(' + ') || '0');
        }
        input.addEventListener('input', updateBatchPreview);
        updateBatchPreview();
    });

    function submitSelectedStockCorrect() {
        const form = document.getElementById('selectedStockCorrectForm');
        if (!form) return;
        const selected = document.querySelectorAll('.inventory-page .item-checkbox:checked');
        if (!selected.length) {
            window.alert('Select at least one product to mark as Correct.');
            return;
        }
        form.querySelectorAll('input[name="product_ids[]"]').forEach(input => input.remove());
        selected.forEach(checkbox => {
            const input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'product_ids[]';
            input.value = checkbox.value;
            form.appendChild(input);
        });
        form.submit();
    }

    function toggleSelectAll(source) {
        let checkboxes = document.querySelectorAll('.item-checkbox');
        checkboxes.forEach(cb => cb.checked = source.checked);
    }

    function submitStockStatus(productId, isCorrect) {
        const form = document.getElementById('stockStatusForm');
        const valueInput = document.getElementById('stockStatusValue');
        const actionTemplate = "{{ route('tenant.inventory.stock-status', ['product' => '__PRODUCT_ID__']) }}";

        if (!form || !valueInput) {
            return;
        }

        form.action = actionTemplate.replace('__PRODUCT_ID__', productId);
        valueInput.value = isCorrect;
        form.submit();
    }

</script>
@endpush
