@extends('layouts.business')

@section('title', 'Process Check-out')

@section('content')

<div class="container-fluid">

    <!-- Header -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1">Process Guest Check-out</h4>
                <p class="text-muted mb-0 small">Finalize departure billing, record room/additional charges, and settle balances.</p>
            </div>
            <a href="{{ route('tenant.check-outs.index') }}" class="btn btn-outline-dark btn-sm rounded-pill px-4">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <form action="{{ route('tenant.check-outs.store') }}" method="POST">
                        @csrf

                        <div class="row g-3">

                            <!-- Active Check-in Selection -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">Select Active Guest Stay <span class="text-danger">*</span></label>
                                <select id="check_in_id" name="check_in_id" class="form-select @error('check_in_id') is-invalid @enderror" required>
                                    <option value="">Select Staying Guest / Room</option>
                                    @foreach($activeCheckIns as $stay)
                                        <option value="{{ $stay->id }}" data-rate="{{ $stay->room_rate }}" data-deposit="{{ $stay->deposit_amount }}" {{ old('check_in_id') == $stay->id ? 'selected' : '' }}>
                                            Room {{ $stay->room->room_number ?? 'N/A' }} - Guest: {{ $stay->guest->full_name ?? 'N/A' }} (Rate: {{ number_format($stay->room_rate, 2) }}, Deposit: {{ number_format($stay->deposit_amount, 2) }})
                                        </option>
                                    @endforeach
                                </select>
                                @error('check_in_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Check-out Time -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">Check-out Date & Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="check_out_time" class="form-control @error('check_out_time') is-invalid @enderror" value="{{ old('check_out_time', now()->format('Y-m-d\TH:i')) }}" required>
                                @error('check_out_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Billing Breakdown Header -->
                            <div class="col-12 mt-4">
                                <h5 class="fw-bold border-bottom pb-2">Departing Billing Summary</h5>
                            </div>

                            <!-- Room Charges -->
                            <div class="col-md-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">Room Charges <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" id="room_charges" name="room_charges" class="form-control @error('room_charges') is-invalid @enderror" value="{{ old('room_charges', 0) }}" required placeholder="0.00">
                                @error('room_charges')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Additional Charges -->
                            <div class="col-md-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">Additional / Room Service Charges <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" id="additional_charges" name="additional_charges" class="form-control @error('additional_charges') is-invalid @enderror" value="{{ old('additional_charges', 0) }}" required placeholder="0.00">
                                @error('additional_charges')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Discount -->
                            <div class="col-md-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">Discount <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" id="discount" name="discount" class="form-control @error('discount') is-invalid @enderror" value="{{ old('discount', 0) }}" required placeholder="0.00">
                                @error('discount')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Tax -->
                            <div class="col-md-3">
                                <label class="form-label small text-muted text-uppercase fw-bold">Tax <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" id="tax" name="tax" class="form-control @error('tax') is-invalid @enderror" value="{{ old('tax', 0) }}" required placeholder="0.00">
                                @error('tax')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Total Amount -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Total Invoice Amount <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" id="total_amount" name="total_amount" class="form-control @error('total_amount') is-invalid @enderror" value="{{ old('total_amount', 0) }}" required readonly style="background-color: #f8f9fa;">
                                @error('total_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Paid Amount -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Paid / Settle Amount <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" id="paid_amount" name="paid_amount" class="form-control @error('paid_amount') is-invalid @enderror" value="{{ old('paid_amount', 0) }}" required placeholder="0.00">
                                @error('paid_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Balance Due -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Balance Due</label>
                                <input type="number" step="0.01" id="balance" name="balance" class="form-control @error('balance') is-invalid @enderror" value="{{ old('balance', 0) }}" required readonly style="background-color: #f8f9fa;">
                                @error('balance')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Notes -->
                            <div class="col-md-12">
                                <label class="form-label small text-muted text-uppercase fw-bold">Departure / Check-out Notes</label>
                                <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="2" placeholder="Describe checkout feedback, payment info, etc.">{{ old('notes') }}</textarea>
                                @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Button -->
                            <div class="col-12 text-end mt-4">
                                <button type="submit" class="btn btn-primary px-5 rounded-pill" style="background-color: #1264f4; border-color: #1264f4;">
                                    Confirm Departure Checkout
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
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const checkInSelect = document.getElementById('check_in_id');
        const roomChargesInput = document.getElementById('room_charges');
        const additionalChargesInput = document.getElementById('additional_charges');
        const discountInput = document.getElementById('discount');
        const taxInput = document.getElementById('tax');
        const totalAmountInput = document.getElementById('total_amount');
        const paidAmountInput = document.getElementById('paid_amount');
        const balanceInput = document.getElementById('balance');

        function calculateInvoice() {
            const roomVal = parseFloat(roomChargesInput.value) || 0;
            const additionalVal = parseFloat(additionalChargesInput.value) || 0;
            const discountVal = parseFloat(discountInput.value) || 0;
            const taxVal = parseFloat(taxInput.value) || 0;

            const total = roomVal + additionalVal + taxVal - discountVal;
            totalAmountInput.value = total.toFixed(2);

            const paidVal = parseFloat(paidAmountInput.value) || 0;
            const balance = total - paidVal;
            balanceInput.value = balance.toFixed(2);
        }

        checkInSelect.addEventListener('change', function () {
            const selectedOption = checkInSelect.options[checkInSelect.selectedIndex];
            if (selectedOption && selectedOption.value) {
                const baseRate = parseFloat(selectedOption.getAttribute('data-rate')) || 0;
                const deposit = parseFloat(selectedOption.getAttribute('data-deposit')) || 0;
                
                roomChargesInput.value = baseRate.toFixed(2);
                paidAmountInput.value = deposit.toFixed(2);
                calculateInvoice();
            } else {
                roomChargesInput.value = '0.00';
                paidAmountInput.value = '0.00';
                calculateInvoice();
            }
        });

        [roomChargesInput, additionalChargesInput, discountInput, taxInput, paidAmountInput].forEach(input => {
            input.addEventListener('input', calculateInvoice);
        });
    });
</script>
@endpush

@endsection
