@extends('layouts.landing')

@section('title', __('auth.register_title') ?? 'Create Your Account')

@section('styles')
<style>
    /* Import Remix Icons CDN directly in this view's styles */
    @import url('https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css');



    .register-section {
        width: 100%;
        min-height: calc(100vh - 140px);
        background: radial-gradient(circle at 10% 20%, rgba(21, 87, 246, 0.04), transparent 45%),
                    radial-gradient(circle at 90% 80%, rgba(16, 185, 129, 0.03), transparent 45%),
                    #f8fafc;
        padding: 40px 15px;
        position: relative;
    }

    .register-container-inner {
        width: 100%;
        max-width: 1040px;
        margin: 0 auto;
    }

    /* Custom styles for Registration */
    .register-header {
        text-align: center;
        margin-bottom: 1.75rem;
    }
    .register-header h1 {
        font-weight: 800;
        color: #07133f;
        font-size: 2.1rem;
        letter-spacing: -0.03em;
        margin-bottom: 0.3rem;
    }
    .register-header p {
        font-size: 0.95rem;
        color: #64748b;
        margin-bottom: 0;
    }
    
    /* Elegant Wizard Steps */
    .wizard-steps {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-bottom: 2rem;
        position: relative;
        max-width: 440px;
        margin-left: auto;
        margin-right: auto;
    }
    .wizard-step {
        display: flex;
        flex-direction: column;
        align-items: center;
        position: relative;
        z-index: 2;
        text-decoration: none;
    }
    .step-circle {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        background: #fff;
        border: 2px solid #e2e8f0;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: 700;
        font-size: 0.9rem;
        margin-bottom: 6px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        box-shadow: 0 4px 10px rgba(15, 23, 42, 0.02);
    }
    .wizard-step.active .step-circle {
        background: #1557f6;
        border-color: #1557f6;
        color: #fff;
        box-shadow: 0 8px 20px rgba(21, 87, 246, 0.25);
    }
    .wizard-step.completed .step-circle {
        background: #10b981;
        border-color: #10b981;
        color: #fff;
        box-shadow: 0 8px 20px rgba(16, 185, 129, 0.2);
    }
    .step-label {
        font-size: 0.8rem;
        font-weight: 600;
        color: #64748b;
        transition: all 0.3s ease;
    }
    .wizard-step.active .step-label {
        color: #1557f6;
        font-weight: 700;
    }
    .wizard-step.completed .step-label {
        color: #10b981;
    }
    .step-line-container {
        position: absolute;
        top: 18px;
        left: 30px;
        right: 30px;
        height: 2px;
        background: #e2e8f0;
        z-index: 1;
    }
    .step-line-progress {
        height: 100%;
        width: 0%;
        background: linear-gradient(90deg, #1557f6, #10b981);
        transition: width 0.4s cubic-bezier(0.4, 0, 0.2, 1);
    }

    /* Form & Content Container Card */
    .reg-container {
        display: grid;
        grid-template-columns: 1fr 350px;
        gap: 28px;
        background: #fff;
        border-radius: 20px;
        padding: 30px;
        box-shadow: 0 20px 48px -10px rgba(7, 19, 63, 0.05),
                    0 0 1px 1px rgba(7, 19, 63, 0.02);
        border: 1px solid rgba(226, 232, 240, 0.8);
        position: relative;
    }

    @media (max-width: 991px) {
        .reg-container {
            grid-template-columns: 1fr;
            padding: 24px;
            gap: 24px;
        }
    }

    /* Left side (Form Content) */
    .form-heading {
        font-size: 1.3rem;
        font-weight: 800;
        color: #07133f;
        margin-bottom: 1.5rem;
        letter-spacing: -0.02em;
    }

    /* Custom Premium Inputs */
    .form-group-custom {
        margin-bottom: 1.25rem;
    }
    .form-label-custom {
        font-size: 0.78rem;
        font-weight: 600;
        color: #475569;
        margin-bottom: 0.4rem;
        display: block;
        text-transform: uppercase;
        letter-spacing: 0.5px;
    }
    .input-field-group {
        display: flex;
        align-items: center;
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        background-color: #f8fafc;
        transition: all 0.2s cubic-bezier(0.4, 0, 0.2, 1);
        overflow: hidden;
    }
    .input-field-group:focus-within {
        border-color: #1557f6;
        background-color: #fff;
        box-shadow: 0 0 0 4px rgba(21, 87, 246, 0.08);
    }
    .input-field-group.is-invalid-group {
        border-color: #ef4444;
        background-color: #fff;
        box-shadow: 0 0 0 4px rgba(239, 68, 68, 0.08);
    }
    .input-icon {
        padding: 10px 12px;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        border-right: none;
        flex-shrink: 0;
    }
    .input-field-group:focus-within .input-icon {
        color: #1557f6;
    }
    .input-field-group.is-invalid-group .input-icon {
        color: #ef4444;
    }
    .input-field-group .form-control,
    .input-field-group .form-select {
        border: none !important;
        background: transparent !important;
        box-shadow: none !important;
        padding: 10px 14px 10px 2px;
        font-size: 0.92rem;
        color: #07133f;
        width: 100%;
    }
    .input-field-group .form-control::placeholder {
        color: #94a3b8;
    }
    
    /* Interactive Action Radio Cards */
    .type-choice-card {
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 16px 12px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 8px;
        cursor: pointer;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
        background: #f8fafc;
        text-align: center;
        position: relative;
        height: 100%;
    }
    .type-choice-card:hover {
        border-color: #cbd5e1;
        background: #fff;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(7, 19, 63, 0.04);
    }
    .btn-check:checked + .type-choice-card {
        border-color: #1557f6;
        background-color: #eef5ff;
        box-shadow: 0 10px 25px -5px rgba(21, 87, 246, 0.12);
    }
    .type-icon {
        font-size: 1.6rem;
        color: #64748b;
        transition: all 0.25s ease;
        background: #fff;
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        box-shadow: 0 2px 8px rgba(7, 19, 63, 0.03);
    }
    .btn-check:checked + .type-choice-card .type-icon {
        color: #1557f6;
        background: #fff;
        box-shadow: 0 4px 12px rgba(21, 87, 246, 0.15);
    }
    .type-choice-card span {
        font-size: 0.8rem;
        font-weight: 700;
        letter-spacing: 0.5px;
        color: #475569;
    }
    .btn-check:checked + .type-choice-card span {
        color: #07133f;
    }
    .custom-check-circle {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 16px;
        height: 16px;
        border-radius: 50%;
        border: 2px solid #cbd5e1;
        background: #fff;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: all 0.2s ease;
    }
    .btn-check:checked + .type-choice-card .custom-check-circle {
        border-color: #1557f6;
        background-color: #1557f6;
    }
    .btn-check:checked + .type-choice-card .custom-check-circle::after {
        content: '';
        width: 5px;
        height: 5px;
        background: white;
        border-radius: 50%;
    }

    /* Right side (Plan Card Receipt Layout) */
    .plan-card-wrapper {
        background: #f8fafc;
        border-radius: 16px;
        padding: 24px;
        border: 1px solid #f1f5f9;
        display: flex;
        flex-direction: column;
        justify-content: space-between;
        height: 100%;
    }
    .plan-heading {
        font-size: 1.15rem;
        font-weight: 800;
        color: #07133f;
        margin-bottom: 1rem;
        letter-spacing: -0.02em;
    }
    .plan-box {
        background: #fff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 18px;
        box-shadow: 0 8px 24px rgba(7, 19, 63, 0.02);
    }
    .plan-badge {
        font-size: 0.68rem;
        font-weight: 700;
        background: #fff;
        color: #ff7a00;
        border: 1.5px solid #ff7a00;
        padding: 2px 8px;
        border-radius: 6px;
        letter-spacing: 0.5px;
    }
    
    .plan-feature-list {
        list-style: none;
        padding-left: 0;
        margin-bottom: 1rem;
    }
    .plan-feature-list li {
        display: flex;
        gap: 8px;
        align-items: center;
        font-size: 0.85rem;
        color: #475569;
        margin-bottom: 0.5rem;
    }
    .plan-feature-list li:last-child {
        margin-bottom: 0;
    }
    .plan-feature-list i {
        color: #10b981;
        font-size: 1rem;
        flex-shrink: 0;
    }
    .btn-change-plan {
        display: block;
        width: 100%;
        text-align: center;
        color: #1557f6;
        background: #eef5ff;
        border: 1px solid rgba(21, 87, 246, 0.15);
        border-radius: 10px;
        padding: 8px;
        font-weight: 600;
        font-size: 0.85rem;
        text-decoration: none;
        transition: all 0.2s ease;
    }
    .btn-change-plan:hover {
        background: #1557f6;
        color: #fff;
        border-color: #1557f6;
    }

    /* Navigation Buttons */
    .navigation-buttons {
        display: flex;
        align-items: center;
        justify-content: space-between;
        margin-top: 2rem;
        padding-top: 1.25rem;
        border-top: 1px solid #f1f5f9;
    }
    
    .btn-custom-primary {
        background-color: #1557f6;
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 10px 20px;
        font-weight: 600;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(21, 87, 246, 0.15);
        cursor: pointer;
    }
    .btn-custom-primary:hover {
        background-color: #0e3dcc;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(21, 87, 246, 0.2);
        color: #fff;
    }
    .btn-custom-light {
        background-color: #f1f5f9;
        color: #475569;
        border: none;
        border-radius: 10px;
        padding: 10px 20px;
        font-weight: 600;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        cursor: pointer;
    }
    .btn-custom-light:hover {
        background-color: #e2e8f0;
        color: #1e293b;
    }
    .btn-custom-black {
        background-color: #07133f;
        color: #fff;
        border: none;
        border-radius: 10px;
        padding: 10px 20px;
        font-weight: 600;
        font-size: 0.9rem;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.2s ease;
        box-shadow: 0 4px 12px rgba(7, 19, 63, 0.15);
        cursor: pointer;
    }
    .btn-custom-black:hover {
        background-color: #030a21;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(7, 19, 63, 0.2);
        color: #fff;
    }

    /* Custom alerts style */
    .alert-danger-custom {
        background-color: #fef2f2;
        border: 1px solid #fca5a5;
        border-radius: 12px;
        padding: 12px 16px;
        color: #991b1b;
    }
    .alert-icon-wrapper {
        background-color: #fee2e2;
        color: #ef4444;
        width: 32px;
        height: 32px;
        border-radius: 8px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.1rem;
        flex-shrink: 0;
    }
    .alert-title {
        font-size: 0.9rem;
        font-weight: 700;
        margin-bottom: 4px;
        color: #7f1d1d;
    }
    .alert-list {
        font-size: 0.8rem;
        padding-left: 16px;
    }

    /* Animation */
    .step-content {
        animation: fadeIn 0.35s cubic-bezier(0.4, 0, 0.2, 1);
    }
    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(6px); }
        to { opacity: 1; transform: translateY(0); }
    }

    .plan-type-indicator {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        font-size: 0.72rem;
        font-weight: 800;
        padding: 8px 12px;
        border-radius: 8px;
        text-transform: uppercase;
        letter-spacing: 0.8px;
        width: 100%;
        justify-content: center;
        margin-bottom: 1rem;
    }
    .plan-type-indicator.pos-only {
        background-color: rgba(21, 87, 246, 0.06);
        color: #1557f6;
        border: 1px solid rgba(21, 87, 246, 0.15);
    }
    .plan-type-indicator.hotel-addon {
        background-color: rgba(16, 185, 129, 0.06);
        color: #10b981;
        border: 1px solid rgba(16, 185, 129, 0.15);
    }
