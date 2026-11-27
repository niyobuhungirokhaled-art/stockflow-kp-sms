@extends('layouts.business')

@section('title', 'Create Laundry Order')

@push('styles')
<style>
    .laundry-wrapper {
        padding: 1.5rem;
    }
</style>
@endpush

@section('content')
<div class="laundry-wrapper container-fluid">
    {{-- Alerts --}}
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-4 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <ul class="mb-0 small fw-bold list-unstyled">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="bi bi-plus-circle text-primary me-2"></i>New Laundry Order
            </h3>
            <p class="text-muted mb-0 small">Create a new laundry order for in-house hotel guests or walk-in customers.</p>
        </div>
        <a href="{{ route('tenant.laundry.orders.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
            <i class="bi bi-arrow-left me-1"></i> Back to Orders
        </a>
    </div>

    <form action="{{ route('tenant.laundry.orders.store') }}" method="POST" id="laundryOrderForm">
        @csrf
        <div class="row g-4">
            <!-- Left Column: Header & Guest Details -->
            <div class="col-lg-4">
                <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
                    <h5 class="fw-bold text-dark mb-3 border-bottom pb-2">
                        <i class="bi bi-person-badge text-primary me-2"></i>Guest & Room Context
                    </h5>

                    @php
                        // Hotel guests and customers are separate records; only match an unambiguous phone number.
                        $normalisePhone = fn ($phone) => preg_replace('/\D+/', '', $phone ?? '');
                        $customersByPhone = $guests->filter(fn ($g) => $normalisePhone($g->phone) !== '')->groupBy(fn ($g) => $normalisePhone($g->phone));
                        $checkInsByPhone = $activeCheckIns->filter(fn ($c) => $normalisePhone($c->guest?->phone) !== '')->groupBy(fn ($c) => $normalisePhone($c->guest?->phone));
                    @endphp
                    {{-- Active Check-In Selector --}}
                    @if($activeCheckIns->count() > 0)
                        <div class="mb-3">
                            <label class="form-label fw-bold text-dark">Active Hotel Check-In</label>
                            <select id="checkInSelect" class="form-select border-primary" onchange="autoFillGuestContext(this)">
                                <option value="">-- Select In-House Guest Check-In --</option>
                                @foreach($activeCheckIns as $c)
                                    @php
                                        $phone = $normalisePhone($c->guest?->phone);
                                        $matchingCustomers = $customersByPhone->get($phone, collect());
                                        $matchingCheckIns = $checkInsByPhone->get($phone, collect());
                                        $matchedCustomer = $phone && $matchingCustomers->count() === 1 && $matchingCheckIns->count() === 1 ? $matchingCustomers->first() : null;
                                    @endphp
                                    <option value="{{ $c->id }}"
                                            data-guest-id="{{ $matchedCustomer?->id }}"
                                            data-phone="{{ $c->guest?->phone }}"
                                            data-email="{{ $c->guest?->email }}"
                                            data-room-id="{{ $c->room_id }}"
                                            data-folio-id="{{ $c->folio?->status === \App\Models\GuestFolio::STATUS_OPEN ? $c->folio->id : '' }}"
                                            data-folio-number="{{ $c->folio?->status === \App\Models\GuestFolio::STATUS_OPEN ? $c->folio->folio_number : '' }}">
                                        Room {{ $c->room?->room_number ?? 'N/A' }} — {{ $c->guest?->full_name ?? ($c->guest?->name ?? 'Guest') }} (Folio #{{ $c->folio?->folio_number ?? ($c->guestFolio?->folio_number ?? 'N/A') }})
                                    </option>
                                @endforeach
                            </select>
                            <small class="text-muted mt-1 d-block">Selecting a check-in links the room and open folio. A customer is linked when the phone number matches uniquely.</small>
                        </div>
                        <hr class="my-3">
                    @endif

                    <input type="hidden" name="check_in_id" id="check_in_id">
                    <input type="hidden" name="guest_folio_id" id="guest_folio_id">

                    <div class="mb-3">
                        <label class="form-label fw-bold">Guest / Customer</label>
                        <select name="guest_id" id="guest_id" class="form-select" onchange="customerChanged()">
                            <option value="">-- Select Customer (Optional) --</option>
                            @foreach($guests as $g)
                                <option value="{{ $g->id }}" data-phone="{{ $g->phone }}" data-email="{{ $g->email }}">{{ $g->name ?? $g->full_name }} ({{ $g->phone ?? 'N/A' }})</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-2 mb-3">
                        <div class="col-6"><label class="form-label" for="guest_phone">Phone</label><input id="guest_phone" class="form-control" readonly></div>
                        <div class="col-6"><label class="form-label" for="guest_email">Email</label><input id="guest_email" class="form-control" readonly></div>
                    </div>
                    <div class="mb-3"><label class="form-label" for="folio_number">Open Guest Folio</label><input id="folio_number" class="form-control" readonly placeholder="No linked open folio"></div>
                    <div class="mb-3">
                        <label class="form-label fw-bold">Room</label>
                        <select name="room_id" id="room_id" class="form-select" onchange="clearCheckInContext()">
                            <option value="">-- Select Room (Optional) --</option>
                            @foreach($rooms as $r)
                                <option value="{{ $r->id }}">Room {{ $r->room_number }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-bold">Priority <span class="text-danger">*</span></label>
                            <select name="priority" id="priority" class="form-select" onchange="calculateOrderTotals()" required>
                                <option value="normal" selected>Normal</option>
                                <option value="express">Express (Urgent)</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-bold">Source <span class="text-danger">*</span></label>
                            <select name="source" class="form-select" required>
                                <option value="reception" selected>Reception</option>
                                <option value="room_service">Room Service</option>
                                <option value="staff">Staff</option>
                                <option value="guest_qr">Guest App / QR</option>
                            </select>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Billing Method <span class="text-danger">*</span></label>
                        <select name="billing_method" id="billing_method" class="form-select" required>
                            <option value="folio" selected>Charge to Guest Folio</option>
                            <option value="direct">Direct Cash / POS Payment</option>
                            <option value="complimentary">Complimentary (Free)</option>
                        </select>
                    </div>

                    <div class="form-check form-switch p-3 bg-light rounded-3 mb-3">
                        <input class="form-check-input ms-0 me-2" type="checkbox" name="auto_post_folio" id="auto_post_folio" value="1" checked>
                        <label class="form-check-label fw-bold text-dark" for="auto_post_folio">Auto-post charge to Guest Folio upon creation</label>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Order Date</label>
                        <input type="datetime-local" name="order_date" class="form-control" value="{{ now()->format('Y-m-d\TH:i') }}" required>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-bold">Expected Ready Time</label>
                        <input type="datetime-local" name="expected_ready_at" class="form-control" value="{{ now()->addHours(4)->format('Y-m-d\TH:i') }}">
                    </div>
                </div>
            </div>

            <!-- Right Column: Order Items Builder & Calculations -->
            <div class="col-lg-8">
                <div class="card border-0 rounded-4 shadow-sm p-4 mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-3 border-bottom pb-2">
                        <h5 class="fw-bold text-dark mb-0">
                            <i class="bi bi-list-check text-primary me-2"></i>Laundry Order Items
                        </h5>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3" onclick="addOrderItemRow()">
                            <i class="bi bi-plus-circle me-1"></i> Add Item Row
                        </button>
                    </div>

                    <div class="table-responsive mb-3">
                        <table class="table align-middle" id="itemsTable">
                            <thead class="table-light">
                                <tr>
                                    <th style="min-width: 220px;">Laundry Service</th>
                                    <th style="width: 90px;" class="text-center">Qty</th>
                                    <th style="width: 130px;" class="text-end">Price</th>
                                    <th style="width: 130px;" class="text-end">Subtotal</th>
                                    <th style="min-width: 180px;">Condition / Notes</th>
                                    <th style="width: 40px;"></th>
                                </tr>
                            </thead>
                            <tbody id="itemsTableBody">
                                <!-- Dynamic Item Rows populated by JS -->
                            </tbody>
                        </table>
                    </div>

                    <!-- Financial Totals Summary Card -->
                    <div class="bg-light p-3.5 rounded-4 mt-2">
                        <div class="row g-3">
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-muted">Items Subtotal</label>
                                <input type="text" id="display_subtotal" class="form-control text-end fw-bold bg-white" value="0.00" readonly>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-muted">Express Charge (+)</label>
                                <input type="number" step="0.01" min="0" name="express_charge" id="express_charge" class="form-control text-end" value="0.00" oninput="calculateOrderTotals()">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-muted">Discount (-)</label>
                                <input type="number" step="0.01" min="0" name="discount" id="discount" class="form-control text-end" value="0.00" oninput="calculateOrderTotals()">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold small text-muted">Grand Total</label>
                                <input type="text" id="display_total" class="form-control text-end fw-bold fs-5 text-primary bg-white" value="0.00" readonly>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3 mt-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Special Cleaning Instructions</label>
                            <textarea name="special_instructions" class="form-control" rows="2" placeholder="e.g. Wash delicate fabric in cold water, do not bleach..."></textarea>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">Internal Staff Notes</label>
                            <textarea name="internal_notes" class="form-control" rows="2" placeholder="Internal notes for laundry staff..."></textarea>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end gap-3 mt-4 pt-3 border-top">
                        <a href="{{ route('tenant.laundry.orders.index') }}" class="btn btn-secondary rounded-pill px-4">Cancel</a>
                        <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm fw-bold">
                            <i class="bi bi-check2-circle me-1"></i> Save & Create Order
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const servicesCatalog = @json($services);
    let itemRowIndex = 0;

    function updateCustomerDetails() {
        const select = document.getElementById('guest_id');
        const option = select.options[select.selectedIndex];
        document.getElementById('guest_phone').value = option?.dataset.phone || '';
        document.getElementById('guest_email').value = option?.dataset.email || '';
    }

    function clearCheckInContext() {
        const checkInSelect = document.getElementById('checkInSelect');
        if (checkInSelect) checkInSelect.value = '';
        document.getElementById('check_in_id').value = '';
        document.getElementById('guest_folio_id').value = '';
        document.getElementById('folio_number').value = '';
    }

    function customerChanged() {
        updateCustomerDetails();
        clearCheckInContext();
        document.getElementById('room_id').value = '';
        const customerId = document.getElementById('guest_id').value;
        const checkInSelect = document.getElementById('checkInSelect');
        if (!customerId || !checkInSelect) return;
        const matches = Array.from(checkInSelect.options).filter(option => option.value && option.dataset.guestId === customerId);
        if (matches.length === 1) {
            checkInSelect.value = matches[0].value;
            autoFillGuestContext(checkInSelect);
        }
    }

    function autoFillGuestContext(selectEl) {
        const option = selectEl.options[selectEl.selectedIndex];
        document.getElementById('guest_id').value = option?.dataset.guestId || '';
        document.getElementById('room_id').value = option?.dataset.roomId || '';
        document.getElementById('check_in_id').value = option?.value || '';
        document.getElementById('guest_folio_id').value = option?.dataset.folioId || '';
        document.getElementById('folio_number').value = option?.dataset.folioNumber || '';
        updateCustomerDetails();
        if (!option?.dataset.guestId && option?.value) {
            document.getElementById('guest_phone').value = option.dataset.phone || '';
            document.getElementById('guest_email').value = option.dataset.email || '';
        }
    }

    function addOrderItemRow(serviceId = '', itemName = '', price = 0, qty = 1) {
        const tbody = document.getElementById('itemsTableBody');
        const rowId = `item_row_${itemRowIndex}`;

        let serviceOptionsHtml = '<option value="">-- Select Master Service --</option>';
        servicesCatalog.forEach(s => {
            const selected = s.id == serviceId ? 'selected' : '';
            serviceOptionsHtml += `<option value="${s.id}" data-price="${s.price}" data-express-price="${s.express_price || s.price}" data-type="${s.service_type}" data-name="${s.name}" ${selected}>${s.code} - ${s.name} (${parseFloat(s.price).toFixed(2)})</option>`;
        });

        const tr = document.createElement('tr');
        tr.id = rowId;
        tr.innerHTML = `
            <td>
                <select name="items[${itemRowIndex}][laundry_service_id]" class="form-select mb-1" onchange="onServiceSelected(this, ${itemRowIndex})">
                    ${serviceOptionsHtml}
                </select>
                <input type="text" name="items[${itemRowIndex}][item_name]" class="form-control form-control-sm" id="item_name_${itemRowIndex}" value="${itemName}" placeholder="Item description (e.g. Gents Shirt)" required>
                <input type="hidden" name="items[${itemRowIndex}][service_name]" id="service_name_${itemRowIndex}">
                <input type="hidden" name="items[${itemRowIndex}][service_type]" id="service_type_${itemRowIndex}">
            </td>
            <td>
                <input type="number" min="1" name="items[${itemRowIndex}][quantity]" id="quantity_${itemRowIndex}" class="form-control text-center" value="${qty}" oninput="calculateRowSubtotal(${itemRowIndex})" required>
            </td>
            <td>
                <input type="number" step="0.01" min="0" name="items[${itemRowIndex}][unit_price]" id="unit_price_${itemRowIndex}" class="form-control text-end" value="${parseFloat(price).toFixed(2)}" oninput="calculateRowSubtotal(${itemRowIndex})" required>
            </td>
            <td>
                <input type="text" id="subtotal_${itemRowIndex}" class="form-control text-end fw-bold bg-light" value="${(qty * price).toFixed(2)}" readonly>
            </td>
            <td>
                <input type="text" name="items[${itemRowIndex}][condition_before]" class="form-control form-control-sm mb-1" placeholder="Condition (e.g. Good, Stained)">
                <input type="text" name="items[${itemRowIndex}][stain_notes]" class="form-control form-control-sm" placeholder="Stain / Damage notes...">
            </td>
            <td class="text-center">
                <button type="button" class="btn btn-sm btn-outline-danger border-0" onclick="removeOrderItemRow('${rowId}')"><i class="bi bi-trash"></i></button>
            </td>
        `;

        tbody.appendChild(tr);
        itemRowIndex++;
        calculateOrderTotals();
    }

    function removeOrderItemRow(rowId) {
        const row = document.getElementById(rowId);
        if (row) {
            row.remove();
            calculateOrderTotals();
        }
    }

    function onServiceSelected(selectEl, idx) {
        const option = selectEl.options[selectEl.selectedIndex];
        if (!option || !option.value) return;

        const isExpress = document.getElementById('priority').value === 'express';
        const price = isExpress ? (option.getAttribute('data-express-price') || option.getAttribute('data-price')) : option.getAttribute('data-price');
        const name = option.getAttribute('data-name');
        const type = option.getAttribute('data-type');

        document.getElementById(`item_name_${idx}`).value = name;
        document.getElementById(`service_name_${idx}`).value = name;
        document.getElementById(`service_type_${idx}`).value = type;
        document.getElementById(`unit_price_${idx}`).value = parseFloat(price || 0).toFixed(2);

        calculateRowSubtotal(idx);
    }

    function calculateRowSubtotal(idx) {
        const qty = parseFloat(document.getElementById(`quantity_${idx}`).value) || 0;
        const price = parseFloat(document.getElementById(`unit_price_${idx}`).value) || 0;
        const subtotal = qty * price;

        document.getElementById(`subtotal_${idx}`).value = subtotal.toFixed(2);
        calculateOrderTotals();
    }

    function calculateOrderTotals() {
        let subtotal = 0.00;
        const subtotalInputs = document.querySelectorAll('[id^="subtotal_"]');
        subtotalInputs.forEach(inp => {
            subtotal += parseFloat(inp.value) || 0.00;
        });

        const isExpress = document.getElementById('priority').value === 'express';
        let expressChargeInput = document.getElementById('express_charge');
        if (isExpress && (parseFloat(expressChargeInput.value) || 0) === 0) {
            expressChargeInput.value = (subtotal * 0.25).toFixed(2);
        } else if (!isExpress && parseFloat(expressChargeInput.value) === subtotal * 0.25) {
            expressChargeInput.value = '0.00';
        }

        const expressCharge = parseFloat(expressChargeInput.value) || 0.00;
        const discount = parseFloat(document.getElementById('discount').value) || 0.00;

        const grandTotal = Math.max(0, (subtotal - discount) + expressCharge);

        document.getElementById('display_subtotal').value = subtotal.toFixed(2);
        document.getElementById('display_total').value = grandTotal.toFixed(2);
    }

    // Initialize with 1 empty item row on load
    document.addEventListener('DOMContentLoaded', function () {
        addOrderItemRow();
    });
</script>
@endpush
