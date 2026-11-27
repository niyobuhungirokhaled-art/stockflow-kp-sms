@extends('layouts.business')
@section('title', __('messages.create_request'))
@section('content')
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex flex-wrap gap-3 justify-content-between align-items-center">
        <div>
            <h3 class="fw-bold mb-1">{{ __('messages.create_request') }}</h3>
            <p class="text-muted mb-0">{{ __('messages.record_new_request') }}</p>
        </div>
        <a href="{{ route('tenant.service-requests.index') }}" class="btn btn-outline-secondary">{{ __('service_request_edit.back') }}</a>
    </div>
</div>
@if($errors->any())
<div class="alert alert-danger" role="alert">
    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
</div>
@endif
<style>
    #service-request-form .form-label { font-size: .875rem; margin-bottom: .5rem; }
    #service-request-form .form-control,
    #service-request-form .form-select,
    #service-request-form .input-group-text { min-height: 44px; }
    #service-request-form .form-control,
    #service-request-form .form-select { font-size: 1rem; }
    #service-request-form .sr-product-row { background: var(--bs-tertiary-bg, #f8fafc); }
    #service-request-form .sr-create-summary strong { overflow-wrap: anywhere; }
    @media (min-width: 1200px) {
        #service-request-form .sr-create-summary { position: sticky; top: 100px; }
    }
</style>
<form action="{{ route('tenant.service-requests.store') }}" method="POST" id="service-request-form">
    @csrf
    <input type="hidden" name="branch_id" value="{{ old('branch_id', $selectedBranch) }}">
    <input type="hidden" name="item_type" value="service">
    <input type="hidden" name="complexity_multiplier" id="complexity_multiplier" value="1.0">
    <div class="row g-4 align-items-start">
        <div class="col-xl-8">
            <section class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">{{ __('service_request_edit.details') }}</h5>
                    <div class="row g-4">
<div class="col-md-6">
                            <label for="requested_date" class="form-label fw-semibold text-dark small">{{ __('messages.requested_date') }} <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="requested_date" id="requested_date" class="form-control rounded-3" value="{{ old('requested_date', date('Y-m-d\TH:i')) }}" required>
                        </div>
<div class="col-md-6">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label for="customer_id" class="form-label fw-semibold text-dark small mb-0">{{ __('messages.customer') }}</label>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold small" style="color: #1264f4;" data-bs-toggle="modal" data-bs-target="#quickCustomerModal">
                                    <i class="bi bi-plus-circle me-1"></i> {{ __('messages.quick_add') }}
                                </button>
                            </div>
                            <select name="customer_id" id="customer_id" class="form-select rounded-3">
                                <option value="">{{ __('messages.select_customer_optional') }}</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}" {{ old('customer_id') == $customer->id ? 'selected' : '' }}>{{ $customer->name }} ({{ $customer->phone ?? 'N/A' }})</option>
                                    @endforeach
                            </select>
                        </div>
<div class="col-md-12">
                            <div id="service_select_container">
                                <label for="service_id" class="form-label fw-semibold text-dark small">{{ __('messages.service') }}</label>
                                <select name="service_id" id="service_id" class="form-select rounded-3">
                                    <option value="">{{ __('messages.select_service') }}</option>
                                    @foreach($services as $service)
                                    <option data-price="{{ $service->price ?? 0 }}" data-cost="{{ $service->cost ?? 0 }}" value="{{ $service->id }}" {{ old('service_id') == $service->id ? 'selected' : '' }}>{{ $service->name }}</option>
                                    @endforeach
                                </select>
                            </div>

                        </div>
<div class="col-md-6">
                            <label for="priority" class="form-label fw-semibold text-dark small">{{ __('messages.priority') }} <span class="text-danger">*</span></label>
                            <select name="priority" id="priority" class="form-select rounded-3" required>
                                <option value="low" {{ old('priority') == 'low' ? 'selected' : '' }}>{{ __('messages.low') }}</option>
                                <option value="medium" {{ old('priority', 'medium') == 'medium' ? 'selected' : '' }}>{{ __('messages.medium') }}</option>
                                <option value="high" {{ old('priority') == 'high' ? 'selected' : '' }}>{{ __('messages.high') }}</option>
                            </select>
                        </div>
