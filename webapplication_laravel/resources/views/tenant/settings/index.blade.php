@extends('layouts.business')

@section('title', __('messages.business_settings'))

@section('content')
@php
    $mainBranch = $business->branches()->where('status', 'active')->first();
    $storefrontUrl = '';
    $qrCodeSvg = '';
    $base64Png = '';
    if ($mainBranch) {
        $storefrontUrl = $business->getStorefrontUrl($mainBranch->id);
        $isHotel = $business->isHotel();
        
        $qrBase = \SimpleSoftwareIO\QrCode\Facades\QrCode::style('round')
            ->eye('circle')
            ->color($isHotel ? 212 : 11, $isHotel ? 175 : 158, $isHotel ? 55 : 89)
            ->margin(1)
            ->errorCorrection('H');
        
        if ($business->logo && file_exists(public_path('storage/' . $business->logo))) {
            $ext = pathinfo(public_path('storage/' . $business->logo), PATHINFO_EXTENSION);
            if (in_array(strtolower($ext), ['png', 'jpg', 'jpeg'])) {
                try {
                    $qrBase->merge(public_path('storage/' . $business->logo), 0.25, true);
                } catch (\Exception $e) {}
            }
        }
        
        try {
            $qrCodePng = $qrBase->format('png')->size(1000)->generate($storefrontUrl);
            $base64Png = base64_encode($qrCodePng);
            $qrCodeSvg = $qrBase->format('svg')->size(150)->generate($storefrontUrl);
        } catch (\Exception $e) {}
    }

    $catSlug = strtolower($business->category->slug ?? '');
    $isHotelBiz = (bool) ($business && $business->isHotel());
@endphp

