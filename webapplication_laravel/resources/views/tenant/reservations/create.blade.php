@extends('layouts.business')

@section('title', 'New Reservation')

@section('content')
<div class="container-fluid mt-5 pt-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0">Create Reservation</h3>
            <p class="text-muted small">Book a table for a customer or event.</p>
        </div>
        <a href="{{ route('tenant.reservations.index') }}" class="btn btn-light rounded-pill px-4 fw-bold shadow-sm">
            <i class="ri-arrow-left-line me-1"></i> Back to Reservations
        </a>
    </div>

    <div class="row">
        <div class="col-12">
            <div class="card glass-card shadow-sm border-0 rounded-4">
                <div class="card-body p-5">
                    <form action="{{ route('tenant.reservations.store') }}" method="POST">
                        @csrf
                        
                        <div class="row g-4 mb-4">
                            <!-- Customer Selection -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Customer (Optional)</label>
                                <select name="customer_id" class="form-select shadow-none form-select-lg fs-6">
                                    <option value="">Walk-in Guest</option>
                                    @foreach($customers as $customer)
                                        <option value="{{ $customer->id }}">{{ $customer->name }} ({{ $customer->phone }})</option>
                                    @endforeach
                                </select>
                            </div>

                            <!-- Event Selection -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Event (Optional)</label>
                                <select name="event_id" class="form-select shadow-none form-select-lg fs-6">
                                    <option value="">Regular Booking (No Event)</option>
                                    @foreach($events as $event)
                                        <option value="{{ $event->id }}">{{ $event->title }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <!-- Table Selection -->
                            <div class="col-md-8">
                                <label class="form-label fw-bold text-dark">Select Table <span class="text-danger">*</span></label>
                                <select name="table_id" class="form-select shadow-none form-select-lg fs-6" required>
                                    <option value="" disabled selected>-- Choose a table --</option>
                                    @foreach($tables as $table)
                                        <option value="{{ $table->id }}">{{ $table->table_number }} - Capacity: {{ $table->capacity }} ({{ ucfirst($table->shape ?? 'Round') }})</option>
                                    @endforeach
                                </select>
                                @if($tables->isEmpty())
                                    <small class="text-danger mt-1 d-block"><i class="ri-error-warning-line me-1"></i> No tables available. Please manage tables on the Floor Plan.</small>
                                @endif
                            </div>

                            <!-- Guests Count -->
                            <div class="col-md-4">
                                <label class="form-label fw-bold text-dark">Number of Guests <span class="text-danger">*</span></label>
                                <input type="number" name="guests_count" class="form-control shadow-none form-control-lg fs-6" value="1" min="1" required>
                            </div>
                        </div>

                        <div class="row g-4 mb-4">
                            <!-- Time From -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Reserved From <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="reserved_from" class="form-control shadow-none form-control-lg fs-6" required>
                            </div>

                            <!-- Time Until -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Reserved Until <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="reserved_until" class="form-control shadow-none form-control-lg fs-6" required>
                            </div>
                        </div>

                        <div class="mb-4">
                            <div class="form-check form-switch fs-5">
                                <input class="form-check-input" type="checkbox" role="switch" id="is_paid" name="is_paid" value="1">
                                <label class="form-check-label ms-2 fs-6 text-dark" for="is_paid">Payment Received (Paid)</label>
                            </div>
                        </div>

                        <div class="d-flex justify-content-end border-top pt-4">
                            <button type="submit" class="btn btn-primary rounded-pill px-5 py-2 fw-bold shadow-sm" {{ $tables->isEmpty() ? 'disabled' : '' }}>
                                <i class="ri-check-line me-1"></i> Save Reservation
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
