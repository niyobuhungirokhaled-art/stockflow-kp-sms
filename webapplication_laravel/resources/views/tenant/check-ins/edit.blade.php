@extends('layouts.business')

@section('title', 'Edit Check-in')

@section('content')

<div class="container-fluid">

    <!-- Header -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1">Edit Guest Check-in</h4>
                <p class="text-muted mb-0 small">Modify check-in details, room rate, or deposit amount.</p>
            </div>
            <a href="{{ route('tenant.check-ins.index') }}" class="btn btn-outline-dark btn-sm rounded-pill px-4">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <form action="{{ route('tenant.check-ins.update', $checkIn->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">

                            <!-- Room Selection -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Room <span class="text-danger">*</span></label>
                                <select name="room_id" class="form-select @error('room_id') is-invalid @enderror" required>
                                    @foreach($rooms as $room)
                                        <option value="{{ $room->id }}" {{ old('room_id', $checkIn->room_id) == $room->id ? 'selected' : '' }}>Room {{ $room->room_number }} - {{ $room->roomType->name ?? 'N/A' }}</option>
                                    @endforeach
                                </select>
                                @error('room_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Guest Selection -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Guest <span class="text-danger">*</span></label>
                                <select name="guest_id" class="form-select @error('guest_id') is-invalid @enderror" required>
                                    @foreach($guests as $guest)
                                        <option value="{{ $guest->id }}" {{ old('guest_id', $checkIn->guest_id) == $guest->id ? 'selected' : '' }}>{{ $guest->full_name }} ({{ $guest->phone }})</option>
                                    @endforeach
                                </select>
                                @error('guest_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Check-in Time -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Check-in Date & Time <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="check_in_time" class="form-control @error('check_in_time') is-invalid @enderror" value="{{ old('check_in_time', \Carbon\Carbon::parse($checkIn->check_in_time)->format('Y-m-d\TH:i')) }}" required>
                                @error('check_in_time')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Adults -->
                            <div class="col-md-2">
                                <label class="form-label small text-muted text-uppercase fw-bold">Adults <span class="text-danger">*</span></label>
                                <input type="number" name="adults" class="form-control @error('adults') is-invalid @enderror" value="{{ old('adults', $checkIn->adults) }}" required min="1">
                                @error('adults')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Children -->
                            <div class="col-md-2">
                                <label class="form-label small text-muted text-uppercase fw-bold">Children <span class="text-danger">*</span></label>
                                <input type="number" name="children" class="form-control @error('children') is-invalid @enderror" value="{{ old('children', $checkIn->children) }}" required min="0">
                                @error('children')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Room Rate -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Room Rate (per Night) <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="room_rate" class="form-control @error('room_rate') is-invalid @enderror" value="{{ old('room_rate', $checkIn->room_rate) }}" required placeholder="0.00">
                                @error('room_rate')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Deposit Amount -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Deposit / Paid Advance <span class="text-danger">*</span></label>
                                <input type="number" step="0.01" name="deposit_amount" class="form-control @error('deposit_amount') is-invalid @enderror" value="{{ old('deposit_amount', $checkIn->deposit_amount) }}" required placeholder="0.00">
                                @error('deposit_amount')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Notes -->
                            <div class="col-md-12">
                                <label class="form-label small text-muted text-uppercase fw-bold">Stay Notes</label>
                                <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="3" placeholder="Enter check-in notes or instructions">{{ old('notes', $checkIn->notes) }}</textarea>
                                @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Button -->
                            <div class="col-12 text-end mt-4">
                                <button type="submit" class="btn btn-primary px-5 rounded-pill" style="background-color: #1264f4; border-color: #1264f4;">
                                    Update Check-in Details
                                </button>
                            </div>

                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

</div>

@endsection
