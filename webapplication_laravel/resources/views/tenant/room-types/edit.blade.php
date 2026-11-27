@extends('layouts.business')

@section('title', 'Edit Room Type')

@section('content')
<style>
    :root {
        --primary-blue: #1264f4;
        --primary-blue-hover: #0b4fc4;
        --card-border: #e2e8f0;
    }

    .amenity-card {
        cursor: pointer;
        border: 1.5px solid var(--card-border);
        border-radius: 12px;
        padding: 12px 14px;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        user-select: none;
        background: #ffffff;
    }
    html[data-bs-theme="dark"] .amenity-card {
        background: #1e293b;
        border-color: #334155;
        color: #e2e8f0;
    }
    .amenity-card:hover {
        border-color: var(--primary-blue);
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(18, 100, 244, 0.08);
    }
    .amenity-checkbox:checked + .amenity-card {
        border-color: var(--primary-blue);
        background: linear-gradient(135deg, #eff6ff 0%, #dbeafe 100%);
        color: var(--primary-blue);
        font-weight: 600;
        box-shadow: 0 0 0 1px var(--primary-blue);
    }
    html[data-bs-theme="dark"] .amenity-checkbox:checked + .amenity-card {
        background: linear-gradient(135deg, #1e3a8a 0%, #1e293b 100%);
        color: #93c5fd;
    }

    /* Drag & Drop Upload Zone */
    .dropzone-box {
        border: 2px dashed #cbd5e1;
        border-radius: 14px;
        padding: 24px;
        text-align: center;
        background: #f8fafc;
        cursor: pointer;
        transition: all 0.2s ease;
    }
    html[data-bs-theme="dark"] .dropzone-box {
        background: #0f172a;
        border-color: #334155;
    }
    .dropzone-box:hover, .dropzone-box.dragover {
        border-color: var(--primary-blue);
        background: #eff6ff;
    }
    html[data-bs-theme="dark"] .dropzone-box:hover {
        background: #1e293b;
    }

    /* Existing Photos Grid */
    .photo-grid-item {
        position: relative;
        border-radius: 12px;
        overflow: hidden;
        aspect-ratio: 4/3;
        border: 1px solid var(--card-border);
        box-shadow: 0 2px 6px rgba(0,0,0,0.06);
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    .photo-grid-item:hover {
        transform: scale(1.02);
        box-shadow: 0 6px 16px rgba(0,0,0,0.12);
    }
    .photo-grid-item img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }
    .photo-badge-cover {
        position: absolute;
        top: 8px;
        left: 8px;
        background: rgba(18, 100, 244, 0.9);
        color: #ffffff;
        font-size: 10px;
        font-weight: 700;
        padding: 3px 8px;
        border-radius: 20px;
        backdrop-filter: blur(4px);
    }
    .photo-delete-checkbox {
        position: absolute;
        bottom: 0;
        left: 0;
        right: 0;
        background: rgba(15, 23, 42, 0.85);
        backdrop-filter: blur(4px);
        padding: 6px 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 6px;
        color: #ef4444;
        font-size: 12px;
        font-weight: 600;
        transition: background 0.2s ease;
    }
    .photo-delete-checkbox:hover {
        background: rgba(220, 38, 38, 0.95);
        color: white;
    }
</style>

<div class="container-fluid">

    <!-- Header & Action Bar -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill fw-bold">Code: {{ $roomType->code }}</span>
                    @if($roomType->status == 'active')
                        <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill fw-bold">Active</span>
                    @else
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill fw-bold">Inactive</span>
                    @endif
                </div>
                <h3 class="fw-extrabold mb-0" style="letter-spacing: -0.5px;">Edit Room Type: {{ $roomType->name }}</h3>
                <p class="text-muted mb-0 small">Update room configurations, pricing, photo gallery, and features.</p>
            </div>
            <div class="d-flex align-items-center gap-2">
                <a href="{{ route('tenant.room-types.index') }}" class="btn btn-outline-secondary px-4 py-2 fw-bold rounded-3" style="font-size: 0.88rem;">
                    <i class="bi bi-arrow-left me-1"></i> Back to Room Types
                </a>
            </div>
        </div>
    </div>

    <!-- Main Edit Form -->
    <form action="{{ route('tenant.room-types.update', $roomType->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-4">
            
            <!-- Left Column: Details & Amenities -->
            <div class="col-lg-8">
                
                <!-- Basic Details Card -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0">
                        <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-sliders text-primary"></i> Basic Configurations
                        </h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">

                            <!-- Name -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">Room Type Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" class="form-control form-control-lg @error('name') is-invalid @enderror" value="{{ old('name', $roomType->name) }}" required placeholder="e.g. Deluxe Suite" style="font-size: 0.95rem; border-radius: 10px;">
                                @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Code -->
                            <div class="col-md-6">
                                <label class="form-label small text-muted text-uppercase fw-bold">Room Type Code / Abbreviation <span class="text-danger">*</span></label>
                                <input type="text" name="code" class="form-control form-control-lg @error('code') is-invalid @enderror" value="{{ old('code', $roomType->code) }}" required placeholder="e.g. DLX-STE" style="font-size: 0.95rem; border-radius: 10px;">
                                @error('code')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Capacity -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Max Capacity (Guests) <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0" style="border-radius: 10px 0 0 10px;"><i class="bi bi-people text-muted"></i></span>
                                    <input type="number" name="capacity" class="form-control form-control-lg border-start-0 @error('capacity') is-invalid @enderror" value="{{ old('capacity', $roomType->capacity) }}" required min="1" placeholder="2" style="font-size: 0.95rem; border-radius: 0 10px 10px 0;">
                                </div>
                                @error('capacity')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Base Price -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Base Price per Night <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light border-end-0" style="border-radius: 10px 0 0 10px;"><i class="bi bi-cash-stack text-muted"></i></span>
                                    <input type="number" step="0.01" name="base_price" class="form-control form-control-lg border-start-0 @error('base_price') is-invalid @enderror" value="{{ old('base_price', $roomType->base_price) }}" required placeholder="50000" style="font-size: 0.95rem; border-radius: 0 10px 10px 0;">
                                </div>
                                @error('base_price')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Status -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select form-select-lg @error('status') is-invalid @enderror" required style="font-size: 0.95rem; border-radius: 10px;">
                                    <option value="active" {{ old('status', $roomType->status) == 'active' ? 'selected' : '' }}>Active</option>
                                    <option value="inactive" {{ old('status', $roomType->status) == 'inactive' ? 'selected' : '' }}>Inactive</option>
                                </select>
                                @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Description -->
                            <div class="col-12">
                                <label class="form-label small text-muted text-uppercase fw-bold">Description & Special Highlights</label>
                                <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3" placeholder="Describe room size, bed configuration, view type, and key selling points..." style="border-radius: 10px;">{{ old('description', $roomType->description) }}</textarea>
                                @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                        </div>
                    </div>
                </div>

                <!-- Amenities & Room Features Card -->
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center flex-wrap gap-2">
                        <div>
                            <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                                <i class="bi bi-stars text-warning"></i> Amenities & Room Features
                            </h5>
                            <small class="text-muted">Select all amenities and perks included with this room type</small>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold" onclick="selectStandardAmenities()">
                                <i class="bi bi-star-fill me-1"></i> Standard Pack
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-success rounded-pill px-3 fw-bold" onclick="selectAllAmenities(true)">
                                <i class="bi bi-check-all me-1"></i> Select All
                            </button>
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" onclick="selectAllAmenities(false)">
                                Clear All
                            </button>
                        </div>
                    </div>
                    <div class="card-body p-4">
                        
                        @php
                            $presetAmenities = [
                                ['name' => 'Free High-Speed Wi-Fi', 'icon' => 'bi-wifi'],
                                ['name' => 'Air Conditioning (AC)', 'icon' => 'bi-snow'],
                                ['name' => 'Smart Flat TV', 'icon' => 'bi-tv'],
                                ['name' => 'Hot & Cold Shower', 'icon' => 'bi-droplet-fill'],
                                ['name' => 'Complementary Breakfast', 'icon' => 'bi-cup-hot-fill'],
                                ['name' => 'Balcony / Sea View', 'icon' => 'bi-sun-fill'],
                                ['name' => 'King Size Bed', 'icon' => 'bi-heart-fill'],
                                ['name' => 'In-Room Safe Vault', 'icon' => 'bi-shield-lock-fill'],
                                ['name' => 'Mini Bar & Refrigerator', 'icon' => 'bi-cup-straw'],
                                ['name' => 'Work Desk & Ergonomic Chair', 'icon' => 'bi-laptop'],
                                ['name' => '24/7 Room Service', 'icon' => 'bi-bell-fill'],
                                ['name' => 'Jacuzzi & Bathtub', 'icon' => 'bi-water'],
                                ['name' => 'Iron & Ironing Board', 'icon' => 'bi-house-heart'],
                                ['name' => 'Tea & Coffee Station', 'icon' => 'bi-mug-fill'],
                                ['name' => 'Hair Dryer & Toiletries', 'icon' => 'bi-scissors'],
                                ['name' => 'Soundproof Windows', 'icon' => 'bi-volume-mute-fill'],
                                ['name' => 'Keyless Card Access', 'icon' => 'bi-key-fill'],
                                ['name' => 'Bathrobes & Slippers', 'icon' => 'bi-person-badge-fill'],
                                ['name' => 'Welcome Drinks & Fruits', 'icon' => 'bi-bag-heart-fill'],
                                ['name' => 'Private Swimming Pool', 'icon' => 'bi-water'],
                                ['name' => 'Living Room Sofa Lounge', 'icon' => 'bi-lamp-fill'],
                                ['name' => 'Blackout Curtains', 'icon' => 'bi-moon-stars-fill'],
                                ['name' => 'Intercom Telephone', 'icon' => 'bi-telephone-fill'],
                                ['name' => 'Ceiling Fan', 'icon' => 'bi-fan'],
                            ];
                            $currentAmenities = old('amenities', $roomType->amenities ?? []);
                        @endphp

                        <div class="row g-2 mb-4">
                            @foreach($presetAmenities as $index => $item)
                            <div class="col-6 col-sm-4 col-md-3">
                                <input type="checkbox" name="amenities[]" value="{{ $item['name'] }}" id="amenity_{{ $index }}" class="d-none amenity-checkbox" {{ in_array($item['name'], $currentAmenities) ? 'checked' : '' }}>
                                <label for="amenity_{{ $index }}" class="amenity-card d-flex align-items-center gap-2 w-100 mb-0">
                                    <i class="bi {{ $item['icon'] }} fs-5"></i>
                                    <span class="small">{{ $item['name'] }}</span>
                                </label>
                            </div>
                            @endforeach
                        </div>

                        <!-- Custom Amenity Input -->
                        <div class="border-top pt-3">
                            <label class="form-label small text-muted text-uppercase fw-bold mb-2">Add Custom Feature / Detail</label>
                            <div class="input-group" style="max-width: 520px;">
                                <input type="text" id="customAmenityInput" class="form-control" placeholder="e.g. Ocean View, Private Pool, Nespresso Machine" style="border-radius: 10px 0 0 10px;">
                                <button type="button" id="addCustomAmenityBtn" class="btn btn-primary fw-bold px-4" style="background-color: var(--primary-blue); border-color: var(--primary-blue); border-radius: 0 10px 10px 0;">
                                    <i class="bi bi-plus-lg me-1"></i> Add
                                </button>
                            </div>
                            <div id="customAmenitiesList" class="d-flex flex-wrap gap-2 mt-3">
                                @foreach($currentAmenities as $custom)
                                    @if(!in_array($custom, array_column($presetAmenities, 'name')))
                                    <span class="badge bg-secondary-subtle text-secondary border px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2">
                                        <i class="bi bi-check2-circle text-primary"></i> {{ $custom }}
                                        <input type="hidden" name="amenities[]" value="{{ $custom }}">
                                        <i class="bi bi-x-circle-fill text-danger cursor-pointer" style="cursor:pointer;" onclick="this.parentElement.remove()"></i>
                                    </span>
                                    @endif
                                @endforeach
                            </div>
                        </div>

                    </div>
                </div>
            </div>

            <!-- Right Column: Photo Gallery Management -->
            <div class="col-lg-4">
                
                <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                    <div class="card-header bg-transparent border-0 pt-4 px-4 pb-0 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-images text-primary"></i> Photo Gallery
                        </h5>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2.5 py-1 fw-bold">
                            {{ count($roomType->images ?? []) }} Uploaded
                        </span>
                    </div>
                    <div class="card-body p-4">
                        
                        <!-- Existing Uploaded Photos -->
                        @if(!empty($roomType->images) && is_array($roomType->images) && count($roomType->images) > 0)
                        <div class="mb-4">
                            <label class="form-label small text-muted text-uppercase fw-bold mb-2">Existing Photos (Check to Delete)</label>
                            <div class="row g-2">
                                @foreach($roomType->images as $img)
                                @php
                                    $imgUrl = str_starts_with($img, 'http') ? $img : asset('storage/' . $img);
                                @endphp
                                <div class="col-6">
                                    <div class="photo-grid-item">
                                        <img src="{{ $imgUrl }}" alt="Room Photo">
                                        @if($loop->first)
                                            <span class="photo-badge-cover"><i class="bi bi-star-fill me-1"></i> Cover</span>
                                        @endif
                                        <label class="photo-delete-checkbox" for="remove_img_{{ $loop->index }}" style="cursor: pointer;">
                                            <input class="form-check-input mt-0 me-1" type="checkbox" name="remove_images[]" value="{{ $img }}" id="remove_img_{{ $loop->index }}">
                                            <span>Delete</span>
                                        </label>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @else
                        <div class="text-center py-4 text-muted bg-light rounded-3 mb-4 border border-dashed">
                            <i class="bi bi-image fs-1 opacity-25 d-block mb-2"></i>
                            <p class="small mb-0">No photos uploaded for this room type yet.</p>
                        </div>
                        @endif

                        <!-- Upload Dropzone / Multi-File Input -->
                        <div class="mb-3">
                            <label class="form-label small text-muted text-uppercase fw-bold">Add New / Extra Photos</label>
                            
                            <div class="dropzone-box" onclick="document.getElementById('imageInput').click()" id="dropzoneBox">
                                <i class="bi bi-cloud-arrow-up fs-1 text-primary d-block mb-2"></i>
                                <h6 class="fw-bold mb-1">Click or Drag & Drop Photos</h6>
                                <p class="text-muted small mb-0">Upload 1 or multiple photos (JPG, PNG, WEBP)</p>
                                <input type="file" name="images[]" id="imageInput" class="d-none" multiple accept="image/*">
                            </div>
                        </div>

                        <!-- Live Upload Preview Grid -->
                        <div id="imagePreviewSection" class="d-none mt-3">
                            <label class="form-label small text-muted text-uppercase fw-bold mb-2">Selected New Photos Preview:</label>
                            <div id="imagePreviewContainer" class="row g-2"></div>
                        </div>

                    </div>
                </div>

                <!-- Submit Button Card -->
                <div class="card border-0 shadow-sm" style="border-radius: 14px;">
                    <div class="card-body p-4">
                        <button type="submit" class="btn btn-primary w-100 py-3 fw-bold rounded-3 fs-6 d-flex align-items-center justify-content-center gap-2" style="background-color: var(--primary-blue); border-color: var(--primary-blue);">
                            <i class="bi bi-check-circle-fill fs-5"></i> Update Room Type
                        </button>
                    </div>
                </div>

            </div>

        </div>
    </form>

</div>

<script>
function selectAllAmenities(check) {
    const checkboxes = document.querySelectorAll('.amenity-checkbox');
    checkboxes.forEach(cb => cb.checked = check);
}

function selectStandardAmenities() {
    const standard = [
        'Free High-Speed Wi-Fi',
        'Air Conditioning (AC)',
        'Smart Flat TV',
        'Hot & Cold Shower',
        'In-Room Safe Vault',
        'Complementary Breakfast',
        'Tea & Coffee Station',
        'Hair Dryer & Toiletries'
    ];
    const checkboxes = document.querySelectorAll('.amenity-checkbox');
    checkboxes.forEach(cb => {
        cb.checked = standard.includes(cb.value);
    });
}

document.addEventListener('DOMContentLoaded', function() {
    // Custom Amenity Handler
    const customInput = document.getElementById('customAmenityInput');
    const addBtn = document.getElementById('addCustomAmenityBtn');
    const customList = document.getElementById('customAmenitiesList');

    function addCustomAmenity() {
        const val = customInput.value.trim();
        if (!val) return;

        const existing = Array.from(document.querySelectorAll('input[name="amenities[]"]')).map(el => el.value.toLowerCase());
        if (existing.includes(val.toLowerCase())) {
            alert('This amenity has already been added.');
            customInput.value = '';
            return;
        }

        const pill = document.createElement('span');
        pill.className = 'badge bg-secondary-subtle text-secondary border px-3 py-2 rounded-pill d-inline-flex align-items-center gap-2';
        pill.innerHTML = `<i class="bi bi-check2-circle text-primary"></i> ${val}
            <input type="hidden" name="amenities[]" value="${val}">
            <i class="bi bi-x-circle-fill text-danger cursor-pointer" style="cursor:pointer;" onclick="this.parentElement.remove()"></i>`;
        
        customList.appendChild(pill);
        customInput.value = '';
    }

    addBtn.addEventListener('click', addCustomAmenity);
    customInput.addEventListener('keypress', function(e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            addCustomAmenity();
        }
    });

    // Drag & Drop & File Preview Handler
    const imageInput = document.getElementById('imageInput');
    const previewSection = document.getElementById('imagePreviewSection');
    const previewContainer = document.getElementById('imagePreviewContainer');
    const dropzoneBox = document.getElementById('dropzoneBox');

    ['dragenter', 'dragover'].forEach(eventName => {
        dropzoneBox.addEventListener(eventName, (e) => {
            e.preventDefault();
            dropzoneBox.classList.add('dragover');
        }, false);
    });

    ['dragleave', 'drop'].forEach(eventName => {
        dropzoneBox.addEventListener(eventName, (e) => {
            e.preventDefault();
            dropzoneBox.classList.remove('dragover');
        }, false);
    });

    dropzoneBox.addEventListener('drop', (e) => {
        const dt = e.dataTransfer;
        const files = dt.files;
        imageInput.files = files;
        handleFiles(files);
    });

    imageInput.addEventListener('change', function() {
        handleFiles(this.files);
    });

    function handleFiles(files) {
        previewContainer.innerHTML = '';
        if (files && files.length > 0) {
            previewSection.classList.remove('d-none');
            Array.from(files).forEach(file => {
                const reader = new FileReader();
                reader.onload = function(e) {
                    const col = document.createElement('div');
                    col.className = 'col-6';
                    col.innerHTML = `
                        <div class="photo-grid-item">
                            <img src="${e.target.result}" alt="Preview">
                            <span class="photo-badge-cover" style="background: rgba(16, 185, 129, 0.9);">New</span>
                        </div>`;
                    previewContainer.appendChild(col);
                };
                reader.readAsDataURL(file);
            });
        } else {
            previewSection.classList.add('d-none');
        }
    }
});
</script>
@endsection
