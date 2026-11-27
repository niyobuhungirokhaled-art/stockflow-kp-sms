@extends('layouts.business')
@section('title', __('room_types.add'))
@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $presetAmenities = [
        'wifi' => 'Free High-Speed Wi-Fi',
        'ac' => 'Air Conditioning (AC)',
        'tv' => 'Smart Flat TV',
        'shower' => 'Hot & Cold Shower',
        'breakfast' => 'Complementary Breakfast',
        'balcony' => 'Balcony / Sea View',
        'king_bed' => 'King Size Bed',
        'safe' => 'In-Room Safe Vault',
        'minibar' => 'Mini Bar & Refrigerator',
        'desk' => 'Work Desk & Ergonomic Chair',
        'room_service' => '24/7 Room Service',
        'bathtub' => 'Jacuzzi & Bathtub',
        'iron' => 'Iron & Ironing Board',
        'tea' => 'Tea & Coffee Station',
        'toiletries' => 'Hair Dryer & Toiletries',
        'soundproof' => 'Soundproof Windows',
        'keycard' => 'Keyless Card Access',
        'bathrobes' => 'Bathrobes & Slippers',
        'welcome' => 'Welcome Drinks & Fruits',
        'pool' => 'Private Swimming Pool',
        'sofa' => 'Living Room Sofa Lounge',
        'curtains' => 'Blackout Curtains',
        'telephone' => 'Intercom Telephone',
        'fan' => 'Ceiling Fan',
    ];
    $oldAmenities = old('amenities', []);
    $customAmenities = array_diff($oldAmenities, array_values($presetAmenities));
