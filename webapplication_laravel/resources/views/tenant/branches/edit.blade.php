@extends('layouts.business')

@section('title', __('branches.edit_branch'))

@push('styles')
<link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
<link rel="stylesheet" href="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.css" />
<style>
    :root {
        --br-card-bg: #ffffff;
        --br-card-border: #e2e8f0;
        --br-input-bg: #f8fafc;
        --br-text-color: #0f172a;
        --br-muted: #64748b;
        --br-accent: #08a66c;
        --br-primary: #1264f4;
    }

    html[data-bs-theme="dark"] {
        --br-card-bg: #0f172a;
        --br-card-border: #1e293b;
        --br-input-bg: #1e293b;
        --br-text-color: #f8fafc;
        --br-muted: #94a3b8;
    }

    .branch-edit-card {
        background: var(--br-card-bg);
        border: 1px solid var(--br-card-border);
        border-radius: 16px;
        box-shadow: 0 4px 20px -2px rgba(0,0,0,0.05);
    }

    .form-section-header {
        font-size: 0.8rem;
        font-weight: 800;
        letter-spacing: 1px;
        color: var(--br-muted);
        text-transform: uppercase;
        margin-bottom: 1rem;
    }

    .custom-input-group .input-group-text {
        background-color: var(--br-input-bg);
        border-color: var(--br-card-border);
        color: var(--br-muted);
        border-radius: 10px 0 0 10px;
    }

    .custom-input-group .form-control,
    .custom-input-group .form-select {
        background-color: var(--br-input-bg);
        border-color: var(--br-card-border);
        color: var(--br-text-color);
        font-size: 0.875rem;
        border-radius: 0 10px 10px 0;
        padding: 0.6rem 0.85rem;
    }

    .custom-input-group .form-control:focus,
    .custom-input-group .form-select:focus {
        background-color: var(--br-card-bg);
        border-color: var(--br-primary);
        box-shadow: 0 0 0 3px rgba(18, 100, 244, 0.15);
    }

    /* Logo Upload Dropzone Box */
    .logo-upload-box {
        border: 2px dashed var(--br-card-border);
        border-radius: 12px;
        padding: 12px 16px;
        background: var(--br-input-bg);
        text-align: center;
        position: relative;
        cursor: pointer;
        transition: all 0.2s ease;
        min-height: 80px;
        display: flex;
        align-items: center;
        justify-content: center;
        gap: 12px;
    }
    .logo-upload-box:hover {
        border-color: var(--br-primary);
        background: rgba(18, 100, 244, 0.03);
    }

    /* Map Box */
    #map {
        height: 380px;
        border-radius: 14px;
        border: 1px solid var(--br-card-border);
        overflow: hidden;
    }

    /* Leaflet Control Geocoder Custom Style */
    .leaflet-control-geocoder {
        border: none !important;
        box-shadow: 0 10px 25px -5px rgba(0,0,0,0.15) !important;
        border-radius: 10px !important;
        overflow: hidden;
    }
    .leaflet-control-geocoder-form input {
        border-radius: 10px !important;
        padding: 8px 14px !important;
        font-size: 0.85rem;
    }

    /* Feature Badge Cards */
    .feature-badge-card {
        background: var(--br-input-bg);
        border: 1px solid var(--br-card-border);
        border-radius: 12px;
        padding: 12px 14px;
        display: flex;
        align-items: center;
        gap: 12px;
    }
    .feature-badge-icon {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }

    .btn-save-green {
        background-color: #08a66c;
        border-color: #08a66c;
        color: #ffffff;
        font-weight: 700;
        border-radius: 10px;
        padding: 10px 26px;
        font-size: 0.9rem;
        transition: all 0.2s ease;
    }
    .btn-save-green:hover {
        background-color: #068a59;
        border-color: #068a59;
        color: #ffffff;
        transform: translateY(-1px);
        box-shadow: 0 4px 14px rgba(8, 166, 108, 0.35);
    }
</style>
@endpush