<style>
    :root {
        --st-primary: #0b9e59;
        --st-primary-soft: rgba(11, 158, 89, 0.08);
        --st-text: #101828;
        --st-muted: #667085;
        --st-border: #eaecf0;
        --st-bg: #f9fafb;
    }

    .settings-page {
        font-family: 'Inter', sans-serif;
    }

    /* Tabs Styling */
    .settings-nav-card {
        border-radius: 16px;
        border: 1px solid var(--st-border);
        background: #fff;
    }

    .settings-nav .nav-link {
        color: var(--st-muted);
        font-weight: 600;
        padding: 12px 16px;
        border-radius: 10px;
        border: 1px solid transparent;
        background: transparent;
        transition: all 0.2s ease;
        text-align: left;
        width: 100%;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    .settings-nav .nav-link:hover {
        background-color: var(--st-bg);
        color: var(--st-text);
    }

    .settings-nav .nav-link.active {
        background-color: var(--st-primary-soft);
        color: var(--st-primary);
        box-shadow: none;
    }

    .settings-nav .nav-link i {
        font-size: 1.1rem;
    }

    /* Content Cards */
    .settings-card {
        border-radius: 16px;
        border: 1px solid var(--st-border);
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.05);
        background: #ffffff;
    }

    .section-title {
        color: var(--st-text);
        font-size: 1.2rem;
        font-weight: 700;
    }

    .section-subtitle {
        color: var(--st-muted);
        font-size: 0.875rem;
    }

    /* Form Elements */
    .form-label {
        font-size: 0.875rem;
        font-weight: 600;
        color: var(--st-text);
        margin-bottom: 6px;
    }

    .form-control, .form-select {
        border: 1px solid var(--st-border);
        border-radius: 10px;
        padding: 10px 14px;
        font-size: 0.95rem;
        transition: all 0.2s ease;
        background-color: #fff;
    }

    .form-control:focus, .form-select:focus {
        border-color: #93c5fd;
        box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.08);
        outline: none;
    }

    /* Upload Area Styling */
    .upload-card {
        border: 1px dashed var(--st-border);
        border-radius: 12px;
        padding: 16px;
        background: var(--st-bg);
        transition: all 0.2s ease;
    }

    .upload-card:hover {
        border-color: var(--st-primary);
    }

    .upload-preview-box {
        width: 48px;
        height: 48px;
        border-radius: 10px;
        border: 1px solid var(--st-border);
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        flex-shrink: 0;
    }

    .upload-preview-box img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* Toggle switches */
    .form-switch .form-check-input {
        width: 2.5rem;
        height: 1.25rem;
        margin-left: -3em;
        cursor: pointer;
    }

    .form-switch .form-check-input:checked {
        background-color: var(--st-primary);
        border-color: var(--st-primary);
    }

    /* Live Preview Mockup */
    .storefront-mockup {
        width: 100%;
        max-width: 270px;
        height: 540px;
        border: 11px solid #101828 !important;
        border-radius: 40px !important;
        overflow: hidden;
        background: #f8fafc;
        box-shadow: 0 20px 40px rgba(16, 24, 40, 0.15);
        position: relative;
        margin: 0 auto;
    }

    .mockup-notch {
        position: absolute;
        top: 0;
        left: 50%;
        transform: translateX(-50%);
        width: 90px;
        height: 18px;
        background: #101828;
        border-bottom-left-radius: 14px;
        border-bottom-right-radius: 14px;
        z-index: 99;
    }

    .mockup-screen {
        height: 100%;
        position: relative;
        overflow: hidden;
        background: #f8fafc;
    }

    /* Product card bounce animation on hover */
    .mockup-screen .card {
        transition: all 0.25s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        cursor: pointer;
    }
    .mockup-screen .card:hover {
        transform: translateY(-2px);
        box-shadow: 0 4px 12px rgba(16, 24, 40, 0.08) !important;
    }

    /* Success checkmark animation styles */
    .success-checkmark {
        width: 60px;
        height: 60px;
        margin: 0 auto;
    }
    .success-checkmark .check-icon {
        width: 60px;
        height: 60px;
        position: relative;
        border-radius: 50%;
        box-sizing: content-box;
        border: 4px solid #08a66c;
    }
    .success-checkmark .check-icon::before {
        top: 3px;
        left: -2px;
        width: 24px;
        transform-origin: 100% 50%;
        border-radius: 100px 0 0 100px;
    }
    .success-checkmark .check-icon::after {
        top: 0;
        left: 24px;
        width: 48px;
        transform-origin: 0 50%;
        border-radius: 0 100px 100px 0;
    }
    .success-checkmark .check-icon::before, .success-checkmark .check-icon::after {
        content: '';
        height: 60px;
        position: absolute;
        background: #ffffff;
        transform: rotate(-45deg);
    }
    .success-checkmark .check-icon .icon-line {
        height: 5px;
        background-color: #08a66c;
        display: block;
        border-radius: 2px;
        position: absolute;
        z-index: 10;
    }
    .success-checkmark .check-icon .icon-line.line-tip {
        top: 35px;
        left: 14px;
        width: 20px;
        transform: rotate(45deg);
        animation: icon-line-tip 0.75s;
    }
    .success-checkmark .check-icon .icon-line.line-long {
        top: 30px;
        right: 12px;
        width: 32px;
        transform: rotate(-45deg);
        animation: icon-line-long 0.75s;
    }
    .success-checkmark .check-icon .icon-circle {
        width: 60px;
        height: 60px;
        border: 4px solid rgba(8, 166, 108, 0.5);
        border-radius: 50%;
        box-sizing: content-box;
        position: absolute;
        left: -4px;
        top: -4px;
        z-index: 20;
    }
    .success-checkmark .check-icon .icon-fix {
        width: 5px;
        height: 54px;
        background-color: #ffffff;
        position: absolute;
        left: 24px;
        top: 4px;
        z-index: 99;
        transform: rotate(-45deg);
    }

    @keyframes icon-line-tip {
        0% { width: 0; left: 1px; top: 19px; }
        54% { width: 0; left: 1px; top: 19px; }
        70% { width: 50px; left: -8px; top: 37px; }
        84% { width: 17px; left: 21px; top: 48px; }
        100% { width: 20px; left: 14px; top: 35px; }
    }
    @keyframes icon-line-long {
        0% { width: 0; right: 46px; top: 54px; }
        65% { width: 0; right: 46px; top: 54px; }
        84% { width: 55px; right: 0px; top: 35px; }
        100% { width: 32px; right: 12px; top: 30px; }
    }

    /* Breadcrumbs */
    .breadcrumb-item a {
        color: var(--st-muted);
        font-weight: 500;
        font-size: 0.85rem;
    }

    .breadcrumb-item.active {
        color: var(--st-text);
        font-weight: 600;
        font-size: 0.85rem;
    }

    .status-indicator {
        font-size: 0.875rem;
        color: var(--st-muted);
    }

    .status-indicator.saved {
        color: #08a66c;
    }

    /* Business Mode Selector Cards */
    .business-mode-card {
        border: 1.5px solid var(--st-border) !important;
        background: #ffffff !important;
        color: var(--st-text) !important;
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .business-mode-card:hover {
        border-color: #cbd5e1 !important;
        background: #f8fafc !important;
        transform: translateY(-2px);
    }
    .business-mode-card .mode-check-icon {
        opacity: 0;
        transition: opacity 0.2s ease;
    }
    .btn-check:checked + .business-mode-card {
        border-color: var(--st-primary) !important;
        background: rgba(11, 158, 89, 0.05) !important;
        box-shadow: 0 4px 14px rgba(11, 158, 89, 0.12) !important;
    }
    .btn-check:checked + .business-mode-card .mode-check-icon {
        opacity: 1;
        color: var(--st-primary) !important;
    }
    html[data-bs-theme="dark"] .business-mode-card {
        background: #0f172a !important;
        border-color: #1e293b !important;
        color: #f1f5f9 !important;
    }
    html[data-bs-theme="dark"] .business-mode-card:hover {
        background: #1e293b !important;
        border-color: #334155 !important;
    }
    html[data-bs-theme="dark"] .btn-check:checked + .business-mode-card {
        background: rgba(11, 158, 89, 0.15) !important;
        border-color: var(--st-primary) !important;
    }
    html[data-bs-theme="dark"] .business-mode-card .text-muted {
        color: #94a3b8 !important;
    }
</style>

<div class="settings-page container-fluid px-0">
    <!-- Top Header -->
    <div class="d-flex flex-column mb-4">
        <nav aria-label="breadcrumb" class="mb-1">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="#" class="text-decoration-none">{{ __('messages.settings') }}</a></li>
                <li class="breadcrumb-item active" aria-current="page">{{ __('messages.business_settings') }}</li>
            </ol>
        </nav>
        
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h3 class="fw-bold text-dark mb-1">{{ __('messages.business_settings') }}</h3>
                <p class="text-muted mb-0 small">{{ __('messages.manage_your_business-level_configurations_and_preferences.') }}</p>
            </div>
            
            <div class="d-flex align-items-center gap-3">
                <div id="saveStatus" class="status-indicator saved d-flex align-items-center gap-1">
                    <i class="bi bi-check-circle-fill"></i> {{ __('messages.all_changes_saved') }}
                </div>
                
                <button type="button" onclick="document.getElementById('settingsForm').submit();" class="btn btn-primary rounded-pill px-4 py-2 shadow-sm fw-bold d-flex align-items-center gap-2" style="background-color: var(--st-primary); border-color: var(--st-primary);">
                    <i class="bi bi-check2"></i> {{ __('messages.save_changes') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Alerts --}}
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-4 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-check-circle-fill fs-5 me-2"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-4 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <ul class="mb-0 small fw-bold list-unstyled">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <form id="settingsForm" action="{{ route('tenant.settings.update') }}" method="POST" enctype="multipart/form-data">
        @csrf
        <input type="hidden" name="phone" id="hiddenPhone" value="{{ $business->phone ?? '' }}">

        <div class="row g-4">
            <!-- Left Navigation Sidebar -->
            <div class="col-lg-3">
                <div class="settings-nav-card p-3">
                    <div class="nav flex-column nav-pills settings-nav gap-2" id="v-pills-tab" role="tablist" aria-orientation="vertical">
                        <button class="nav-link active" id="v-pills-storefront-tab" data-bs-toggle="pill" data-bs-target="#v-pills-storefront" type="button" role="tab" aria-controls="v-pills-storefront" aria-selected="true">
                            <i class="bi bi-shop"></i> {{ __('messages.storefront') }}
                        </button>
                        <button class="nav-link" id="v-pills-localization-tab" data-bs-toggle="pill" data-bs-target="#v-pills-localization" type="button" role="tab" aria-controls="v-pills-localization" aria-selected="false">
                            <i class="bi bi-globe"></i> {{ __('messages.localization') }}
                        </button>
                        @if($isHotelBiz)
                        <button class="nav-link" id="v-pills-housekeeping-tab" data-bs-toggle="pill" data-bs-target="#v-pills-housekeeping" type="button" role="tab" aria-controls="v-pills-housekeeping" aria-selected="false">
                            <i class="bi bi-brush text-primary"></i> {{ __('messages.housekeeping_hotel') }}
                        </button>
                        <button class="nav-link" id="v-pills-consumption-tab" data-bs-toggle="pill" data-bs-target="#v-pills-consumption" type="button" role="tab" aria-controls="v-pills-consumption" aria-selected="false">
                            <i class="bi bi-shop text-primary"></i> {{ __('messages.guest_consumption_fb') }}
                        </button>
                        <button class="nav-link" id="v-pills-laundry-tab" data-bs-toggle="pill" data-bs-target="#v-pills-laundry" type="button" role="tab" aria-controls="v-pills-laundry" aria-selected="false">
                            <i class="bi bi-basket text-primary"></i> {{ __('messages.hotel_laundry') }}
                        </button>
                        <button class="nav-link" id="v-pills-minibar-tab" data-bs-toggle="pill" data-bs-target="#v-pills-minibar" type="button" role="tab" aria-controls="v-pills-minibar" aria-selected="false">
                            <i class="bi bi-cup-straw text-primary"></i> {{ __('messages.hotel_minibar') }}
                        </button>
                        @endif
                        <button class="nav-link" id="v-pills-stock-tab" data-bs-toggle="pill" data-bs-target="#v-pills-stock" type="button" role="tab" aria-controls="v-pills-stock" aria-selected="false">
                            <i class="bi bi-box-seam"></i> {{ __('messages.stock_rules') }}
                        </button>
                        <button class="nav-link" id="v-pills-profit-share-tab" data-bs-toggle="pill" data-bs-target="#v-pills-profit-share" type="button" role="tab" aria-controls="v-pills-profit-share" aria-selected="false">
                            <i class="bi bi-pie-chart text-success"></i> {{ __('messages.profit_sharing') }}
                        </button>
                        <button class="nav-link" id="v-pills-receipt-tab" data-bs-toggle="pill" data-bs-target="#v-pills-receipt" type="button" role="tab" aria-controls="v-pills-receipt" aria-selected="false">
                            <i class="bi bi-receipt"></i> {{ __('messages.receipts') }}
                        </button>
                        <button class="nav-link" id="v-pills-invoice-tab" data-bs-toggle="pill" data-bs-target="#v-pills-invoice" type="button" role="tab" aria-controls="v-pills-invoice" aria-selected="false">
                            <i class="bi bi-file-earmark-text"></i> {{ __('messages.invoice_and_signature') }}
                        </button>
                        <button class="nav-link" id="v-pills-payment-tab" data-bs-toggle="pill" data-bs-target="#v-pills-payment" type="button" role="tab" aria-controls="v-pills-payment" aria-selected="false">
                            <i class="bi bi-wallet2"></i> {{ __('messages.payment_modes_lipa_namba') }}
                        </button>
                        <button class="nav-link" id="v-pills-lounge-tab" data-bs-toggle="pill" data-bs-target="#v-pills-lounge" type="button" role="tab" aria-controls="v-pills-lounge" aria-selected="false">
                            <i class="bi bi-images"></i> {{ __('messages.front_lounge_photos') }}
                        </button>
                    </div>
                </div>
            </div>

            <!-- Central Form Tabs -->
            <div class="col-lg-9">
                <div class="tab-content" id="v-pills-tabContent">
                    
                    <!-- Storefront Tab -->
                    <div class="tab-pane fade show active" id="v-pills-storefront" role="tabpanel" aria-labelledby="v-pills-storefront-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="mb-4">
                                <h5 class="section-title mb-1">{{ __('messages.storefront_details') }}</h5>
                                <p class="section-subtitle mb-0">{{ __('messages.configure_how_your_business_storefront_appears_to_customers.') }}</p>
                            </div>
                            
                            <div class="row g-4">
                                {{-- Business Operation Mode (POS, Service, Both) --}}
                                <div class="col-12 pb-4 border-bottom">
                                    <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                        <div>
                                            <label class="form-label fw-bold fs-6 mb-1 text-dark">
                                                <i class="bi bi-gear-wide-connected text-primary me-1"></i> {{ __('messages.business_operation_mode') }}
                                            </label>
                                            <p class="text-muted small mb-0">{{ __('messages.business_operation_mode_desc') }}</p>
                                        </div>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1.5 small fw-semibold">
                                            {{ __('messages.mode_current_status') }}: {{ strtoupper($business->type ?? 'both') }}
                                        </span>
                                    </div>
                                    <div class="row g-3 mt-1">
                                        <div class="col-md-4">
                                            <input type="radio" class="btn-check" name="type" id="mode_both" value="both" {{ ($business->type ?? 'both') === 'both' ? 'checked' : '' }}>
                                            <label class="btn btn-outline-primary w-100 p-3 rounded-4 text-start d-flex flex-column h-100 business-mode-card" for="mode_both">
                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                    <span class="fw-bold fs-6"><i class="bi bi-layers-fill text-primary me-1.5"></i> {{ __('messages.mode_both_title') }}</span>
                                                    <i class="bi bi-check-circle-fill text-primary mode-check-icon fs-5"></i>
                                                </div>
                                                <small class="text-muted lh-sm">{{ __('messages.mode_both_desc') }}</small>
                                            </label>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="radio" class="btn-check" name="type" id="mode_pos" value="pos" {{ ($business->type ?? '') === 'pos' ? 'checked' : '' }}>
                                            <label class="btn btn-outline-primary w-100 p-3 rounded-4 text-start d-flex flex-column h-100 business-mode-card" for="mode_pos">
                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                    <span class="fw-bold fs-6"><i class="bi bi-cart-check-fill text-success me-1.5"></i> {{ __('messages.mode_pos_title') }}</span>
                                                    <i class="bi bi-check-circle-fill text-success mode-check-icon fs-5"></i>
                                                </div>
                                                <small class="text-muted lh-sm">{{ __('messages.mode_pos_desc') }}</small>
                                            </label>
                                        </div>
                                        <div class="col-md-4">
                                            <input type="radio" class="btn-check" name="type" id="mode_service" value="service" {{ ($business->type ?? '') === 'service' ? 'checked' : '' }}>
                                            <label class="btn btn-outline-primary w-100 p-3 rounded-4 text-start d-flex flex-column h-100 business-mode-card" for="mode_service">
                                                <div class="d-flex align-items-center justify-content-between mb-2">
                                                    <span class="fw-bold fs-6"><i class="bi bi-tools text-warning me-1.5"></i> {{ __('messages.mode_service_title') }}</span>
                                                    <i class="bi bi-check-circle-fill text-warning mode-check-icon fs-5"></i>
                                                </div>
                                                <small class="text-muted lh-sm">{{ __('messages.mode_service_desc') }}</small>
                                            </label>
                                        </div>
                                    </div>
                                </div>

                                {{-- Business Phone Number --}}
                                <div class="col-12">
                                    <label class="form-label">{{ __('messages.business_phone_number') }}</label>
                                    <div class="input-group input-group-lg border rounded-3 overflow-hidden" style="border-color: var(--st-border) !important;">
                                        <span class="input-group-text border-0 bg-white pe-1 d-flex align-items-center gap-2">
                                            <img id="phoneFlag" src="https://flagcdn.com/w20/tz.png" style="width: 20px; height: 13px; object-fit: cover; border-radius: 2px;">
                                            <select id="countryCodeSelect" class="border-0 bg-transparent fw-semibold" style="outline: none; font-size: 14px; color: var(--st-text); padding-right: 5px; cursor: pointer;">
                                                <option value="+255" data-flag="tz" selected>+255</option>
                                                <option value="+256" data-flag="ug">+256</option>
                                                <option value="+254" data-flag="ke">+254</option>
                                                <option value="+250" data-flag="rw">+250</option>
                                                <option value="+257" data-flag="bi">+257</option>
                                                <option value="+27" data-flag="za">+27</option>
                                                <option value="+1" data-flag="us">+1</option>
                                            </select>
                                        </span>
                                        <input type="text" id="phoneInput" class="form-control border-0 bg-white fw-semibold" style="font-size: 15px;" placeholder="712 345 678">
                                    </div>
                                    <small class="text-muted mt-2 d-block">{{ __('messages.phone_number_displayed_on_store') }}</small>
                                </div>

                                {{-- Business Logo and Storefront Banner Card --}}
                                <div class="col-12">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label">{{ __('messages.business_logo') }}</label>
                                            <div class="upload-card shadow-sm p-3" style="border: 1px dashed var(--st-primary); background: #fdfefe; border-radius: 14px;">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div class="d-flex align-items-center gap-3 min-width-0">
                                                        <div class="upload-preview-box rounded-circle border shadow-sm d-flex align-items-center justify-content-center bg-white" style="width: 52px; height: 52px; overflow: hidden; flex-shrink: 0;">
                                                            @if($business->logo)
                                                                <img id="logoPreview" src="{{ asset('storage/' . $business->logo) }}" style="width: 100%; height: 100%; object-fit: cover;">
                                                            @else
                                                                <div id="logoPlaceholder" class="w-100 h-100 d-flex align-items-center justify-content-center text-white fw-bold" style="background: linear-gradient(135deg, var(--st-primary), #00ba70); font-size: 18px;">
                                                                    {{ strtoupper(substr($business->name ?? 'S', 0, 1)) }}
                                                                </div>
                                                                <img id="logoPreview" src="" class="w-100 h-100 object-fit-cover d-none">
                                                            @endif
                                                        </div>
                                                        <div class="min-width-0">
                                                            <div class="fw-bold text-dark small text-truncate" id="logoFileName" style="max-width: 130px;">
                                                                {{ $business->logo ? basename($business->logo) : __('messages.no_logo_selected') }}
                                                            </div>
                                                            <div class="d-flex align-items-center gap-1.5 mt-1">
                                                                @if($business->logo)
                                                                    <span class="text-success x-small fw-semibold d-flex align-items-center gap-1"><i class="bi bi-check-circle-fill"></i> Uploaded</span>
                                                                @else
                                                                    <span class="text-muted x-small">{{ __('messages.recommended_size_300') }}</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold border-2" onclick="document.getElementById('logoInput').click();" style="font-size: 12px; border-color: var(--st-primary-soft); color: var(--st-primary);">
                                                        {{ __('messages.choose_file') }}
                                                    </button>
                                                </div>
                                                <input type="file" name="logo" id="logoInput" class="d-none" accept="image/jpeg,image/png,image/jpg,image/svg+xml">
                                                <div id="logoLoading" class="small text-primary mt-2 d-none">
                                                    <i class="bi bi-arrow-clockwise animate-spin"></i> Compressing image...
                                                </div>
                                            </div>
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label">{{ __('messages.storefront_banner') }}</label>
                                            <div class="upload-card shadow-sm p-3" style="border: 1px dashed var(--st-primary); background: #fdfefe; border-radius: 14px;">
                                                <div class="d-flex align-items-center justify-content-between">
                                                    <div class="d-flex align-items-center gap-3 min-width-0">
                                                        <div class="upload-preview-box rounded-3 border shadow-sm d-flex align-items-center justify-content-center bg-white" style="width: 52px; height: 52px; overflow: hidden; flex-shrink: 0;">
                                                            @if($business->banner)
                                                                <img id="bannerPreview" src="{{ asset('storage/' . $business->banner) }}" style="width: 100%; height: 100%; object-fit: cover;">
                                                            @else
                                                                <div id="bannerPlaceholder" class="w-100 h-100 d-flex align-items-center justify-content-center text-muted bg-light" style="font-size: 20px;">
                                                                    <i class="bi bi-card-image"></i>
                                                                </div>
                                                                <img id="bannerPreview" src="" class="w-100 h-100 object-fit-cover d-none">
                                                            @endif
                                                        </div>
                                                        <div class="min-width-0">
                                                            <div class="fw-bold text-dark small text-truncate" id="bannerFileName" style="max-width: 130px;">
                                                                {{ $business->banner ? basename($business->banner) : __('messages.no_banner_selected') }}
                                                            </div>
                                                            <div class="d-flex align-items-center gap-1.5 mt-1">
                                                                @if($business->banner)
                                                                    <span class="text-success x-small fw-semibold d-flex align-items-center gap-1"><i class="bi bi-check-circle-fill"></i> Uploaded</span>
                                                                @else
                                                                    <span class="text-muted x-small">1200x400px recommended</span>
                                                                @endif
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold border-2" onclick="document.getElementById('bannerInput').click();" style="font-size: 12px; border-color: var(--st-primary-soft); color: var(--st-primary);">
                                                        {{ __('messages.choose_file') }}
                                                    </button>
                                                </div>
                                                <input type="file" name="banner" id="bannerInput" class="d-none" accept="image/jpeg,image/png,image/jpg,image/webp">
                                                <div id="bannerLoading" class="small text-primary mt-2 d-none">
                                                    <i class="bi bi-arrow-clockwise animate-spin"></i> Compressing image...
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>

                                    {{-- Smart POS Storefront QR Code --}}
                                    <div class="col-12 mt-4 pt-4 border-top">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <div>
                                                <h6 class="fw-bold text-dark mb-1">
                                                    <i class="bi bi-qr-code-scan text-success me-1"></i> {{ __('messages.pos_storefront_catalog_qr_code') }}
                                                </h6>
                                                <p class="text-muted small mb-0">{{ __('messages.scan_qr_code_instruction') }}</p>
                                            </div>
                                        </div>
                                        
                                        @if($mainBranch)
                                            <div class="p-3.5 rounded-4 bg-light border d-flex flex-column flex-sm-row align-items-center gap-4 mt-3" style="border-color: var(--st-border) !important;">
                                                <div class="qr-code-wrapper bg-white p-2.5 rounded-3 shadow-sm border d-flex align-items-center justify-content-center" style="width: 140px; height: 140px; flex-shrink: 0;">
                                                    {!! $qrCodeSvg !!}
                                                </div>
                                                <div class="text-center text-sm-start flex-grow-1 min-width-0">
                                                    <div class="h6 fw-black text-dark mb-1">{{ $business->name }} • {{ $mainBranch->name }}</div>
                                                    <div class="d-flex align-items-center justify-content-center justify-content-sm-start gap-2 mb-3 text-muted small">
                                                        <span id="qrUrlText" class="text-truncate fw-semibold text-success" style="max-width: 280px;">{{ $storefrontUrl }}</span>
                                                        <button type="button" class="btn btn-link p-0 text-decoration-none text-primary" onclick="copyStorefrontUrl()" title="Copy Link">
                                                            <i class="bi bi-copy"></i>
                                                        </button>
                                                    </div>
                                                    <div class="d-flex flex-wrap justify-content-center justify-content-sm-start gap-2">
                                                        <a href="data:image/png;base64,{{ $base64Png }}" download="{{ Str::slug($business->name) }}-pos-storefront-qr.png" class="btn btn-success rounded-pill px-3 py-1.5 fw-bold shadow-sm d-flex align-items-center gap-2" style="font-size: 13px;">
                                                            <i class="bi bi-download"></i> {{ __('messages.download_pos_qr_code_png') }}
                                                        </a>
                                                        <a href="{{ $storefrontUrl }}" target="_self" class="btn btn-white border rounded-pill px-3 py-1.5 fw-semibold shadow-sm text-dark d-flex align-items-center gap-2" style="font-size: 13px; background: white;">
                                                            <i class="bi bi-box-arrow-up-right"></i> {{ __('messages.open_online_store') }}
                                                        </a>
                                                    </div>
                                                </div>
                                            </div>
                                        @else
                                            <div class="alert alert-warning border-0 shadow-sm rounded-3 mt-3">
                                                <i class="bi bi-exclamation-triangle-fill me-2"></i> Unahitaji kuwa na angalau branch moja amilifu ili kutengeneza QR Code ya Duka la POS.
                                            </div>
                                        @endif
                                    </div>
                            </div>
                        </div>
                    </div>

                    <!-- Localization Tab -->
                    <div class="tab-pane fade" id="v-pills-localization" role="tabpanel" aria-labelledby="v-pills-localization-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="mb-4">
                                <h5 class="section-title mb-1">{{ __('messages.localization') }}</h5>
                                <p class="section-subtitle mb-0">{{ __('messages.localization_description') }}</p>
                            </div>
                            
                            <div class="row g-4">
                                {{-- Currency Select --}}
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('messages.primary_currency') }}</label>
                                    <select name="currency" class="form-select form-select-lg select2" required>
                                        @php
                                        $currencies = [
                                            'TZS' => 'Tanzanian Shilling (TZS)',
                                            'USD' => 'US Dollar ($)',
                                            'EUR' => 'Euro (€)',
                                            'GBP' => 'British Pound (£)',
                                            'KES' => 'Kenyan Shilling (KES)',
                                            'UGX' => 'Ugandan Shilling (UGX)',
                                            'RWF' => 'Rwandan Franc (RWF)',
                                            'BIF' => 'Burundian Franc (BIF)',
                                            'ZAR' => 'South African Rand (ZAR)',
                                            'NGN' => 'Nigerian Naira (₦)',
                                            'INR' => 'Indian Rupee (₹)',
                                            'AED' => 'UAE Dirham',
                                            'CNY' => 'Chinese Yuan (¥)'
                                        ];
                                        $selectedCurrency = $settings->currency ?? 'TZS';
                                        @endphp
                                        @foreach($currencies as $code => $name)
                                            <option value="{{ $code }}" {{ $selectedCurrency == $code ? 'selected' : '' }}>
                                                {{ $name }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted mt-2 d-block">{{ __('messages.currency_description') }}</small>
                                </div>

                                {{-- Timezone Select --}}
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('messages.business_timezone') }}</label>
                                    <select name="timezone" class="form-select form-select-lg select2">
                                        @foreach(timezone_identifiers_list() as $tz)
                                            <option value="{{ $tz }}" {{ ($settings->timezone ?? config('app.timezone')) == $tz ? 'selected' : '' }}>{{ $tz }}</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted mt-2 d-block">{{ __('messages.timezone_description') }}</small>
                                </div>

                                @if($isHotelBiz)
                                <div class="col-12 mt-4 pt-3 border-top">
                                    <div class="d-flex align-items-center justify-content-between p-3 rounded-4 bg-light border">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1"><i class="bi bi-brush text-primary me-2"></i>{{ __('messages.housekeeping_maintenance_module') }}</h6>
                                            <p class="text-muted small mb-0">{{ __('messages.housekeeping_maintenance_description') }}</p>
                                        </div>
                                        <div class="form-check form-switch fs-4 mb-0">
                                            <input class="form-check-input" type="checkbox" name="enable_housekeeping_setting" value="1" {{ $business->enable_housekeeping ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Housekeeping & Hotel Operations Tab -->
                    @if($isHotelBiz)
                    <div class="tab-pane fade" id="v-pills-housekeeping" role="tabpanel" aria-labelledby="v-pills-housekeeping-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="mb-4">
                                <h5 class="section-title mb-1"><i class="bi bi-brush text-primary me-2"></i>{{ __('messages.housekeeping_hotel_operations') }}</h5>
                                <p class="section-subtitle mb-0">{{ __('messages.housekeeping_hotel_operations_description') }}</p>
                            </div>

                            <div class="row g-4">
                                <!-- Module Toggle -->
                                <div class="col-12">
                                    <div class="d-flex align-items-center justify-content-between p-3.5 rounded-4 bg-light border">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1"><i class="bi bi-toggle-on text-success me-2 fs-5"></i>{{ __('messages.enable_housekeeping_module') }}</h6>
                                            <p class="text-muted small mb-0">{{ __('messages.housekeeping_module_description') }}</p>
                                        </div>
                                        <div class="form-check form-switch fs-4 mb-0">
                                            <input class="form-check-input" type="checkbox" name="enable_housekeeping_setting" value="1" {{ $business->enable_housekeeping ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                <!-- Operational Hours & Shifts -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Housekeeping Shift Start Time</label>
                                    <input type="time" name="hk_start_time" class="form-control" value="{{ $settings->hk_start_time ?? '08:00' }}">
                                    <small class="text-muted mt-1 d-block">Start time for housekeeping shifts.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Housekeeping Shift End Time</label>
                                    <input type="time" name="hk_end_time" class="form-control" value="{{ $settings->hk_end_time ?? '16:00' }}">
                                    <small class="text-muted mt-1 d-block">End time for housekeeping shifts.</small>
                                </div>

                                <!-- Stayover Window -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Stayover Target Window Start</label>
                                    <input type="time" name="hk_stayover_start_time" class="form-control" value="{{ $settings->hk_stayover_start_time ?? '09:00' }}">
                                    <small class="text-muted mt-1 d-block">Target window start time for daily stayover cleaning.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Stayover Target Window End</label>
                                    <input type="time" name="hk_stayover_end_time" class="form-control" value="{{ $settings->hk_stayover_end_time ?? '14:00' }}">
                                    <small class="text-muted mt-1 d-block">Target window end time for daily stayover cleaning.</small>
                                </div>

                                <!-- Cleaning Durations -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Est. Stayover Cleaning Duration (Minutes)</label>
                                    <input type="number" name="hk_default_duration" class="form-control" value="{{ $settings->hk_default_duration ?? 30 }}" min="5" max="480">
                                    <small class="text-muted mt-1 d-block">Target cleaning duration for occupied room stayovers.</small>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fw-bold">Est. Checkout Turnover Duration (Minutes)</label>
                                    <input type="number" name="hk_checkout_cleaning_duration" class="form-control" value="{{ $settings->hk_checkout_cleaning_duration ?? 60 }}" min="5" max="480">
                                    <small class="text-muted mt-1 d-block">Target turnover cleaning duration after guest checkout.</small>
                                </div>

                                <!-- Workflows & Automation Rules -->
                                <div class="col-12 mt-2">
                                    <h6 class="fw-bold text-dark mb-3 border-bottom pb-2"><i class="bi bi-gear-wide-connected text-primary me-2"></i>Automation Rules & Inspection Workflows</h6>
                                    
                                    <div class="d-flex flex-column gap-3">
                                        <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                                            <div>
                                                <label class="fw-bold text-dark d-block mb-1" for="hk_stayover_enabled">Daily Stayover Cleaning</label>
                                                <span class="text-muted small">Enable daily stayover cleaning task generation for guests staying multiple nights.</span>
                                            </div>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" name="hk_stayover_enabled" id="hk_stayover_enabled" value="1" {{ ($settings->hk_stayover_enabled ?? true) ? 'checked' : '' }}>
                                            </div>
                                        </div>

                                        <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                                            <div>
                                                <label class="fw-bold text-dark d-block mb-1" for="hk_auto_daily_task">Auto-Schedule Daily Tasks (Hourly Scheduler)</label>
                                                <span class="text-muted small">Automatically trigger daily stayover cleaning task generation via background schedule.</span>
                                            </div>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" name="hk_auto_daily_task" id="hk_auto_daily_task" value="1" {{ ($settings->hk_auto_daily_task ?? true) ? 'checked' : '' }}>
                                            </div>
                                        </div>

                                        <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                                            <div>
                                                <label class="fw-bold text-dark d-block mb-1" for="hk_auto_dirty_checkout">Auto Flag Room 'Dirty' & Create Turnover Task on Checkout</label>
                                                <span class="text-muted small">Automatically change room status to dirty and schedule high-priority checkout turnover cleaning upon guest checkout.</span>
                                            </div>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" name="hk_auto_dirty_checkout" id="hk_auto_dirty_checkout" value="1" {{ ($settings->hk_auto_dirty_checkout ?? true) ? 'checked' : '' }}>
                                            </div>
                                        </div>

                                        <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                                            <div>
                                                <label class="fw-bold text-dark d-block mb-1" for="hk_inspection_required">Require Supervisor Inspection</label>
                                                <span class="text-muted small">Require supervisor inspection approval before finished turnover tasks change room status to Available.</span>
                                            </div>
                                            <div class="form-check form-switch m-0">
                                                <input class="form-check-input" type="checkbox" name="hk_inspection_required" id="hk_inspection_required" value="1" {{ ($settings->hk_inspection_required ?? false) ? 'checked' : '' }}>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                    </div>
                    </div>
                    @endif

                    <!-- Hotel Guest Consumption & F&B Tab -->
                    @if($isHotelBiz)
                    <div class="tab-pane fade" id="v-pills-consumption" role="tabpanel" aria-labelledby="v-pills-consumption-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4 border-0 shadow-sm rounded-4">
                            <div class="mb-4 d-flex justify-content-between align-items-center border-bottom pb-3">
                                <div>
                                    <h5 class="section-title mb-1 fw-bold text-dark"><i class="bi bi-shop text-primary me-2"></i>Guest Consumption & F&B Settings</h5>
                                    <p class="section-subtitle mb-0 text-muted">Configure how guests purchase and consume food, drinks, and in-room services during their stay.</p>
                                </div>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-2 fw-bold">HOTEL CONFIGURATION</span>
                            </div>

                            <input type="hidden" name="hotel_consumption_setting" value="1">

                            @php
                                $minibarOn = $business->hasMinibar();
                                $outletsOn = $business->hasExternalOutlets();
                                $roomServiceOn = $business->hasRoomService();
                                $chargeToRoomOn = $business->canChargeToRoom();
                            @endphp

                            <div class="row g-4">
                                <!-- 🧊 Minibar Card -->
                                <div class="col-md-6">
                                    <div class="card h-100 border rounded-4 p-4 bg-white shadow-xs">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h6 class="fw-bold text-dark mb-1"><i class="bi bi-cup-straw text-primary me-2 fs-5"></i>Minibar</h6>
                                                <small class="text-muted d-block">Manage products already stocked inside guest rooms.</small>
                                            </div>
                                            <div class="form-check form-switch fs-4 mb-0 ms-2">
                                                <input class="form-check-input" type="checkbox" name="hotel_minibar_enabled" id="ctrl_hotel_minibar_enabled" value="1" {{ $minibarOn ? 'checked' : '' }}>
                                            </div>
                                        </div>
                                        <div class="p-2.5 rounded-3 bg-light border mb-2">
                                            <small class="fw-semibold text-dark"><i class="bi bi-info-circle text-primary me-1"></i>Distinction:</small>
                                            <small class="text-muted d-block mt-0.5">Items already available inside the guest room.</small>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1.5 align-items-center mt-auto">
                                            <span class="badge bg-secondary-subtle text-secondary small">Used by: Rooms</span>
                                            <span class="badge bg-secondary-subtle text-secondary small">Housekeeping</span>
                                            <span class="badge bg-secondary-subtle text-secondary small">Guest Folio</span>
                                        </div>
                                        @if($minibarOn)
                                            <div class="alert alert-info-subtle border-info-subtle p-2 text-info-emphasis small rounded-3 mt-3 mb-0">
                                                <i class="bi bi-check-circle me-1"></i>Minibar consumption can be recorded for occupied rooms.
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- 🍽 External Outlets Card -->
                                <div class="col-md-6">
                                    <div class="card h-100 border rounded-4 p-4 bg-white shadow-xs">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h6 class="fw-bold text-dark mb-1"><i class="bi bi-shop-window text-success me-2 fs-5"></i>External Hotel Outlets</h6>
                                                <small class="text-muted d-block">Allow guests to purchase from Bar, Restaurant, Cafe, Pool Bar, Rooftop Bar, or Lounge.</small>
                                            </div>
                                            <div class="form-check form-switch fs-4 mb-0 ms-2">
                                                <input class="form-check-input" type="checkbox" name="hotel_external_outlets_enabled" id="ctrl_hotel_external_outlets_enabled" value="1" {{ $outletsOn ? 'checked' : '' }}>
                                            </div>
                                        </div>
                                        <div class="p-2.5 rounded-3 bg-light border mb-2">
                                            <small class="fw-semibold text-dark"><i class="bi bi-info-circle text-success me-1"></i>Distinction:</small>
                                            <small class="text-muted d-block mt-0.5">Guest purchases from Bar, Restaurant, Cafe or another hotel outlet.</small>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1.5 align-items-center mt-auto">
                                            <span class="badge bg-secondary-subtle text-secondary small">Used by: POS</span>
                                            <span class="badge bg-secondary-subtle text-secondary small">Sales</span>
                                            <span class="badge bg-secondary-subtle text-secondary small">Guest Folio</span>
                                        </div>
                                        @if($outletsOn && !$chargeToRoomOn)
                                            <div class="alert alert-warning-subtle border-warning-subtle p-2 text-warning-emphasis small rounded-3 mt-3 mb-0">
                                                <i class="bi bi-exclamation-circle me-1"></i>Guests can purchase from hotel outlets, but must pay directly because Charge to Room is disabled.
                                            </div>
                                        @endif
                                    </div>
                                </div>

                                <!-- 🛎 Room Service Card -->
                                <div class="col-md-6">
                                    <div class="card h-100 border rounded-4 p-4 bg-white shadow-xs">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h6 class="fw-bold text-dark mb-1"><i class="bi bi-bell text-warning me-2 fs-5"></i>Room Service</h6>
                                                <small class="text-muted d-block">Allow guests to order food, drinks, and services for delivery directly to their rooms.</small>
                                            </div>
                                            <div class="form-check form-switch fs-4 mb-0 ms-2">
                                                <input class="form-check-input" type="checkbox" name="hotel_room_service_enabled" id="ctrl_hotel_room_service_enabled" value="1" {{ $roomServiceOn ? 'checked' : '' }}>
                                            </div>
                                        </div>
                                        <div class="p-2.5 rounded-3 bg-light border mb-2">
                                            <small class="fw-semibold text-dark"><i class="bi bi-info-circle text-warning me-1"></i>Distinction:</small>
                                            <small class="text-muted d-block mt-0.5">Guest places an order and it is delivered to the room.</small>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1.5 align-items-center mt-auto">
                                            <span class="badge bg-secondary-subtle text-secondary small">Used by: Service Center</span>
                                            <span class="badge bg-secondary-subtle text-secondary small">Kitchen</span>
                                            <span class="badge bg-secondary-subtle text-secondary small">Guest Folio</span>
                                        </div>
                                    </div>
                                </div>

                                <!-- 🏨 Charge to Room Card -->
                                <div class="col-md-6">
                                    <div class="card h-100 border rounded-4 p-4 bg-white shadow-xs">
                                        <div class="d-flex justify-content-between align-items-start mb-3">
                                            <div>
                                                <h6 class="fw-bold text-dark mb-1"><i class="bi bi-building-check text-indigo me-2 fs-5"></i>Charge to Room</h6>
                                                <small class="text-muted d-block">Post eligible hotel purchases to active Guest Folios for payment at checkout.</small>
                                            </div>
                                            <div class="form-check form-switch fs-4 mb-0 ms-2">
                                                <input class="form-check-input" type="checkbox" name="hotel_charge_to_room_enabled" id="ctrl_hotel_charge_to_room_enabled" value="1" {{ $chargeToRoomOn ? 'checked' : '' }} onchange="document.getElementById('charge_to_room_rules_card').style.display = this.checked ? 'block' : 'none'">
                                            </div>
                                        </div>
                                        <div class="p-2.5 rounded-3 bg-light border mb-2">
                                            <small class="fw-semibold text-dark"><i class="bi bi-info-circle text-primary me-1"></i>Distinction:</small>
                                            <small class="text-muted d-block mt-0.5">A billing option that transfers an eligible purchase to the active Guest Folio.</small>
                                        </div>
                                        <div class="d-flex flex-wrap gap-1.5 align-items-center mt-auto">
                                            <span class="badge bg-secondary-subtle text-secondary small">Used by: POS Settlement</span>
                                            <span class="badge bg-secondary-subtle text-secondary small">Guest Folio</span>
                                            <span class="badge bg-secondary-subtle text-secondary small">Checkout Billing</span>
                                        </div>
                                        @if($chargeToRoomOn)
                                            <div class="alert alert-success-subtle border-success-subtle p-2 text-success-emphasis small rounded-3 mt-3 mb-0">
                                                <i class="bi bi-check-circle me-1"></i>Eligible hotel transactions may be transferred to an active Guest Folio.
                                            </div>
                                        @endif
                                    </div>
                                </div>
                            </div>

                            <!-- Expandable Charge to Room Rules Section -->
                            <div class="card border rounded-4 p-4 bg-light mt-4" id="charge_to_room_rules_card" style="display: {{ $chargeToRoomOn ? 'block' : 'none' }};">
                                <h6 class="fw-bold text-dark mb-3 border-bottom pb-2">
                                    <i class="bi bi-sliders text-primary me-2"></i>Charge to Room Operational Rules
                                </h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-white border">
                                            <div>
                                                <h6 class="fw-bold text-dark mb-0 small">Require Active Check-In</h6>
                                                <small class="text-muted">Only allow room charges for currently checked-in guests.</small>
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" name="ctr_require_active_checkin" value="1" {{ ($settings->ctr_require_active_checkin ?? true) ? 'checked' : '' }}>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-white border">
                                            <div>
                                                <h6 class="fw-bold text-dark mb-0 small">Require Open Guest Folio</h6>
                                                <small class="text-muted">Reject room charges if the guest folio is closed or locked.</small>
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" name="ctr_require_open_folio" value="1" {{ ($settings->ctr_require_open_folio ?? true) ? 'checked' : '' }}>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-white border">
                                            <div>
                                                <h6 class="fw-bold text-dark mb-0 small">Automatically Post to Folio</h6>
                                                <small class="text-muted">Immediately record folio item upon POS sale completion.</small>
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" name="ctr_auto_post_folio" value="1" {{ ($settings->ctr_auto_post_folio ?? true) ? 'checked' : '' }}>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="d-flex align-items-center justify-content-between p-3 rounded-3 bg-white border">
                                            <div>
                                                <h6 class="fw-bold text-dark mb-0 small">Allow Direct Payment</h6>
                                                <small class="text-muted">Allow cashier to accept direct cash/card if guest prefers.</small>
                                            </div>
                                            <div class="form-check form-switch mb-0">
                                                <input class="form-check-input" type="checkbox" name="ctr_allow_direct_payment" value="1" {{ ($settings->ctr_allow_direct_payment ?? true) ? 'checked' : '' }}>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Hotel Laundry Operations Tab -->
                    @if($isHotelBiz)
                    <div class="tab-pane fade" id="v-pills-laundry" role="tabpanel" aria-labelledby="v-pills-laundry-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="mb-4 d-flex justify-content-between align-items-center border-bottom pb-3">
                                <div>
                                    <h5 class="section-title mb-1"><i class="bi bi-basket text-primary me-2"></i>Hotel Laundry Configuration</h5>
                                    <p class="section-subtitle mb-0">Enable or disable laundry services module, order tracking, status workflows, and guest folio charges.</p>
                                </div>
                                @if($settings->hotel_laundry_enabled ?? ($business->enable_laundry ?? true))
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fw-bold">LAUNDRY ACTIVE</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2">LAUNDRY INACTIVE</span>
                                @endif
                            </div>

                            <input type="hidden" name="enable_laundry_setting" value="1">

                            <div class="row g-4">
                                <!-- Global Module Toggle -->
                                <div class="col-12">
                                    <div class="d-flex align-items-center justify-content-between p-3.5 rounded-4 bg-light border">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1"><i class="bi bi-toggle-on text-success me-2 fs-5"></i>Enable Hotel Laundry Module</h6>
                                            <p class="text-muted small mb-0">Activate Laundry service price master, order creation, staff tracking, status audit history, and automatic Guest Folio charges.</p>
                                        </div>
                                        <div class="form-check form-switch fs-4 mb-0">
                                            <input class="form-check-input" type="checkbox" name="hotel_laundry_enabled" id="hotel_laundry_enabled_tab" value="1" {{ ($settings->hotel_laundry_enabled ?? ($business->enable_laundry ?? true)) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Hotel Minibar Operations Tab -->
                    @if($isHotelBiz)
                    <div class="tab-pane fade" id="v-pills-minibar" role="tabpanel" aria-labelledby="v-pills-minibar-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="mb-4 d-flex justify-content-between align-items-center border-bottom pb-3">
                                <div>
                                    <h5 class="section-title mb-1"><i class="bi bi-cup-straw text-primary me-2"></i>Hotel Minibar Configuration</h5>
                                    <p class="section-subtitle mb-0">Enable minibar service for hotel rooms, configure automatic folio posting, and item permissions.</p>
                                </div>
                                @if($settings->hotel_minibar_enabled)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 fw-bold">MINIBAR ACTIVE</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle px-3 py-2">MINIBAR INACTIVE</span>
                                @endif
                            </div>

                            <input type="hidden" name="enable_minibar_setting" value="1">

                            <div class="row g-4">
                                <!-- Global Module Toggle -->
                                <div class="col-12">
                                    <div class="d-flex align-items-center justify-content-between p-3.5 rounded-4 bg-light border">
                                        <div>
                                            <h6 class="fw-bold text-dark mb-1"><i class="bi bi-toggle-on text-success me-2 fs-5"></i>Enable Hotel Minibar Module</h6>
                                            <p class="text-muted small mb-0">Activate Minibar catalog, per-room stocking, inspection checks, and automatic Guest Folio charges.</p>
                                        </div>
                                        <div class="form-check form-switch fs-4 mb-0">
                                            <input class="form-check-input" type="checkbox" name="hotel_minibar_enabled" id="hotel_minibar_enabled_tab" value="1" {{ ($settings->hotel_minibar_enabled ?? false) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                <!-- Rules & Workflows -->
                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between h-100">
                                        <div>
                                            <label class="fw-bold text-dark d-block mb-1" for="minibar_auto_charge_tab">Auto-Charge Guest Folio</label>
                                            <span class="text-muted small">Post confirmed minibar consumption directly to guest folio during stay.</span>
                                        </div>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" name="minibar_auto_charge_consumption" id="minibar_auto_charge_tab" value="1" {{ ($settings->minibar_auto_charge_consumption ?? true) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-6">
                                    <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between h-100">
                                        <div>
                                            <label class="fw-bold text-dark d-block mb-1" for="minibar_price_override_tab">Allow Price Override</label>
                                            <span class="text-muted small">Allow custom minibar selling prices higher than standard POS prices.</span>
                                        </div>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" name="minibar_allow_price_override" id="minibar_price_override_tab" value="1" {{ ($settings->minibar_allow_price_override ?? true) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                                        <label class="fw-semibold text-dark mb-0" for="minibar_beverage_tab">Beverages / Drinks</label>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" name="minibar_allow_beverage" id="minibar_beverage_tab" value="1" {{ ($settings->minibar_allow_beverage ?? true) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                                        <label class="fw-semibold text-dark mb-0" for="minibar_food_tab">Food / Snacks</label>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" name="minibar_allow_food" id="minibar_food_tab" value="1" {{ ($settings->minibar_allow_food ?? true) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>

                                <div class="col-md-4">
                                    <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                                        <label class="fw-semibold text-dark mb-0" for="minibar_other_tab">Other Amenities</label>
                                        <div class="form-check form-switch m-0">
                                            <input class="form-check-input" type="checkbox" name="minibar_allow_other" id="minibar_other_tab" value="1" {{ ($settings->minibar_allow_other ?? false) ? 'checked' : '' }}>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Stock Rules Tab -->
                    <div class="tab-pane fade" id="v-pills-stock" role="tabpanel" aria-labelledby="v-pills-stock-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="mb-4">
                                <h5 class="section-title mb-1">{{ __('messages.stock_rules') }}</h5>
                                <p class="section-subtitle mb-0">{{ __('messages.stock_rules_description') }}</p>
                            </div>
                            
                            <div class="d-flex flex-column gap-3">
                                <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                                    <div>
                                        <label class="fw-bold text-dark d-block mb-1" for="allow_negative_stock">{{ __('messages.allow_negative_stock') }}</label>
                                        <span class="text-muted small">{{ __('messages.allow_negative_stock_description') }}</span>
                                    </div>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" name="allow_negative_stock" id="allow_negative_stock" value="1" {{ ($settings->allow_negative_stock ?? false) ? 'checked' : '' }}>
                                    </div>
                                </div>

                                <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                                    <div>
                                        <label class="fw-bold text-dark d-block mb-1" for="low_stock_notification">{{ __('messages.low_stock_notification') }}</label>
                                        <span class="text-muted small">{{ __('messages.low_stock_notification_description') }}</span>
                                    </div>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" name="low_stock_notification" id="low_stock_notification" value="1" {{ ($settings->low_stock_notification ?? false) ? 'checked' : '' }}>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Profit Sharing Tab -->
                    <div class="tab-pane fade" id="v-pills-profit-share" role="tabpanel" aria-labelledby="v-pills-profit-share-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="mb-4">
                                <h5 class="section-title mb-1">{{ __('messages.profit_sharing') }}</h5>
                                <p class="section-subtitle mb-0">PROFIT SHARING CONFIGURATION</p>
                            </div>
                            
                            <div class="d-flex flex-column gap-3">
                                <div class="p-3 bg-light rounded-3 d-flex align-items-center justify-content-between">
                                    <div>
                                        <label class="fw-bold text-dark d-block mb-1" for="profit_share_enabled">{{ __('messages.enable_profit_sharing') }}</label>
                                        <span class="text-muted small">{{ __('messages.enable_profit_sharing_description') }}</span>
                                    </div>
                                    <div class="form-check form-switch m-0">
                                        <input class="form-check-input" type="checkbox" name="profit_share_enabled" id="profit_share_enabled" value="1" {{ ($settings->profit_share_enabled ?? false) ? 'checked' : '' }}>
                                    </div>
                                </div>

                                <div class="p-3 bg-light rounded-3">
                                    <label class="form-label fw-bold text-dark mb-1" for="profit_share_percentage">{{ __('messages.profit_share_percentage') }}</label>
                                    <div class="input-group input-group-sm" style="max-width: 200px;">
                                        <input type="number" class="form-control form-control-sm text-end fw-bold" name="profit_share_percentage" id="profit_share_percentage" value="{{ number_format($settings->profit_share_percentage ?? 0, 2, '.', '') }}" min="0" max="100" step="0.01" placeholder="0.00">
                                        <span class="input-group-text bg-white fw-bold">%</span>
                                    </div>
                                    <small class="text-muted mt-2 d-block">{{ __('messages.profit_share_percentage_description') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Receipts Tab -->
                    <div class="tab-pane fade" id="v-pills-receipt" role="tabpanel" aria-labelledby="v-pills-receipt-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="mb-4">
                                <h5 class="section-title mb-1">{{ __('messages.receipts') }}</h5>
                                <p class="section-subtitle mb-0">{{ __('messages.receipts_description') }}</p>
                            </div>
                            
                            <div class="row g-4">
                                <div class="col-12">
                                    <label class="form-label">{{ __('messages.receipt_footer_text') }}</label>
                                    <textarea name="receipt_footer" class="form-control" rows="5" placeholder="{{ __('messages.receipt_footer_text_placeholder') }}">{{ $settings->receipt_footer ?? '' }}</textarea>
                                    <small class="text-muted mt-2 d-block">{{ __('messages.receipt_footer_text_description') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Invoice Settings Tab -->
                    <div class="tab-pane fade" id="v-pills-invoice" role="tabpanel" aria-labelledby="v-pills-invoice-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="mb-4">
                                <h5 class="section-title mb-1">{{ __('messages.invoice_and_signature') }}</h5>
                                <p class="section-subtitle mb-0">{{ __('messages.invoice_and_signature_description') }}</p>
                            </div>
                            
                            <div class="row g-4">
                                {{-- Invoice Prefix --}}
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('messages.invoice_prefix') }}</label>
                                    <input type="text" name="invoice_prefix" class="form-control" value="{{ $invoiceSettings->invoice_prefix ?? 'INV' }}" placeholder="e.g. INV">
                                    <small class="text-muted mt-2 d-block">{{ __('messages.invoice_prefix_description') }}</small>
                                </div>

                                {{-- Business TIN & VRN --}}
                                <div class="col-md-6">
                                    <div class="row g-3">
                                        <div class="col-sm-6">
                                            <label class="form-label">TIN Number</label>
                                            <input type="text" name="vat_number" class="form-control" value="{{ old('vat_number', $business->vat_number ?? '') }}" placeholder="e.g. 123-456-789">
                                            <small class="text-muted mt-1 d-block">Displayed on printed invoices.</small>
                                        </div>
                                        <div class="col-sm-6">
                                            <label class="form-label">VRN (Optional)</label>
                                            <input type="text" name="vrn" class="form-control" value="{{ old('vrn', $business->vrn ?? '') }}" placeholder="e.g. 40-012345-A">
                                            <small class="text-muted mt-1 d-block">VAT Registration Number.</small>
                                        </div>
                                    </div>
                                </div>

                                {{-- Show Signature & Stamp Switches --}}
                                <div class="col-md-6 d-flex flex-column gap-3 justify-content-center">
                                    <div class="form-check form-switch p-3 bg-light rounded-3 border-0 w-100 d-flex justify-content-between align-items-center m-0">
                                        <label class="fw-semibold text-dark m-0" for="show_signature" style="font-size: 13px;">{{ __('messages.show_signature') }}</label>
                                        <input class="form-check-input" type="checkbox" name="show_signature" id="show_signature" value="1" {{ ($invoiceSettings->show_signature ?? false) ? 'checked' : '' }}>
                                    </div>
                                    <div class="form-check form-switch p-3 bg-light rounded-3 border-0 w-100 d-flex justify-content-between align-items-center m-0">
                                        <label class="fw-semibold text-dark m-0" for="show_stamp" style="font-size: 13px;">{{ __('messages.show_stamp') }}</label>
                                        <input class="form-check-input" type="checkbox" name="show_stamp" id="show_stamp" value="1" {{ ($invoiceSettings->show_stamp ?? false) ? 'checked' : '' }}>
                                    </div>
                                </div>

                                {{-- Digital Signature Upload Card --}}
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('messages.digital_signature') }}</label>
                                    <div class="upload-card shadow-sm p-3" style="border: 1px dashed var(--st-primary); background: #fdfefe; border-radius: 14px;">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center gap-3 min-width-0">
                                                <div class="upload-preview-box rounded-3 border shadow-sm d-flex align-items-center justify-content-center bg-white" style="width: 52px; height: 52px; overflow: hidden; flex-shrink: 0;">
                                                    @if($invoiceSettings->digital_signature)
                                                        <img id="signaturePreview" src="{{ asset('storage/' . $invoiceSettings->digital_signature) }}" style="width: 100%; height: 100%; object-fit: cover;">
                                                    @else
                                                        <div id="signaturePlaceholder" class="w-100 h-100 d-flex align-items-center justify-content-center text-muted bg-light" style="font-size: 20px;">
                                                            <i class="bi bi-pen"></i>
                                                        </div>
                                                        <img id="signaturePreview" src="" class="w-100 h-100 object-fit-cover d-none">
                                                    @endif
                                                </div>
                                                <div class="min-width-0">
                                                    <div class="fw-bold text-dark small text-truncate" id="signatureFileName" style="max-width: 130px;">
                                                        {{ $invoiceSettings->digital_signature ? basename($invoiceSettings->digital_signature) : __('messages.no_signature_selected') }}
                                                    </div>
                                                    <div class="d-flex align-items-center gap-1.5 mt-1">
                                                        @if($invoiceSettings->digital_signature)
                                                            <span class="text-success x-small fw-semibold d-flex align-items-center gap-1"><i class="bi bi-check-circle-fill"></i> Uploaded</span>
                                                        @else
                                                        <span class="text-muted x-small">{{ __('messages.transparent_png_recommended') }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold border-2" onclick="document.getElementById('signatureInput').click();" style="font-size: 12px; border-color: var(--st-primary-soft); color: var(--st-primary);">
                                                {{ __('messages.choose_file') }}
                                            </button>
                                        </div>
                                        <input type="file" name="digital_signature" id="signatureInput" class="d-none" accept="image/jpeg,image/png,image/jpg,image/svg+xml">
                                        <div id="signatureLoading" class="small text-primary mt-2 d-none">
                                            <i class="bi bi-arrow-clockwise animate-spin"></i> Compressing image...
                                        </div>
                                    </div>
                                </div>

                                {{-- Official Stamp Upload Card --}}
                                <div class="col-md-6">
                                    <label class="form-label">{{ __('messages.show_stamp') }}</label>
                                    <div class="upload-card shadow-sm p-3" style="border: 1px dashed var(--st-primary); background: #fdfefe; border-radius: 14px;">
                                        <div class="d-flex align-items-center justify-content-between">
                                            <div class="d-flex align-items-center gap-3 min-width-0">
                                                <div class="upload-preview-box rounded-circle border shadow-sm d-flex align-items-center justify-content-center bg-white" style="width: 52px; height: 52px; overflow: hidden; flex-shrink: 0;">
                                                    @if($invoiceSettings->stamp)
                                                        <img id="stampPreview" src="{{ asset('storage/' . $invoiceSettings->stamp) }}" style="width: 100%; height: 100%; object-fit: cover;">
                                                    @else
                                                        <div id="stampPlaceholder" class="w-100 h-100 d-flex align-items-center justify-content-center text-muted bg-light" style="font-size: 20px;">
                                                            <i class="bi bi-award"></i>
                                                        </div>
                                                        <img id="stampPreview" src="" class="w-100 h-100 object-fit-cover d-none">
                                                    @endif
                                                </div>
                                                <div class="min-width-0">
                                                    <div class="fw-bold text-dark small text-truncate" id="stampFileName" style="max-width: 130px;">
                                                        {{ $invoiceSettings->stamp ? basename($invoiceSettings->stamp) : __('messages.no_stamp_selected') }}
                                                    </div>
                                                    <div class="d-flex align-items-center gap-1.5 mt-1">
                                                        @if($invoiceSettings->stamp)
                                                            <span class="text-success x-small fw-semibold d-flex align-items-center gap-1"><i class="bi bi-check-circle-fill"></i> Uploaded</span>
                                                        @else
                                                            <span class="text-muted x-small">{{ __('messages.circular_stamp_recommended') }}</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold border-2" onclick="document.getElementById('stampInput').click();" style="font-size: 12px; border-color: var(--st-primary-soft); color: var(--st-primary);">
                                                {{ __('messages.choose_file') }}
                                            </button>
                                        </div>
                                        <input type="file" name="stamp" id="stampInput" class="d-none" accept="image/jpeg,image/png,image/jpg,image/svg+xml">
                                        <div id="stampLoading" class="small text-primary mt-2 d-none">
                                            <i class="bi bi-arrow-clockwise animate-spin"></i> Compressing image...
                                        </div>
                                    </div>
                                </div>

                                {{-- Invoice Terms & Conditions --}}
                                <div class="col-12">
                                    <label class="form-label">{{ __('messages.invoice_terms_and_conditions') }}</label>
                                    <textarea name="invoice_terms" class="form-control" rows="4" placeholder="{{ __('messages.invoice_terms_and_conditions_placeholder') }}">{{ $invoiceSettings->invoice_terms ?? '' }}</textarea>
                                    <small class="text-muted mt-2 d-block">{{ __('messages.invoice_terms_and_conditions_description') }}</small>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Payment Modes (Lipa Namba) Tab -->
                    <div class="tab-pane fade" id="v-pills-payment" role="tabpanel" aria-labelledby="v-pills-payment-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="d-flex align-items-center gap-3 mb-4 pb-3 border-bottom">
                                <div class="p-3 bg-success bg-opacity-10 text-success rounded-circle">
                                    <i class="bi bi-qr-code-scan fs-3"></i>
                                </div>
                                <div>
                                    <h5 class="section-title mb-1"><i class="bi bi-credit-card-2-front text-success me-2"></i>Njia za Malipo / Payment Modes (Lipa Namba)</h5>
                                    <p class="section-subtitle mb-0">Weka taarifa za Lipa Namba (M-Pesa, Tigo Pesa, Airtel Money, HaloPesa) na Bank Account kwa ajili ya kupokelea malipo ya hotelini au mtandaoni.</p>
                                </div>
                            </div>

                            <div class="row g-4">
                                <!-- Lipa Namba / Till Number -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Lipa Namba / Till Number</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-upc-scan text-success"></i></span>
                                        <input type="text" name="lipa_namba" class="form-control" placeholder="mf. 5544332" value="{{ old('lipa_namba', $settings->lipa_namba ?? '') }}">
                                    </div>
                                    <small class="text-muted mt-1 d-block">Namba ya Lipa Namba itakayoonyeshwa kwa mteja anapoweka reservation.</small>
                                </div>

                                <!-- Jina la Lipa Namba / Account Name -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Jina la Akaunti ya Lipa Namba</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-person-badge text-primary"></i></span>
                                        <input type="text" name="lipa_name" class="form-control" placeholder="mf. ROYAL HEIGHTS HOTEL" value="{{ old('lipa_name', $settings->lipa_name ?? '') }}">
                                    </div>
                                    <small class="text-muted mt-1 d-block">Jina linalotokea simuni mteja anapotuma fedha kwa Lipa Namba.</small>
                                </div>

                                <!-- Mtandao / Operator -->
                                <div class="col-md-12">
                                    <label class="form-label fw-bold text-dark">Mitandao Inayokubalika (Operators)</label>
                                    <div class="input-group">
                                        <span class="input-group-text bg-light"><i class="bi bi-phone text-warning"></i></span>
                                        <input type="text" name="lipa_operator" class="form-control" placeholder="mf. Vodacom M-Pesa / Tigo Pesa / Airtel Money / HaloPesa" value="{{ old('lipa_operator', $settings->lipa_operator ?? '') }}">
                                    </div>
                                    <small class="text-muted mt-1 d-block">Orodhesha mitandao ya simu inayotumika kwa Lipa Namba hii.</small>
                                </div>

                                <div class="col-12"><hr class="my-2"></div>

                                <div class="col-12">
                                    <h6 class="fw-bold text-dark mb-3"><i class="bi bi-bank me-2 text-primary"></i>Taarifa za Bank Account (Optional)</h6>
                                </div>

                                <!-- Bank Name -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Jina la Benki (Bank Name)</label>
                                    <input type="text" name="bank_name" class="form-control" placeholder="mf. CRDB Bank / NMB Bank" value="{{ old('bank_name', $settings->bank_name ?? '') }}">
                                </div>

                                <!-- Bank Account Number -->
                                <div class="col-md-6">
                                    <label class="form-label fw-bold text-dark">Namba ya Akaunti ya Benki</label>
                                    <input type="text" name="bank_account_number" class="form-control" placeholder="mf. 0150123456700" value="{{ old('bank_account_number', $settings->bank_account_number ?? '') }}">
                                </div>

                                <!-- Bank Account Name -->
                                <div class="col-md-12">
                                    <label class="form-label fw-bold text-dark">Jina la Akaunti ya Benki (Account Name)</label>
                                    <input type="text" name="bank_account_name" class="form-control" placeholder="mf. ROYAL HEIGHTS HOTEL LTD" value="{{ old('bank_account_name', $settings->bank_account_name ?? '') }}">
                                </div>

                                <!-- Payment Instructions -->
                                <div class="col-md-12">
                                    <label class="form-label fw-bold text-dark">Maelezo ya Maelekezo ya Malipo (Payment Instructions)</label>
                                    <textarea name="payment_instructions" class="form-control" rows="3" placeholder="Maelekezo mepesi kwa mteja anapofanya malipo mf. Lipa kwa M-Pesa ukitumia Lipa Namba 5544332...">{{ old('payment_instructions', $settings->payment_instructions ?? '') }}</textarea>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Front Lounge Photos Tab -->
                    <div class="tab-pane fade" id="v-pills-lounge" role="tabpanel" aria-labelledby="v-pills-lounge-tab">
                        <div class="card settings-card p-4 p-md-5 mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
                                <div>
                                    <h5 class="section-title mb-1"><i class="bi bi-camera-reels text-warning me-2"></i>{{ __('messages.front_lounge_photos') }}</h5>
                                    <p class="section-subtitle mb-0">{{ __('messages.front_lounge_photos_description') }}</p>
                                </div>
                                <span class="badge bg-warning text-dark px-3 py-2 rounded-pill fw-bold">
                                    <i class="bi bi-image me-1"></i> {{ count($loungeImages ?? []) }} {{ __('messages.photos') }}
                                </span>
                            </div>

                            {{-- Upload New Photo Box --}}
                            <div class="card border-0 bg-light p-4 rounded-4 mb-4 shadow-sm">
                                <h6 class="fw-bold text-dark mb-3"><i class="bi bi-cloud-arrow-up-fill me-2 text-primary"></i>{{ __('messages.upload_new_front_lounge_photo') }}</h6>
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">{{ __('messages.photo_title') }}</label>
                                        <input type="text" name="title" form="loungeUploadForm" class="form-control bg-white" placeholder="{{ __('messages.photo_title_placeholder') }}">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-semibold">{{ __('messages.choose_file') }} (Max: 5MB)</label>
                                        <input type="file" name="image" form="loungeUploadForm" class="form-control bg-white" accept="image/jpeg,image/png,image/jpg,image/webp" required>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label fw-semibold">{{ __('messages.photo_description') }}</label>
                                        <textarea name="description" form="loungeUploadForm" class="form-control bg-white" rows="2" placeholder="{{ __('messages.photo_description_placeholder') }}"></textarea>
                                    </div>
                                    <div class="col-12 text-end">
                                        <button type="submit" form="loungeUploadForm" class="btn btn-primary px-4 rounded-pill fw-bold">
                                            <i class="bi bi-upload me-1"></i> {{ __('messages.upload_new_front_lounge_photo') }}
                                        </button>
                                    </div>
                                </div>
                            </div>

                            {{-- Gallery Grid of Front Lounge Photos --}}
                            <div class="row g-3">
                                @forelse($loungeImages ?? [] as $img)
                                    <div class="col-sm-6 col-md-4">
                                        <div class="card h-100 border rounded-4 overflow-hidden shadow-sm position-relative">
                                            <img src="{{ $img->image_url }}" class="card-img-top" style="height: 180px; object-fit: cover;" alt="{{ $img->title }}">
                                            <div class="card-body p-3">
                                                <h6 class="fw-bold text-dark mb-1 text-truncate">{{ $img->title ?: 'Front Lounge Photo' }}</h6>
                                                @if($img->description)
                                                    <p class="text-muted small mb-2 text-truncate" style="font-size: 12px;">{{ $img->description }}</p>
                                                @endif
                                                <div class="d-flex justify-content-between align-items-center mt-2">
                                                    <span class="badge bg-success-subtle text-success small border border-success-subtle">Active</span>
                                                    <button type="button" onclick="if(confirm('Je, una uhakika unataka kufuta picha hii?')) document.getElementById('deleteLoungeForm_{{ $img->id }}').submit();" class="btn btn-sm btn-outline-danger rounded-pill px-3">
                                                        <i class="bi bi-trash me-1"></i> Delete
                                                    </button>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-center py-5 bg-light rounded-4">
                                        <i class="bi bi-images text-muted display-4 d-block mb-3"></i>
                                        <h6 class="fw-bold text-dark">{{ __('messages.no_front_lounge_photos') }}</h6>
                                        <p class="text-muted small">{{ __('messages.front_lounge_photos_description') }}</p>
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>

                </div>
            </div>
        </div>
    </form>

    {{-- Standalone forms outside settingsForm --}}
    <form id="loungeUploadForm" action="{{ route('tenant.settings.lounge_images.store') }}" method="POST" enctype="multipart/form-data" class="d-none">
        @csrf
    </form>

    @foreach($loungeImages ?? [] as $img)
        <form id="deleteLoungeForm_{{ $img->id }}" action="{{ route('tenant.settings.lounge_images.destroy', $img->id) }}" method="POST" class="d-none">
            @csrf
            @method('DELETE')
        </form>
    @endforeach
</div>
@endsection

@push('scripts')
<script>
    $(document).ready(function() {
        // Initialize Select2 for currency and timezone
        if ($.fn.select2) {
            $('.select2').each(function() {
                $(this).select2({
                    theme: 'bootstrap-5',
                    width: '100%',
                    placeholder: 'Search and select...',
                    allowClear: false
                });
            });
            
            // Listen to currency select2 changes to update live preview
            $('select[name="currency"]').on('change', function() {
                updateLivePreview();
            });
        }
        
        // ==========================================
        // SETTINGS TABS - SAFE BOOTSTRAP 5 HANDLER
        // ==========================================

        function showSettingsTab(triggerEl) {
            if (!triggerEl) {
                return;
            }

            // Bootstrap 5 available
            if (typeof bootstrap !== 'undefined' && bootstrap.Tab) {
                const tab = bootstrap.Tab.getOrCreateInstance(triggerEl);
                tab.show();
                return;
            }

            // Fallback in case Bootstrap JS is not loaded
            const targetSelector = triggerEl.getAttribute('data-bs-target');
            if (!targetSelector) {
                return;
            }

            // Remove active state from navigation
            document.querySelectorAll('#v-pills-tab .nav-link').forEach(function (button) {
                button.classList.remove('active');
                button.setAttribute('aria-selected', 'false');
            });

            // Hide all tab panes
            document.querySelectorAll('#v-pills-tabContent .tab-pane').forEach(function (pane) {
                pane.classList.remove('show', 'active');
            });

            // Activate clicked button
            triggerEl.classList.add('active');
            triggerEl.setAttribute('aria-selected', 'true');

            // Show target pane
            const targetPane = document.querySelector(targetSelector);
            if (targetPane) {
                targetPane.classList.add('show', 'active');
            }
        }

        // ==========================================
        // CLICK HANDLER
        // ==========================================

        document.querySelectorAll('#v-pills-tab [data-bs-toggle="pill"]').forEach(function (button) {
            button.addEventListener('click', function (event) {
                event.preventDefault();
                showSettingsTab(this);
                localStorage.setItem('activeSettingsTab', this.id);
            });
        });

        // ==========================================
        // RESTORE LAST ACTIVE TAB
        // ==========================================

        @if(session('lounge_active'))
            const loungeTrigger = document.getElementById('v-pills-lounge-tab');
            if (loungeTrigger) {
                showSettingsTab(loungeTrigger);
            }
        @else
            const savedTab = localStorage.getItem('activeSettingsTab');
            if (savedTab) {
                const savedTrigger = document.getElementById(savedTab);
                if (savedTrigger) {
                    showSettingsTab(savedTrigger);
                }
            }
        @endif

        // Initialize phone number
        initPhoneInput();
        
        // Listeners for Live Preview
        document.getElementById('countryCodeSelect').addEventListener('change', function() {
            const option = this.options[this.selectedIndex];
            const flagCode = option.getAttribute('data-flag');
            document.getElementById('phoneFlag').src = `https://flagcdn.com/w20/${flagCode}.png`;
            updateLivePreview();
        });
        
        document.getElementById('phoneInput').addEventListener('input', updateLivePreview);
        
        // Image inputs
        bindImagePreview('logoInput', 'logoPreview', 'logoFileName', 'logo');
        bindImagePreview('bannerInput', 'bannerPreview', 'bannerFileName', 'banner');
        bindImagePreview('signatureInput', 'signaturePreview', 'signatureFileName', 'signature');
        bindImagePreview('stampInput', 'stampPreview', 'stampFileName', 'stamp');

        // Form Submit handler
        document.getElementById('settingsForm').addEventListener('submit', function(e) {
            const code = document.getElementById('countryCodeSelect').value;
            const number = document.getElementById('phoneInput').value.trim().replace(/\s+/g, '');
            document.getElementById('hiddenPhone').value = code + number;
        });

        // Hide "All changes saved" indicator when form changes
        $('#settingsForm input, #settingsForm select, #settingsForm textarea').on('input change', function() {
            $('#saveStatus').removeClass('saved').html('<i class="bi bi-exclamation-circle-fill text-warning"></i> Unsaved changes').css('opacity', '1');
        });

        // Client-Side Image Compression
        async function compressImage(file, maxWidth, maxHeight, quality = 0.8) {
            return new Promise((resolve, reject) => {
                const reader = new FileReader();
                reader.readAsDataURL(file);
                reader.onload = event => {
                    const img = new Image();
                    img.src = event.target.result;
                    img.onload = () => {
                        const canvas = document.createElement('canvas');
                        let width = img.width;
                        let height = img.height;

                        if (width > height) {
                            if (width > maxWidth) {
                                height *= maxWidth / width;
                                width = maxWidth;
                            }
                        } else {
                            if (height > maxHeight) {
                                width *= maxHeight / height;
                                height = maxHeight;
                            }
                        }

                        canvas.width = width;
                        canvas.height = height;
                        const ctx = canvas.getContext('2d');
                        ctx.drawImage(img, 0, 0, width, height);

                        canvas.toBlob(blob => {
                            if (!blob) {
                                reject(new Error('Canvas is empty'));
                                return;
                            }
                            const newFile = new File([blob], file.name, {
                                type: 'image/jpeg',
                                lastModified: Date.now()
                            });
                            resolve(newFile);
                        }, 'image/jpeg', quality);
                    };
                    img.onerror = error => reject(error);
                };
                reader.onerror = error => reject(error);
            });
        }

        function handleImageUpload(inputId, loadingId, maxWidth, maxHeight) {
            const input = document.getElementById(inputId);
            if (!input) return;

            input.addEventListener('change', async function(e) {
                const file = e.target.files[0];
                if (!file) return;

                if (file.size > 500 * 1024 && file.type.startsWith('image/')) {
                    document.getElementById(loadingId).classList.remove('d-none');
                    input.disabled = true;

                    try {
                        const compressedFile = await compressImage(file, maxWidth, maxHeight, 0.8);
                        const dataTransfer = new DataTransfer();
                        dataTransfer.items.add(compressedFile);
                        input.files = dataTransfer.files;
                    } catch (error) {
                        console.error('Compression failed:', error);
                    } finally {
                        document.getElementById(loadingId).classList.add('d-none');
                        input.disabled = false;
                    }
                }
            });
        }

        handleImageUpload('logoInput', 'logoLoading', 800, 800);
        handleImageUpload('bannerInput', 'bannerLoading', 1600, 1600);
        handleImageUpload('signatureInput', 'signatureLoading', 600, 300);
        handleImageUpload('stampInput', 'stampLoading', 500, 500);
    });

    const currencySymbols = {
        'TZS': 'TZS',
        'USD': '$',
        'EUR': '€',
        'GBP': '£',
        'KES': 'KES',
        'UGX': 'UGX',
        'RWF': 'RWF',
        'BIF': 'BIF',
        'ZAR': 'R',
        'NGN': '₦',
        'INR': '₹',
        'AED': 'AED',
        'CNY': '¥'
    };

    function initPhoneInput() {
        const rawPhone = "{{ $business->phone ?? '' }}".trim();
        const select = document.getElementById('countryCodeSelect');
        const input = document.getElementById('phoneInput');
        const flag = document.getElementById('phoneFlag');
        
        if (!rawPhone) return;
        
        let matched = false;
        for (let option of select.options) {
            if (rawPhone.startsWith(option.value)) {
                select.value = option.value;
                input.value = rawPhone.substring(option.value.length).trim();
                flag.src = `https://flagcdn.com/w20/${option.getAttribute('data-flag')}.png`;
                matched = true;
                break;
            }
        }
        
        if (!matched) {
            input.value = rawPhone;
        }
        updateLivePreview();
    }

    function bindImagePreview(inputId, previewImgId, fileNameId, type) {
        const input = document.getElementById(inputId);
        const img = document.getElementById(previewImgId);
        const text = document.getElementById(fileNameId);
        
        if (!input) return;
        
        input.addEventListener('change', function() {
            const file = this.files[0];
            if (file) {
                if (text) text.textContent = file.name;
                const reader = new FileReader();
                reader.onload = function(e) {
                    if (img) {
                        img.src = e.target.result;
                        img.classList.remove('d-none');
                    }
                    if (type === 'logo') {
                        const localPlaceholder = document.getElementById('logoPlaceholder');
                        if (localPlaceholder) localPlaceholder.classList.add('d-none');
                        
                        const mockupL = document.getElementById('mockupLogo');
                        if (mockupL) {
                            mockupL.src = e.target.result;
                            mockupL.classList.remove('d-none');
                        }
                        const mockupPlaceholder = document.getElementById('mockupLogoPlaceholder');
                        if (mockupPlaceholder) mockupPlaceholder.classList.add('d-none');
                    } else if (type === 'banner') {
                        const localPlaceholder = document.getElementById('bannerPlaceholder');
                        if (localPlaceholder) localPlaceholder.classList.add('d-none');
                        
                        const mockupB = document.getElementById('mockupBanner');
                        if (mockupB) {
                            mockupB.style.backgroundImage = `url('${e.target.result}')`;
                        }
                    } else if (type === 'signature') {
                        const localPlaceholder = document.getElementById('signaturePlaceholder');
                        if (localPlaceholder) localPlaceholder.classList.add('d-none');
                    } else if (type === 'stamp') {
                        const localPlaceholder = document.getElementById('stampPlaceholder');
                        if (localPlaceholder) localPlaceholder.classList.add('d-none');
                    }
                };
                reader.readAsDataURL(file);
            }
        });
    }

    function updateLivePreview() {
        // Phone
        const countrySelect = document.getElementById('countryCodeSelect');
        const phoneInput = document.getElementById('phoneInput');
        const mockupPhone = document.getElementById('mockupPhone');
        
        if (countrySelect && phoneInput && mockupPhone) {
            const code = countrySelect.value;
            const num = phoneInput.value.trim();
            mockupPhone.textContent = num ? `${code} ${num}` : 'Add number';
        }
        
        // Currency
        const currencySelect = document.querySelector('select[name="currency"]');
        if (currencySelect) {
            const symbol = currencySymbols[currencySelect.value] || currencySelect.value;
            const p1 = document.getElementById('mockupPrice1');
            const p2 = document.getElementById('mockupPrice2');
            if (['USD', 'EUR', 'GBP', 'INR', 'CNY'].includes(currencySelect.value)) {
                if (p1) p1.textContent = `${symbol} 30.00`;
                if (p2) p2.textContent = `${symbol} 20.00`;
            } else {
                if (p1) p1.textContent = `${symbol} 80,000`;
                if (p2) p2.textContent = `${symbol} 49,000`;
            }
        }
    }

    function copyStorefrontUrl() {
        const urlElement = document.getElementById('qrUrlText');
        if (!urlElement) return;
        const urlText = urlElement.textContent;
        navigator.clipboard.writeText(urlText).then(() => {
            alert('Storefront link copied to clipboard!');
        });
    }

    // Mockup Storefront Interactive Booking Logic
    let currentQty = 1;
    function openBookingDrawer(name, imgUrl, priceElementId) {
        const drawer = document.getElementById('bookingDrawer');
        const price = document.getElementById(priceElementId).textContent;
        
        document.getElementById('drawerProductName').textContent = name;
        document.getElementById('drawerProductImg').src = imgUrl;
        document.getElementById('drawerProductPrice').textContent = price;
        
        currentQty = 1;
        document.getElementById('drawerQty').textContent = currentQty;
        document.getElementById('drawerCustomerName').value = '';
        
        drawer.classList.remove('d-none');
        setTimeout(() => {
            drawer.style.transform = 'translateY(0)';
        }, 10);
    }
    
    function closeBookingDrawer() {
        const drawer = document.getElementById('bookingDrawer');
        drawer.style.transform = 'translateY(100%)';
        setTimeout(() => {
            drawer.classList.add('d-none');
        }, 300);
    }
    
    function changeQty(amount) {
        currentQty += amount;
        if (currentQty < 1) currentQty = 1;
        document.getElementById('drawerQty').textContent = currentQty;
    }
    
    function submitBooking() {
        // Hide drawer
        const drawer = document.getElementById('bookingDrawer');
        drawer.style.transform = 'translateY(100%)';
        
        setTimeout(() => {
            drawer.classList.add('d-none');
            // Show Success Overlay
            const success = document.getElementById('bookingSuccessOverlay');
            success.classList.remove('d-none');
            
            // Auto hide after 3 seconds
            setTimeout(() => {
                success.classList.add('d-none');
            }, 3000);
        }, 300);
    }
</script>
@endpush