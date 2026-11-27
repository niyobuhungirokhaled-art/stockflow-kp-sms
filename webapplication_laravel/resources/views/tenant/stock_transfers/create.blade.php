@extends('layouts.business')

@section('title', __('messages.new_stock_transfer_title') . ' | ' . config('app.name', 'StockFlowKP'))

@section('content')
<style>
    .transfer-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }
    .select2-container--bootstrap-5 .select2-selection {
        border-color: #cbd5e1;
        min-height: 38px;
        border-radius: 8px;
    }
    /* Dark Mode Overrides */
    html[data-bs-theme="dark"] .transfer-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .text-dark { color: #ffffff !important; }
    html[data-bs-theme="dark"] .text-muted { color: #94a3b8 !important; }
    html[data-bs-theme="dark"] .table { color: #cbd5e1 !important; }
    html[data-bs-theme="dark"] .table thead th { background-color: #0e172e !important; color: #94a3b8 !important; }
    html[data-bs-theme="dark"] .form-control, html[data-bs-theme="dark"] .form-select { background-color: #0e172e !important; border-color: #1e293b !important; color: #ffffff !important; }
    
    html[data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-selection {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-selection__rendered {
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .select2-dropdown {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .select2-results__option {
        background-color: #0e172e !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .select2-results__option--highlighted[aria-selected] {
        background-color: #1264f4 !important;
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .select2-search__field {
        background-color: #1e293b !important;
        color: #ffffff !important;
        border-color: #334155 !important;
    }
</style>

<div class="container-fluid px-3 px-lg-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-extrabold text-dark mb-1" style="letter-spacing: -0.5px;">⚖️ {{ __('messages.new_stock_transfer_title') }}</h3>
            <p class="text-muted small mb-0">{{ __('messages.new_stock_transfer_subtitle') }}</p>
        </div>
        <div>
            <a href="{{ route('tenant.stock-transfers.index') }}" class="btn btn-outline-secondary rounded-pill px-4 fw-semibold bg-white">
                <i class="bi bi-arrow-left me-1"></i> {{ __('messages.back_to_list') }}
            </a>
        </div>
    </div>

    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-3 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i> {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif

    <form action="{{ route('tenant.stock-transfers.store') }}" method="POST" id="transferForm">
        @csrf
        <div class="row g-4">
            <!-- Left Side: Branches, Shipping Cost & Notes -->
            <div class="col-lg-4">
                <div class="transfer-card p-4 mb-4">
                    <h5 class="fw-bold text-dark mb-3"><i class="bi bi-geo-alt text-primary me-2"></i>{{ __('messages.branch_details') }}</h5>

                    <!-- From Branch -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">{{ __('messages.from_branch_label') }} <span class="text-danger">*</span></label>
                        <select name="from_branch_id" id="from_branch_id" class="form-select" onchange="window.location.href='{{ route('tenant.stock-transfers.create') }}?from_branch_id=' + this.value">
                            @foreach($branches as $b)
                            <option value="{{ $b->id }}" {{ $fromBranchId == $b->id ? 'selected' : '' }}>
                                🏬 {{ $b->name }} {{ $b->is_main ? '(Main Branch)' : '' }}
                            </option>
                            @endforeach
                        </select>
                        <small class="text-muted">{{ __('messages.from_branch_help') }}</small>
                    </div>

                    <!-- To Branch -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">{{ __('messages.to_branch_label') }} <span class="text-danger">*</span></label>
                        <select name="to_branch_id" id="to_branch_id" class="form-select select2-branch" required>
                            <option value="">{{ __('messages.select_target_branch') }}</option>
                            @foreach($branches as $b)
                            @if($b->id != $fromBranchId)
                            <option value="{{ $b->id }}" {{ old('to_branch_id') == $b->id ? 'selected' : '' }}>
                                🏢 {{ $b->name }}
                            </option>
                            @endif
                            @endforeach
                        </select>
                        <small class="text-muted">{{ __('messages.to_branch_help') }}</small>
                    </div>

                    <!-- Sender Info -->
                    <div class="p-3 bg-light rounded-3 mb-3 border">
                        <small class="text-muted d-block uppercase fw-bold">{{ __('messages.registered_sender') }}:</small>
                        <span class="fw-bold text-primary"><i class="bi bi-person-fill me-1"></i> {{ auth()->user()->name }}</span>
                    </div>

                    <!-- Shipping / Transport Expenses -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">
                            <i class="bi bi-truck text-warning me-1"></i> {{ __('messages.shipping_cost') }} ({{ business_setting('currency', 'TZS') }})
                        </label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted fw-bold">{{ business_setting('currency', 'TZS') }}</span>
                            <input type="number" step="0.01" min="0" name="shipping_cost" class="form-control" placeholder="0.00" value="{{ old('shipping_cost') }}">
                        </div>
                        <small class="text-muted">{{ __('messages.shipping_cost_help') }} {{ __('transfer_units.expense_help') }}</small>
                    </div>

                    <!-- Notes -->
                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">{{ __('messages.notes_instructions') }}</label>
                        <textarea name="notes" class="form-control" rows="3" placeholder="{{ __('messages.notes_placeholder') }}">{{ old('notes') }}</textarea>
                    </div>
                </div>
            </div>

            <!-- Right Side: Product Selection & Quantities -->
            <div class="col-lg-8">
                <div class="transfer-card p-4">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <h5 class="fw-bold text-dark mb-0"><i class="bi bi-box-seam text-primary me-2"></i>{{ __('messages.transferred_products_list') }}</h5>
                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill fw-bold" onclick="addTransferRow()">
                            <i class="bi bi-plus-circle me-1"></i> {{ __('messages.add_product') }}
                        </button>
                    </div>

                    <div class="table-responsive" style="min-height: 250px;">
                        <table class="table align-middle" id="transferItemsTable">
                            <thead>
                                <tr class="bg-light">
                                    <th style="width: 30%;">{{ __('messages.product') }}</th>
                                    <th style="width: 25%;">{{ __('messages.available_stock') }}</th>
                                    <th style="width: 20%;">{{ __('product_units.quantity_unit') }}</th>
                                    <th style="width: 20%;">{{ __('messages.quantity_to_transfer') }}</th>
                                    <th style="width: 10%;" class="text-center">{{ __('messages.actions') }}</th>
                                </tr>
                            </thead>
                            <tbody id="transferItemsBody">
                                <!-- Dynamic rows added via JS -->
                            </tbody>
                        </table>
                    </div>

                    <div class="d-flex justify-content-between align-items-center mt-4 pt-3 border-top">
                        <div>
                            <span class="text-muted">{{ __('messages.selected_items_count') }}: <strong id="selectedItemsCount" class="text-dark">0</strong></span>
                        </div>
                        <button type="submit" class="btn btn-primary rounded-pill px-5 fw-bold shadow-sm" style="background-color: #1264f4; border-color: #1264f4;">
                            <i class="bi bi-send-check me-1"></i> {{ __('messages.confirm_and_dispatch') }}
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

<script>
    const productsData = @json($products);
    const selectProductPlaceholder = @json(__('messages.select_product_placeholder'));
    const qtyExceedsStockMsg = @json(__('messages.qty_exceeds_stock'));

    let nextRowIndex = 0;
    const oldItems = @json(old('items', []));
    const formatQty = value => Number(value).toLocaleString(undefined, { maximumFractionDigits: 3 });

    function addTransferRow(saved = null) {
        const tbody = document.getElementById('transferItemsBody');
        const index = nextRowIndex++;

        const tr = document.createElement('tr');
        tr.innerHTML = `
            <td>
                <select name="items[${index}][product_id]" class="form-select product-select" required style="width: 100%;">

                </select>
            </td>
            <td>
                <span class="fw-bold stock-display text-muted">0.00</span>
            </td>
            <td><select name="items[${index}][unit_id]" class="form-select unit-select" onchange="validateAllRows()" aria-label="{{ __('product_units.quantity_unit') }}"></select></td>
            <td>
                <input type="number" step="0.001" min="0.001" name="items[${index}][quantity]" class="form-control qty-input" placeholder="0" required oninput="validateRowQty(this)">
                <small class="text-muted conversion-display d-block"></small>
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-outline-danger btn-sm rounded-circle" onclick="removeTransferRow(this)">
                    <i class="bi bi-trash"></i>
                </button>
            </td>
        `;

        const productSelect = tr.querySelector('.product-select');
        productSelect.add(new Option(selectProductPlaceholder, ''));
        productsData.forEach(p => {
            productSelect.add(new Option(`${p.name} (${p.unit?.name || 'Pcs'}) - ${formatQty(p.available_stock)}`, p.id));
        });
        tbody.appendChild(tr);

        // Initialize Select2 on the newly created product select
        if (window.jQuery && $.fn.select2) {
            const $select = $(tr).find('.product-select');
            $select.select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: selectProductPlaceholder,
                dropdownAutoWidth: true
            }).on('change select2:select', function() {
                updateStockLabel(this);
            });
        } else {
            tr.querySelector('.product-select').addEventListener('change', function() {
                updateStockLabel(this);
            });
        }

        if (saved) {
            productSelect.value = saved.product_id;
            updateStockLabel(productSelect);
            if (saved.unit_id) tr.querySelector('.unit-select').value = saved.unit_id;
            tr.querySelector('.qty-input').value = saved.quantity;
            updateUnitQuantity(tr);
            if (window.jQuery && $.fn.select2) $(productSelect).trigger('change.select2');
        }
        updateItemCount();
    }

    function removeTransferRow(btn) {
        const row = btn.closest('tr');
        if (window.jQuery && $.fn.select2) {
            $(row).find('.product-select').select2('destroy');
        }
        row.remove();
        updateItemCount();
    }

    function selectedProduct(row) {
        return productsData.find(p => String(p.id) === row.querySelector('.product-select').value);
    }

    function updateStockLabel(selectEl) {
        const row = selectEl.closest('tr');
        const product = selectedProduct(row);
        const unitSelect = row.querySelector('.unit-select');
        unitSelect.replaceChildren();
        if (product) {
            unitSelect.add(new Option(product.unit?.name || 'Pcs', product.unit_id || ''));
            if (product.purchase_unit && product.purchase_unit_id != product.unit_id && Number(product.purchase_unit_factor) > 0) {
                unitSelect.add(new Option(product.purchase_unit.name, product.purchase_unit_id));
            }
        }
        validateAllRows();
    }

    function updateUnitQuantity(row) {
        const product = selectedProduct(row);
        const qtyInput = row.querySelector('.qty-input');
        if (!product) {
            row.querySelector('.stock-display').textContent = '0';
            row.querySelector('.conversion-display').textContent = '';
            qtyInput.max = 0;
            qtyInput.setCustomValidity('');
            return;
        }
        const isPackage = row.querySelector('.unit-select').value === String(product.purchase_unit_id);
        const factor = isPackage ? Number(product.purchase_unit_factor) : 1;
        const stock = Number(product.available_stock);
        const unitName = product.unit?.short_name || product.unit?.name || 'Pcs';
        row.querySelector('.stock-display').textContent = `${formatQty(stock)} ${unitName}`;
        // A fraction of a package is valid when it resolves to whole stock units.
        qtyInput.step = product.allows_decimal === false && !isPackage ? '1' : '0.001';
        qtyInput.min = qtyInput.step;
        qtyInput.max = Math.floor((stock / factor + 1e-9) * 1000) / 1000;
        const baseQty = Number(qtyInput.value || 0) * factor;
        row.querySelector('.conversion-display').textContent = isPackage
            ? `1 ${product.purchase_unit.short_name || product.purchase_unit.name} = ${formatQty(factor)} ${unitName}; ${formatQty(baseQty)} ${unitName}`
            : unitName;
        let message = '';
        const requested = Array.from(document.querySelectorAll('#transferItemsBody tr')).reduce((total, otherRow) => {
            if (otherRow.querySelector('.product-select').value !== String(product.id)) return total;
            const otherFactor = otherRow.querySelector('.unit-select').value === String(product.purchase_unit_id)
                ? Number(product.purchase_unit_factor) : 1;
            return total + Number(otherRow.querySelector('.qty-input').value || 0) * otherFactor;
        }, 0);
        if (requested > stock + 1e-7) message = `${qtyExceedsStockMsg} (${formatQty(stock)} ${unitName})`;
        else if (Math.abs(baseQty - Math.round(baseQty * 1000) / 1000) > 1e-7) message = @json(__('transfer_units.precision'));
        else if (product.allows_decimal === false && Math.abs(baseQty - Math.round(baseQty)) > 1e-7) message = @json(__('transfer_units.whole_units'));
        qtyInput.setCustomValidity(message);
    }

    function validateRowQty(inputEl) {
        validateAllRows();
    }

    function validateAllRows() {
        document.querySelectorAll('#transferItemsBody tr').forEach(updateUnitQuantity);
    }

    function updateItemCount() {
        validateAllRows();
        const count = document.getElementById('transferItemsBody').rows.length;
        document.getElementById('selectedItemsCount').innerText = count;
    }

    // Add initial row on load
    document.addEventListener('DOMContentLoaded', function() {
        if (window.jQuery && $.fn.select2) {
            $('.select2-branch').select2({
                theme: 'bootstrap-5',
                width: '100%'
            });
        }
        document.getElementById('transferForm').addEventListener('submit', function(event) {
            validateAllRows();
            if (!this.reportValidity()) event.preventDefault();
        });
        const saved = Object.values(oldItems);
        if (saved.length) saved.forEach(item => addTransferRow(item));
        else addTransferRow();
    });
</script>
@endsection