@section('content')
<div class="container-fluid p-0">

    <!-- Header Section -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small text-muted">
                    <li class="breadcrumb-item"><a href="{{ route('tenant.branches.index') }}" class="text-decoration-none text-muted">{{ __('branches.branches') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">{{ __('branches.edit_branch') }}</li>
                </ol>
            </nav>
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 bg-primary-soft p-2.5 d-flex align-items-center justify-content-center text-primary fs-4" style="width: 46px; height: 46px;">
                    <i class="bi bi-shop"></i>
                </div>
                <div>
                    <h3 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="letter-spacing: -0.5px;">
                        {{ __('branches.edit_branch') }}: {{ $branch->name }}
                        @if($branch->status === 'active')
                            <span class="badge bg-success-soft text-success px-2.5 py-1 rounded-pill small fw-bold" style="font-size: 0.72rem;">{{ __('branches.active') }}</span>
                        @else
                            <span class="badge bg-secondary-soft text-secondary px-2.5 py-1 rounded-pill small fw-bold" style="font-size: 0.72rem;">{{ __('branches.inactive') }}</span>
                        @endif
                    </h3>
                    <p class="text-muted small mb-0">{{ __('branches.update_details') }}</p>
                </div>
            </div>
        </div>

        <a href="{{ route('tenant.branches.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3.5 py-2 fw-bold d-flex align-items-center gap-1" style="font-size: 0.82rem;">
            <i class="bi bi-arrow-left"></i> {{ __('branches.back_to_branches') }}
        </a>
    </div>

    <form action="{{ route('tenant.branches.update', $branch->id) }}" method="POST" id="branchForm" enctype="multipart/form-data">
        @csrf
        @method('PUT')

        <div class="row g-4">

            <!-- LEFT COLUMN: BRANCH INFORMATION -->
            <div class="col-lg-6">
                <div class="branch-edit-card p-4 h-100">
                    <div class="form-section-header">
                        <i class="bi bi-info-circle me-1 text-primary"></i> {{ __('branches.branch_information') }}
                    </div>

                    <div class="row g-3">
                        <!-- {{ __('branches.branch_name') }} -->
                        <div class="col-md-7">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.branch_name') }} <span class="text-danger">*</span></label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-shop"></i></span>
                                <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $branch->name) }}" placeholder="e.g. {{ __('branches.main_location') }}" required>
                            </div>
                            @error('name')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- {{ __('branches.branch_logo') }} Dropzone -->
                        <div class="col-md-5">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.branch_logo') }}</label>
                            <div class="logo-upload-box" onclick="document.getElementById('logoInput').click();">
                                <input type="file" name="logo" id="logoInput" class="d-none" accept="image/*" onchange="previewBranchLogo(this)">
                                @if($branch->logo)
                                    <img src="{{ asset('storage/' . $branch->logo) }}" id="logoPreview" alt="Logo" class="rounded" style="max-height: 48px; max-width: 65px; object-fit: contain;">
                                    <div class="text-start overflow-hidden">
                                        <div class="small fw-bold text-dark text-truncate">{{ __('branches.change_logo') }}</div>
                                        <div class="text-muted" style="font-size: 0.7rem;">PNG, JPG, SVG</div>
                                    </div>
                                @else
                                    <img src="" id="logoPreview" alt="Logo" class="rounded d-none" style="max-height: 48px; max-width: 65px; object-fit: contain;">
                                    <div class="rounded bg-primary-soft text-primary p-2 d-flex align-items-center justify-content-center" id="logoUploadIcon" style="width: 36px; height: 36px;">
                                        <i class="bi bi-cloud-arrow-up fs-5"></i>
                                    </div>
                                    <div class="text-start">
                                        <div class="small fw-bold text-dark">{{ __('branches.upload_logo') }}</div>
                                        <div class="text-muted" style="font-size: 0.7rem;">{{ __('branches.logo_requirements') }}</div>
                                    </div>
                                @endif
                            </div>
                        </div>

                        <!-- {{ __('branches.branch_type') }} -->
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.branch_type') }} <span class="text-danger">*</span></label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-briefcase"></i></span>
                                <select name="type" class="form-select @error('type') is-invalid @enderror" required>
                                    <option value="both" {{ old('type', $branch->type) == 'both' ? 'selected' : '' }}>{{ __('branches.type_both') }}</option>
                                    <option value="product" {{ old('type', $branch->type) == 'product' ? 'selected' : '' }}>{{ __('branches.type_product') }}</option>
                                    <option value="service" {{ old('type', $branch->type) == 'service' ? 'selected' : '' }}>{{ __('branches.type_service') }}</option>
                                </select>
                            </div>
                        </div>

                        <!-- {{ __('branches.phone_number') }} -->
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.phone_number') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-telephone"></i></span>
                                <input type="text" name="phone" class="form-control" value="{{ old('phone', $branch->phone) }}" placeholder="75917891781">
                            </div>
                        </div>

                        <!-- {{ __('branches.whatsapp_number') }} -->
                        <div class="col-md-4">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.whatsapp_number') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text text-success"><i class="bi bi-whatsapp"></i></span>
                                <input type="text" name="whatsapp_number" class="form-control" value="{{ old('whatsapp_number', $branch->whatsapp_number) }}" placeholder="+255...">
                            </div>
                        </div>

                        <!-- {{ __('branches.email_address') }} -->
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.email_address') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-envelope"></i></span>
                                <input type="email" name="email" class="form-control" value="{{ old('email', $branch->email) }}" placeholder="swaswadu@gmail.com">
                            </div>
                        </div>

                        <!-- {{ __('branches.website') }} -->
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.website') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-globe"></i></span>
                                <input type="url" name="website" class="form-control" value="{{ old('website', $branch->website) }}" placeholder="https://example.com">
                            </div>
                        </div>

                        <!-- {{ __('branches.opening_time') }} -->
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.opening_time') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-clock"></i></span>
                                <input type="time" name="opening_time" class="form-control" value="{{ old('opening_time', $branch->opening_time ? substr($branch->opening_time, 0, 5) : '08:00') }}">
                            </div>
                        </div>

                        <!-- {{ __('branches.closing_time') }} -->
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.closing_time') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-clock"></i></span>
                                <input type="time" name="closing_time" class="form-control" value="{{ old('closing_time', $branch->closing_time ? substr($branch->closing_time, 0, 5) : '22:00') }}">
                            </div>
                        </div>

                        <!-- {{ __('branches.city') }} -->
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.city') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-building"></i></span>
                                <input type="text" name="city" class="form-control" value="{{ old('city', $branch->city) }}" placeholder="Dodoma">
                            </div>
                        </div>

                        <!-- {{ __('branches.country') }} -->
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.country') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-flag"></i></span>
                                <input type="text" name="country" class="form-control" value="{{ old('country', $branch->country ?? 'Tanzania') }}" placeholder="Tanzania">
                            </div>
                        </div>

                        <!-- {{ __('branches.physical_address') }} -->
                        <div class="col-md-12">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.physical_address') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-geo-alt"></i></span>
                                <input type="text" name="address" class="form-control" value="{{ old('address', $branch->address) }}" placeholder="Dodoma, Tanzania">
                            </div>
                        </div>

                        <!-- {{ __('branches.description') }} -->
                        <div class="col-md-12">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <label class="form-label small fw-bold text-muted mb-0">{{ __('branches.description') }}</label>
                                <span class="text-muted small" style="font-size: 0.72rem;" id="descCharCount">0 / 500</span>
                            </div>
                            <textarea name="description" id="branch{{ __('branches.description') }}" rows="3" maxlength="500" class="form-control bg-light border" style="border-radius: 10px; font-size: 0.875rem;" placeholder="{{ __('branches.brief_description') }}" oninput="updateCharCount(this)">{{ old('description', $branch->description) }}</textarea>
                        </div>

                        <!-- {{ __('branches.status') }} & {{ __('branches.main_location') }} switch -->
                        <div class="col-md-6 mt-3">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.status') }}</label>
                            <select name="status" class="form-select bg-light border" style="border-radius: 10px;">
                                <option value="active" {{ old('status', $branch->status) === 'active' ? 'selected' : '' }}>{{ __('branches.active') }}</option>
                                <option value="inactive" {{ old('status', $branch->status) === 'inactive' ? 'selected' : '' }}>{{ __('branches.inactive') }}</option>
                            </select>
                        </div>

                        <div class="col-md-6 mt-3 d-flex align-items-end">
                            <div class="form-check form-switch p-2.5 bg-light rounded-3 border w-100 d-flex align-items-center justify-content-between" style="border-radius: 10px !important;">
                                <label class="form-check-label small fw-bold text-dark ms-2 mb-0" for="isMainCheck">{{ __('branches.main_location') }}</label>
                                <input class="form-check-input me-1" type="checkbox" name="is_main" value="1" id="isMainCheck" {{ old('is_main', $branch->is_main) ? 'checked' : '' }}>
                            </div>
                        </div>

                        <!-- Payment Methods / Lipa Namba -->
                        <div class="col-md-12 mt-3">
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <label class="form-label small fw-bold text-muted mb-0">{{ __('branches.payment_accounts') }}</label>
                                <button type="button" class="btn btn-sm btn-outline-primary py-1 px-2" style="font-size: 0.75rem;" onclick="addPaymentMethod()">
                                    <i class="bi bi-plus-circle"></i> {{ __('branches.add_account') }}
                                </button>
                            </div>
                            <div id="paymentMethodsContainer" class="d-flex flex-column gap-2">
                                @php
                                    $paymentMethods = old('payment_methods', $branch->payment_methods ?? []);
                                    if (!is_array($paymentMethods) || empty($paymentMethods)) {
                                        $paymentMethods = [];
                                    }
                                @endphp

                                @foreach($paymentMethods as $index => $pm)
                                <div class="payment-method-row d-flex gap-2 align-items-start bg-light p-2 rounded border">
                                    <div class="flex-grow-1 row g-2">
                                        <div class="col-md-3">
                                            <select name="payment_methods[{{ $index }}][type]" class="form-select form-select-sm" required>
                                                <option value="{{ __('branches.mobile_money') }}" {{ ($pm['type'] ?? '') == __('branches.mobile_money') ? 'selected' : '' }}>{{ __('branches.mobile_money') }}</option>
                                                <option value="Bank" {{ ($pm['type'] ?? '') == 'Bank' ? 'selected' : '' }}>{{ __('branches.bank_account') }}</option>
                                            </select>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="payment_methods[{{ $index }}][provider]" class="form-control form-control-sm" placeholder="${'{{ __('branches.provider_placeholder') }}'}" value="{{ $pm['provider'] ?? '' }}" required>
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="payment_methods[{{ $index }}][account_name]" class="form-control form-control-sm" placeholder="{{ __('branches.account_name') }}" value="{{ $pm['account_name'] ?? '' }}">
                                        </div>
                                        <div class="col-md-3">
                                            <input type="text" name="payment_methods[{{ $index }}][account_number]" class="form-control form-control-sm" placeholder="{{ __('branches.lipa_namba') }}" value="{{ $pm['account_number'] ?? '' }}" required>
                                        </div>
                                    </div>
                                    <button type="button" class="btn btn-sm btn-outline-danger px-2" onclick="this.closest('.payment-method-row').remove()">
                                        <i class="bi bi-trash"></i>
                                    </button>
                                </div>
                                @endforeach
                            </div>
                        </div>

                        <!-- ONLINE ORDERS & NATIONWIDE SHIPPING SETTINGS -->
                        <div class="col-12 mt-4 pt-3 border-top">
                            <div class="form-section-header d-flex align-items-center gap-2 text-primary">
                                <i class="bi bi-shop-window fs-5"></i>
                                <span>{{ __('branches.online_store_settings') }}</span>
                            </div>
                        </div>

                        <!-- Minimum Order Amount -->
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.min_order_amount') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-tag-fill text-success"></i></span>
                                <input type="number" step="100" name="min_order_amount" class="form-control" value="{{ old('min_order_amount', $branch->min_order_amount ?? 0) }}" placeholder="e.g. 5000">
                                <span class="input-group-text fw-bold">TZS</span>
                            </div>
                            <small class="text-muted font-micro">{{ __('branches.min_order_amount_help') }}</small>
                        </div>

                        <!-- Nationwide Shipping Toggle -->
                        <div class="col-md-6 d-flex align-items-center">
                            <div class="form-check form-switch p-3 bg-light rounded-3 border w-100 d-flex align-items-center justify-content-between mt-3" style="border-radius: 12px !important;">
                                <div>
                                    <label class="form-check-label small fw-bold text-dark mb-0 d-block" for="offersNationwideShipping">
                                        <i class="bi bi-truck text-warning me-1"></i> {{ __('branches.offers_nationwide_shipping') }}
                                    </label>
                                    <small class="text-muted d-block" style="font-size: 0.75rem;">{{ __('branches.offers_nationwide_shipping_help') }}</small>
                                </div>
                                <input class="form-check-input ms-3 fs-4" type="checkbox" name="offers_nationwide_shipping" value="1" id="offersNationwideShipping" {{ old('offers_nationwide_shipping', $branch->offers_nationwide_shipping) ? 'checked' : '' }}>
                            </div>
                        </div>

                        <!-- Shipping Fee Estimate -->
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.shipping_fee_estimate') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-cash-stack"></i></span>
                                <input type="number" step="500" name="shipping_fee_estimate" class="form-control" value="{{ old('shipping_fee_estimate', $branch->shipping_fee_estimate) }}" placeholder="e.g. 10000">
                                <span class="input-group-text fw-bold">TZS</span>
                            </div>
                            <small class="text-muted font-micro">{{ __('branches.shipping_fee_estimate_help') }}</small>
                        </div>

                        <!-- Shipping Carrier Notes -->
                        <div class="col-md-6">
                            <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.shipping_carrier_notes') }}</label>
                            <div class="input-group custom-input-group">
                                <span class="input-group-text"><i class="bi bi-info-circle"></i></span>
                                <input type="text" name="shipping_carrier_notes" class="form-control" value="{{ old('shipping_carrier_notes', $branch->shipping_carrier_notes) }}" placeholder="e.g. Tunasafirisha kwa mabasi ya Shabiby, Sauli au BM">
                            </div>
                            <small class="text-muted font-micro">{{ __('branches.shipping_carrier_notes_help') }}</small>
                        </div>
                    </div>
                </div>
            </div>

            <!-- RIGHT COLUMN: BRANCH LOCATION & MAP -->
            <div class="col-lg-6">
                <div class="branch-edit-card p-4 h-100 d-flex flex-column justify-content-between">
                    <div>
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <div class="form-section-header mb-0">
                                <i class="bi bi-geo-alt-fill me-1 text-success"></i> {{ __('branches.branch_location') }}
                            </div>
                            <div class="text-muted small" style="font-size: 0.78rem;">
                                {{ __('branches.drag_marker') }}
                            </div>
                        </div>

                        <!-- Interactive Leaflet Map -->
                        <div class="position-relative mt-3 mb-3">
                            <div id="map"></div>
                        </div>

                        <!-- Lat / Lng inputs -->
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.latitude') }}</label>
                                <div class="input-group custom-input-group">
                                    <span class="input-group-text"><i class="bi bi-crosshair"></i></span>
                                    <input type="number" step="0.000001" name="latitude" id="latitude" class="form-control fw-bold" value="{{ old('latitude', $branch->latitude ?? -6.792400) }}">
                                </div>
                            </div>
                            <div class="col-6">
                                <label class="form-label small fw-bold text-muted mb-1">{{ __('branches.longitude') }}</label>
                                <div class="input-group custom-input-group">
                                    <span class="input-group-text"><i class="bi bi-crosshair"></i></span>
                                    <input type="number" step="0.000001" name="longitude" id="longitude" class="form-control fw-bold" value="{{ old('longitude', $branch->longitude ?? 39.208300) }}">
                                </div>
                            </div>
                        </div>

                        <!-- 4 Feature Badges Grid -->
                        <div class="row g-2.5 mt-3">
                            <div class="col-6">
                                <div class="feature-badge-card">
                                    <div class="feature-badge-icon bg-warning-soft text-warning">
                                        <i class="bi bi-crown"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small" style="font-size: 0.82rem;">{{ __('branches.main_location') }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ __('branches.primary_location') }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="feature-badge-card">
                                    <div class="feature-badge-icon bg-success-soft text-success">
                                        <i class="bi bi-check-circle-fill"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small" style="font-size: 0.82rem;">{{ __('branches.active') }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ __('branches.currently_active') }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="feature-badge-card">
                                    <div class="feature-badge-icon bg-primary-soft text-primary">
                                        <i class="bi bi-box-seam"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small" style="font-size: 0.82rem;">{{ __('branches.both_services') }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ __('branches.products_and_services') }}</div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-6">
                                <div class="feature-badge-card">
                                    <div class="feature-badge-icon bg-info-soft text-info">
                                        <i class="bi bi-shield-check"></i>
                                    </div>
                                    <div>
                                        <div class="fw-bold text-dark small" style="font-size: 0.82rem;">{{ __('branches.strategic_location') }}</div>
                                        <div class="text-muted" style="font-size: 0.72rem;">{{ __('branches.easy_accessibility') }}</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bottom Action Controls -->
                    <div class="d-flex align-items-center justify-content-between mt-4 pt-3 border-top">
                        <a href="{{ route('tenant.branches.index') }}" class="btn btn-outline-secondary btn-sm px-4 py-2 rounded-3 fw-bold" style="font-size: 0.85rem;">
                            {{ __('branches.cancel') }}
                        </a>

                        <div class="d-flex align-items-center gap-2">
                            <button type="button" class="btn btn-light border btn-sm px-3 py-2 rounded-3 fw-bold text-muted d-flex align-items-center gap-1" onclick="resetMapLocation()" style="font-size: 0.85rem;">
                                <i class="bi bi-arrow-counterclockwise"></i> {{ __('branches.reset') }}
                            </button>
                            <button type="submit" class="btn btn-save-green d-flex align-items-center gap-2">
                                <i class="bi bi-check-lg"></i> {{ __('branches.save_changes') }}
                            </button>
                        </div>
                    </div>
                </div>
            </div>

        </div>
    </form>

