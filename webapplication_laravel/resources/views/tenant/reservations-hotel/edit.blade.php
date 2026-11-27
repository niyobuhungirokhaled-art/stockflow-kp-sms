@extends('layouts.business')

@section('title', __('messages.edit_reservation'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
<style>
    /* Select2 Dark & Light Mode Contrast Styling */
    .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid var(--bs-border-color, #cbd5e1) !important;
        border-radius: 8px !important;
        min-height: 42px !important;
        background-color: var(--bs-body-bg, #ffffff) !important;
        color: var(--bs-body-color, #1e293b) !important;
    }
    .select2-container--bootstrap-5 .select2-selection__rendered {
        color: var(--bs-body-color, #1e293b) !important;
    }
    .select2-container--bootstrap-5 .select2-selection__choice {
        background-color: #1264f4 !important;
        color: #ffffff !important;
        border: none !important;
        border-radius: 6px !important;
        padding: 4px 10px !important;
        font-weight: 700 !important;
        font-size: 0.85rem !important;
    }
    .select2-container--bootstrap-5 .select2-selection__choice__remove {
        color: #ffffff !important;
        margin-right: 6px !important;
    }
    .select2-container--bootstrap-5 .select2-selection__choice__remove:hover {
        color: #ff4d4f !important;
    }
    .select2-dropdown {
        background-color: var(--bs-body-bg, #ffffff) !important;
        border-color: var(--bs-border-color, #cbd5e1) !important;
        color: var(--bs-body-color, #1e293b) !important;
        z-index: 1050 !important;
    }
    .select2-container--bootstrap-5 .select2-results__option {
        color: var(--bs-body-color, #1e293b) !important;
    }
    .select2-container--bootstrap-5 .select2-results__option--highlighted[aria-selected] {
        background-color: #1264f4 !important;
        color: #ffffff !important;
    }
    .select2-container--bootstrap-5 .select2-results__option[aria-disabled=true] {
        opacity: 0.65 !important;
        background-color: rgba(239, 68, 68, 0.12) !important;
        color: #ef4444 !important;
    }
</style>
@endpush

@section('content')

<div class="container-fluid">

    <!-- Header -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1">{{ __('messages.edit_hotel_reservation') }}</h4>
                <p class="text-muted mb-0 small">{{ __('messages.edit_hotel_reservation_desc') }}</p>
            </div>
            <a href="{{ route('tenant.reservations-hotel.index') }}" class="btn btn-outline-dark btn-sm rounded-pill px-4">
                <i class="bi bi-arrow-left me-1"></i> {{ __('messages.back') }}
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <form action="{{ route('tenant.reservations-hotel.update', $reservation->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">

                            <!-- Guest Selection -->
                            <div class="col-md-4">
                                <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                                <label for="guest_id" class="form-label mb-0 small text-muted text-uppercase fw-bold">{{ __('messages.guest') }} <span class="text-danger">*</span></label>
                                @include('tenant.guests.partials.quick-add-button', ['quickGuestCompact' => true])
                                </div>
                                <select name="guest_id" id="guest_id" class="form-select @error('guest_id') is-invalid @enderror" required style="width: 100%;">
                                    @php
                                        $currentGuest = $guests->firstWhere('id', (int) old('guest_id', $reservation->guest_id));
                                    @endphp
                                    @if($currentGuest)
                                        <option value="{{ $currentGuest->id }}" selected>{{ $currentGuest->full_name }} ({{ $currentGuest->phone }})</option>
                                    @endif
                                </select>
                                @error('guest_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Booking Number -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.booking_number') }} <span class="text-danger">*</span></label>
                                <input type="text" name="booking_number" class="form-control @error('booking_number') is-invalid @enderror" value="{{ old('booking_number', $reservation->booking_number) }}" required placeholder="e.g. BK-123456">
                                @error('booking_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Booking Source -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.booking_source') }}</label>
                                <input type="text" name="booking_source" class="form-control @error('booking_source') is-invalid @enderror" value="{{ old('booking_source', $reservation->booking_source) }}" placeholder="e.g. Direct, Booking.com, Expedia">
                                @error('booking_source')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Rooms Selection -->
                            <div class="col-md-12">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.select_room') }}</label>
                                <select name="room_ids[]" id="room_ids" class="form-select @error('room_ids') is-invalid @enderror" multiple="multiple" data-placeholder="{{ __('messages.select_rooms_placeholder') }}" style="width: 100%;">
                                    @foreach($rooms as $room)
                                        @php
                                            $price = $room->price_override ?? $room->roomType->base_price ?? 0;
                                            $status = strtolower($room->status ?? 'available');
                                            $isSelected = is_array(old('room_ids', $selectedRoomIds)) && in_array($room->id, old('room_ids', $selectedRoomIds));
                                            $isBusy = (in_array($status, ['occupied', 'maintenance', 'out_of_service', 'cleaning']) || !empty($room->current_occupied_until)) && !$isSelected;
                                            
                                            if (!empty($room->current_occupied_until) && !$isSelected) {
                                                $badgeText = '❌ (Occupied until ' . $room->current_occupied_until . ')';
                                            } else if ($status === 'occupied') {
                                                $badgeText = '❌ (Occupied)';
                                            } else if ($status === 'maintenance') {
                                                $badgeText = '⚠️ (Maintenance)';
                                            } else if ($status === 'out_of_service' || $status === 'cleaning') {
                                                $badgeText = '⚠️ (' . ucfirst($status) . ')';
                                            } else {
                                                $badgeText = '✅ (FREE)';
                                            }
                                        @endphp
                                        <option value="{{ $room->id }}" data-price="{{ $price }}" {{ $isBusy ? 'disabled="disabled"' : '' }} {{ $isSelected ? 'selected' : '' }}>
                                            {{ __('messages.room_number_label', ['number' => $room->room_number]) }} - {{ $room->roomType->name ?? 'Standard' }} ({{ number_format($price, 2) }} TZS/night) {{ $badgeText }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('room_ids')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Check-in Date -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.check_in_date') }} <span class="text-danger">*</span></label>
                                <input type="date" name="check_in_date" class="form-control @error('check_in_date') is-invalid @enderror" value="{{ old('check_in_date', $reservation->check_in_date) }}" required>
                                @error('check_in_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Check-out Date -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">
                                    {{ __('messages.check_out_date') }} <span class="text-danger">*</span>
                                    <span id="nights-count-badge" class="badge rounded-pill bg-info text-dark ms-2 d-none" style="font-size: 0.75rem; font-weight: 700;"></span>
                                </label>
                                <input type="date" name="check_out_date" class="form-control @error('check_out_date') is-invalid @enderror" value="{{ old('check_out_date', $reservation->check_out_date) }}" required>
                                @error('check_out_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Adults -->
                            <div class="col-md-2">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.adults') }} <span class="text-danger">*</span></label>
                                <input type="number" name="adults" class="form-control @error('adults') is-invalid @enderror" value="{{ old('adults', $reservation->adults) }}" required min="1">
                                @error('adults')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Children -->
                            <div class="col-md-2">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.children') }} <span class="text-danger">*</span></label>
                                <input type="number" name="children" class="form-control @error('children') is-invalid @enderror" value="{{ old('children', $reservation->children) }}" required min="0">
                                @error('children')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Special Requests -->
                            <div class="col-md-12">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.special_requests') }}</label>
                                <textarea name="special_requests" class="form-control @error('special_requests') is-invalid @enderror" rows="2" placeholder="{{ __('messages.special_requests_placeholder') }}">{{ old('special_requests', $reservation->special_requests) }}</textarea>
                                @error('special_requests')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Billing Info Header -->
                            <div class="col-12 mt-4">
                                <h5 class="fw-bold border-bottom pb-2">{{ __('messages.billing_details') }}</h5>
                            </div>

                            <!-- Subtotal -->
                            <div class="col-md-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.subtotal') }} <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="subtotal" class="form-control @error('subtotal') is-invalid @enderror" value="{{ old('subtotal', $reservation->subtotal) }}" required readonly style="background-color: #f8f9fa;">
                                <div class="small fw-bold text-muted mt-1" id="subtotal-formatted">0.00 {{ business_setting('currency', 'TZS') }}</div>
                                @error('subtotal')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Discount -->
                            <div class="col-md-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.discount') }}</label>
                                <input type="number" step="0.01" name="discount" class="form-control @error('discount') is-invalid @enderror" value="{{ old('discount', $reservation->discount) }}" placeholder="0.00">
                                <div class="small fw-semibold text-muted mt-1" id="discount-formatted">0.00 {{ business_setting('currency', 'TZS') }}</div>
                                @error('discount')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Tax -->
                            <div class="col-md-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.tax') }}</label>
                                <div class="input-group">
                                    <input type="number" step="0.01" name="tax_value" id="tax_value" class="form-control @error('tax') is-invalid @enderror" value="{{ old('tax_value', $reservation->tax ?? 0) }}" placeholder="0.00">
                                    <select name="tax_type" id="tax_type" class="form-select bg-light fw-bold" style="max-width: 90px; cursor: pointer;">
                                        <option value="percent" {{ old('tax_type') == 'percent' ? 'selected' : '' }}>%</option>
                                        <option value="fixed" {{ old('tax_type', 'fixed') == 'fixed' ? 'selected' : '' }}>{{ __('messages.fixed') }}</option>
                                    </select>
                                </div>
                                <input type="hidden" name="tax" id="tax-hidden-input" value="{{ old('tax', $reservation->tax ?? 0) }}">
                                <div class="small fw-semibold text-muted mt-1" id="tax-formatted">0.00 {{ business_setting('currency', 'TZS') }}</div>
                                @error('tax')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Total Amount -->
                            <div class="col-md-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.total_amount') }} <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="total_amount" class="form-control @error('total_amount') is-invalid @enderror" value="{{ old('total_amount', $reservation->total_amount) }}" required readonly style="background-color: #f8f9fa;">
                                <div class="small fw-bold text-primary mt-1" id="total-amount-formatted">0.00 {{ business_setting('currency', 'TZS') }}</div>
                                @error('total_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Paid Amount -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.paid_amount') }} <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="paid_amount" class="form-control @error('paid_amount') is-invalid @enderror" value="{{ old('paid_amount', $reservation->paid_amount) }}" required placeholder="0.00">
                                <div class="small fw-bold text-success mt-1" id="paid-amount-formatted">0.00 {{ business_setting('currency', 'TZS') }}</div>
                                @error('paid_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Payment Status -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.payment_status') }} <span class="text-danger">*</span></label>
                                <select name="payment_status" class="form-select @error('payment_status') is-invalid @enderror" required>
                                    <option value="pending" {{ old('payment_status', $reservation->payment_status) == 'pending' ? 'selected' : '' }}>{{ __('messages.pending') }}</option>
                                    <option value="partially_paid" {{ old('payment_status', $reservation->payment_status) == 'partially_paid' ? 'selected' : '' }}>{{ __('messages.partially_paid') }}</option>
                                    <option value="paid" {{ old('payment_status', $reservation->payment_status) == 'paid' ? 'selected' : '' }}>{{ __('messages.paid') }}</option>
                                </select>
                                @error('payment_status')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Status -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.reservation_status') }} <span class="text-danger">*</span></label>
                                <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                    <option value="pending" {{ old('status', $reservation->status) == 'pending' ? 'selected' : '' }}>{{ __('messages.pending_hold') }}</option>
                                    <option value="confirmed" {{ old('status', $reservation->status) == 'confirmed' ? 'selected' : '' }}>{{ __('messages.confirmed_booking') }}</option>
                                    <option value="checked_in" {{ old('status', $reservation->status) == 'checked_in' ? 'selected' : '' }}>{{ __('messages.checked_in') }}</option>
                                    <option value="cancelled" {{ old('status', $reservation->status) == 'cancelled' ? 'selected' : '' }}>{{ __('messages.cancelled') }}</option>
                                </select>
                                @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Button -->
                            <div class="col-12 text-end mt-4">
                                <button type="submit" class="btn btn-primary px-5 rounded-pill" style="background-color: #1264f4; border-color: #1264f4;">
                                    {{ __('messages.update_reservation') }}
                                </button>
                            </div>

                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

</div>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        // Initialize Select2 on Room IDs
        if (window.jQuery && $.fn.select2) {
            $('#room_ids').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: '{{ __('messages.select_rooms_placeholder') }}',
                allowClear: true
            });

            // Initialize Select2 with AJAX on Guest Selection
            $('#guest_id').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: '{{ __('messages.search_and_select_guest') }}',
                allowClear: true,
                ajax: {
                    url: "{{ route('tenant.guests.search') }}",
                    dataType: 'json',
                    delay: 250,
                    data: function (params) {
                        return {
                            q: params.term || '' // search term
                        };
                    },
                    processResults: function (data) {
                        return {
                            results: data
                        };
                    },
                    cache: true
                },
                minimumInputLength: 0
            });

            // Re-trigger calculation on Select2 room change
            $('#room_ids').on('change', function() {
                calculateReservationBilling(false);
            });
        }

        const checkInInput = document.querySelector('input[name="check_in_date"]');
        const checkOutInput = document.querySelector('input[name="check_out_date"]');
        const roomSelect = document.getElementById('room_ids');
        const subtotalInput = document.querySelector('input[name="subtotal"]');
        const discountInput = document.querySelector('input[name="discount"]');
        const taxInput = document.getElementById('tax-hidden-input');
        const taxValueInput = document.getElementById('tax_value');
        const taxTypeSelect = document.getElementById('tax_type');
        const totalAmountInput = document.querySelector('input[name="total_amount"]');
        const paidAmountInput = document.querySelector('input[name="paid_amount"]');
        const nightsBadge = document.getElementById('nights-count-badge');

        const subtotalFormatted = document.getElementById('subtotal-formatted');
        const discountFormatted = document.getElementById('discount-formatted');
        const taxFormatted = document.getElementById('tax-formatted');
        const totalAmountFormatted = document.getElementById('total-amount-formatted');
        const paidAmountFormatted = document.getElementById('paid-amount-formatted');

        const currency = "{{ business_setting('currency', 'TZS') }}";
        function formatMoney(n) {
            return (parseFloat(n) || 0).toLocaleString(undefined, {
                minimumFractionDigits: 2,
                maximumFractionDigits: 2
            }) + ' ' + currency;
        }

        function calculateReservationBilling(isInitial = false) {
            const checkInVal = checkInInput.value;
            const checkOutVal = checkOutInput.value;

            let nights = 0;
            if (checkInVal && checkOutVal) {
                const checkInDate = new Date(checkInVal);
                const checkOutDate = new Date(checkOutVal);
                const timeDiff = checkOutDate.getTime() - checkInDate.getTime();
                if (timeDiff > 0) {
                    nights = Math.ceil(timeDiff / (1000 * 3600 * 24));
                }
            }

            if (nightsBadge) {
                if (nights > 0) {
                    nightsBadge.textContent = `${nights} ${nights === 1 ? 'Night' : 'Nights'}`;
                    nightsBadge.classList.remove('d-none');
                } else {
                    nightsBadge.classList.add('d-none');
                }
            }

            let dailyRate = 0;
            let hasSelectedRoom = false;
            for (let option of roomSelect.options) {
                if (option.selected && option.value !== "") {
                    dailyRate += parseFloat(option.getAttribute('data-price')) || 0;
                    hasSelectedRoom = true;
                }
            }

            if (isInitial && !hasSelectedRoom) {
                return;
            }

            const subtotal = dailyRate * nights;
            subtotalInput.value = subtotal.toFixed(2);

            const discount = parseFloat(discountInput.value) || 0;
            
            const taxValue = parseFloat(taxValueInput.value) || 0;
            const taxType = taxTypeSelect.value;
            let tax = 0;
            if (taxType === 'percent') {
                tax = subtotal * (taxValue / 100);
            } else {
                tax = taxValue;
            }
            taxInput.value = tax.toFixed(2);

            const total = subtotal + tax - discount;
            totalAmountInput.value = total.toFixed(2);

            // Update formatted text displays
            if (subtotalFormatted) subtotalFormatted.textContent = formatMoney(subtotal);
            if (discountFormatted) discountFormatted.textContent = formatMoney(discount);
            if (taxFormatted) taxFormatted.textContent = formatMoney(tax);
            if (totalAmountFormatted) totalAmountFormatted.textContent = formatMoney(total);
            if (paidAmountFormatted) {
                const paid = parseFloat(paidAmountInput.value) || 0;
                paidAmountFormatted.textContent = formatMoney(paid);
            }
        }

        function updateRoomAvailability() {
            const checkInVal = checkInInput.value;
            const checkOutVal = checkOutInput.value;
            if (!checkInVal || !checkOutVal) return;

            fetch(`{{ route('tenant.reservations-hotel.check-availability') }}?check_in_date=${encodeURIComponent(checkInVal)}&check_out_date=${encodeURIComponent(checkOutVal)}&exclude_reservation_id={{ $reservation->id }}`)
                .then(response => response.json())
                .then(data => {
                    const unavailableMap = {};
                    if (data.unavailable_rooms) {
                        data.unavailable_rooms.forEach(item => {
                            unavailableMap[item.room_id] = item;
                        });
                    }

                    let unselectedCount = 0;
                    for (let option of roomSelect.options) {
                        if (!option.value) continue;
                        const roomId = parseInt(option.value);
                        const originalText = option.getAttribute('data-original-text') || option.textContent;
                        if (!option.hasAttribute('data-original-text')) {
                            option.setAttribute('data-original-text', originalText);
                        }

                        if (unavailableMap[roomId]) {
                            const info = unavailableMap[roomId];
                            option.disabled = true;
                            option.textContent = `${originalText} ❌ (RESERVED: ${info.guest_name} ${info.check_in} - ${info.check_out})`;
                            if (option.selected) {
                                option.selected = false;
                                unselectedCount++;
                            }
                        } else {
                            option.disabled = false;
                            option.textContent = originalText;
                        }
                    }

                    if (window.jQuery && $.fn.select2) {
                        $('#room_ids').select2({
                            theme: 'bootstrap-5',
                            width: '100%',
                            placeholder: '{{ __('messages.select_rooms_placeholder') }}',
                            allowClear: true
                        });
                    }

                    if (unselectedCount > 0) {
                        alert('One or more selected rooms are ALREADY RESERVED by another guest for these dates and have been unselected.');
                        calculateReservationBilling(false);
                    }
                })
                .catch(err => console.error('Availability check failed:', err));
        }

        function validateAndEnforceDates() {
            const checkInVal = checkInInput.value;
            if (!checkInVal) return;

            const checkInDate = new Date(checkInVal);
            const nextDay = new Date(checkInDate);
            nextDay.setDate(nextDay.getDate() + 1);

            const yyyy = nextDay.getFullYear();
            const mm = String(nextDay.getMonth() + 1).padStart(2, '0');
            const dd = String(nextDay.getDate()).padStart(2, '0');
            const minCheckOutStr = `${yyyy}-${mm}-${dd}`;

            checkOutInput.min = minCheckOutStr;

            if (!checkOutInput.value || checkOutInput.value <= checkInVal) {
                checkOutInput.value = minCheckOutStr;
            }
        }

        if (checkInInput) {
            checkInInput.addEventListener('change', function() {
                validateAndEnforceDates();
                updateRoomAvailability();
                calculateReservationBilling(false);
            });
        }

        if (checkOutInput) {
            checkOutInput.addEventListener('change', function() {
                if (checkInInput.value && this.value <= checkInInput.value) {
                    alert('Check-out date must be after check-in date!');
                    validateAndEnforceDates();
                }
                updateRoomAvailability();
                calculateReservationBilling(false);
            });
        }

        const editForm = document.querySelector('form[action="{{ route('tenant.reservations-hotel.update', $reservation->id) }}"]');
        if (editForm) {
            editForm.addEventListener('submit', function(e) {
                if (checkInInput.value && checkOutInput.value && checkOutInput.value <= checkInInput.value) {
                    e.preventDefault();
                    alert('Invalid dates: Check-out date must be after check-in date!');
                    checkOutInput.classList.add('is-invalid');
                    checkOutInput.focus();
                    return false;
                }

                const submitBtn = editForm.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span> Updating Reservation...';
                }
            });
        }

        [roomSelect, discountInput, taxValueInput, taxTypeSelect, paidAmountInput].forEach(elem => {
            if (elem) {
                elem.addEventListener('change', () => calculateReservationBilling(false));
                elem.addEventListener('input', () => calculateReservationBilling(false));
            }
        });

        // Auto-change status to confirmed if paid
        const paymentStatusSelect = document.querySelector('select[name="payment_status"]');
        const statusSelect = document.querySelector('select[name="status"]');
        if (paymentStatusSelect && statusSelect) {
            paymentStatusSelect.addEventListener('change', function() {
                if (this.value === 'paid' && statusSelect.value === 'pending') {
                    statusSelect.value = 'confirmed';
                }
            });
        }

        // Run date enforcement, calculation, and availability check on page load
        if (checkInInput.value) {
            validateAndEnforceDates();
        }
        calculateReservationBilling(true);
        if (checkInInput.value && checkOutInput.value) {
            updateRoomAvailability();
        }
    });
</script>
@endpush

@include('tenant.guests.partials.quick-add-modal')
@endsection
