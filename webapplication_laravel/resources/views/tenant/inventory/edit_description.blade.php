@extends('layouts.business')

@section('title', __('messages.online_product_info') . ': ' . $product->name)

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h3 class="mb-2">{{ __('messages.online_product_info') }}</h3>
                    <p class="text-muted mb-0">{{ __('messages.online_info_for', ['name' => $product->name]) }}</p>
                </div>

                <a href="{{ route('tenant.inventory.index', ['branch_id' => $branchId]) }}"
                    class="btn btn-outline-secondary btn-sm">
                    {{ __('messages.back_to_inventory') }}
                </a>
            </div>
        </div>
    </div>
</div>

<form action="{{ route('tenant.inventory.update-description', $product->id) }}" method="POST" id="descriptionForm" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="branch_id" value="{{ $branchId }}">

    <div class="row">
        <!-- Main Form Fields (col-md-8) -->
        <div class="col-md-8">
            <!-- Product Information Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="mb-4">{{ __('messages.product_info') }}</h5>

                    <div class="mb-3">
                        <label class="form-label">{{ __('messages.online_title') }} <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control" value="{{ old('title', $description->title ?? $product->name) }}" required placeholder="{{ __('messages.online_title') }}">
                        <div class="form-text small">{{ __('messages.online_title_help') }}</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('messages.short_description') }}</label>
                        <textarea name="short_description" class="form-control" rows="2" placeholder="{{ __('messages.short_description') }}">{{ old('short_description', $description->short_description ?? '') }}</textarea>
                        <div class="form-text small">{{ __('messages.short_description_help') }}</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label">{{ __('messages.full_description') }}</label>
                        <textarea name="full_description" class="form-control" rows="8" placeholder="{{ __('messages.full_description') }}">{{ old('full_description', $description->full_description ?? '') }}</textarea>
                        <div class="form-text small">{{ __('messages.full_description_help') }}</div>
                    </div>
                </div>
            </div>

            <!-- Product Gallery Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="mb-2">{{ __('messages.product_gallery') }}</h5>
                    <p class="text-muted small mb-4">{{ __('messages.product_gallery_help') }}</p>

                    <div class="d-flex flex-wrap gap-4" id="galleryContainer">
                        @if(!empty($description->images) && is_array($description->images))
                            @foreach($description->images as $index => $item)
                                @php
                                    if (is_string($item)) {
                                        $item = ['url' => $item, 'caption' => ''];
                                    }
                                @endphp
                                <div class="gallery-item-card border rounded p-2 text-center bg-white shadow-sm position-relative d-flex flex-column justify-content-between" style="width: 180px; min-height: 230px;" data-index="{{ $index }}">
                                    <!-- Delete Button -->
                                    <button type="button" class="btn btn-danger btn-sm rounded-circle position-absolute remove-image-row" style="top: -10px; right: -10px; z-index: 10; width: 28px; height: 28px; padding: 0; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-times"></i>
                                    </button>
                                    
                                    <!-- Image Container with click trigger -->
                                    <div class="image-preview-container bg-light rounded border d-flex align-items-center justify-content-center overflow-hidden position-relative cursor-pointer trigger-file-picker" style="height: 120px; width: 100%;">
                                        @if(!empty($item['url']))
                                            <img src="{{ asset('storage/' . $item['url']) }}" class="img-fluid w-100 h-100" style="object-fit: cover;">
                                        @else
                                            <i class="fas fa-image fa-2x text-muted"></i>
                                        @endif
                                        <div class="upload-overlay position-absolute w-100 h-100 bg-dark bg-opacity-50 d-none align-items-center justify-content-center text-white small">
                                            <i class="fas fa-edit me-1"></i> {{ __('messages.change') }}
                                        </div>
                                    </div>

                                    <!-- Inputs -->
                                    <input type="hidden" name="images[{{ $index }}][url]" value="{{ $item['url'] }}">
                                    <input type="file" name="images[{{ $index }}][file]" class="d-none file-input-element" accept="image/*">
                                    
                                    <div class="mt-2">
                                        <input type="text" name="images[{{ $index }}][caption]" class="form-control form-control-sm text-center fw-semibold" value="{{ $item['caption'] ?? '' }}" placeholder="{{ __('messages.caption_placeholder') }}">
                                    </div>
                                </div>
                            @endforeach
                        @endif

                        <!-- Add Button Card Slot -->
                        <div class="gallery-add-card border-dashed rounded d-flex flex-column align-items-center justify-content-center cursor-pointer text-primary shadow-sm hover-shadow" id="addNewImageCard" style="width: 180px; min-height: 230px; background-color: #f8f9fa;">
                            <i class="fas fa-plus-circle fa-3x mb-2 text-secondary"></i>
                            <span class="fw-bold small text-muted">{{ __('messages.add_new_image') }}</span>
                            <span class="text-muted small mt-1" style="font-size: 0.75rem;">{{ __('messages.tap_here') }}</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Product Specifications & Tags Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="mb-4">{{ __('messages.specifications_and_tags') }}</h5>

                    <!-- Specifications Section -->
                    <div class="mb-4">
                        <label class="form-label fw-bold">{{ __('messages.specifications') }}</label>
                        <p class="text-muted small mb-3">{{ __('messages.specifications_help') }}</p>
                        
                        <div id="specsContainer" class="mb-3">
                            @if(!empty($description->specifications) && is_array($description->specifications))
                                @foreach($description->specifications as $index => $spec)
                                    @php
                                        $key = $spec['key'] ?? '';
                                        $value = $spec['value'] ?? '';
                                    @endphp
                                    <div class="row g-2 mb-2 spec-row align-items-center">
                                        <div class="col-5">
                                            <input type="text" name="specifications[{{ $index }}][key]" class="form-control form-control-sm" value="{{ $key }}" placeholder="{{ __('messages.spec_name_placeholder') }}" required>
                                        </div>
                                        <div class="col-5">
                                            <input type="text" name="specifications[{{ $index }}][value]" class="form-control form-control-sm" value="{{ $value }}" placeholder="{{ __('messages.spec_value_placeholder') }}" required>
                                        </div>
                                        <div class="col-2 text-end">
                                            <button type="button" class="btn btn-danger btn-sm remove-spec-row">
                                                <i class="fas fa-trash"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endforeach
                            @endif
                        </div>

                        <button type="button" class="btn btn-outline-primary btn-sm" id="addNewSpecBtn">
                            <i class="fas fa-plus me-1"></i> {{ __('messages.add_new_spec') }}
                        </button>
                    </div>

                    <hr class="my-4 text-muted opacity-25">

                    <!-- Tags Section -->
                    <div>
                        <label class="form-label fw-bold">{{ __('messages.product_tags') }}</label>
                        <p class="text-muted small mb-3">{{ __('messages.tags_help') }}</p>

                        <div class="input-group mb-3" style="max-width: 400px;">
                            <input type="text" id="tagInput" class="form-control form-control-sm" placeholder="{{ __('messages.enter_tag_placeholder') }}">
                            <button class="btn btn-outline-primary btn-sm" type="button" id="addTagBtn">
                                <i class="fas fa-plus"></i> {{ __('messages.add_tag') }}
                            </button>
                        </div>

                        <div id="tagsContainer" class="d-flex flex-wrap gap-2">
                            @if(!empty($description->tags) && is_array($description->tags))
                                @foreach($description->tags as $tag)
                                    <span class="badge bg-light text-dark border d-flex align-items-center gap-1 py-2 px-3 fs-6 rounded-pill tag-badge">
                                        <span class="tag-text">{{ $tag }}</span>
                                        <input type="hidden" name="tags[]" value="{{ $tag }}">
                                        <a href="javascript:void(0)" class="text-danger ms-1 remove-tag-btn" style="text-decoration: none;"><i class="fas fa-times-circle"></i></a>
                                    </span>
                                @endforeach
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Sidebar Options (col-md-4) -->
        <div class="col-md-4">
            <!-- SEO & Visibility Card -->
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-body p-4">
                    <h5 class="mb-4">SEO & Visibility</h5>

                    <div class="mb-3">
                        <label class="form-label">{{ __('messages.seo_keywords') }}</label>
                        <input type="text" name="seo_keywords" class="form-control" value="{{ old('seo_keywords', $description->seo_keywords ?? '') }}" placeholder="keyword1, keyword2, ...">
                        <div class="form-text small">{{ __('messages.seo_keywords_help') }}</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label d-block">{{ __('messages.online_visibility') }}</label>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_online_visible" id="desc_visible" value="1" {{ (old('is_online_visible', $description->is_online_visible ?? 0) == 1) ? 'checked' : '' }}>
                            <label class="form-check-label" for="desc_visible">{{ __('messages.visible_online') }}</label>
                        </div>
                        <div class="form-text small">{{ __('messages.online_visibility_help') }}</div>
                    </div>
                </div>
            </div>

            <!-- Action Buttons Card -->
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">
                    <button type="submit" class="btn btn-primary w-100 mb-2">
                        {{ __('messages.save') }}
                    </button>

                    <a href="{{ route('tenant.inventory.index', ['branch_id' => $branchId]) }}"
                        class="btn btn-outline-secondary w-100">
                        {{ __('messages.cancel') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        let imageIndex = {{ !empty($description->images) ? count($description->images) : 0 }};

        // Client-side image compression using HTML5 Canvas
        function compressImage(file, callback) {
            const reader = new FileReader();
            reader.readAsDataURL(file);
            reader.onload = function(event) {
                const img = new Image();
                img.src = event.target.result;
                img.onload = function() {
                    const canvas = document.createElement('canvas');
                    let width = img.width;
                    let height = img.height;
                    
                    // Max width/height 1200px keeps absolute sharpness but sheds massive MBs
                    const maxDimension = 1200;
                    if (width > maxDimension || height > maxDimension) {
                        if (width > height) {
                            height = (height / width) * maxDimension;
                            width = maxDimension;
                        } else {
                            width = (width / height) * maxDimension;
                            height = maxDimension;
                        }
                    }
                    
                    canvas.width = width;
                    canvas.height = height;
                    
                    const ctx = canvas.getContext('2d');
                    ctx.drawImage(img, 0, 0, width, height);
                    
                    // Convert to optimized JPEG with 75% quality (usually compressed down to ~150KB)
                    canvas.toBlob(function(blob) {
                        callback(blob);
                    }, 'image/jpeg', 0.75);
                };
            };
        }

        // Click trigger for hidden file input on preview container click
        $(document).on('click', '.trigger-file-picker', function() {
            $(this).siblings('.file-input-element').click();
        });

        // Handle file input changes (compress and show instant image preview)
        $(document).on('change', '.file-input-element', function(e) {
            const input = this;
            const container = $(this).siblings('.trigger-file-picker');
            const card = $(this).closest('.gallery-item-card');
            
            if (input.files && input.files[0]) {
                const file = input.files[0];
                
                // Show loading spinner while compressing
                container.html(`
                    <div class="d-flex flex-column align-items-center justify-content-center text-primary w-100 h-100" style="min-height: 120px;">
                        <div class="spinner-border spinner-border-sm mb-2" role="status"></div>
                        <span class="small fw-bold text-muted" style="font-size: 0.75rem;">{{ __('messages.compressing_image') }}</span>
                    </div>
                `);
                
                compressImage(file, function(compressedBlob) {
                    // Create a brand new File object from the compressed blob
                    const compressedFile = new File([compressedBlob], file.name.replace(/\.[^/.]+$/, "") + "_compressed.jpg", {
                        type: 'image/jpeg',
                        lastModified: Date.now()
                    });
                    
                    // Programmatically replace the file inside the file input
                    const dataTransfer = new DataTransfer();
                    dataTransfer.items.add(compressedFile);
                    input.files = dataTransfer.files;
                    
                    // Read and show the compressed image preview
                    const reader = new FileReader();
                    reader.onload = function(e) {
                        container.html(`<img src="${e.target.result}" class="img-fluid w-100 h-100" style="object-fit: cover;">`);
                        container.append(`
                            <div class="upload-overlay position-absolute w-100 h-100 bg-dark bg-opacity-50 d-none align-items-center justify-content-center text-white small">
                                <i class="fas fa-edit me-1"></i> {{ __('messages.change') }}
                            </div>
                        `);
                    };
                    reader.readAsDataURL(compressedFile);
                });
            } else {
                // If it is a new card and no file was selected, remove it immediately
                if (card.hasClass('gallery-item-new')) {
                    card.remove();
                }
            }
        });

        // Add a brand new card slot and immediately open file dialogue
        $('#addNewImageCard').on('click', function() {
            var newCardHtml = `
                <div class="gallery-item-card border rounded p-2 text-center bg-white shadow-sm position-relative d-flex flex-column justify-content-between gallery-item-new animate-fade-in" style="width: 180px; min-height: 230px;" data-index="${imageIndex}">
                    <!-- Delete Button -->
                    <button type="button" class="btn btn-danger btn-sm rounded-circle position-absolute remove-image-row" style="top: -10px; right: -10px; z-index: 10; width: 28px; height: 28px; padding: 0; display: flex; align-items: center; justify-content: center;">
                        <i class="fas fa-times"></i>
                    </button>
                    
                    <!-- Image Container with click trigger -->
                    <div class="image-preview-container bg-light rounded border d-flex align-items-center justify-content-center overflow-hidden position-relative cursor-pointer trigger-file-picker" style="height: 120px; width: 100%;">
                        <i class="fas fa-camera fa-2x text-muted"></i>
                        <div class="upload-overlay position-absolute w-100 h-100 bg-dark bg-opacity-50 d-none align-items-center justify-content-center text-white small">
                            <i class="fas fa-edit me-1"></i> {{ __('messages.change') }}
                        </div>
                    </div>

                    <!-- Inputs -->
                    <input type="file" name="images[${imageIndex}][file]" class="d-none file-input-element" accept="image/*">
                    
                    <div class="mt-2">
                        <input type="text" name="images[${imageIndex}][caption]" class="form-control form-control-sm text-center fw-semibold" placeholder="{{ __('messages.caption_placeholder') }}">
                    </div>
                </div>
            `;
            
            // Insert before the Add card
            $(newCardHtml).insertBefore('#addNewImageCard');
            
            // Trigger file picker immediately on the newly created card
            $(`.gallery-item-card[data-index="${imageIndex}"]`).find('.file-input-element').click();
            
            imageIndex++;
        });

        // Remove card row
        $(document).on('click', '.remove-image-row', function() {
            const card = $(this).closest('.gallery-item-card');
            card.fadeOut(200, function() {
                card.remove();
            });
        });

        // Specifications management
        let specIndex = $('#specsContainer .spec-row').length;

        $('#addNewSpecBtn').on('click', function() {
            const rowHtml = `
                <div class="row g-2 mb-2 spec-row align-items-center">
                    <div class="col-5">
                        <input type="text" name="specifications[${specIndex}][key]" class="form-control form-control-sm" placeholder="{{ __('messages.spec_name_placeholder') }}" required>
                    </div>
                    <div class="col-5">
                        <input type="text" name="specifications[${specIndex}][value]" class="form-control form-control-sm" placeholder="{{ __('messages.spec_value_placeholder') }}" required>
                    </div>
                    <div class="col-2 text-end">
                        <button type="button" class="btn btn-danger btn-sm remove-spec-row">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>
            `;
            $('#specsContainer').append(rowHtml);
            specIndex++;
        });

        $(document).on('click', '.remove-spec-row', function() {
            $(this).closest('.spec-row').remove();
        });

        // Tags management
        $('#addTagBtn').on('click', function() {
            addTagFromInput();
        });

        $('#tagInput').on('keypress', function(e) {
            if (e.which === 13) {
                e.preventDefault();
                addTagFromInput();
            }
        });

        function addTagFromInput() {
            const tagValue = $('#tagInput').val().trim();
            if (tagValue === '') return;

            let exists = false;
            $('#tagsContainer .tag-text').each(function() {
                if ($(this).text().toLowerCase() === tagValue.toLowerCase()) {
                    exists = true;
                }
            });

            if (exists) {
                alert("{{ __('messages.tag_already_exists') }}");
                $('#tagInput').val('');
                return;
            }

            const tagHtml = `
                <span class="badge bg-light text-dark border d-flex align-items-center gap-1 py-2 px-3 fs-6 rounded-pill tag-badge">
                    <span class="tag-text">${tagValue}</span>
                    <input type="hidden" name="tags[]" value="${tagValue}">
                    <a href="javascript:void(0)" class="text-danger ms-1 remove-tag-btn" style="text-decoration: none;"><i class="fas fa-times-circle"></i></a>
                </span>
            `;
            $('#tagsContainer').append(tagHtml);
            $('#tagInput').val('');
        }

        $(document).on('click', '.remove-tag-btn', function() {
            $(this).closest('.tag-badge').remove();
        });

        $('#descriptionForm').on('submit', function() {
            $(this).find('button[type="submit"]').prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-2"></span> Saving...');
        });
    });
</script>
@endpush

<style>
    .border-dashed {
        border-style: dashed !important;
        border-width: 2px !important;
        border-color: #dee2e6 !important;
        transition: all 0.2s ease-in-out;
    }
    .gallery-add-card:hover {
        background-color: #e9ecef !important;
        border-color: #0d6efd !important;
        transform: translateY(-2px);
    }
    .cursor-pointer {
        cursor: pointer !important;
    }
    .image-preview-container {
        transition: all 0.2s ease-in-out;
    }
    .image-preview-container:hover .upload-overlay {
        display: flex !important;
    }
    .gallery-item-card {
        transition: transform 0.2s ease-in-out, box-shadow 0.2s ease-in-out;
    }
    .gallery-item-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 .5rem 1rem rgba(0,0,0,.08)!important;
    }
    .animate-fade-in {
        animation: fadeIn 0.3s ease-in-out forwards;
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: scale(0.95); }
        to { opacity: 1; transform: scale(1); }
    }
</style>