<div class="col-md-6">
                            <label for="status" class="form-label fw-semibold text-dark small">{{ __('messages.status') }} <span class="text-danger">*</span></label>
                            <select name="status" id="status" class="form-select rounded-3" required>
                                <option value="pending" {{ old('status', 'pending') == 'pending' ? 'selected' : '' }}>{{ __('messages.pending') }}</option>
                                <option value="in_progress" {{ old('status') == 'in_progress' ? 'selected' : '' }}>{{ __('messages.in_progress') }}</option>
                                <option value="completed" {{ old('status') == 'completed' ? 'selected' : '' }}>{{ __('messages.completed') }}</option>
                                <option value="cancelled" {{ old('status') == 'cancelled' ? 'selected' : '' }}>{{ __('messages.cancelled') }}</option>
                            </select>
                        </div><div class="col-md-12">
                            <label for="problem" class="form-label fw-semibold text-dark small">{{ __('messages.problem_description') }}</label>
                            <textarea name="problem" id="problem" rows="3" class="form-control rounded-3" placeholder="{{ __('messages.problem_placeholder') }}">{{ old('problem') }}</textarea>
                        </div>
                    </div>
                </div>
            </section>
            <section class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">{{ __('service_request_edit.charges') }}</h5>
                    <div class="row g-4">
                        <div class="col-md-6">
                                        <label for="modal_service_price" class="form-label fw-semibold text-dark small mb-1">
                                            {{ __('service_request_edit.service_price') }} <span class="text-danger">*</span>
                                        </label>
                                        <div class="input-group">
                                            <input type="number" step="0.01" min="0" name="service_price" id="modal_service_price" class="form-control rounded-start-2 fw-bold text-primary" placeholder="0.00" value="{{ old('service_price', '0.00') }}">
                                            <span class="input-group-text">{{ business_setting('currency', 'TZS') }}</span>
                                        </div>
                                        <small class="text-muted" style="font-size: 0.875rem;">{{ __('service_request_edit.service_price_help') }}</small>
                                    </div>
                        <div class="col-md-6">
                                        <label for="modal_labour_cost" class="form-label fw-semibold text-dark small mb-1">
                                            {{ __('service_request_edit.labour_cost') }}
                                        </label>
                                        <div class="input-group">
                                            <input type="number" step="0.01" min="0" name="labour_cost" id="modal_labour_cost" class="form-control rounded-start-2 fw-semibold text-dark" placeholder="0.00" value="{{ old('labour_cost', '0.00') }}">
                                            <span class="input-group-text">{{ business_setting('currency', 'TZS') }}</span>
                                        </div>
                                        <small class="text-muted" style="font-size: 0.875rem;">{{ __('service_request_edit.labour_help') }}</small>
                                    </div>
                        </div>
                </div>
            </section>
            <section class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <div class="mb-3">
                                    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                                        <h5 class="fw-bold mb-0">
                                            <i class="bi bi-box-seam me-1 text-muted"></i> {{ __('service_request_edit.items') }}
                                        </h5>
                                        <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2 rounded-2" id="btnAddModalItem" style="font-size: 0.875rem;">
                                            <i class="bi bi-plus-lg me-1"></i> {{ __('service_request_edit.add_product') }}
                                        </button>
                                    </div>

                                    <div id="modalItemsContainer" class="d-flex flex-column gap-2">
                                        <!-- Dynamic rows will be injected here -->
                                    </div>
                                    <div id="modalItemsEmpty" class="text-muted text-center py-2 bg-white rounded-2 border border-dashed small" style="font-size: 0.875rem;">
                                        {{ __('service_request_edit.empty_items') }}
                                    </div>
                                </div>
                    <p class="small text-muted mb-0">{{ __('service_request_edit.items_help') }}</p>
                </div>
            </section>
            @include('tenant.service-requests.partials.external-materials')
        </div>
        <aside class="col-xl-4 sr-create-summary">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-4">{{ __('service_request_edit.summary') }}</h5>
                    <div class="d-flex justify-content-between gap-3 mb-3">
                        <span class="text-muted">{{ __('service_request_edit.labour_cost') }}</span>
                        <strong id="summaryLabour">0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between gap-3 mb-3">
                        <span class="text-muted">{{ __('service_request_edit.products_cost') }}</span>
                        <strong id="summaryItemsCost">0.00</strong>
                    </div>
                    <div class="d-flex justify-content-between gap-3 border-top pt-3 mb-4">
                        <span>{{ __('service_request_edit.total_cost') }}</span>
                        <strong class="text-danger text-end" id="summaryTotalCost">0.00</strong>
                    </div>
                    <div class="bg-light rounded-3 p-3 mb-3">
                        <div class="text-muted mb-2">{{ __('service_request_edit.customer_total') }}</div>
                        <div class="fs-4 fw-bold text-primary text-break" id="summaryFinalBill">0.00 {{ business_setting('currency', 'TZS') }}</div>
                    </div>
                    <div class="mb-4">
                        <span class="badge bg-success-subtle text-success text-wrap text-start" id="summaryProfitBadge">{{ __('service_request_edit.profit') }}: 0.00</span>
                    </div>
                    <div class="d-grid gap-2">
                        <button type="submit" class="btn btn-primary py-3 fw-bold">{{ __('messages.save_service_request') }}</button>
                        <a href="{{ route('tenant.service-requests.index') }}" class="btn btn-outline-secondary py-2">{{ __('messages.cancel') }}</a>
                    </div>
                </div>
            </div>
        </aside>
    </div>
