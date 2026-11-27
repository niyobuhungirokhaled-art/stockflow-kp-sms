@extends('layouts.business')

@section('title', __('messages.edit_service'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-2">{{ __('messages.edit_service') }}</h3>
                    <p class="text-muted mb-0">{{ __('messages.update_details_for') }} {{ $service->name }}.</p>
                </div>
                <a href="{{ route('tenant.services.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> {{ __('messages.back') }}
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ route('tenant.services.update', $service->id) }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    @method('PUT')

                    <div class="mb-3">
                        <label for="name" class="form-label fw-bold">{{ __('messages.name') }} <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $service->name) }}" required>
                        @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="row">
                        <div class="{{ $branches->count() === 1 ? 'col-md-12' : 'col-md-6' }} mb-3">
                            <label for="service_category_id" class="form-label fw-bold">{{ __('messages.category') }} <span class="text-danger">*</span></label>
                            <select name="service_category_id" id="service_category_id" class="form-select @error('service_category_id') is-invalid @enderror" required>
                                <option value="">{{ __('messages.select_category') }}</option>
                                @foreach($categories as $category)
                                <option value="{{ $category->id }}" {{ old('service_category_id', $service->service_category_id) == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                                @endforeach
                            </select>
                            @error('service_category_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @if($branches->count() === 1)
                            <input type="hidden" name="branch_id" id="branch_id" value="{{ $branches->first()->id }}">
                        @else
                            <div class="col-md-6 mb-3">
                                <label for="branch_id" class="form-label fw-bold">{{ __('messages.branch') }}</label>
                                <select name="branch_id" id="branch_id" class="form-select @error('branch_id') is-invalid @enderror">
                                    <option value="">{{ __('messages.all_branches') }}</option>
                                    @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ old('branch_id', $service->branch_id) == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                                @error('branch_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif
                    </div>

@push('styles')
<style>
    html[data-bs-theme="dark"] .sf-pricing-box {
        background: #0e172e !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] #serviceMarginBadge {
        background: #152243 !important;
        border-color: #1e293b !important;
    }
</style>
@endpush

                    <div class="p-3 rounded-3 mb-3 border sf-pricing-box" style="background: #f8fafc; border-color: #e2e8f0 !important;">
                        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                            <div>
                                <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                                    <i class="bi bi-calculator text-primary"></i>
                                    <span>{{ __('messages.service_pricing_and_labour') }}</span>
                                </h6>
                                <small class="text-muted">{{ __('messages.service_pricing_help') }}</small>
                            </div>
                            <div class="px-3 py-1.5 rounded-pill border bg-white shadow-xs d-inline-flex align-items-center gap-2" id="serviceMarginBadge">
                                <span class="text-muted small fw-semibold">{{ __('messages.estimated_margin') }}:</span>
                                <span class="fw-extrabold text-success" id="serviceMarginVal">0.00 {{ business_setting('currency', 'TZS') }}</span>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-4">
                                <label for="price" class="form-label fw-bold mb-1">
                                    {{ __('messages.service_price') }} <span class="text-danger">*</span>
                                </label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" name="price" id="price" class="form-control @error('price') is-invalid @enderror" value="{{ old('price', $service->price ?? $service->cost) }}" required placeholder="0.00">
                                    <span class="input-group-text">{{ business_setting('currency', 'TZS') }}</span>
                                </div>
                                <small class="text-muted" style="font-size: 0.75rem;">{{ __('messages.default_customer_price_help') }}</small>
                                @error('price')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label for="cost" class="form-label fw-bold mb-1">
                                    {{ __('messages.labour_cost') }}
                                </label>
                                <div class="input-group">
                                    <input type="number" step="0.01" min="0" name="cost" id="cost" class="form-control @error('cost') is-invalid @enderror" value="{{ old('cost', $service->cost) }}" placeholder="0.00">
                                    <span class="input-group-text">{{ business_setting('currency', 'TZS') }}</span>
                                </div>
                                <small class="text-muted" style="font-size: 0.75rem;">{{ __('messages.technician_labour_cost_help') }}</small>
                                @error('cost')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-4">
                                <label for="duration" class="form-label fw-bold mb-1">{{ __('messages.duration') }} ({{ __('messages.optional') }})</label>
                                <div class="input-group">
                                    <input type="number" name="duration" id="duration" class="form-control @error('duration') is-invalid @enderror" value="{{ old('duration', $service->duration) }}" placeholder="{{ __('messages.duration_placeholder') }}">
                                    <span class="input-group-text">{{ __('messages.minutes') }}</span>
                                </div>
                                <small class="text-muted" style="font-size: 0.75rem;">{{ __('messages.estimated_completion_time_help') }}</small>
                                @error('duration')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                    </div>

                    <div class="mb-3">
                        <label for="description" class="form-label fw-bold">{{ __('messages.description') }}</label>
                        <textarea name="description" id="description" rows="3" class="form-control @error('description') is-invalid @enderror">{{ old('description', $service->description) }}</textarea>
                        @error('description')
                        <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold text-slate-700">{{ __('messages.service_images') }} <span class="text-muted small fw-normal">({{ __('messages.optional') }})</span> <span class="badge bg-secondary ms-2">{{ __('messages.multiple_images_allowed') }}</span></label>
                        <div class="input-group mb-3">
                            <span class="input-group-text bg-light border-slate-200">
                                <i class="fas fa-images text-slate-400"></i>
                            </span>
                            <input type="file" name="images[]" id="serviceImages" class="form-control border-slate-200 @error('images') is-invalid @enderror" accept="image/*" multiple>
                        </div>
                        <div class="form-text text-muted small mb-3">{{ __('messages.service_images_edit_help') }}</div>
                        
                        @if($service->images->count() > 0)
                            <div class="row g-3 mt-2">
                                @foreach($service->images as $image)
                                <div class="col-6 col-sm-4 col-md-3" id="image-container-{{ $image->id }}">
                                    <div class="position-relative border border-2 rounded-4 overflow-hidden shadow-sm bg-light">
                                        <!-- Aspect Ratio Wrapper -->
                                        <div class="ratio ratio-1x1">
                                            <img src="{{ Storage::url($image->image_path) }}" class="object-fit-cover w-100 h-100" alt="Service Image">
                                        </div>
                                        
                                        <!-- Delete Button -->
                                        <button type="button" class="btn btn-danger position-absolute top-0 end-0 m-2 rounded-circle shadow-sm delete-image-btn d-flex align-items-center justify-content-center" 
                                                data-image-id="{{ $image->id }}" 
                                                style="width: 30px; height: 30px; z-index: 10; padding: 0;">
                                            <i class="fas fa-times" style="font-size: 14px;"></i>
                                        </button>
                                        
                                        <!-- Primary Badge -->
                                        @if($image->is_primary)
                                        <span class="badge bg-primary position-absolute bottom-0 start-0 m-2 shadow-sm px-2 py-1" style="z-index: 10; border-radius: 6px;">
                                            <i class="fas fa-star me-1" style="font-size: 10px;"></i> {{ __('messages.primary') }}
                                        </span>
                                        @endif
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        @endif
                        
                        @error('images')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4 d-flex gap-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="status" id="status" value="1" {{ old('status', $service->status) ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold" for="status">{{ __('messages.active_status') }}</label>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" name="is_online_visible" id="is_online_visible" value="1" {{ old('is_online_visible', $service->is_online_visible) ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold text-success" for="is_online_visible">
                                <i class="fas fa-globe me-1"></i> {{ __('messages.show_online') }}
                            </label>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary p-3">
                            <i class="fas fa-save me-1"></i> {{ __('messages.update_service') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const deleteButtons = document.querySelectorAll('.delete-image-btn');
        const confirmDeleteText = @json(__('messages.confirm_delete_image'));
        
        deleteButtons.forEach(button => {
            button.addEventListener('click', async function() {
                if (!confirm(confirmDeleteText)) {
                    return;
                }
                
                const imageId = this.getAttribute('data-image-id');
                const container = document.getElementById(`image-container-${imageId}`);
                
                // Show loading state
                this.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';
                this.disabled = true;
                
                try {
                    const response = await fetch(`/tenant/services/image/${imageId}`, {
                        method: 'DELETE',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });
                    
                    const data = await response.json();
                    
                    if (response.ok && data.success) {
                        // Remove image container from DOM
                        container.remove();
                    } else {
                        throw new Error(data.message || 'Imeshindwa kufuta picha');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    alert('Hitilafu: ' + error.message);
                    this.innerHTML = '<i class="fas fa-times"></i>';
                    this.disabled = false;
                }
            });
        });

        const priceInput = document.getElementById('price');
        const costInput = document.getElementById('cost');
        const marginVal = document.getElementById('serviceMarginVal');
        const currency = '{{ business_setting('currency', 'TZS') }}';

        function updateMargin() {
            if (!priceInput || !costInput || !marginVal) return;
            const p = parseFloat(priceInput.value) || 0;
            const c = parseFloat(costInput.value) || 0;
            const margin = p - c;
            marginVal.textContent = margin.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;
            marginVal.className = margin >= 0 ? 'fw-extrabold text-success' : 'fw-extrabold text-danger';
        }

        if (priceInput && costInput) {
            priceInput.addEventListener('input', updateMargin);
            costInput.addEventListener('input', updateMargin);
            updateMargin();
        }
    });
</script>
@endpush