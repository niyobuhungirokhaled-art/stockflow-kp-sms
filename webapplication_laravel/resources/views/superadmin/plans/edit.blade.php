@extends('layouts.superadmin')

@section('title', 'Edit SaaS Plan')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header">
                <h4 class="card-title">Edit SaaS Plan: {{ $plan->name }}</h4>
            </div>
            <div class="card-body">
                <form action="{{ route('superadmin.plans.update', $plan->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label">Plan Name</label>
                        <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $plan->name) }}" required>
                        @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="mb-3">
                        <label class="form-label">Description</label>
                        <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $plan->description) }}</textarea>
                        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row">
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Price (TSH)</label>
                            <input type="number" name="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $plan->price) }}" required>
                            @error('price') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Max Businesses</label>
                            <input type="number" name="max_dukas" class="form-control @error('max_dukas') is-invalid @enderror" value="{{ old('max_dukas', $plan->max_dukas) }}" required>
                            @error('max_dukas') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Max Staff</label>
                            <input type="number" name="max_staff" class="form-control @error('max_staff') is-invalid @enderror" value="{{ old('max_staff', $plan->max_staff) }}" required>
                            <small class="text-muted">0 for unlimited</small>
                            @error('max_staff') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-3 mb-3">
                            <label class="form-label">Max Rooms</label>
                            <input type="number" name="max_rooms" class="form-control @error('max_rooms') is-invalid @enderror" value="{{ old('max_rooms', $plan->max_rooms ?? 0) }}" required>
                            <small class="text-muted">0 for unlimited/POS only</small>
                            @error('max_rooms') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-3">
                        <div class="form-check">
                            <input type="hidden" name="is_active" value="0">
                            <input type="checkbox" name="is_active" value="1" class="form-check-input" id="is_active" {{ old('is_active', $plan->is_active) ? 'checked' : '' }}>
                            <label class="form-check-label" for="is_active">Active</label>
                        </div>
                    </div>

                    <hr>
                    <div class="mb-4">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="mb-0">Plan Features</h5>
                            <button type="button" class="btn btn-sm btn-info" id="add-feature">
                                <i class="fas fa-plus"></i> Add Feature
                            </button>
                        </div>
                        <div id="features-container">
                            @forelse($plan->features as $feature)
                            <div class="input-group mb-2 feature-item">
                                <input type="text" name="features[]" class="form-control" value="{{ $feature->name }}" required>
                                <button class="btn btn-outline-danger remove-feature" type="button">Remove</button>
                            </div>
                            @empty
                            <div class="input-group mb-2 feature-item">
                                <input type="text" name="features[]" class="form-control" placeholder="e.g., Inventory Tracking" required>
                                <button class="btn btn-outline-danger remove-feature" type="button">Remove</button>
                            </div>
                            @endforelse
                        </div>
                        @error('features.*') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>

                    <div class="d-flex justify-content-between">
                        <a href="{{ route('superadmin.plans') }}" class="btn btn-secondary">Cancel</a>
                        <button type="submit" class="btn btn-primary">Update Plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.getElementById('add-feature').addEventListener('click', function() {
        const container = document.getElementById('features-container');
        const div = document.createElement('div');
        div.className = 'input-group mb-2 feature-item';
        div.innerHTML = `
        <input type="text" name="features[]" class="form-control" placeholder="Entrer new feature" required>
        <button class="btn btn-outline-danger remove-feature" type="button">Remove</button>
    `;
        container.appendChild(div);
    });

    document.addEventListener('click', function(e) {
        if (e.target && e.target.classList.contains('remove-feature')) {
            const items = document.querySelectorAll('.feature-item');
            if (items.length > 1) {
                e.target.closest('.feature-item').remove();
            } else {
                alert('At least one feature is required.');
            }
        }
    });
</script>
@endpush