</form>
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="add-product-form" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addProductModalLabel">{{ __('service_request_edit.add_product') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="draft_product" class="form-label">{{ __('service_request_edit.select_product') }}</label>
                    <select id="draft_product" class="form-select" required></select>
                </div>
                <div class="mb-3">
                    <label for="draft_unit" class="form-label">{{ __('service_request_edit.unit') }}</label>
                    <select id="draft_unit" class="form-select"></select>
                    <div class="form-text">{{ __('service_request_edit.stock_quantity') }}: <span id="draft_base_quantity"></span></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="draft_quantity" class="form-label">{{ __('service_request_edit.quantity') }}</label>
                        <input id="draft_quantity" type="number" class="form-control" min="0.01" step="0.01" value="1" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="draft_price" class="form-label">{{ __('service_request_edit.unit_price') }}</label>
                        <input id="draft_price" type="number" class="form-control" min="0" step="0.01" value="0" required>
                    </div>
                </div>
                <div class="form-check">
                    <input id="draft_billable" type="checkbox" class="form-check-input" checked>
                    <label for="draft_billable" class="form-check-label">{{ __('service_request_edit.charge_customer') }}</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('service_request_edit.add_product') }}</button>
            </div>
        </form>
    </div>
</div>
<!-- Quick Customer Modal -->
<div class="modal fade" id="quickCustomerModal" tabindex="-1" aria-labelledby="quickCustomerModalLabel" aria-hidden="true" style="z-index: 1060;">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <form id="quick-customer-form">
                @csrf
                <div class="modal-header border-bottom-0 pb-0 pt-4 px-4">
                    <h5 class="fw-bold text-dark mb-0" id="quickCustomerModalLabel">{{ __('messages.quick_add_customer') }}</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="alert alert-danger d-none" id="quick-customer-errors"></div>

                    <div class="mb-3">
                        <label for="quick_customer_name" class="form-label fw-semibold text-dark small">{{ __('messages.name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="quick_customer_name" class="form-control rounded-3" placeholder="e.g. John Doe" required>
                    </div>

                    <div class="mb-3">
                        <label for="quick_customer_phone" class="form-label fw-semibold text-dark small">{{ __('messages.phone_number') }}</label>
                        <input type="text" name="phone" id="quick_customer_phone" class="form-control rounded-3" placeholder="e.g. +255 700 000 000">
                    </div>

                    <div class="mb-3">
                        <label for="quick_customer_email" class="form-label fw-semibold text-dark small">{{ __('messages.email_address') }}</label>
                        <input type="email" name="email" id="quick_customer_email" class="form-control rounded-3" placeholder="e.g. john@example.com">
                    </div>

                    <div class="mb-3">
                        <label for="quick_customer_address" class="form-label fw-semibold text-dark small">{{ __('messages.address') }}</label>
                        <textarea name="address" id="quick_customer_address" rows="2" class="form-control rounded-3" placeholder="e.g. Dar es Salaam, Tanzania"></textarea>
                    </div>

                    <input type="hidden" name="branch_id" id="quick_customer_branch_id" value="{{ old('branch_id', $selectedBranch) }}">

                    <input type="hidden" name="status" value="active">
                </div>
                <div class="modal-footer border-top-0 p-4 pt-0">
                    <button type="button" class="btn btn-outline-secondary px-4 py-2 fw-semibold border-secondary-subtle text-dark rounded-3" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-primary px-4 py-2 fw-bold rounded-3" style="background-color: #1264f4; border-color: #1264f4;">
                        {{ __('messages.save_customer') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>


@endsection
@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @include('tenant.service-requests.partials.product-select-script')
        document.addEventListener('external-materials-changed', recalculateModalCostSummary);
        const quickCustomerForm = document.getElementById('quick-customer-form');
        const customerSelect = document.getElementById('customer_id');
        const errorAlert = document.getElementById('quick-customer-errors');
        const modalElement = document.getElementById('quickCustomerModal');

        if (quickCustomerForm) {
            quickCustomerForm.addEventListener('submit', function(e) {
                e.preventDefault();
                errorAlert.classList.add('d-none');
                errorAlert.innerHTML = '';

                const formData = new FormData(this);

                fetch("{{ route('tenant.customers.store') }}", {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': '{{ csrf_token() }}'
                    },
                    body: formData
                })
                .then(async response => {
                    const data = await response.json();
                    if (response.ok && data.success) {
                        return data;
                    } else {
                        let errorMsg = data.message || 'Validation error occurred.';
                        if (data.errors) {
                            errorMsg = Object.values(data.errors).flat().join(' ');
                        }
                        throw new Error(errorMsg);
                    }
                })
                .then(data => {
                    const newOption = document.createElement('option');
                    newOption.value = data.customer.id;
                    newOption.textContent = data.customer.name;
                    newOption.selected = true;

                    customerSelect.appendChild(newOption);
                    customerSelect.dispatchEvent(new Event('change'));

                    quickCustomerForm.reset();

                    const modalInstance = bootstrap.Modal.getInstance(modalElement);
                    if (modalInstance) {
                        modalInstance.hide();
                    }
                })
                .catch(err => {
                    errorAlert.textContent = err.message;
                    errorAlert.classList.remove('d-none');
                });
            });
        }

        // Service & Product Selection auto-fill
        const serviceSelect = document.getElementById('service_id');
        const modalServicePrice = document.getElementById('modal_service_price');
        const modalLabourCost = document.getElementById('modal_labour_cost');
        const currency = @json(business_setting('currency', 'TZS'));
        const labels = @json(__('service_request_edit'));

        if (serviceSelect && modalServicePrice && modalLabourCost) {
            serviceSelect.addEventListener('change', function() {
                const opt = this.options[this.selectedIndex];
                if (opt && opt.value) {
                    const price = parseFloat(opt.getAttribute('data-price')) || 0;
                    const cost = parseFloat(opt.getAttribute('data-cost')) || 0;
                    modalServicePrice.value = price.toFixed(2);
                    modalLabourCost.value = cost.toFixed(2);
                } else {
                    modalServicePrice.value = '0.00';
                    modalLabourCost.value = '0.00';
                }
                recalculateModalCostSummary();
            });
        }

        if (modalServicePrice) modalServicePrice.addEventListener('input', recalculateModalCostSummary);
        if (modalLabourCost) modalLabourCost.addEventListener('input', recalculateModalCostSummary);

        // Products / Items Used Repeater
        @php
            $modalProductsJson = $products->map(function($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'units' => app(\App\Services\Tenant\ServiceRequestProductUnits::class)->options($p),
                    'allows_decimal' => $p->acceptsDecimalQuantity(),
                    'cost' => (float)($p->buy_price ?? 0),
                    'price' => (float)($p->sell_price ?? $p->price ?? 0),
                    'sku' => $p->sku ?: ('#' . $p->id),
                    'unit' => $p->unit?->short_name ?: ($p->unit?->name ?? ''),
                    'stock' => (float) ($p->current_stock ?? 0),
                    'tracks_inventory' => $p->tracksInventory(),
                ];
            })->values();
        @endphp
        const availableProducts = @json($modalProductsJson);
        @include('tenant.service-requests.partials.product-unit-script')
        const btnAddModalItem = document.getElementById('btnAddModalItem');
        const modalItemsContainer = document.getElementById('modalItemsContainer');
        const modalItemsEmpty = document.getElementById('modalItemsEmpty');
        let modalItemIndex = 0;

        function escapeHtml(value) {
            const span = document.createElement('span');
            span.textContent = String(value);
            return span.innerHTML;
        }

        function renderProductOptions(selectedId) {
            let html = `<option value="">${labels.select_product}</option>`;
            availableProducts.forEach(p => {
                const sel = (selectedId && p.id == selectedId) ? 'selected' : '';
                const stockLabel = p.tracks_inventory
                    ? `${labels.stock_available}: ${p.stock.toLocaleString()} ${p.unit}`
                    : labels.stock_not_tracked;
                html += `<option value="${p.id}" data-cost="${p.cost}" data-price="${p.price}" ${sel}>${escapeHtml(p.name)} [${escapeHtml(p.sku)}] — ${p.price.toLocaleString()} ${escapeHtml(currency)} — ${escapeHtml(stockLabel)}</option>`;
            });
            return html;
        }

        function addModalItemRow(data = {is_billable: true}) {
            if (modalItemsEmpty) modalItemsEmpty.style.display = 'none';
            const idx = modalItemIndex++;
            const row = document.createElement('div');
            row.className = 'p-3 rounded-3 border sr-product-row modal-item-row';
            row.id = `modal-item-row-${idx}`;
            row.innerHTML = `
                <div class="row g-3 align-items-end">
                    <div class="col-12">
                        <label for="create_product_${idx}" class="form-label">${labels.select_product}</label>
                        <select id="create_product_${idx}" name="items_used[${idx}][product_id]" class="form-select item-product-select" required>
                            ${renderProductOptions(data.product_id || '')}
                        </select>
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="items_used[${idx}][material_id]" value="${Number(data.material_id) || ''}">
                        <label for="create_unit_${idx}" class="form-label">${labels.unit}</label>
                        <select id="create_unit_${idx}" name="items_used[${idx}][unit_id]" class="form-select item-unit-select"></select>
                        <small class="text-muted">${labels.stock_quantity}: <span class="item-base-quantity"></span></small>
                    </div>
                    <div class="col-sm-6">
                        <label for="create_quantity_${idx}" class="form-label">${labels.quantity}</label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0.01" id="create_quantity_${idx}" name="items_used[${idx}][quantity]" class="form-control item-qty-input" value="${Number(data.quantity) || 1}" required>
                        </div>
                    </div>
                    <input type="hidden" id="create_unit_cost_${idx}" name="items_used[${idx}][unit_cost]" class="form-control item-cost-input" value="${Number(data.unit_cost) || 0}">
                    <div class="col-sm-6">
                        <label for="create_unit_price_${idx}" class="form-label">${labels.unit_price}</label>
                        <div class="input-group">
                            <input type="number" step="0.01" min="0" id="create_unit_price_${idx}" name="items_used[${idx}][unit_price]" class="form-control item-price-input" value="${Number(data.unit_price) || 0}" title="${labels.unit_price}">
                        </div>
                    </div>
                    <div class="col-12 d-flex justify-content-between align-items-center">
                        <div class="form-check form-check-inline m-0">
                            <input type="hidden" name="items_used[${idx}][is_billable]" value="0">
                            <input class="form-check-input item-billable-check" type="checkbox" name="items_used[${idx}][is_billable]" value="1" id="billable_${idx}" ${[true, 1, '1'].includes(data.is_billable) ? 'checked' : ''}>
                            <label class="form-check-label small" for="billable_${idx}" style="font-size: 0.875rem;">${labels.charge_customer}</label>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-2 btn-remove-item" title="${labels.remove}" aria-label="${labels.remove}">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                </div>
            `;

            modalItemsContainer.appendChild(row);

            const prodSelect = row.querySelector('.item-product-select');
            const qtyInput = row.querySelector('.item-qty-input');
            const costInput = row.querySelector('.item-cost-input');
            const priceInput = row.querySelector('.item-price-input');
            const billableCheck = row.querySelector('.item-billable-check');
            const removeBtn = row.querySelector('.btn-remove-item');

            const refreshUnits = materialUnitPicker(prodSelect, row.querySelector('.item-unit-select'),
                qtyInput, costInput, priceInput, row.querySelector('.item-base-quantity'), data.unit_id, recalculateModalCostSummary);
            enhanceProductSelect(prodSelect, function() { refreshUnits(true); });

            qtyInput.addEventListener('input', recalculateModalCostSummary);
            costInput.addEventListener('input', recalculateModalCostSummary);
            priceInput.addEventListener('input', recalculateModalCostSummary);
            billableCheck.addEventListener('change', recalculateModalCostSummary);

            removeBtn.addEventListener('click', function() {
                destroyProductSelect(prodSelect);
                row.remove();
                if (modalItemsContainer.children.length === 0 && modalItemsEmpty) {
                    modalItemsEmpty.style.display = 'block';
                }
                recalculateModalCostSummary();
            });

            recalculateModalCostSummary();
        }

        const productModalElement = document.getElementById('addProductModal');
        const productForm = document.getElementById('add-product-form');
        const draftProduct = document.getElementById('draft_product');
        const draftQuantity = document.getElementById('draft_quantity');
        const draftPrice = document.getElementById('draft_price');
        const draftBillable = document.getElementById('draft_billable');
        draftProduct.innerHTML = renderProductOptions('');
        const draftUnit = document.getElementById('draft_unit');
        const refreshDraftUnits = materialUnitPicker(draftProduct, draftUnit, draftQuantity, null, draftPrice,
            document.getElementById('draft_base_quantity'), null, function() {});
        enhanceProductSelect(draftProduct, function() { refreshDraftUnits(true); });

        btnAddModalItem.addEventListener('click', function() {
            productForm.reset();
            draftProduct.value = '';
            draftProduct.dispatchEvent(new Event('change'));
            if (window.jQuery?.fn.select2) {
                window.jQuery(draftProduct).trigger('change.select2');
            }
            bootstrap.Modal.getOrCreateInstance(productModalElement).show();
        });

        productModalElement.addEventListener('shown.bs.modal', function() {
            if (window.jQuery?.fn.select2) {
                window.jQuery(draftProduct).select2('focus');
            } else {
                draftProduct.focus();
            }
        });

        productForm.addEventListener('submit', function(event) {
            event.preventDefault();
            if (!productForm.reportValidity()) return;
            const selected = draftProduct.options[draftProduct.selectedIndex];
            addModalItemRow({
                product_id: draftProduct.value,
                unit_id: draftUnit.value,
                quantity: draftQuantity.value,
                unit_cost: Number(draftUnit.options[draftUnit.selectedIndex]?.dataset.cost) || 0,
                unit_price: draftPrice.value,
                is_billable: draftBillable.checked,
            });
            bootstrap.Modal.getInstance(productModalElement).hide();
        });

        productModalElement.addEventListener('hidden.bs.modal', function() {
            btnAddModalItem.focus();
        });

        const previousItems = @json(array_values(old('items_used', [])));
        previousItems.forEach(item => addModalItemRow(item));
        recalculateModalCostSummary();

        function recalculateModalCostSummary() {
            const sPrice = parseFloat(modalServicePrice?.value) || 0;
            const lCost = parseFloat(modalLabourCost?.value) || 0;

            let totalItemsCost = 0;
            let totalBillableItems = 0;

            if (modalItemsContainer) {
                const rows = modalItemsContainer.querySelectorAll('.modal-item-row');
                rows.forEach(r => {
                    const qty = parseFloat(r.querySelector('.item-qty-input')?.value) || 0;
                    const uCost = parseFloat(r.querySelector('.item-cost-input')?.value) || 0;
                    const uPrice = parseFloat(r.querySelector('.item-price-input')?.value) || 0;
                    const isBillable = r.querySelector('.item-billable-check')?.checked;

                    totalItemsCost += (qty * uCost);
                    if (isBillable) {
                        totalBillableItems += (qty * uPrice);
                    }
                });
            }

            const totalInternalCost = lCost + totalItemsCost;
            totalBillableItems += window.serviceRequestExternalCharge ? window.serviceRequestExternalCharge() : 0;
            const finalCustomerBill = sPrice + totalBillableItems;
            const estimatedProfit = finalCustomerBill - totalInternalCost
                - (window.serviceRequestExternalCharge ? window.serviceRequestExternalCharge() : 0);

            const sumLabour = document.getElementById('summaryLabour');
            const sumItemsCost = document.getElementById('summaryItemsCost');
            const sumTotalCost = document.getElementById('summaryTotalCost');
            const sumFinalBill = document.getElementById('summaryFinalBill');
            const sumProfitBadge = document.getElementById('summaryProfitBadge');

            if (sumLabour) sumLabour.textContent = lCost.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (sumItemsCost) sumItemsCost.textContent = totalItemsCost.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (sumTotalCost) sumTotalCost.textContent = totalInternalCost.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;
            if (sumFinalBill) sumFinalBill.textContent = finalCustomerBill.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;

            if (sumProfitBadge) {
                sumProfitBadge.textContent = labels.profit + ': ' + (estimatedProfit >= 0 ? '+' : '') + estimatedProfit.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;
                sumProfitBadge.className = estimatedProfit >= 0
                    ? 'badge bg-success-subtle text-success border border-success-subtle fw-bold px-2 py-1'
                    : 'badge bg-danger-subtle text-danger border border-danger-subtle fw-bold px-2 py-1';
            }
        }
    });


</script>
@endpush
