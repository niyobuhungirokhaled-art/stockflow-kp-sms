@extends('layouts.business')

@section('title', __('messages.edit_maintenance'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
<style>
    .select2-container--bootstrap-5 .select2-selection {
        border: 1px solid #cbd5e1 !important;
        border-radius: 10px !important;
        min-height: 44px !important;
        display: flex !important;
        align-items: center !important;
        background-color: #f8fafc !important;
        font-size: 0.9rem !important;
        color: #1e293b !important;
    }
    .select2-container--bootstrap-5.select2-container--focus .select2-selection,
    .select2-container--bootstrap-5.select2-container--open .select2-selection {
        background-color: #ffffff !important;
        border-color: #ef4444 !important;
        box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.12) !important;
    }
    .select2-dropdown {
        border-radius: 10px !important;
        border-color: #cbd5e1 !important;
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1), 0 4px 6px -4px rgba(0, 0, 0, 0.1) !important;
        z-index: 1000 !important;
    }
</style>
@endpush

@section('content')
<div class="container-fluid py-4">

    <!-- Header Card -->
    <div class="card border-0 shadow-sm mb-4 rounded-4">
        <div class="card-body p-4 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="fw-bold mb-1"><i class="bi bi-tools text-danger me-2"></i>{{ __('messages.edit_maintenance') }}</h4>
                <p class="text-muted small mb-0">{{ __('messages.maintenance_management_desc') }}</p>
            </div>
            <a href="{{ route('tenant.maintenance.index') }}" class="btn btn-outline-dark rounded-pill px-4 btn-sm fw-semibold">
                <i class="bi bi-arrow-left me-1"></i> {{ __('messages.back') }}
            </a>
        </div>
    </div>

    <!-- Edit Form Card -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm rounded-4">
                <div class="card-body p-4">

                    <form action="{{ route('tenant.maintenance.update', $maintenance->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-4">

                            <!-- Room Selection -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.select_room_optional') }}</label>
                                <select name="room_id" id="room_id" class="form-select select2-edit @error('room_id') is-invalid @enderror">
                                    <option value="">-- {{ __('messages.public_area_facility') }} --</option>
                                    @foreach($rooms as $room)
                                        @php
                                            $activeCheckIn = $room->activeCheckIn;
                                            $guestName = $activeCheckIn && $activeCheckIn->guest ? $activeCheckIn->guest->full_name : null;
                                            $isOccupied = !empty($activeCheckIn);
                                        @endphp
                                        <option value="{{ $room->id }}" {{ old('room_id', $maintenance->room_id) == $room->id ? 'selected' : '' }}>
                                            {{ __('messages.room_number_label', ['number' => $room->room_number]) }} ({{ $room->roomType->name ?? 'Standard' }}) — 
                                            @if($isOccupied)
                                                🔴 {{ __('messages.occupied_checked_in') }} ({{ __('messages.guest') }}: {{ $guestName ?: 'Guest Registered' }})
                                            @else
                                                🟢 {{ __('messages.vacant_empty') }}
                                            @endif
                                        </option>
                                    @endforeach
                                </select>
                                @error('room_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Area / Location Name -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.location_area_name') }}</label>
                                <input type="text" name="area" class="form-control rounded-3 py-2 @error('area') is-invalid @enderror" value="{{ old('area', $maintenance->area) }}" placeholder="{{ __('messages.location_area_placeholder') }}">
                                @error('area')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Category -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.breakdown_category') }} <span class="text-danger">*</span></label>
                                <select name="category" id="category" class="form-select select2-edit @error('category') is-invalid @enderror" required>
                                    <option value="plumbing" {{ old('category', $maintenance->category) == 'plumbing' ? 'selected' : '' }}>{{ __('messages.plumbing') }}</option>
                                    <option value="electrical" {{ old('category', $maintenance->category) == 'electrical' ? 'selected' : '' }}>{{ __('messages.electrical') }}</option>
                                    <option value="ac" {{ old('category', $maintenance->category) == 'ac' ? 'selected' : '' }}>{{ __('messages.hvac_ac') }}</option>
                                    <option value="furniture" {{ old('category', $maintenance->category) == 'furniture' ? 'selected' : '' }}>{{ __('messages.furniture') }}</option>
                                    <option value="general" {{ old('category', $maintenance->category) == 'general' ? 'selected' : '' }}>{{ __('messages.general_repair') }}</option>
                                </select>
                                @error('category')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Priority Level -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.priority_level') }} <span class="text-danger">*</span></label>
                                <select name="priority" id="priority" class="form-select select2-edit @error('priority') is-invalid @enderror" required>
                                    <option value="medium" {{ old('priority', $maintenance->priority) == 'medium' ? 'selected' : '' }}>{{ __('messages.medium_priority') }}</option>
                                    <option value="high" {{ old('priority', $maintenance->priority) == 'high' ? 'selected' : '' }}>{{ __('messages.high_priority') }}</option>
                                    <option value="emergency" {{ old('priority', $maintenance->priority) == 'emergency' ? 'selected' : '' }}>{{ __('messages.emergency_priority') }}</option>
                                    <option value="low" {{ old('priority', $maintenance->priority) == 'low' ? 'selected' : '' }}>{{ __('messages.low_priority') }}</option>
                                </select>
                                @error('priority')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Assign Technician -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.assign_technician') }}</label>
                                <select name="assigned_to" id="assigned_to" class="form-select select2-edit @error('assigned_to') is-invalid @enderror">
                                    <option value="">-- {{ __('messages.unassigned_available_techs') }} --</option>
                                    @foreach($staffMembers as $staff)
                                        <option value="{{ $staff->id }}" {{ old('assigned_to', $maintenance->assigned_to) == $staff->id ? 'selected' : '' }}>
                                            {{ $staff->name }} — {{ ucfirst($staff->role) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('assigned_to')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Status -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.status') }} <span class="text-danger">*</span></label>
                                <select name="status" id="status" class="form-select select2-edit @error('status') is-invalid @enderror" required>
                                    <option value="pending" {{ old('status', $maintenance->status) == 'pending' ? 'selected' : '' }}>{{ __('messages.pending') }}</option>
                                    <option value="in_progress" {{ old('status', $maintenance->status) == 'in_progress' ? 'selected' : '' }}>{{ __('messages.in_progress') }}</option>
                                    <option value="resolved" {{ old('status', $maintenance->status) == 'resolved' ? 'selected' : '' }}>{{ __('messages.resolved') }}</option>
                                    <option value="cancelled" {{ old('status', $maintenance->status) == 'cancelled' ? 'selected' : '' }}>{{ __('messages.cancelled') }}</option>
                                </select>
                                @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Estimated Cost -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.estimated_cost') }}</label>
                                <input type="number" step="0.01" name="estimated_cost" class="form-control rounded-3 py-2 @error('estimated_cost') is-invalid @enderror" value="{{ old('estimated_cost', $maintenance->estimated_cost) }}" placeholder="0.00">
                                @error('estimated_cost')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Actual Cost -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.actual_cost') }}</label>
                                <input type="number" step="0.01" name="actual_cost" class="form-control rounded-3 py-2 @error('actual_cost') is-invalid @enderror" value="{{ old('actual_cost', $maintenance->actual_cost) }}" placeholder="0.00">
                                @error('actual_cost')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Problem Description -->
                            <div class="col-12">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.problem_description') }} <span class="text-danger">*</span></label>
                                <textarea name="problem_description" class="form-control rounded-3 @error('problem_description') is-invalid @enderror" rows="3" required placeholder="{{ __('messages.describe_breakdown_placeholder') }}">{{ old('problem_description', $maintenance->problem_description) }}</textarea>
                                @error('problem_description')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Resolution Notes -->
                            <div class="col-12">
                                <label class="form-label small text-muted text-uppercase fw-bold">{{ __('messages.resolution_notes') }}</label>
                                <textarea name="resolution_notes" class="form-control rounded-3 @error('resolution_notes') is-invalid @enderror" rows="3" placeholder="e.g. Replaced AC filter, tested wiring, and verified temperature cooling.">{{ old('resolution_notes', $maintenance->resolution_notes) }}</textarea>
                                @error('resolution_notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Form Actions -->
                            <div class="col-12 text-end mt-4">
                                <a href="{{ route('tenant.maintenance.index') }}" class="btn btn-light rounded-pill px-4 me-2">{{ __('messages.cancel') }}</a>
                                <button type="submit" class="btn btn-danger rounded-pill px-5 shadow-sm fw-bold">
                                    <i class="bi bi-check-lg me-1"></i> {{ __('messages.update_maintenance') }}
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
    if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
        $('.select2-edit').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true
        });
    }
});
</script>
@endpush
@endsection
