@extends('layouts.business')

@section('title', __('messages.add_product'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h3 class="mb-2">{{ isset($isFoodMenu) && $isFoodMenu ? 'Add Food' : __('messages.add_product') }}</h3>
                    <p class="text-muted mb-0">{{ __('messages.manage_stock_branch') }}</p>
                </div>

                <a href="{{ isset($isFoodMenu) && $isFoodMenu ? route('tenant.food.index', ['branch_id' => $branchId]) : route('tenant.inventory.index', ['branch_id' => $branchId]) }}"
                    class="btn btn-outline-secondary btn-sm">
                    {{ isset($isFoodMenu) && $isFoodMenu ? 'Back to Food Menu' : __('messages.back_to_inventory') }}
                </a>
            </div>
        </div>
    </div>
</div>

<form action="{{ route('tenant.products.store') }}" method="POST" enctype="multipart/form-data">
    @csrf

    <input type="hidden" name="branch_id" value="{{ $branchId }}">
    @if(isset($isFoodMenu) && $isFoodMenu)
    <input type="hidden" name="redirect_route" value="tenant.food.index">
    @endif

    <div class="row">
        <div class="col-md-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="mb-4">{{ __('messages.product_info') }}</h5>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label class="form-label">{{ __('messages.product_name') }} <span class="text-danger">*</span></label>
                            <input type="text"
                                name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name') }}"
                                placeholder="{{ isset($isFoodMenu) && $isFoodMenu ? 'Enter food name' : __('messages.enter_product_name') }}">
                            @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if(!isset($isFoodMenu) || !$isFoodMenu)
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('messages.sku_barcode') }}</label>
                            <input type="text"
                                name="sku"
                                class="form-control bg-light @error('sku') is-invalid @enderror"
                                value="{{ old('sku') }}"
                                placeholder="Automatically generated"
                                readonly>
                            @error('sku')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">Barcode</label>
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
                                    value="{{ old('barcode') }}"
                                    placeholder="Scan with external scanner or leave empty to auto-generate"
                                    autocomplete="off"
                                    inputmode="none">
                            </div>
                            <div class="form-text">Click Scan barcode, then scan the item. The scanner input will be saved as this product barcode.</div>
                            @error('barcode')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                            @enderror
                        </div>
                        @endif

                        <div class="col-md-6 mb-3">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label mb-0">{{ __('messages.category') }}</label>
                                <button type="button" class="btn btn-link p-0 text-decoration-none small fw-semibold" data-bs-toggle="modal" data-bs-target="#createCategoryModal" style="font-size: 12.5px; color: #1264f4;">
                                    <i class="bi bi-plus-circle"></i> Add Category
                                </button>
                            </div>
                            <select name="category_id" class="form-select select2 @error('category_id') is-invalid @enderror">
                                <option value="">{{ __('messages.select_category') }}</option>
                                @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('category_id', isset($foodCategory) ? $foodCategory->id : '') == $category->id ? 'selected' : '' }}>
                                    {{ $category->name }}
                                </option>
                                @endforeach
                            </select>
                            @error('category_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('messages.status') }}</label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror">
                                <option value="active" {{ old('status', 'active') == 'active' ? 'selected' : '' }}>{{ __('messages.active') }}</option>
                                <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>{{ __('messages.inactive') }}</option>
                            </select>
                            @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <h6 class="col-12 fw-bold border-top pt-3 mt-2 mb-3">{{ __('product_units.packing_step') }}</h6>
                        @include('tenant.products.partials.measurement')

                        @if(!isset($isFoodMenu) || !$isFoodMenu)
                        <h6 class="col-12 fw-bold border-top pt-3 mt-2 mb-3">{{ __('product_units.stock_step') }}</h6>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('product_units.initial_stock') }}</label>
                            <input type="number"
                                step="0.001"
                                name="initial_stock"
                                id="initial_stock"
                                aria-describedby="initial_stock_base_preview"
                                class="form-control @error('initial_stock') is-invalid @enderror"
                                value="{{ old('initial_stock', 0) }}"
                                placeholder="0.00">
                            @include('tenant.products.partials.stock-unit', ['quantityField' => 'initial_stock'])
                            @error('initial_stock')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label">{{ __('product_units.stock_alert') }}</label>
                            <input type="number"
                                step="0.001"
                                name="stock_alert_level"
                                class="form-control @error('stock_alert_level') is-invalid @enderror"
                                value="{{ old('stock_alert_level', 5) }}"
                                placeholder="5">
                            @include('tenant.products.partials.stock-unit', ['quantityField' => 'stock_alert_level'])
                            @error('stock_alert_level')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @else
                        <input type="hidden" name="initial_stock" value="0">
                        <input type="hidden" name="stock_alert_level" value="0">
                        @endif


                        @if(!isset($isFoodMenu) || !$isFoodMenu)
                        <h6 class="col-12 fw-bold border-top pt-3 mt-2 mb-3">{{ __('product_units.pricing_step') }}</h6>
                        <div class="col-md-6 mb-3">
                            <label class="form-label"><span data-base-price-label="buy">{{ __('messages.buy_price') }}</span> <span class="text-muted fw-normal small" data-stock-price-unit></span> <span class="text-danger">*</span></label>
                            <input type="number"
                                step="0.01"
                                name="buy_price"
                                id="buy_price"
                                aria-describedby="buy_price_unit_info"
                                class="form-control @error('buy_price') is-invalid @enderror"
                                value="{{ old('buy_price') }}"
                                placeholder="0.00">
                            <div class="form-text" id="buy_price_unit_info" aria-live="polite"></div>
                            @error('buy_price')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @else
                        <input type="hidden" name="buy_price" value="0">
                        @endif

                        <div class="col-md-6 mb-3">
                            <label class="form-label"><span @if(empty($isFoodMenu)) data-base-price-label="sell" @endif>{{ isset($isFoodMenu) && $isFoodMenu ? 'Food Price' : __('messages.sell_price') }}</span> <span class="text-muted fw-normal small" data-stock-price-unit></span> <span class="text-danger">*</span></label>
                            <input type="number"
                                step="0.01"
                                name="sell_price"
                                id="sell_price"
                                aria-describedby="sell_price_unit_info"
                                class="form-control @error('sell_price') is-invalid @enderror"
                                value="{{ old('sell_price') }}"
                                placeholder="0.00">
                            <div class="form-text" id="sell_price_unit_info" aria-live="polite"></div>
                            @error('sell_price')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if(!isset($isFoodMenu) || !$isFoodMenu)
                        {{-- Wholesale price hidden --}}
                        <input type="hidden" name="wholesale_price" value="0">

                        <div class="col-md-12 mb-3" id="profit_margin_container">
                            <div class="alert alert-light border mb-0">
                                <div class="row g-3 text-center">
                                    <div class="col-6 col-lg-3">
                                        <small class="text-muted d-block"><span id="profit_unit_label">{{ __('messages.profit_per_unit') }}</span></small>
                                        <strong id="profit_preview">0.00</strong>
                                    </div>
                                    <div class="col-6 col-lg-3">
                                        <small class="text-muted d-block">{{ __('product_units.gross_margin') }}</small>
                                        <strong id="margin_preview">0%</strong>
                                    </div>
                                    <div class="col-6 col-lg-3">
                                        <small class="text-muted d-block">{{ __('product_units.markup') }}</small>
                                        <strong id="markup_preview">—</strong>
                                    </div>
                                    <div class="col-6 col-lg-3">
                                        <small class="text-muted d-block">{{ __('messages.initial_stock_value') }} <span class="d-block">({{ __('product_units.buying_cost_basis') }})</span></small>
                                        <strong id="stock_value_preview">0.00</strong>
                                    </div>
                                </div>
                            </div>
                        </div>
                        @endif

                        <div class="col-md-12 mb-3">
                            <label class="form-label">{{ isset($isFoodMenu) && $isFoodMenu ? 'Food Description / Ingredients' : __('messages.description') }}</label>
                            <textarea name="description"
                                rows="3"
                                class="form-control @error('description') is-invalid @enderror"
                                placeholder="{{ isset($isFoodMenu) && $isFoodMenu ? 'E.g., Beef patty, cheddar cheese, lettuce, tomato, special sauce' : __('messages.enter_description') }}">{{ old('description') }}</textarea>
                            @error('description')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @include('tenant.products.partials.serial-tracking')
                    @if(isset($isFoodMenu) && $isFoodMenu)
                        <input type="hidden" name="is_service" value="1">
                        @else
                        <input type="hidden" name="is_service" value="0">
                        @endif
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-4">
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 14px;">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-image text-primary"></i> {{ __('messages.product_image') }}
                    </h5>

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
                        <div id="drop_zone_prompt" class="d-flex flex-column align-items-center justify-content-center py-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center mb-3" style="width: 54px; height: 54px; background-color: #edf4ff; color: #1264f4;">
                                <i class="bi bi-cloud-arrow-up fs-2"></i>
                            </div>
                            <h6 class="fw-bold text-dark mb-1" style="font-size: 14px;">Drag & drop image here</h6>
                            <p class="text-muted small mb-2" style="font-size: 12px;">or <span class="text-primary fw-semibold">click to browse</span></p>
                            <span class="badge bg-light text-secondary border px-2.5 py-1 rounded-pill" style="font-size: 10.5px;">JPG, JPEG, PNG, WebP, GIF, BMP, AVIF, ICO, TIFF, HEIC/HEIF (Max 5MB)</span>
                        </div>

                        <!-- Preview Container -->
                        <div id="preview_container" class="d-none position-relative w-100 text-center py-2" style="z-index: 20;">
                            <img id="image_preview"
                                src="#"
                                alt="Preview"
                                class="img-fluid rounded-3 border shadow-sm"
                                style="max-height: 200px; object-fit: contain; background: #fff;">
                            <div class="mt-3 d-flex align-items-center justify-content-center gap-2">
                                <span id="file_name_badge" class="badge bg-dark text-white px-3 py-1.5 rounded-pill small fw-normal text-truncate" style="max-width: 180px;"></span>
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

            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        {{ isset($isFoodMenu) && $isFoodMenu ? 'Save Food' : __('messages.save_product') }}
                    </button>

                    <a href="{{ isset($isFoodMenu) && $isFoodMenu ? route('tenant.food.index', ['branch_id' => $branchId]) : route('tenant.inventory.index', ['branch_id' => $branchId]) }}"
                        class="btn btn-outline-secondary w-100">
                        {{ __('messages.cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>

<!-- Create Category Modal -->
<div class="modal fade" id="createCategoryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form action="{{ route('tenant.categories.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom p-3 px-4">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2"><i class="bi bi-folder-plus text-primary fs-5"></i>Add Category</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Category Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control rounded-3 py-2" placeholder="Enter category name" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Description</label>
                        <textarea name="description" class="form-control rounded-3" rows="3" placeholder="Category description (optional)"></textarea>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold text-dark">Status</label>
                        <select name="status" class="form-select rounded-3 py-2">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 px-4 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background-color: #1264f4; border-color: #1264f4;">Save Category</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Create Unit Modal -->
<div class="modal fade" id="createUnitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <form action="{{ route('tenant.units.store') }}" method="POST">
                @csrf
                <div class="modal-header border-bottom p-3 px-4">
                    <h5 class="modal-title fw-bold text-dark d-flex align-items-center gap-2"><i class="bi bi-bounding-box-circles text-info fs-5"></i>Add Unit</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-3">
                        <label class="form-label fw-semibold text-dark">Unit Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control rounded-3 py-2" placeholder="e.g. Kilogram, Piece, Liter" required>
                    </div>

                    <div class="mb-0">
                        <label class="form-label fw-semibold text-dark">Short Name (Abbreviation) <span class="text-danger">*</span></label>
                        <input type="text" name="short_name" class="form-control rounded-3 py-2" placeholder="e.g. kg, pcs, L" required>
                    </div>
                </div>
                <div class="modal-footer border-top p-3 px-4 bg-light rounded-bottom-4">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4" style="background-color: #1264f4; border-color: #1264f4;">Save Unit</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        $('.select2').select2({
            theme: 'bootstrap-5',
            width: '100%',
            placeholder: 'Select option'
        });
    });

    @include('tenant.products.partials.price-preview-script')

    ['buy_price', 'sell_price', 'initial_stock'].forEach((fieldId) => {
        const field = document.getElementById(fieldId);
        if (field) {
            field.addEventListener('input', updatePreview);
        }
    });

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