@endphp
<style>
    .room-type-form .card { border-radius: 12px; }
    .room-type-form .form-label { font-weight: 500; }
    .room-type-form .amenities-grid { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: .8rem 1.25rem; }
    .room-type-form .amenities-grid .form-check-label { cursor: pointer; }
    .room-type-form details > summary { cursor: pointer; font-size: 1.05rem; font-weight: 600; padding: 1.25rem 1.5rem; }
    .room-type-form details[open] > summary { border-bottom: 1px solid var(--bs-border-color, #e2e8f0); }
    .room-type-form .photo-preview { position: relative; }
    .room-type-form .photo-preview img { width: 100%; aspect-ratio: 4 / 3; object-fit: cover; border-radius: 8px; }
    .room-type-form .photo-preview .badge { position: absolute; bottom: .5rem; left: .5rem; }
    .room-type-form .form-text { line-height: 1.5; }
    @media(max-width:575px) { .room-type-form .amenities-grid { grid-template-columns: minmax(0,1fr); } .room-type-form .form-footer .btn { flex: 1; } }
</style>
<div class="room-type-form">
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div><h3 class="fw-bold mb-1">{{ __('room_types.add') }}</h3><p class="text-muted mb-0">{{ __('room_types.description') }}</p></div>
            <a href="{{ route('tenant.room-types.index') }}" class="btn btn-outline-secondary"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('room_types.back') }}</a>
        </div>
    </div>
    @if($errors->any())
        <div class="alert alert-danger" role="alert"><strong>{{ __('room_types.check_form') }}</strong><ul class="mb-0 mt-2">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>
    @endif
    <form action="{{ route('tenant.room-types.store') }}" method="POST" enctype="multipart/form-data" id="room-type-create-form">
        @csrf
        <div class="row g-4">
            <div class="col-lg-8">
                <section class="card border-0 shadow-sm mb-4">
                    <div class="card-body p-4">
                        <h5 class="fw-semibold mb-4">{{ __('room_types.details') }}</h5>
                        <div class="row g-3">
                            <div class="col-md-7">
                                <label for="room-type-name" class="form-label">{{ __('room_types.name') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <input id="room-type-name" type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name') }}" maxlength="255" placeholder="{{ __('room_types.name_hint') }}" required>
                                @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-5">
                                <label for="room-type-code" class="form-label">{{ __('room_types.code') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <input id="room-type-code" type="text" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code') }}" maxlength="50" placeholder="{{ __('room_types.code_hint') }}" aria-describedby="room-type-code-help" required>
                                <div class="form-text" id="room-type-code-help">{{ __('room_types.code_help') }}</div>
                                @error('code')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="room-type-capacity" class="form-label">{{ __('room_types.capacity') }} <span class="text-danger" aria-hidden="true">*</span></label>
                                <input id="room-type-capacity" type="number" name="capacity" class="form-control @error('capacity') is-invalid @enderror" min="1" step="1" value="{{ old('capacity', 2) }}" required>
                                @error('capacity')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="room-type-price" class="form-label">{{ __('room_types.price') }} ({{ $currency }}) <span class="text-danger" aria-hidden="true">*</span></label>
                                <input id="room-type-price" type="number" name="base_price" class="form-control @error('base_price') is-invalid @enderror" min="0" step="0.01" value="{{ old('base_price') }}" placeholder="50000" required>
                                @error('base_price')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-12">
                                <label for="room-type-description" class="form-label">{{ __('room_types.notes') }} <span class="text-muted fw-normal">({{ __('room_types.optional') }})</span></label>
                                <textarea id="room-type-description" name="description" class="form-control @error('description') is-invalid @enderror" rows="3" placeholder="{{ __('room_types.notes_hint') }}">{{ old('description') }}</textarea>
                                @error('description')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <label for="room-type-status" class="form-label">{{ __('room_types.status') }}</label>
                                <select id="room-type-status" name="status" class="form-select @error('status') is-invalid @enderror" aria-describedby="room-type-status-help" required><option value="active" @selected(old('status', 'active') === 'active')>{{ __('room_types.active') }}</option><option value="inactive" @selected(old('status') === 'inactive')>{{ __('room_types.inactive') }}</option></select>
                                <div id="room-type-status-help" class="form-text">{{ __('room_types.status_help') }}</div>
                                @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                        </div>
                    </div>
                </section>
                <details class="card border-0 shadow-sm" @if(count($oldAmenities) || $errors->has('amenities') || $errors->has('amenities.*')) open @endif>
                    <summary>{{ __('room_types.amenities') }} <span class="text-muted fw-normal small">({{ __('room_types.optional') }})</span></summary>
                    <div class="card-body p-4">
                        <p class="text-muted">{{ __('room_types.amenities_help') }}</p>
                        <div class="d-flex flex-wrap gap-2 mb-3"><button type="button" class="btn btn-sm btn-outline-secondary" id="selectAllAmenities">{{ __('room_types.select_all') }}</button><button type="button" class="btn btn-sm btn-outline-secondary" id="clearAmenities">{{ __('room_types.clear') }}</button></div>
                        <div class="amenities-grid">
                            @foreach($presetAmenities as $key => $value)
                                <div class="form-check"><input type="checkbox" name="amenities[]" value="{{ $value }}" id="amenity-{{ $key }}" class="form-check-input amenity-checkbox" @checked(in_array($value, $oldAmenities))><label for="amenity-{{ $key }}" class="form-check-label">{{ __('room_types.features.' . $key) }}</label></div>
                            @endforeach
                        </div>
                        <div class="border-top pt-3 mt-4">
                            <label for="customAmenityInput" class="form-label">{{ __('room_types.custom') }}</label>
                            <div class="input-group"><input id="customAmenityInput" type="text" maxlength="100" class="form-control" placeholder="{{ __('room_types.custom_hint') }}" aria-describedby="customAmenityFeedback"><button id="addCustomAmenityBtn" type="button" class="btn btn-outline-primary">{{ __('room_types.add_feature') }}</button></div>
                            <div id="customAmenityFeedback" class="form-text" role="status" aria-live="polite"></div>
                            <div id="customAmenitiesList" class="d-flex flex-wrap gap-2 mt-3">
                                @foreach($customAmenities as $custom)
                                    <span class="custom-amenity d-inline-flex align-items-center gap-2 border rounded px-2 py-1"><span>{{ $custom }}</span><input type="hidden" name="amenities[]" value="{{ $custom }}"><button type="button" class="btn-close small remove-custom-amenity" aria-label="{{ __('room_types.remove_feature', ['name' => $custom]) }}"></button></span>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </details>
            </div>
            <div class="col-lg-4">
                <section class="card border-0 shadow-sm">
                    <div class="card-body p-4">
                        <h5 class="fw-semibold mb-3">{{ __('room_types.photos') }} <span class="text-muted fw-normal small">({{ __('room_types.optional') }})</span></h5>
                        <p class="text-muted">{{ __('room_types.photos_help') }}</p>
                        <label for="imageInput" class="form-label">{{ __('room_types.choose_photos') }}</label>
                        <input id="imageInput" type="file" name="images[]" class="form-control @if($errors->has('images') || $errors->has('images.*')) is-invalid @endif" accept="image/jpeg,image/png,image/webp,image/gif" multiple aria-describedby="photo-help photo-feedback">
                        <div class="form-text" id="photo-help">{{ __('room_types.photo_limits') }}</div>
                        <div id="photo-feedback" class="text-danger small mt-2" role="status" aria-live="polite"></div>
                        @if($errors->has('images') || $errors->has('images.*'))<div class="text-danger small">{{ $errors->first('images') ?: $errors->first('images.*') }}</div>@endif
                        <p class="text-muted small mt-3">{{ __('room_types.cover_help') }}</p>
                        <div id="imagePreviewContainer" class="row g-2" aria-live="polite"></div>
                    </div>
                </section>
            </div>
        </div>
        <div class="form-footer d-flex justify-content-end flex-wrap gap-2 mt-4">
            <a href="{{ route('tenant.room-types.index') }}" class="btn btn-outline-secondary px-4">{{ __('room_types.cancel') }}</a>
            <button type="submit" class="btn btn-primary px-4">{{ __('room_types.save') }}</button>
        </div>
    </form>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const customInput = document.getElementById('customAmenityInput');
    const customList = document.getElementById('customAmenitiesList');
    const feedback = document.getElementById('customAmenityFeedback');
    document.getElementById('selectAllAmenities').addEventListener('click', () => document.querySelectorAll('.amenity-checkbox').forEach(box => box.checked = true));
    document.getElementById('clearAmenities').addEventListener('click', () => {
        document.querySelectorAll('.amenity-checkbox').forEach(box => box.checked = false);
        customList.replaceChildren();
        feedback.textContent = '';
    });
    function addCustomAmenity() {
        const value = customInput.value.trim();
        if (!value) { customInput.focus(); return; }
        const existing = Array.from(document.querySelectorAll('input[name="amenities[]"]')).find(input => input.value.toLowerCase() === value.toLowerCase());
        if (existing) {
            if (existing.type === 'checkbox') existing.checked = true;
            feedback.textContent = @js(__('room_types.already_added'));
            return;
        }
        const item = document.createElement('span');
        item.className = 'custom-amenity d-inline-flex align-items-center gap-2 border rounded px-2 py-1';
        const label = document.createElement('span');
        label.textContent = value;
        const hidden = document.createElement('input');
        hidden.type = 'hidden'; hidden.name = 'amenities[]'; hidden.value = value;
        const remove = document.createElement('button');
        remove.type = 'button'; remove.className = 'btn-close small remove-custom-amenity';
        remove.setAttribute('aria-label', @js(__('room_types.remove')) + ': ' + value);
        item.append(label, hidden, remove); customList.appendChild(item);
        customInput.value = ''; feedback.textContent = ''; customInput.focus();
    }
    document.getElementById('addCustomAmenityBtn').addEventListener('click', addCustomAmenity);
    customInput.addEventListener('keydown', event => { if (event.key === 'Enter') { event.preventDefault(); addCustomAmenity(); } });
    customList.addEventListener('click', event => { const button = event.target.closest('.remove-custom-amenity'); if (button) button.closest('.custom-amenity').remove(); });

    const imageInput = document.getElementById('imageInput');
    const preview = document.getElementById('imagePreviewContainer');
    const photoFeedback = document.getElementById('photo-feedback');
    let previewUrls = [];
    function releasePreviews() { previewUrls.forEach(url => URL.revokeObjectURL(url)); previewUrls = []; }
    imageInput.addEventListener('change', function () {
        releasePreviews(); preview.replaceChildren(); photoFeedback.textContent = ''; imageInput.setCustomValidity('');
        const files = Array.from(this.files);
        const invalid = files.some(file => !['image/jpeg', 'image/png', 'image/webp', 'image/gif'].includes(file.type) || file.size > 5 * 1024 * 1024);
        if (invalid) {
            const message = @js(__('room_types.invalid_photo'));
            photoFeedback.textContent = message; imageInput.setCustomValidity(message); imageInput.reportValidity(); return;
        }
        files.forEach((file, index) => {
            const column = document.createElement('div'); column.className = 'col-6 photo-preview';
            const image = document.createElement('img'); const url = URL.createObjectURL(file); previewUrls.push(url);
            image.src = url; image.alt = file.name; column.appendChild(image);
            if (index === 0) { const badge = document.createElement('span'); badge.className = 'badge bg-primary'; badge.textContent = @js(__('room_types.cover')); column.appendChild(badge); }
            preview.appendChild(column);
        });
    });
    window.addEventListener('pagehide', releasePreviews);
});
</script>
@endpush
@endsection