</style>
@endsection

@section('content')
@php
    $currentPlan = null;
    if (isset($selectedPlanId)) {
        $currentPlan = $plans->firstWhere('id', old('plan_id', $selectedPlanId));
    }
    if (!$currentPlan) {
        $currentPlan = $plans->first();
    }
    
    $billing = request()->query('billing', 'monthly');
    $isYearly = $billing === 'yearly';
    
    if ($currentPlan) {
        $price = $currentPlan->price;
        if ($isYearly) {
            $price = $price * 10; // 10-months payment model! (2 months free)
        }
    }
    
    $isHotelPlan = $currentPlan && !is_null($currentPlan->max_rooms) && $currentPlan->max_rooms > 0;
    $hotelCategory = $isHotelPlan ? $categories->firstWhere('slug', 'hotel') : null;
    $categoryId = old('business_category_id');
@endphp
<main class="register-section">
    <div class="register-container-inner">
        <div class="register-header">
            <h1>Create Your Account</h1>
            <p>Start your 7-day free trial today.</p>
        </div>

        <!-- Progress Stepper -->
        <div class="wizard-steps">
            <div class="step-line-container">
                <div class="step-line-progress" id="stepProgress"></div>
            </div>
            
            <div class="wizard-step active" id="step-indicator-1" onclick="navigateToStep(0)">
                <div class="step-circle">1</div>
                <div class="step-label">{{ $isHotelPlan ? 'Hotel' : 'Business' }}</div>
            </div>
            
            <div class="wizard-step" id="step-indicator-2" onclick="navigateToStep(1)">
                <div class="step-circle">2</div>
                <div class="step-label">Account</div>
            </div>
            
            <div class="wizard-step" id="step-indicator-3" onclick="navigateToStep(2)">
                <div class="step-circle">3</div>
                <div class="step-label">Security</div>
            </div>
        </div>

        <div class="reg-container">
            <div class="form-wrapper">
                <form id="registerForm" action="{{ route('register') }}" method="POST" novalidate>
                    @csrf
                    <input type="hidden" name="plan_id" value="{{ $currentPlan?->id ?? '' }}">
                    <input type="hidden" name="billing_cycle" value="{{ request()->query('billing', 'monthly') }}">
                    
                    <!-- Backend Error Alerts -->
                    @if ($errors->any())
                    <div class="alert alert-danger-custom mb-3" role="alert">
                        <div class="d-flex align-items-start gap-3">
                            <div class="alert-icon-wrapper">
                                <i class="ri-error-warning-line"></i>
                            </div>
                            <div class="alert-content">
                                <h4 class="alert-title">Please correct the following errors:</h4>
                                <ul class="alert-list mb-0">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    </div>
                    @endif

                    @if (session('error'))
                    <div class="alert alert-danger-custom mb-3" role="alert">
                        <div class="d-flex align-items-start gap-3">
                            <div class="alert-icon-wrapper">
                                <i class="ri-error-warning-line"></i>
                            </div>
                            <div class="alert-content">
                                <h4 class="alert-title">Registration Failed</h4>
                                <p class="mb-0 small">{{ session('error') }}</p>
                            </div>
                        </div>
                    </div>
                    @endif
                    
                    <!-- STEP 1: BUSINESS -->
                    <div class="step-content" id="step-1">
                        <h2 class="form-heading">{{ $isHotelPlan ? 'Hotel Information' : 'Business Information' }}</h2>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-md-6 form-group-custom">
                                <label class="form-label-custom">{{ $isHotelPlan ? 'Hotel / Property Name' : 'Business Name' }}</label>
                                <div class="input-field-group">
                                    <span class="input-icon">
                                        <i class="ri-building-line"></i>
                                    </span>
                                    <input type="text" name="business_name" class="form-control" placeholder="{{ $isHotelPlan ? 'Enter hotel or property name' : 'Enter business name' }}" value="{{ old('business_name') }}" required>
                                </div>
                            </div>
                            <div class="col-md-6 form-group-custom">
                                <label class="form-label-custom">{{ $isHotelPlan ? 'Property Category' : 'Business Category' }}</label>
                                <div class="input-field-group">
                                    <span class="input-icon">
                                        <i class="ri-price-tag-3-line"></i>
                                    </span>
                                    @if($isHotelPlan)
                                        <input type="text" class="form-control" value="{{ $hotelCategory?->name ?? 'Hotel category unavailable' }}" readonly>
                                        <input type="hidden" name="business_category_id" value="{{ $hotelCategory?->id ?? '' }}">
                                    @else
                                    <select name="business_category_id" class="form-select" required>
                                        <option value="" disabled {{ !$categoryId ? 'selected' : '' }}>Select category</option>
                                        @foreach($categories as $category)
                                            <option value="{{ $category->id }}" @selected($categoryId == $category->id)>{{ $category->name }}</option>
                                        @endforeach
                                    </select>
                                    @endif
                                </div>
                            </div>
                        </div>

                        @if($isHotelPlan)
                            <input type="hidden" name="type" value="both">
                        @else
                        <div class="mb-3 form-group-custom">
                            <label class="form-label-custom">Business Type</label>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <input type="radio" class="btn-check" name="type" id="type_pos" value="pos" {{ old('type') == 'pos' ? 'checked' : '' }} required>
                                    <label class="type-choice-card" for="type_pos">
                                        <div class="type-icon">
                                            <i class="ri-store-2-line"></i>
                                        </div>
                                        <span>POS</span>
                                        <div class="custom-check-circle"></div>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <input type="radio" class="btn-check" name="type" id="type_service" value="service" {{ old('type') == 'service' ? 'checked' : '' }} required>
                                    <label class="type-choice-card" for="type_service">
                                        <div class="type-icon">
                                            <i class="ri-customer-service-2-line"></i>
                                        </div>
                                        <span>SERVICE</span>
                                        <div class="custom-check-circle"></div>
                                    </label>
                                </div>
                                <div class="col-md-4">
                                    <input type="radio" class="btn-check" name="type" id="type_both" value="both" {{ (old('type') == 'both' || !old('type')) ? 'checked' : '' }} required>
                                    <label class="type-choice-card" for="type_both">
                                        <div class="type-icon">
                                            <i class="ri-git-merge-line"></i>
                                        </div>
                                        <span>BOTH</span>
                                        <div class="custom-check-circle"></div>
                                    </label>
                                </div>
                            </div>
                        </div>

                        @endif

                        <div class="row g-3 mb-3">
                            <div class="col-md-6 form-group-custom">
                                <label class="form-label-custom">Phone Number</label>
                                <div class="input-field-group">
                                    <span class="input-icon fw-bold" style="font-size: 0.8rem; color: #64748b; padding-right: 4px;">
                                        🇹🇿 +255
                                    </span>
                                    <input type="text" name="phone" class="form-control" placeholder="712 345 678" value="{{ old('phone') }}" required>
                                </div>
                            </div>
                            <div class="col-md-6 form-group-custom">
                                <label class="form-label-custom">{{ $isHotelPlan ? 'Hotel / Property Location' : 'Business Location' }}</label>
                                <div class="input-field-group">
                                    <span class="input-icon">
                                        <i class="ri-map-pin-line"></i>
                                    </span>
                                    <input type="text" name="location" class="form-control" placeholder="City or region" value="{{ old('location') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="navigation-buttons">
                            <div class="d-flex align-items-center gap-2 text-muted small">
                                <i class="ri-shield-check-line text-primary fs-5"></i>
                                <span style="font-weight: 500;">Secure, encrypted checkouts.</span>
                            </div>
                            <button type="button" class="btn-custom-primary" onclick="nextPrev(1)">
                                Continue to Account <i class="ri-arrow-right-line"></i>
                            </button>
                        </div>
                    </div>

                    <!-- STEP 2: ACCOUNT -->
                    <div class="step-content" id="step-2" style="display: none;">
                        <h2 class="form-heading">Account Holder Details</h2>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-12 form-group-custom">
                                <label class="form-label-custom">Full Name</label>
                                <div class="input-field-group">
                                    <span class="input-icon">
                                        <i class="ri-user-line"></i>
                                    </span>
                                    <input type="text" name="name" class="form-control" placeholder="Enter your full name" value="{{ old('name') }}" required>
                                </div>
                            </div>
                            <div class="col-12 form-group-custom">
                                <label class="form-label-custom">Email Address</label>
                                <div class="input-field-group">
                                    <span class="input-icon">
                                        <i class="ri-mail-line"></i>
                                    </span>
                                    <input type="email" name="email" class="form-control" placeholder="name@company.com" value="{{ old('email') }}" required>
                                </div>
                            </div>
                        </div>

                        <div class="navigation-buttons">
                            <button type="button" class="btn-custom-light" onclick="nextPrev(-1)">
                                Back
                            </button>
                            <button type="button" class="btn-custom-primary" onclick="nextPrev(1)">
                                Continue to Security <i class="ri-arrow-right-line"></i>
                            </button>
                        </div>
                    </div>

                    <!-- STEP 3: SECURITY -->
                    <div class="step-content" id="step-3" style="display: none;">
                        <h2 class="form-heading">Secure Your Account</h2>
                        
                        <div class="row g-3 mb-3">
                            <div class="col-12 form-group-custom">
                                <label class="form-label-custom">Password</label>
                                <div class="input-field-group">
                                    <span class="input-icon">
                                        <i class="ri-lock-2-line"></i>
                                    </span>
                                    <input type="password" name="password" id="passwordInput" class="form-control" placeholder="••••••••" required>
                                </div>
                            </div>
                            <div class="col-12 form-group-custom">
                                <label class="form-label-custom">Confirm Password</label>
                                <div class="input-field-group">
                                    <span class="input-icon">
                                        <i class="ri-shield-check-line"></i>
                                    </span>
                                    <input type="password" name="password_confirmation" class="form-control" placeholder="••••••••" required>
                                </div>
                            </div>
                        </div>

                        <div class="navigation-buttons">
                            <button type="button" class="btn-custom-light" onclick="nextPrev(-1)">
                                Back
                            </button>
                            <button type="submit" class="btn-custom-black" onclick="return validateForm()">
                                Create Account <i class="ri-check-line"></i>
                            </button>
                        </div>
                    </div>
                </form>
            </div>

            <!-- Right Side: Selected Plan Card -->
            <div class="plan-card-wrapper">
                <div>
                    <h2 class="plan-heading">Selected Plan</h2>
                    
                    @if($currentPlan)
                    <!-- Plan Type Indicator -->
                    <div class="plan-type-indicator {{ $isHotelPlan ? 'hotel-addon' : 'pos-only' }}">
                        @if($isHotelPlan)
                            <i class="ri-hotel-bed-line"></i> Hotel Management
                        @else
                            <i class="ri-store-2-line"></i> POS Only System
                        @endif
                    </div>

                    <div class="plan-box">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h3 class="fw-800 text-uppercase mb-0" style="color: #07133f; font-size: 1.05rem; letter-spacing: 0.5px;">{{ $currentPlan->name }}</h3>
                            <span class="plan-badge">7 DAYS FREE</span>
                        </div>
                        
                        <div class="mb-2 d-flex align-items-end gap-1">
                            <span class="fw-700" style="color: #07133f; font-size: 0.95rem; margin-bottom: 4px;">TZS</span>
                            <span class="fw-800" style="color: #1557f6; font-size: 2.1rem; line-height: 1;">{{ number_format($price) }}</span>
                            <span class="text-muted fw-500" style="margin-bottom: 4px; font-size: 0.85rem;">/{{ $isYearly ? 'year' : 'mo' }}</span>
                        </div>
                        
                        <p class="text-muted small mb-3 pb-3 border-bottom">7-day free trial, then billed {{ $isYearly ? 'yearly' : 'monthly' }}</p>
                        
                        <ul class="plan-feature-list">
                            @if($currentPlan->max_dukas !== null)
                            <li>
                                <i class="ri-checkbox-circle-fill"></i> 
                                <span class="fw-500">{{ $currentPlan->max_dukas == -1 || $currentPlan->max_dukas == 0 ? 'Unlimited' : $currentPlan->max_dukas }} Branch{{ $currentPlan->max_dukas != 1 ? 'es' : '' }}</span>
                            </li>
                            @endif
                            
                            @if($currentPlan->max_staff !== null)
                            <li>
                                <i class="ri-checkbox-circle-fill"></i> 
                                <span class="fw-500">{{ $currentPlan->max_staff == -1 || $currentPlan->max_staff == 0 ? 'Unlimited' : $currentPlan->max_staff }} User{{ $currentPlan->max_staff != 1 ? 's' : '' }}</span>
                            </li>
                            @endif

                            @if($currentPlan->max_rooms !== null && $currentPlan->max_rooms > 0)
                            <li>
                                <i class="ri-checkbox-circle-fill" style="color: #10b981;"></i> 
                                <span class="fw-600 text-dark">Up to {{ $currentPlan->max_rooms }} Rooms</span>
                            </li>
                            @endif
                            
                            @foreach($currentPlan->features->take(4) as $feature)
                            <li>
                                <i class="ri-checkbox-circle-fill"></i> 
                                <span class="fw-500">{{ $feature->name }}</span>
                            </li>
                            @endforeach
                        </ul>
                        
                        <a href="{{ route('pricing', $isHotelPlan ? ['module' => 'hotel-addon'] : []) }}" class="btn-change-plan mt-2">Change Plan</a>
                    </div>
                    @endif
                </div>
                
                <div class="mt-3 d-flex flex-column gap-2">
                    <div class="d-flex gap-3 align-items-center text-muted small px-1">
                        <div class="d-flex align-items-center justify-content-center text-primary fs-5" style="width: 24px;">
                            <i class="ri-shield-user-line" style="font-size: 1.15rem;"></i>
                        </div>
                        <span class="fw-500" style="font-size: 0.82rem;">No payment required today</span>
                    </div>
                    <div class="d-flex gap-3 align-items-center text-muted small px-1">
                        <div class="d-flex align-items-center justify-content-center text-primary fs-5" style="width: 24px;">
                            <i class="ri-calendar-event-line" style="font-size: 1.15rem;"></i>
                        </div>
                        <span class="fw-500" style="font-size: 0.82rem;">Cancel trial anytime with ease</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>



