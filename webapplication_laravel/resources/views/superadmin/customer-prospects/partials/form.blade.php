<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label fw-bold">Customer Name</label>
        <input type="text" name="customer_name" class="form-control @error('customer_name') is-invalid @enderror" value="{{ old('customer_name', $prospect?->customer_name) }}" required>
        @error('customer_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label fw-bold">Shop Name</label>
        <input type="text" name="shop_name" class="form-control @error('shop_name') is-invalid @enderror" value="{{ old('shop_name', $prospect?->shop_name) }}" required>
        @error('shop_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold">Owner Name</label>
        <input type="text" name="owner_name" class="form-control @error('owner_name') is-invalid @enderror" value="{{ old('owner_name', $prospect?->owner_name) }}">
        @error('owner_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold">Owner Phone</label>
        <input type="text" name="owner_phone" class="form-control @error('owner_phone') is-invalid @enderror" value="{{ old('owner_phone', $prospect?->owner_phone) }}">
        @error('owner_phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold">Owner Email</label>
        <input type="email" name="owner_email" class="form-control @error('owner_email') is-invalid @enderror" value="{{ old('owner_email', $prospect?->owner_email) }}">
        @error('owner_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold">Owner Role</label>
        <select name="owner_role" class="form-select @error('owner_role') is-invalid @enderror" required>
            @foreach($options['ownerRoles'] as $value => $label)
            <option value="{{ $value }}" @selected(old('owner_role', $prospect?->owner_role ?? 'owner') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('owner_role') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold">Business Type</label>
        <input type="text" name="business_type" class="form-control @error('business_type') is-invalid @enderror" value="{{ old('business_type', $prospect?->business_type) }}" placeholder="e.g. hardware, pharmacy, grocery">
        @error('business_type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold">Status</label>
        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach($options['statuses'] as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $prospect?->status ?? 'new') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label fw-bold">Area / Address</label>
        <textarea name="area_address" rows="3" class="form-control @error('area_address') is-invalid @enderror">{{ old('area_address', $prospect?->area_address) }}</textarea>
        @error('area_address') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-6">
        <label class="form-label fw-bold">Products / Services</label>
        <textarea name="products_services" rows="3" class="form-control @error('products_services') is-invalid @enderror">{{ old('products_services', $prospect?->products_services) }}</textarea>
        @error('products_services') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="d-flex justify-content-between mt-4">
    <a href="{{ route('superadmin.customer-prospects.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Cancel
    </a>
    <button type="submit" class="btn text-white" style="background-color: #008080;">
        <i class="fas fa-save me-1"></i> {{ $submitLabel }}
    </button>
</div>
