@extends('layouts.business')

@section('title', 'Edit Hotel Room')

@section('content')

<div class="container-fluid">

    <!-- Header -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1">Edit Hotel Room: Room {{ $room->room_number }}</h4>
                <p class="text-muted mb-0 small">Update room attributes, type mapping, status, or override pricing.</p>
            </div>
            <a href="{{ route('tenant.rooms.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-4">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <form action="{{ route('tenant.rooms.update', $room->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">

                            <!-- Room Number -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Room Number <span class="text-danger">*</span></label>
                                <input type="text" name="room_number" class="form-control @error('room_number') is-invalid @enderror" value="{{ old('room_number', $room->room_number) }}" required placeholder="e.g. 101">
                                @error('room_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Room Type -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Room Type <span class="text-danger">*</span></label>
                                <select name="room_type_id" class="form-select @error('room_type_id') is-invalid @enderror" required>
                                    <option value="">Select Room Type</option>
                                    @foreach($roomTypes as $type)
                                        <option value="{{ $type->id }}" {{ old('room_type_id', $room->room_type_id) == $type->id ? 'selected' : '' }}>{{ $type->name }} (Base: {{ number_format($type->base_price, 2) }})</option>
                                    @endforeach
                                </select>
                                @error('room_type_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Room Name / Label -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Room Name (Optional)</label>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $room->name) }}" placeholder="e.g. Ocean View Room">
                                @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Floor -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Select Floor</label>
                                <select name="floor_id" class="form-select @error('floor_id') is-invalid @enderror">
                                    <option value="">Select Building Floor</option>
                                    @foreach($floors as $flr)
                                        <option value="{{ $flr->id }}" {{ old('floor_id', $room->floor_id) == $flr->id ? 'selected' : '' }}>{{ $flr->name }}</option>
                                    @endforeach
                                </select>
                                @error('floor_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Status -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                    <option value="available" {{ old('status', $room->status) == 'available' ? 'selected' : '' }}>Available</option>
                                    <option value="occupied" {{ old('status', $room->status) == 'occupied' ? 'selected' : '' }}>Occupied</option>
                                    <option value="cleaning" {{ old('status', $room->status) == 'cleaning' ? 'selected' : '' }}>Needs Cleaning</option>
                                    <option value="maintenance" {{ old('status', $room->status) == 'maintenance' ? 'selected' : '' }}>Out of Order / Maintenance</option>
                                </select>
                                @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Price Override -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Price Override (Optional)</label>
                                <input type="number" step="0.01" name="price_override" class="form-control @error('price_override') is-invalid @enderror" value="{{ old('price_override', $room->price_override) }}" placeholder="Leave blank to use Room Type base price">
                                @error('price_override')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Notes -->
                            <div class="col-md-12">
                                <label class="form-label small text-muted text-uppercase fw-bold">Notes</label>
                                <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="3" placeholder="Enter special room features or details">{{ old('notes', $room->notes) }}</textarea>
                                @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Button -->
                            <div class="col-12 text-end mt-4">
                                <button type="submit" class="btn btn-primary px-5 rounded-pill" style="background-color: #1264f4; border-color: #1264f4;">
                                    Update Room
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