<script>
    let currentTab = 0;
    
    function showTab(n) {
        let x = document.getElementsByClassName("step-content");
        
        // Hide all tabs
        for (let i = 0; i < x.length; i++) {
            x[i].style.display = "none";
        }
        
        // Show current tab
        x[n].style.display = "block";
        
        // Update steps indicator
        let steps = document.getElementsByClassName("wizard-step");
        for (let i = 0; i < steps.length; i++) {
            let circle = steps[i].querySelector(".step-circle");
            if (i < n) {
                steps[i].classList.add("completed");
                steps[i].classList.remove("active");
                circle.innerHTML = '<i class="ri-check-line"></i>';
            } else if (i === n) {
                steps[i].classList.add("active");
                steps[i].classList.remove("completed");
                circle.innerHTML = i + 1;
            } else {
                steps[i].classList.remove("active", "completed");
                circle.innerHTML = i + 1;
            }
        }
        
        // Update line progress
        let progress = document.getElementById("stepProgress");
        if (progress) {
            let progressPercentage = (n / (steps.length - 1)) * 100;
            progress.style.width = progressPercentage + "%";
        }
    }
    
    function validateForm() {
        let x = document.getElementsByClassName("step-content");
        let inputs = x[currentTab].querySelectorAll("input[required], select[required]");
        let valid = true;
        
        inputs.forEach(input => {
            let group = input.closest('.input-field-group');
            if (group) {
                group.classList.remove('is-invalid-group');
            } else {
                input.classList.remove('is-invalid');
            }
            
            if (input.type === 'radio') {
                let checked = x[currentTab].querySelector(`input[name="${input.name}"]:checked`);
                if (!checked) {
                    valid = false;
                }
            } else if (!input.value.trim()) {
                if (group) {
                    group.classList.add('is-invalid-group');
                } else {
                    input.classList.add('is-invalid');
                }
                valid = false;
            }
        });
        
        // Check password matching on Step 3 (index 2)
        if (currentTab === 2) {
            let pass = document.getElementById('passwordInput').value;
            let confInput = document.querySelector('input[name="password_confirmation"]');
            let conf = confInput.value;
            let confGroup = confInput.closest('.input-field-group');
            
            if (confGroup) {
                confGroup.classList.remove('is-invalid-group');
            } else {
                confInput.classList.remove('is-invalid');
            }

            if (pass !== conf) {
                if (confGroup) {
                    confGroup.classList.add('is-invalid-group');
                } else {
                    confInput.classList.add('is-invalid');
                }
                valid = false;
            }
        }
        
        if (valid && currentTab === 2) {
            const submitBtn = document.querySelector('.navigation-buttons button[type="submit"]');
            if (submitBtn) {
                setTimeout(() => {
                    submitBtn.disabled = true;
                    submitBtn.style.opacity = '0.7';
                    submitBtn.innerHTML = 'Creating Account... <span class="spinner-border spinner-border-sm ms-2" role="status" aria-hidden="true"></span>';
                }, 10);
            }
        }
        
        return valid;
    }
    
    window.nextPrev = function(n) {
        let x = document.getElementsByClassName("step-content");
        if (n == 1 && !validateForm()) return false;
        
        currentTab = currentTab + n;
        
        // Safety bounds check
        if (currentTab < 0) currentTab = 0;
        if (currentTab >= x.length) currentTab = x.length - 1;
        
        showTab(currentTab);
    }

    // Allow user to click directly on completed or current steps
    window.navigateToStep = function(n) {
        let steps = document.getElementsByClassName("wizard-step");
        // Only allow clicking steps we have already completed or the current one
        if (n < currentTab || steps[n].classList.contains("completed")) {
            let x = document.getElementsByClassName("step-content");
            x[currentTab].style.display = "none";
            currentTab = n;
            showTab(currentTab);
        }
    }
    
    document.addEventListener('DOMContentLoaded', function() {
        // Automatically route to the correct step if there are validation errors on reload
        @if ($errors->has('name') || $errors->has('email'))
            currentTab = 1;
        @elseif ($errors->has('password'))
            currentTab = 2;
        @else
            currentTab = 0;
        @endif
        
        showTab(currentTab);
    });
</script>
@endsection
