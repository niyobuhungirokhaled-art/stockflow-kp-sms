@extends('layouts.business')

@section('title', __('messages.edit_product') . ': ' . $product->name)

@section('content')
<div class="container-fluid px-0">
    <!-- Header Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div>
                <h3 class="mb-1 fw-extrabold" style="letter-spacing: -0.5px;">{{ isset($isFoodMenu) && $isFoodMenu ? 'Edit Food Item' : __('messages.edit_product') }}</h3>
                <p class="text-muted mb-0 small">{{ __('messages.update_details_for') }} <strong>{{ $product->name }}</strong>.</p>
            </div>

            <div class="d-flex align-items-center gap-2">
                <a href="{{ isset($isFoodMenu) && $isFoodMenu ? route('tenant.food.index', ['branch_id' => $product->branch_id]) : route('tenant.inventory.index', ['branch_id' => $product->branch_id]) }}"
                    class="btn btn-outline-secondary d-flex align-items-center gap-2 px-3 py-2 fw-semibold bg-white text-dark border-secondary-subtle rounded-pill" style="font-size: 0.88rem;">
                    <i class="bi bi-arrow-left"></i> {{ isset($isFoodMenu) && $isFoodMenu ? 'Back to Food Menu' : __('messages.back_to_inventory') }}
                </a>
            </div>
        </div>
    </div>

    <!-- Main Full-Width Form -->
    <form action="{{ route('tenant.products.update', $product->id) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @if(isset($isFoodMenu) && $isFoodMenu)
        <input type="hidden" name="redirect_route" value="tenant.food.index">
        @endif

        <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
            <div class="card-body p-4">
                <h5 class="fw-bold mb-4 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                    <i class="bi bi-info-circle text-primary"></i> Product Information & Pricing
                </h5>

                <div class="row g-4">
                    <!-- Product Name -->
                    <div class="col-md-12">
                        <label class="form-label fw-bold text-dark small">{{ __('messages.product_name') }} <span class="text-danger">*</span></label>
                        <input type="text"
                            name="name"
                            class="form-control @error('name') is-invalid @enderror"
                            value="{{ old('name', $product->name) }}"
                            placeholder="{{ __('messages.enter_product_name') }}"
                            required
                            style="font-size: 0.88rem; border-radius: 8px;">
                        @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if(!isset($isFoodMenu) || !$isFoodMenu)
                    <!-- Branch -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">{{ __('messages.branch') }} <span class="text-danger">*</span></label>
                        <select name="branch_id" class="form-select @error('branch_id') is-invalid @enderror" style="font-size: 0.88rem; border-radius: 8px;">
                            <option value="">{{ __('messages.select_branch') }}</option>
                            @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ old('branch_id', $product->branch_id) == $branch->id ? 'selected' : '' }}>
                                {{ $branch->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('branch_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    @else
                    <input type="hidden" name="branch_id" value="{{ $product->branch_id }}">
                    @endif

                    @if(!isset($isFoodMenu) || !$isFoodMenu)
                    <!-- SKU / Barcode -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">{{ __('messages.sku_barcode') }}</label>
                        <input type="text"
                            name="sku"
                            class="form-control bg-light @error('sku') is-invalid @enderror"
                            value="{{ old('sku', $product->sku) }}"
                            placeholder="Automatically generated"
                            style="font-size: 0.88rem; border-radius: 8px;"
                            readonly>
                        @error('sku')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <!-- Barcode -->
                    <div class="col-md-6">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <label class="form-label fw-bold text-dark small mb-0">Barcode</label>
                            <button type="button" class="btn btn-link p-0 text-decoration-none small fw-semibold" id="focus_barcode_scanner" style="font-size: 12.5px; color: #1264f4;">
                                <i class="bi bi-upc-scan"></i> Scan barcode
                            </button>
                        </div>
                        <div class="input-group">
                            <span class="input-group-text bg-light"><i class="bi bi-upc-scan"></i></span>
                            <input type="text"
                                name="barcode"
                                id="barcode_input"
                                class="form-control @error('barcode') is-invalid @enderror"
                                value="{{ old('barcode', $product->barcode) }}"
                                placeholder="Scan with external scanner or enter barcode"
                                autocomplete="off"
                                inputmode="none"
                                style="font-size: 0.88rem; border-radius: 0 8px 8px 0;">
                        </div>
                        <div class="form-text">Click Scan barcode, then scan the item. The scanner input will replace this product barcode.</div>
                        @error('barcode')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>
                    @endif

                    <!-- Category -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">{{ __('messages.category') }} <span class="text-danger">*</span></label>
                        <select name="category_id" class="form-select select2 @error('category_id') is-invalid @enderror">
                            <option value="">{{ __('messages.select_category') }}</option>
                            @foreach($categories as $category)
                            <option value="{{ $category->id }}" {{ old('category_id', $product->category_id) == $category->id ? 'selected' : '' }}>
                                {{ $category->name }}
                            </option>
                            @endforeach
                        </select>
                        @error('category_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @include('tenant.products.partials.measurement')

                    @if(!isset($isFoodMenu) || !$isFoodMenu)
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small mb-1">{{ __('product_units.stock_alert') }}</label>
                        <input type="number" step="0.001" name="stock_alert_level"
                            class="form-control @error('stock_alert_level') is-invalid @enderror"
                            value="{{ old('stock_alert_level', $product->stock_alert_level) }}"
                            placeholder="5" style="font-size: 0.88rem; border-radius: 8px;">
                        @include('tenant.products.partials.stock-unit', ['quantityField' => 'stock_alert_level'])
                        @error('stock_alert_level')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>
                    @else
                    <input type="hidden" name="stock_alert_level" value="{{ $product->stock_alert_level }}">
                    @endif

                    <!-- Status -->
                    <div class="col-md-6">
                        <label class="form-label fw-bold text-dark small">{{ __('messages.status') }}</label>
                        <select name="status" class="form-select @error('status') is-invalid @enderror" style="font-size: 0.88rem; border-radius: 8px;">
                            <option value="active" {{ old('status', $product->status) == 'active' ? 'selected' : '' }}>{{ __('messages.active') }}</option>
                            <option value="inactive" {{ old('status', $product->status) == 'inactive' ? 'selected' : '' }}>{{ __('messages.inactive') }}</option>
                        </select>
                        @error('status')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @if(!isset($isFoodMenu) || !$isFoodMenu)
                    <div class="col-lg-6 service-hide-field">
                        <label class="form-label fw-bold text-dark small">{{ __('messages.buy_price') }} (latest active batch) <span class="text-muted fw-normal small" data-stock-price-unit></span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted small">{{ business_setting('currency', 'TZS') }}</span>
                            <input type="number"
                                step="0.01"
                                id="buy_price"
                                class="form-control text-end"
                                value="{{ $product->active_batch_buy_price }}"
                                readonly
                                style="font-size: 0.88rem;">
                        </div>
                    </div>
                    @else
                    <input type="hidden" id="buy_price" value="{{ $product->buy_price ?? 0 }}">
                    @endif

                    <div class="col-lg-6">
                        <label class="form-label fw-bold text-dark small"><span @if(empty($isFoodMenu)) data-base-price-label="sell" @endif>{{ isset($isFoodMenu) && $isFoodMenu ? 'Food Price' : __('messages.sell_price') }}</span> <span class="text-muted fw-normal small" data-stock-price-unit></span> <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <span class="input-group-text bg-light text-muted small">{{ business_setting('currency', 'TZS') }}</span>
                            <input type="number"
                                step="0.01"
                                name="sell_price"
                                id="sell_price"
                                aria-describedby="sell_price_unit_info"
                                class="form-control @error('sell_price') is-invalid @enderror text-end"
                                value="{{ old('sell_price', $product->sell_price) }}"
                                placeholder="0.00"
                                required
                                style="font-size: 0.88rem;">
                        </div>
                        <div class="form-text" id="sell_price_unit_info" aria-live="polite"></div>
                        @error('sell_price')
                        <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    @if(!isset($isFoodMenu) || !$isFoodMenu)
                    <div class="col-md-12 service-hide-field" id="profit_margin_container">
                        <div class="alert alert-light border mb-0 p-3" style="border-radius: 10px;">
                            <div class="row g-3 text-center">
                                <div class="col-6 col-md-4">
                                    <small class="text-muted d-block"><span id="profit_unit_label">{{ __('messages.profit_per_unit') }}</span></small>
                                    <strong id="profit_preview" class="text-success fs-6">0.00</strong>
                                </div>
                                <div class="col-6 col-md-4">
                                    <small class="text-muted d-block">{{ __('product_units.gross_margin') }}</small>
                                    <strong id="margin_preview" class="fs-6">0%</strong>
                                </div>
                                <div class="col-12 col-md-4">
                                    <small class="text-muted d-block">{{ __('product_units.markup') }}</small>
                                    <strong id="markup_preview" class="fs-6">—</strong>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <div class="col-md-12">
                        <label class="form-label fw-bold text-dark small">{{ isset($isFoodMenu) && $isFoodMenu ? 'Food Description / Ingredients' : __('messages.description') }}</label>
                        <textarea name="description"
                            rows="3"
                            class="form-control @error('description') is-invalid @enderror"
                            placeholder="{{ isset($isFoodMenu) && $isFoodMenu ? 'E.g., Beef patty, cheddar cheese, lettuce, tomato, special sauce' : __('messages.enter_description') }}"
                            style="font-size: 0.88rem; border-radius: 8px;">{{ old('description', $product->description) }}</textarea>
                        @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    @include('tenant.products.partials.serial-tracking')
                    @if(isset($isFoodMenu) && $isFoodMenu)
                    <input type="hidden" name="is_service" value="1">
                    @else
                    <!-- Service Flag -->
                    <div class="col-md-12">
                        <div class="form-check form-switch p-0 ps-5">
                            <input class="form-check-input"
                                type="checkbox"
                                value="1"
                                name="is_service"
                                id="is_service"
                                role="switch"
                                {{ old('is_service', $product->is_service) ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold text-dark small" for="is_service">
                                {{ __('messages.is_service') }}
                            </label>
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <div class="row g-4">
            <!-- Product Image Section (Full Width layout) -->
            <div class="col-md-6">
                <div class="card border-0 shadow-sm mb-4 h-100" style="border-radius: 14px;">
                    <div class="card-body p-4">
                        <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                            <i class="bi bi-image text-primary"></i> {{ __('messages.product_image') }}
                        </h5>

                        @if($product->galleryImages->isNotEmpty())
                        <div class="mb-3">
                            <div class="small fw-semibold mb-2">Product gallery</div>
                            <div class="d-flex flex-wrap gap-2">
                                @foreach($product->galleryImages as $galleryImage)
                                    <a href="{{ Storage::disk('public')->url($galleryImage->path) }}" target="_blank" rel="noopener">
                                        <img src="{{ Storage::disk('public')->url($galleryImage->path) }}" alt="{{ $product->name }} — gallery {{ $galleryImage->position }}" width="68" height="68" loading="lazy" class="border rounded" style="object-fit: contain;">
                                    </a>
                                @endforeach
                            </div>
                        </div>
                        @endif
                        <!-- Drag & Drop Zone -->
                        <div id="drop_zone" class="image-drop-zone text-center p-4 rounded-4 position-relative d-flex flex-column align-items-center justify-content-center"
                             style="border: 2px dashed #cbd5e1; background-color: #f8fafc; transition: all 0.25s ease; min-height: 220px; cursor: pointer;">
                            
                            <input type="file"
                                name="image"
                                id="image_input"
                                class="position-absolute w-100 h-100 top-0 start-0 opacity-0 cursor-pointer @error('image') is-invalid @enderror"
                                accept="image/*"
                                style="cursor: pointer; z-index: 10;">

                            <!-- Default Dropzone Prompt -->
                            <div id="drop_zone_prompt" class="{{ $product->image ? 'd-none' : '' }} d-flex flex-column align-items-center justify-content-center py-2">
                                <div class="rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 54px; height: 54px; background-color: #edf4ff; color: #1264f4;">
                                    <i class="bi bi-cloud-arrow-up fs-2"></i>
                                </div>
                                <h6 class="fw-bold text-dark mb-1" style="font-size: 14px;">Drag & drop image here</h6>
                                <p class="text-muted small mb-2" style="font-size: 12px;">or <span class="text-primary fw-semibold">click to browse</span></p>
                                <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill" style="font-size: 10.5px;">JPG, JPEG, PNG, WebP, GIF, BMP, AVIF, ICO, TIFF, HEIC/HEIF (Max 5MB)</span>
                            </div>

                            <!-- Preview Container -->
                            <div id="preview_container" class="{{ $product->image ? '' : 'd-none' }} position-relative w-100 text-center py-2" style="z-index: 20;">
                                <img id="image_preview"
                                    src="{{ $product->image ? asset('storage/' . $product->image) : '#' }}"
                                    alt="Preview"
                                    class="img-fluid rounded-3 border shadow-sm"
                                    style="max-height: 200px; object-fit: contain; background: #fff;">
                                <div class="mt-3 d-flex align-items-center justify-content-center gap-2">
                                    <span id="file_name_badge" class="badge bg-dark text-white px-3 py-1.5 rounded-pill small fw-normal text-truncate" style="max-width: 180px;">
                                        {{ $product->image ? 'Current Image' : '' }}
                                    </span>
                                    <button type="button" id="remove_image_btn" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1 d-flex align-items-center gap-1" style="font-size: 12px;">
                                        <i class="bi bi-trash"></i> Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                        @error('image')
                        <div class="text-danger small mt-2">{{ $message }}</div>
                        @enderror
                    </div>
                </div>
            </div>

            <!-- Actions Card -->
            <div class="col-md-6">
                <div class="card border-0 shadow-sm mb-4 h-100" style="border-radius: 12px;">
                    <div class="card-body p-4 d-flex flex-column justify-content-center">
                        <h5 class="fw-bold mb-4 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                            <i class="bi bi-arrow-right-circle text-primary"></i> Save Changes
                        </h5>
                        <p class="text-muted small mb-4">Please verify all product fields are filled correctly before updating. This will update the inventory metrics instantly.</p>

                        <div class="d-flex flex-column gap-2">
                            <button type="submit" class="btn btn-primary py-2.5 fw-bold rounded-3 shadow-sm d-flex align-items-center justify-content-center gap-2">
                                <i class="bi bi-check-circle-fill"></i> {{ isset($isFoodMenu) && $isFoodMenu ? 'Update Food' : __('messages.update_product') }}
                            </button>

                            <a href="{{ isset($isFoodMenu) && $isFoodMenu ? route('tenant.food.index', ['branch_id' => $product->branch_id]) : route('tenant.inventory.index', ['branch_id' => $product->branch_id]) }}"
                                class="btn btn-light py-2.5 fw-semibold rounded-3 text-secondary">
                                {{ __('messages.cancel') }}
                            </a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>

@endsection

@push('scripts')
<script>
    function toggleServiceFields() {
        const isServiceChecked = $('#is_service').is(':checked');
        if (isServiceChecked) {
            $('.service-hide-field').addClass('d-none');
            const buyInput = document.getElementById('buy_price');
            if (buyInput && (!buyInput.value || buyInput.value === '')) {
                buyInput.value = '0';
            }
        } else {
            $('.service-hide-field').removeClass('d-none');
        }
    }

    $(document).ready(function() {
        if ($.fn.select2) {
            $('.select2').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Select option'
            });
        }

        // SKU Auto-generation (if empty)
        const skuInput = document.querySelector('input[name="sku"]');
        if (skuInput && !skuInput.value) {
            const randomStr = Math.random().toString(36).substring(2, 8).toUpperCase();
            skuInput.value = 'SKU-' + randomStr;
        }

        $('#is_service').on('change', toggleServiceFields);
        toggleServiceFields();

        updatePreview();
    });

    @include('tenant.products.partials.price-preview-script')

    const buyPrice = document.getElementById('buy_price');
    const sellPrice = document.getElementById('sell_price');

    if (buyPrice) buyPrice.addEventListener('input', updatePreview);
    if (sellPrice) sellPrice.addEventListener('input', updatePreview);

    const barcodeInput = document.getElementById('barcode_input');
    const focusBarcodeScanner = document.getElementById('focus_barcode_scanner');

    if (focusBarcodeScanner && barcodeInput) {
        focusBarcodeScanner.addEventListener('click', function() {
            barcodeInput.focus();
            barcodeInput.select();
        });
    }

    if (barcodeInput) {
        barcodeInput.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') {
                e.preventDefault();
                this.value = this.value.trim();

                const nameInput = document.querySelector('input[name="name"]');
                if (nameInput && !nameInput.value.trim()) {
                    nameInput.focus();
                }
            }
        });

        barcodeInput.addEventListener('blur', function() {
            this.value = this.value.trim();
        });
    }

    // Drag & Drop Image Handling
    const dropZone = document.getElementById('drop_zone');
    const imageInput = document.getElementById('image_input');
    const dropPrompt = document.getElementById('drop_zone_prompt');
    const previewContainer = document.getElementById('preview_container');
    const imagePreview = document.getElementById('image_preview');
    const fileNameBadge = document.getElementById('file_name_badge');
    const removeImageBtn = document.getElementById('remove_image_btn');

    function handleFile(file) {
        if (file && file.type.startsWith('image/')) {
            const reader = new FileReader();
            reader.onload = function(e) {
                imagePreview.src = e.target.result;
                if (dropPrompt) dropPrompt.classList.add('d-none');
                if (previewContainer) previewContainer.classList.remove('d-none');
                if (fileNameBadge) fileNameBadge.innerText = file.name;
            };
            reader.readAsDataURL(file);
        }
    }

    if (imageInput) {
        imageInput.addEventListener('change', function() {
            if (this.files && this.files[0]) {
                handleFile(this.files[0]);
            }
        });
    }

    if (dropZone) {
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.add('dragover');
            }, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, (e) => {
                e.preventDefault();
                e.stopPropagation();
                dropZone.classList.remove('dragover');
            }, false);
        });

        dropZone.addEventListener('drop', (e) => {
            const dt = e.dataTransfer;
            const files = dt.files;
            if (files && files.length > 0) {
                imageInput.files = files;
                handleFile(files[0]);
            }
        }, false);
    }

    if (removeImageBtn) {
        removeImageBtn.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            imageInput.value = '';
            imagePreview.src = '#';
            if (previewContainer) previewContainer.classList.add('d-none');
            if (dropPrompt) dropPrompt.classList.remove('d-none');
        });
    }
</script>

<style>
    .image-drop-zone {
        border: 2px dashed #cbd5e1 !important;
        background-color: #f8fafc !important;
        transition: all 0.25s ease-in-out;
    }
    .image-drop-zone:hover, .image-drop-zone.dragover {
        border-color: #1264f4 !important;
        background-color: #f0f6ff !important;
        box-shadow: 0 4px 12px rgba(18, 100, 244, 0.08);
    }
    .image-drop-zone.dragover {
        transform: scale(1.01);
    }
</style>
@endpush