</div>
@endsection

@push('scripts')
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
<script src="https://unpkg.com/leaflet-control-geocoder/dist/Control.Geocoder.js"></script>
<script>
    let map, marker;
    const defaultLat = -6.792400;
    const defaultLng = 39.208300;
    const initialLat = parseFloat(document.getElementById('latitude').value) || defaultLat;
    const initialLng = parseFloat(document.getElementById('longitude').value) || defaultLng;

    document.addEventListener('DOMContentLoaded', function() {
        // Character counter
        const descTextarea = document.getElementById('branch{{ __('branches.description') }}');
        if (descTextarea) updateCharCount(descTextarea);

        // Initialize Leaflet Map
        const streetView = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '&copy; OpenStreetMap'
        });

        const satelliteView = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
            attribution: 'Esri'
        });

        map = L.map('map', {
            center: [initialLat, initialLng],
            zoom: 15,
            layers: [streetView]
        });

        L.control.layers({
            "Street Map": streetView,
            "Satellite": satelliteView
        }).addTo(map);

        // Add Geocoder Search
        L.Control.geocoder({
            defaultMarkGeocode: false,
            placeholder: "Search location..."
        }).on('markgeocode', function(e) {
            map.fitBounds(e.geocode.bbox);
            updateMarker(e.geocode.center.lat, e.geocode.center.lng);
        }).addTo(map);

        // Create Custom Green Icon Pin
        const greenIcon = L.divIcon({
            className: 'custom-green-pin-wrapper',
            html: `<div class="custom-green-pin"></div>`,
            iconSize: [32, 32],
            iconAnchor: [16, 32]
        });

        function updateMarker(lat, lng) {
            if (marker) {
                marker.setLatLng([lat, lng]);
            } else {
                marker = L.marker([lat, lng], {
                    draggable: true,
                    icon: greenIcon
                }).addTo(map);

                marker.on('dragend', function(e) {
                    setCoordinates(marker.getLatLng().lat, marker.getLatLng().lng);
                });
            }
            setCoordinates(lat, lng);
        }

        function setCoordinates(lat, lng) {
            document.getElementById('latitude').value = parseFloat(lat).toFixed(6);
            document.getElementById('longitude').value = parseFloat(lng).toFixed(6);
        }

        // Initialize Marker
        updateMarker(initialLat, initialLng);

        // Listen for manual coordinate inputs
        [document.getElementById('latitude'), document.getElementById('longitude')].forEach(input => {
            input.addEventListener('change', function() {
                const lat = parseFloat(document.getElementById('latitude').value);
                const lng = parseFloat(document.getElementById('longitude').value);
                if (!isNaN(lat) && !isNaN(lng)) {
                    map.setView([lat, lng], map.getZoom());
                    updateMarker(lat, lng);
                }
            });
        });

        map.on('click', function(e) {
            updateMarker(e.latlng.lat, e.latlng.lng);
        });
    });

    function resetMapLocation() {
        if (map) {
            map.setView([initialLat, initialLng], 15);
            if (marker) marker.setLatLng([initialLat, initialLng]);
            document.getElementById('latitude').value = initialLat.toFixed(6);
            document.getElementById('longitude').value = initialLng.toFixed(6);
        }
    }

    function previewBranchLogo(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                const preview = document.getElementById('logoPreview');
                const uploadIcon = document.getElementById('logoUploadIcon');
                if (preview) {
                    preview.src = e.target.result;
                    preview.classList.remove('d-none');
                }
                if (uploadIcon) uploadIcon.classList.add('d-none');
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function updateCharCount(textarea) {
        const countSpan = document.getElementById('descCharCount');
        if (countSpan) {
            countSpan.textContent = `${textarea.value.length} / 500`;
        }
    }

    let paymentMethodIndex = {{ count(old('payment_methods', $branch->payment_methods ?? [])) }};
    function addPaymentMethod() {
        const container = document.getElementById('paymentMethodsContainer');
        const index = paymentMethodIndex++;
        const row = document.createElement('div');
        row.className = 'payment-method-row d-flex gap-2 align-items-start bg-light p-2 rounded border mt-2';
        row.innerHTML = `
            <div class="flex-grow-1 row g-2">
                <div class="col-md-3">
                    <select name="payment_methods[${index}][type]" class="form-select form-select-sm" required>
                        <option value="{{ __('branches.mobile_money') }}">{{ __('branches.mobile_money') }}</option>
                        <option value="Bank">{{ __('branches.bank_account') }}</option>
                    </select>
                </div>
                <div class="col-md-3">
                    <input type="text" name="payment_methods[${index}][provider]" class="form-control form-control-sm" placeholder="${'{{ __('branches.provider_placeholder') }}'}" required>
                </div>
                <div class="col-md-3">
                    <input type="text" name="payment_methods[${index}][account_name]" class="form-control form-control-sm" placeholder="{{ __('branches.account_name') }}">
                </div>
                <div class="col-md-3">
                    <input type="text" name="payment_methods[${index}][account_number]" class="form-control form-control-sm" placeholder="{{ __('branches.lipa_namba') }}" required>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger px-2" onclick="this.closest('.payment-method-row').remove()">
                <i class="bi bi-trash"></i>
            </button>
        `;
        container.appendChild(row);
    }
</script>
@endpush