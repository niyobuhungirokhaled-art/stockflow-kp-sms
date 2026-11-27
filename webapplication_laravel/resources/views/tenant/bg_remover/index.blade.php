@extends('layouts.business')

@php
    $isSw = app()->getLocale() === 'sw';
@endphp

@section('title', 'AI Background Remover Studio')

@push('styles')
    @include('tenant.inventory.partials.styles')
    <style>
        .bg-sys-btn-outline {
            border: 1px solid #c8d6eb;
            color: #475467;
            font-weight: 600;
            font-size: 13.5px;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
            transition: all 0.2s ease;
        }
        .bg-sys-btn-outline:hover {
            border-color: #1264f4;
            color: #1264f4;
            background: #f8fbff;
        }
        .bg-sys-btn-primary {
            background-color: #1264f4;
            border-color: #1264f4;
            color: #ffffff;
            font-weight: 600;
            font-size: 13.5px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
            transition: all 0.2s ease;
        }
        .bg-sys-btn-primary:hover {
            background-color: #0f54d1;
            border-color: #0f54d1;
            color: #ffffff;
        }
        .bg-sys-card {
            background: #ffffff;
            border: 1px solid #f0f2f5 !important;
            border-radius: 16px !important;
            box-shadow: 0 1px 3px rgba(16, 24, 40, 0.06) !important;
        }
        .upload-dropzone {
            border: 2px dashed #cbd5e1;
            border-radius: 14px;
            background-color: #f8fafc;
            padding: 1.35rem 1.5rem;
            text-align: center;
            transition: all 0.22s ease;
            cursor: pointer;
        }
        .upload-dropzone:hover,
        .upload-dropzone.dragover {
            border-color: #1264f4;
            background-color: #edf4ff;
        }
        .checkerboard-canvas {
            background-color: #ffffff;
            background-image:
                linear-gradient(45deg, #e2e8f0 25%, transparent 25%),
                linear-gradient(-45deg, #e2e8f0 25%, transparent 25%),
                linear-gradient(45deg, transparent 75%, #e2e8f0 75%),
                linear-gradient(-45deg, transparent 75%, #e2e8f0 75%);
            background-size: 20px 20px;
            background-position: 0 0, 0 10px, 10px -10px, -10px 0;
            border-radius: 14px;
            border: 1px solid #e2e8f0;
            min-height: 360px;
            max-height: 440px;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            position: relative;
            user-select: none;
        }
        .studio-expanded .checkerboard-canvas {
            min-height: 540px;
            max-height: 640px;
        }
        .white-bg-canvas {
            background: #ffffff !important;
            background-image: none !important;
        }
        .preview-img-fit {
            max-height: 340px;
            max-width: 100%;
            object-fit: contain;
        }
        .studio-expanded .preview-img-fit {
            max-height: 520px;
        }
        .editor-canvas-fit {
            max-height: 340px;
            max-width: 100%;
            width: auto;
            height: auto;
            display: block;
            touch-action: none;
            user-select: none;
            transform-origin: center center;
            will-change: transform;
        }
        .studio-expanded .editor-canvas-fit {
            max-height: 520px;
        }
        .studio-toolbar {
            background: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 14px;
            padding: 0.85rem 1rem;
        }
        html[data-bs-theme="dark"] .studio-toolbar {
            background: #0b1426;
            border-color: #2b3b55;
        }
        .bg-swatch-btn {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            border: 2px solid #cbd5e1;
            padding: 0;
            cursor: pointer;
            transition: transform 0.15s ease, border-color 0.15s ease;
        }
        .bg-swatch-btn.active,
        .bg-swatch-btn:hover {
            transform: scale(1.12);
            border-color: #1264f4;
            box-shadow: 0 0 0 2px rgba(18, 100, 244, 0.22);
        }
        .bg-swatch-checker {
            background-color: #ffffff;
            background-image:
                linear-gradient(45deg, #cbd5e1 25%, transparent 25%),
                linear-gradient(-45deg, #cbd5e1 25%, transparent 25%),
                linear-gradient(45deg, transparent 75%, #cbd5e1 75%),
                linear-gradient(-45deg, transparent 75%, #cbd5e1 75%);
            background-size: 10px 10px;
            background-position: 0 0, 0 5px, 5px -5px, -5px 0;
        }
        .brush-cursor-ring {
            position: fixed;
            pointer-events: none;
            border: 2px solid #1264f4;
            background: rgba(18, 100, 244, 0.14);
            border-radius: 50%;
            transform: translate(-50%, -50%);
            z-index: 9999;
            display: none;
        }
        html[data-bs-theme="dark"] .upload-dropzone {
            background: #0b1426;
            border-color: #435b7c;
            color: #e5edf7;
        }
    </style>
@endpush

@section('content')
<div id="brush-cursor-ring" class="brush-cursor-ring"></div>
<div class="inventory-page">
    <!-- System Page Header (Matching Inventory & Product Pages) -->
    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h3 class="mb-1 fw-bold text-dark" style="font-size: 26px; letter-spacing: -0.5px;">
                {{ $isSw ? 'AI Background Remover Studio' : 'AI Background Remover' }}
            </h3>
            <p class="text-muted mb-0" style="font-size: 14px;">
                {{ $isSw
                    ? 'Ondoa background kwenye picha za bidhaa, zoom hadi 500% kurekebisha kingo, na unganisha picha moja kwa moja na bidhaa zako.'
                    : 'Remove product backgrounds automatically, zoom up to 500% for precision touch-ups, and link clean images directly to your products.' }}
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('tenant.inventory.index') }}" class="btn rounded-pill px-4 py-2 bg-white d-flex align-items-center gap-2 bg-sys-btn-outline">
                <i class="bi bi-boxes"></i>
                <span>{{ $isSw ? 'Rudi Inventory' : 'Back to Inventory' }}</span>
            </a>
            <button type="button" class="btn rounded-pill px-4 py-2 bg-white d-flex align-items-center gap-2 bg-sys-btn-outline" id="btn-expand-studio" title="{{ $isSw ? 'Panua eneo la kuhariri' : 'Toggle Large Workspace' }}">
                <i class="bi bi-arrows-fullscreen"></i>
                <span id="expand-studio-label">{{ $isSw ? 'Panua Studio' : 'Expand Studio' }}</span>
            </button>
            <a href="{{ route('tenant.bg-remover.plans') }}" class="btn rounded-pill px-4 py-2 d-flex align-items-center gap-2 bg-sys-btn-primary">
                <i class="bi bi-stars"></i>
                <span>{{ $isSw ? 'Vifurushi & Malipo' : 'Plans & Upgrade' }}</span>
            </a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- System Summary Cards Row (Matching Inventory Summary Cards) -->
    @php
        $isFreeTrial = ($subscription && $subscription->plan?->slug === 'free-trial');
    @endphp
    <div class="row g-4 mb-4">
        <!-- Card 1: Current Plan -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 bg-sys-card h-100">
                <div class="card-body p-4 d-flex align-items-center justify-content-between gap-3">
                    <div class="d-flex align-items-center gap-3">
                        <div class="inventory-summary-icon--products rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #edf4ff; color: #1264f4; flex-shrink: 0;">
                            <i class="bi bi-layers fs-4"></i>
                        </div>
                        <div>
                            <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">
                                {{ $isSw ? 'KIFURUSHI CHA SASA' : 'CURRENT PLAN' }}
                            </span>
                            @if($subscription && $subscription->isActive())
                                <h3 class="mb-0 fw-extrabold text-dark" style="font-weight: 800; font-size: 22px;">
                                    {{ $subscription->plan->name ?? 'Free Trial' }}
                                </h3>
                                <small class="text-muted d-block" style="font-size: 12px; font-weight: 500; margin-top: 2px;">
                                    @if($isFreeTrial)
                                        {{ $isSw ? "Picha {$subscription->image_limit} za bure za kuanzia" : "{$subscription->image_limit} Free Trial Images Included" }}
                                    @else
                                        {{ $isSw ? "Inaisha " . $subscription->ends_at->format('d M Y') : "Expires " . $subscription->ends_at->format('d M Y') }}
                                    @endif
                                </small>
                            @else
                                <h3 class="mb-0 fw-extrabold text-danger" style="font-weight: 800; font-size: 20px;">
                                    {{ $isSw ? 'Hakuna Kifurushi' : 'No Active Plan' }}
                                </h3>
                                <small class="text-muted d-block" style="font-size: 12px;">
                                    {{ $isSw ? 'Kuanzia TZS 5,000 / mwezi' : 'Plans from TZS 5,000 / month' }}
                                </small>
                            @endif
                        </div>
                    </div>
                    <a href="{{ route('tenant.bg-remover.plans') }}" class="btn btn-sm rounded-pill px-3 py-1.5 bg-sys-btn-outline">
                        {{ $isFreeTrial ? ($isSw ? 'Lipia' : 'Upgrade') : ($isSw ? 'Badili' : 'Manage') }}
                    </a>
                </div>
            </div>
        </div>

        <!-- Card 2: Remaining Images Quota -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 bg-sys-card h-100">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="inventory-summary-icon--value rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #e8faf5; color: #08a66c; flex-shrink: 0;">
                        <i class="bi bi-images fs-4"></i>
                    </div>
                    <div class="flex-grow-1">
                        <div class="d-flex justify-content-between align-items-center mb-1">
                            <span class="text-uppercase text-muted fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">
                                {{ $isSw ? 'PICHA ZILIZOBAKI' : 'REMAINING QUOTA' }}
                            </span>
                            <span class="badge rounded-pill bg-light text-secondary border" style="font-size: 11px;" id="quota-percent">
                                {{ $subscription ? $subscription->usagePercentage() : 0 }}% {{ $isSw ? 'zimetumika' : 'used' }}
                            </span>
                        </div>
                        <div class="d-flex align-items-baseline gap-1">
                            <h3 class="mb-0 fw-extrabold text-dark" style="font-weight: 800; font-size: 24px;" id="quota-remaining">
                                {{ $subscription ? number_format($subscription->remainingImages()) : 0 }}
                            </h3>
                            <span class="text-muted small fw-semibold">
                                / <span id="quota-limit">{{ $subscription ? number_format($subscription->image_limit) : 0 }}</span> {{ $isSw ? 'picha' : 'images' }}
                            </span>
                        </div>
                        <div class="progress mt-2" style="height: 6px; background-color: #eef2f6;">
                            <div class="progress-bar" id="quota-progress-bar" role="progressbar"
                                 style="width: {{ $subscription ? $subscription->usagePercentage() : 0 }}%; background-color: #1264f4;"></div>
                        </div>
                        <small class="text-muted d-block mt-1" style="font-size: 11.5px;">
                            <strong id="quota-used">{{ $subscription ? $subscription->images_used : 0 }}</strong> {{ $isSw ? 'zimetumika' : 'used' }}
                            (<span id="quota-reserved">{{ $subscription ? $subscription->images_reserved : 0 }}</span> {{ $isSw ? 'zinachakatwa' : 'processing' }})
                        </small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Card 3: Processed & Linked Summary -->
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 bg-sys-card h-100">
                <div class="card-body p-4 d-flex align-items-center gap-3">
                    <div class="inventory-summary-icon--low rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #fff4eb; color: #fd7e14; flex-shrink: 0;">
                        <i class="bi bi-box-seam fs-4"></i>
                    </div>
                    <div>
                        <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">
                            {{ $isSw ? 'PICHA ZILIZOSAFISHWA' : 'PROCESSED IMAGES' }}
                        </span>
                        <h3 class="mb-0 fw-extrabold text-dark" style="font-weight: 800; font-size: 24px;">
                            {{ number_format($jobs->total()) }}
                        </h3>
                        <small class="text-muted d-block" style="font-size: 12px; font-weight: 500; margin-top: 2px;">
                            {{ $isSw
                                ? 'Bidhaa ' . number_format($products->count()) . ' zipo tayari kuunganishwa'
                                : number_format($products->count()) . ' inventory products ready to link' }}
                        </small>
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if($pendingPayment)
        <div class="alert alert-info rounded-4 border-0 shadow-sm d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <div>
                <i class="bi bi-hourglass-split me-2"></i>
                @if($isSw)
                    <strong>Malipo yako yanahakikiwa:</strong> Muamala <code>{{ $pendingPayment->reference }}</code> wa kifurushi cha
                    <strong>{{ $pendingPayment->plan->name ?? '' }}</strong> (TZS {{ number_format($pendingPayment->amount_tzs) }}) unasubiri uthibitisho wa SuperAdmin.
                @else
                    <strong>Payment pending verification:</strong> Transaction <code>{{ $pendingPayment->reference }}</code> for the
                    <strong>{{ $pendingPayment->plan->name ?? '' }}</strong> plan (TZS {{ number_format($pendingPayment->amount_tzs) }}) is awaiting SuperAdmin approval.
                @endif
            </div>
            <a href="{{ route('tenant.bg-remover.plans') }}" class="btn btn-sm btn-outline-primary rounded-pill fw-bold">
                {{ $isSw ? 'Angalia Historia ya Malipo' : 'View Billing History' }}
            </a>
        </div>
    @endif

    <div class="row g-4" id="studio-main-row">
        <!-- Left Column: Upload & Active Preview/Editor Studio -->
        <div class="col-lg-8" id="studio-left-col">
            <div class="card border-0 shadow-sm rounded-4 bg-sys-card h-100">
                <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                            <i class="bi bi-magic" style="color: #1264f4;"></i>
                            <span>{{ $isSw ? 'Studio ya Kuondoa & Kuhariri Background' : 'AI Background Remover & Touch-Up Studio' }}</span>
                        </h5>
                        <small class="text-muted">
                            {{ $isSw
                                ? 'Pakia JPG, PNG, au WebP (Upeo MB 10). Zoom hadi 500% na utumie brashi kufuta au kuunganisha na bidhaa.'
                                : 'Upload JPG, PNG, or WebP (Max 10 MB). Zoom up to 500%, refine edges with the brush, and link directly to a product.' }}
                        </small>
                    </div>
                </div>
                <div class="card-body p-4" id="studio-card-body">
                    <div class="alert alert-danger d-none rounded-3" id="studio-error"></div>
                    <div class="alert alert-success d-none rounded-3 py-2 small fw-semibold" id="studio-toast"></div>

                    <form id="bg-upload-form" action="{{ route('tenant.bg-remover.upload') }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        <input type="file" name="image" id="bg-image-input" class="d-none" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp">
                        <div class="upload-dropzone mb-3" id="bg-dropzone" tabindex="0" role="button">
                            <div class="d-flex flex-wrap align-items-center justify-content-center gap-3">
                                <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 48px; height: 48px; background-color: #edf4ff; color: #1264f4; flex-shrink: 0;">
                                    <i class="bi bi-cloud-arrow-up fs-4"></i>
                                </div>
                                <div class="text-start">
                                    <h6 class="fw-bold text-dark mb-0" style="font-size: 14px;">
                                        {{ $isSw ? 'Bonyeza kuchagua picha au buruta (Drag & Drop) hapa' : 'Drag & drop product image here, or click to browse' }}
                                    </h6>
                                    <div class="text-muted small" style="font-size: 12px;">
                                        {{ $isSw
                                            ? 'JPG, PNG, WebP hadi MB 10. Uchakataji ukifeli, picha haitakatwa kwenye kifurushi.'
                                            : 'JPG, PNG, WebP up to 10 MB. Failed jobs never deduct from your quota.' }}
                                    </div>
                                </div>
                                <button type="button" class="btn rounded-pill px-4 py-2 ms-md-auto bg-sys-btn-primary" id="bg-select-btn" @disabled(!$subscription || !$subscription->isActive() || $subscription->remainingImages() <= 0)>
                                    <i class="bi bi-upload me-1"></i> {{ $isSw ? 'Chagua Picha' : 'Select Image' }}
                                </button>
                            </div>
                            @if(!$subscription || !$subscription->isActive())
                                <div class="mt-2 small text-danger fw-semibold">
                                    {{ $isSw ? 'Hujaunganishwa kwenye kifurushi hai.' : 'You do not have an active subscription.' }}
                                    <a href="{{ route('tenant.bg-remover.plans') }}">{{ $isSw ? 'Bonyeza hapa kulipia kifurushi' : 'Click here to subscribe' }}</a>.
                                </div>
                            @elseif($subscription->remainingImages() <= 0)
                                <div class="mt-2 small text-danger fw-semibold">
                                    {{ $isSw ? 'Picha za kifurushi chako zimekwisha.' : 'You have used all images in your current plan.' }}
                                    <a href="{{ route('tenant.bg-remover.plans') }}">{{ $isSw ? 'Renew kifurushi chako hapa' : 'Renew or upgrade here' }}</a>.
                                </div>
                            @endif
                        </div>
                    </form>

                    <!-- Live Processing Status Indicator -->
                    <div id="studio-processing-box" class="d-none text-center py-4">
                        <div class="spinner-border text-primary mb-3" role="status" style="width: 3rem; height: 3rem;"></div>
                        <h6 class="fw-bold mb-1" id="studio-processing-title">
                            {{ $isSw ? 'AI inaondoa background kwenye picha yako...' : 'AI is removing the background from your image...' }}
                        </h6>
                        <p class="text-muted small mb-0">
                            {{ $isSw ? 'Tafadhali subiri sekunde chache. Usifunge ukurasa huu.' : 'Please wait a moment. Do not close this page.' }}
                        </p>
                    </div>

                    <!-- Before / After & Manual Touch-Up Studio Stage -->
                    <div id="studio-preview-stage" class="d-none">
                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="badge bg-success">{{ $isSw ? 'Tayari Kuhariri' : 'Ready to Edit' }}</span>
                                <strong id="preview-filename" class="small">image.png</strong>
                                <span class="text-muted small" id="preview-meta"></span>
                                <button type="button" class="btn btn-sm btn-outline-primary rounded-pill py-0 px-2" id="btn-reprocess-ai" title="{{ $isSw ? 'Chakata upya kwa AI bila kukata quota' : 'Re-run automatic AI background cleanup (Free)' }}">
                                    <i class="bi bi-stars me-1"></i>{{ $isSw ? 'Safisha Upya na AI' : 'Re-Clean with AI' }}
                                </button>
                            </div>
                            <!-- Background Color Swatches & Picker -->
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <span class="small text-muted fw-semibold me-1">Background:</span>
                                <button type="button" class="bg-swatch-btn bg-swatch-checker active" data-bg-mode="transparent" title="Transparent"></button>
                                <button type="button" class="bg-swatch-btn" style="background: #ffffff;" data-bg-mode="color" data-bg-color="#ffffff" title="Pure White (#FFFFFF)"></button>
                                <button type="button" class="bg-swatch-btn" style="background: #0f172a;" data-bg-mode="color" data-bg-color="#0f172a" title="Dark Slate (#0F172A)"></button>
                                <button type="button" class="bg-swatch-btn" style="background: #e2e8f0;" data-bg-mode="color" data-bg-color="#e2e8f0" title="Studio Gray (#E2E8F0)"></button>
                                <button type="button" class="bg-swatch-btn" style="background: #fef3c7;" data-bg-mode="color" data-bg-color="#fef3c7" title="Warm Cream (#FEF3C7)"></button>
                                <button type="button" class="bg-swatch-btn" style="background: #dbeafe;" data-bg-mode="color" data-bg-color="#dbeafe" title="Soft Blue (#DBEAFE)"></button>
                                <label class="d-inline-flex align-items-center gap-1 small btn btn-sm btn-outline-secondary py-0 px-2 rounded-pill" title="{{ $isSw ? 'Chagua rangi yoyote' : 'Pick any custom background color' }}">
                                    <i class="bi bi-palette"></i>
                                    <input type="color" id="bg-custom-color" value="#ffffff" class="border-0 p-0 bg-transparent" style="width: 20px; height: 20px; cursor: pointer;">
                                </label>
                            </div>
                        </div>

                        <!-- Interactive Manual Touch-Up & Zoom Toolbar -->
                        <div class="studio-toolbar mb-3">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2">
                                <!-- Brush / Magic / Restore / Pan Tools -->
                                <div class="btn-group btn-group-sm flex-wrap" role="group">
                                    <button type="button" class="btn btn-outline-primary active" data-tool="erase" id="tool-btn-erase">
                                        <i class="bi bi-eraser-fill me-1"></i> {{ $isSw ? 'Futa (Erase Brush)' : 'Erase Brush' }}
                                    </button>
                                    <button type="button" class="btn btn-outline-primary" data-tool="magic" id="tool-btn-magic">
                                        <i class="bi bi-magic me-1"></i> {{ $isSw ? 'Futa Rangi (1-Click Magic)' : '1-Click Magic Erase' }}
                                    </button>
                                    <button type="button" class="btn btn-outline-primary" data-tool="restore" id="tool-btn-restore">
                                        <i class="bi bi-brush-fill me-1"></i> {{ $isSw ? 'Rudisha (Restore)' : 'Restore Brush' }}
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" data-tool="pan" id="tool-btn-pan">
                                        <i class="bi bi-arrows-move me-1"></i> {{ $isSw ? 'Sogeza (Pan)' : 'Pan / Move' }}
                                    </button>
                                </div>

                                <!-- Zoom Controls -->
                                <div class="d-flex align-items-center gap-1 bg-white dark:bg-slate-800 border rounded-pill px-2 py-1">
                                    <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 px-1" id="btn-zoom-out" title="Zoom Out (-)">
                                        <i class="bi bi-zoom-out"></i>
                                    </button>
                                    <input type="range" class="form-range" id="zoom-range-input" min="100" max="500" step="15" value="100" style="width: 85px;">
                                    <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 px-1" id="btn-zoom-in" title="Zoom In (+)">
                                        <i class="bi bi-zoom-in"></i>
                                    </button>
                                    <span class="badge bg-primary rounded-pill" id="zoom-level-label" style="min-width: 48px;">100%</span>
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill py-0 px-2 ms-1" id="btn-zoom-reset" style="font-size: 0.72rem;" title="{{ $isSw ? 'Rudisha Zoom 100%' : 'Reset Zoom to 100%' }}">
                                        1:1
                                    </button>
                                </div>

                                <!-- Undo / Redo / Reset -->
                                <div class="btn-group btn-group-sm" role="group">
                                    <button type="button" class="btn btn-outline-secondary" id="btn-undo" disabled title="Undo (Ctrl+Z)">
                                        <i class="bi bi-arrow-counterclockwise"></i> Undo
                                    </button>
                                    <button type="button" class="btn btn-outline-secondary" id="btn-redo" disabled title="Redo (Ctrl+Y)">
                                        <i class="bi bi-arrow-clockwise"></i> Redo
                                    </button>
                                    <button type="button" class="btn btn-outline-danger" id="btn-reset-edit" title="{{ $isSw ? 'Rudi kwenye matokeo ya awali ya AI' : 'Reset manual edits back to AI cutout' }}">
                                        <i class="bi bi-arrow-repeat"></i> Reset
                                    </button>
                                </div>
                            </div>

                            <div class="row g-2 align-items-center small">
                                <div class="col-sm-4">
                                    <label class="form-label mb-0 d-flex justify-content-between">
                                        <span>{{ $isSw ? 'Ukubwa wa Brashi:' : 'Brush Size:' }}</span>
                                        <strong id="brush-size-label">26px</strong>
                                    </label>
                                    <input type="range" class="form-range" id="brush-size-input" min="3" max="110" value="26">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label mb-0 d-flex justify-content-between">
                                        <span>{{ $isSw ? 'Ulaini wa Ukingo:' : 'Edge Softness:' }}</span>
                                        <strong id="brush-softness-label">55%</strong>
                                    </label>
                                    <input type="range" class="form-range" id="brush-softness-input" min="0" max="100" value="55">
                                </div>
                                <div class="col-sm-4">
                                    <label class="form-label mb-0 d-flex justify-content-between">
                                        <span>{{ $isSw ? 'Nguvu ya Magic:' : 'Magic Tolerance:' }}</span>
                                        <strong id="magic-tolerance-label">38</strong>
                                    </label>
                                    <input type="range" class="form-range" id="magic-tolerance-input" min="8" max="90" value="38">
                                </div>
                            </div>
                            <div class="mt-1 text-muted" style="font-size: 0.76rem;">
                                <i class="bi bi-info-circle me-1 text-primary"></i>
                                @if($isSw)
                                    <strong>Kidokezo cha Zoom & Edit:</strong> Zungusha <em>Mouse Wheel</em> juu ya picha ya BAADA (au tumia slider ya Zoom) ku-zoom hadi <strong>500%</strong>, kisha futa kwa usahihi kabisa! Ukiwa ume-zoom, shikilia <code>Spacebar</code> kuburuta picha au chagua <em>Sogeza (Pan)</em>.
                                @else
                                    <strong>Zoom & Precision Edit Tip:</strong> Scroll your <em>Mouse Wheel</em> over the AFTER canvas (or use the Zoom slider) to zoom up to <strong>500%</strong> and erase fine details! Hold <code>Spacebar</code> + drag (or select <em>Pan / Move</em>) to move around while zoomed in.
                                @endif
                            </div>
                        </div>

                        <div class="row g-3 mb-3">
                            <div class="col-md-5">
                                <div class="small fw-bold text-muted mb-1">{{ $isSw ? 'KABLA (Original)' : 'BEFORE (Original)' }}</div>
                                <div class="checkerboard-canvas white-bg-canvas p-2">
                                    <img id="preview-original-img" src="" alt="Original Image" class="preview-img-fit rounded" crossorigin="anonymous">
                                </div>
                            </div>
                            <div class="col-md-7">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="small fw-bold text-primary">
                                        {{ $isSw ? 'BAADA — Zoom & Chora Hapa Kuhariri' : 'AFTER — Zoom & Paint Here to Edit' }}
                                    </span>
                                    <span class="badge bg-primary-subtle text-primary" id="active-tool-badge">
                                        {{ $isSw ? 'Brashi ya Kufuta' : 'Erase Brush' }}
                                    </span>
                                </div>
                                <div class="checkerboard-canvas p-2" id="after-canvas">
                                    <canvas id="editor-canvas" class="editor-canvas-fit"></canvas>
                                </div>
                            </div>
                        </div>

                        <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center pt-2 border-top">
                            <button type="button" id="btn-save-edit" class="btn btn-success rounded-pill px-4 fw-bold">
                                <i class="bi bi-check2-circle me-1"></i>
                                {{ $isSw ? 'Hifadhi Marekebisho (Bure)' : 'Save Changes (Free)' }}
                            </button>
                            <div class="d-flex flex-wrap gap-2">
                                <button type="button" id="download-transparent-btn" class="btn btn-primary rounded-pill px-4 fw-bold">
                                    <i class="bi bi-download me-1"></i> Download Transparent PNG
                                </button>
                                <button type="button" id="download-white-btn" class="btn btn-outline-dark rounded-pill px-4 fw-bold">
                                    <i class="bi bi-file-earmark-image me-1"></i>
                                    {{ $isSw ? 'Download na Background Hii' : 'Download with Background' }}
                                </button>
                            </div>
                        </div>

                        <!-- Direct Link to Product Panel -->
                        <div class="mt-3 p-3 rounded-4 border bg-light dark:bg-slate-800/60" id="link-product-panel">
                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="d-inline-flex align-items-center justify-content-center rounded-circle bg-primary text-white" style="width: 30px; height: 30px;">
                                        <i class="bi bi-box-seam-fill small"></i>
                                    </span>
                                    <div>
                                        <h6 class="fw-bold mb-0" style="font-size: 0.95rem;">
                                            {{ $isSw ? 'Unganisha Picha Moja kwa Moja na Bidhaa (Link to Product)' : 'Link Image Directly to a Product' }}
                                        </h6>
                                        <small class="text-muted">
                                            {{ $isSw
                                                ? 'Chagua bidhaa na uhifadhi picha hii moja kwa moja kama picha kuu ya bidhaa au kwenye Gallery.'
                                                : 'Assign this edited image directly as a product’s main photo or gallery image without downloading & re-uploading.' }}
                                        </small>
                                    </div>
                                </div>
                                <div id="linked-product-current-badge" class="d-none"></div>
                            </div>

                            <div class="row g-2 align-items-end mt-1">
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold mb-1">
                                        {{ $isSw ? '1. Tafuta na Chagua Bidhaa' : '1. Search & Select Product' }}
                                    </label>
                                    <div class="input-group input-group-sm mb-1">
                                        <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                                        <input type="text" id="product-search-input" class="form-control"
                                               placeholder="{{ $isSw ? 'Andika jina la bidhaa, SKU au Barcode...' : 'Filter by product name, SKU, or barcode...' }}">
                                    </div>
                                    <select id="link-product-select" class="form-select form-select-sm">
                                        <option value="">{{ $isSw ? '-- Chagua Bidhaa Hapa --' : '-- Select a Product --' }}</option>
                                        @foreach($products as $prod)
                                            <option value="{{ $prod->id }}"
                                                    data-name="{{ $prod->name }}"
                                                    data-sku="{{ $prod->sku }}"
                                                    data-branch="{{ $prod->branch?->name }}">
                                                {{ $prod->name }}
                                                @if($prod->sku) ({{ $prod->sku }}) @endif
                                                @if($prod->branch?->name) — {{ $prod->branch->name }} @endif
                                                — TZS {{ number_format($prod->sell_price) }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold mb-1">
                                        {{ $isSw ? '2. Aina ya Picha' : '2. Image Background' }}
                                    </label>
                                    <select id="link-product-variant" class="form-select form-select-sm">
                                        <option value="white">{{ $isSw ? 'Yenye Background (White / Rangi)' : 'With Background (White / Selected Color)' }}</option>
                                        <option value="transparent">{{ $isSw ? 'Transparent PNG (Bila Background)' : 'Transparent PNG (Cutout)' }}</option>
                                    </select>
                                </div>

                                <div class="col-md-2">
                                    <label class="form-label small fw-semibold mb-1">
                                        {{ $isSw ? '3. Sehemu ya Picha' : '3. Target Slot' }}
                                    </label>
                                    <select id="link-product-target" class="form-select form-select-sm">
                                        <option value="main">{{ $isSw ? 'Picha Kuu (Main)' : 'Main Product Photo' }}</option>
                                        <option value="gallery">{{ $isSw ? 'Ongeza Gallery' : 'Add to Gallery' }}</option>
                                    </select>
                                </div>

                                <div class="col-md-2 d-grid">
                                    <button type="button" id="btn-link-product" class="btn btn-primary btn-sm rounded-pill fw-bold py-2">
                                        <i class="bi bi-link-45deg me-1"></i>
                                        {{ $isSw ? 'Unganisha na Bidhaa' : 'Link to Product' }}
                                    </button>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-1">
                                <div class="form-check form-check-inline mb-0">
                                    <input class="form-check-input" type="checkbox" id="link-product-sync-branches" value="1" checked>
                                    <label class="form-check-label small text-muted" for="link-product-sync-branches">
                                        {{ $isSw
                                            ? 'Sasisha pia bidhaa zinazofanana (SKU / Jina sawa) kwenye matawi mengine yote'
                                            : 'Also update matching products (same SKU or Name) across all branches' }}
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Column: Recent Jobs & Usage History -->
        <div class="col-lg-4" id="studio-right-col">
            <div class="card border-0 shadow-sm rounded-4 bg-sys-card h-100">
                <div class="card-header bg-transparent border-bottom py-3 px-4 d-flex justify-content-between align-items-center">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 1.05rem;">
                        <i class="bi bi-clock-history" style="color: #1264f4;"></i>
                        <span>{{ $isSw ? 'Historia ya Picha Zako' : 'Recent Processed Images' }}</span>
                    </h5>
                    <span class="badge rounded-pill px-2.5 py-1" style="background-color: #edf4ff; color: #1264f4; font-weight: 700;">{{ $jobs->total() }}</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ $isSw ? 'Picha' : 'Image' }}</th>
                                    <th>{{ $isSw ? 'Hali' : 'Status' }}</th>
                                    <th class="text-end">{{ $isSw ? 'Hariri / Pakua' : 'Edit / Download' }}</th>
                                </tr>
                            </thead>
                            <tbody id="jobs-table-body">
                                @php
                                    $firstCompletedJobPayload = null;
                                    $disk = \Illuminate\Support\Facades\Storage::disk('local');
                                @endphp
                                @forelse($jobs as $job)
                                    @php
                                        $isReady = $job->status === 'completed' && !$job->filesHaveExpired();
                                        $ver = ($isReady && $job->transparent_png_path && $disk->exists($job->transparent_png_path))
                                            ? (@filemtime($disk->path($job->transparent_png_path)) ?: time())
                                            : ($job->updated_at?->timestamp ?? time());
                                        $linkedMeta = $job->linkedProductMeta();
                                        $jobPayload = $isReady ? [
                                            'uuid' => $job->uuid,
                                            'original_filename' => $job->original_filename,
                                            'status' => $job->status,
                                            'width' => $job->width,
                                            'height' => $job->height,
                                            'processing_time_ms' => $job->processing_time_ms,
                                            'save_edit_url' => route('tenant.bg-remover.save-edit', $job->uuid, false),
                                            'reprocess_url' => route('tenant.bg-remover.reprocess', $job->uuid, false),
                                            'link_product_url' => route('tenant.bg-remover.link-product', $job->uuid, false),
                                            'linked_product' => $linkedMeta,
                                            'original_preview_url' => route('tenant.bg-remover.preview', [$job->uuid, 'original'], false) . '?v=' . $ver,
                                            'transparent_preview_url' => route('tenant.bg-remover.preview', [$job->uuid, 'transparent'], false) . '?v=' . $ver,
                                            'white_preview_url' => route('tenant.bg-remover.preview', [$job->uuid, 'white'], false) . '?v=' . $ver,
                                            'download_transparent_url' => route('tenant.bg-remover.download', [$job->uuid, 'transparent'], false),
                                            'download_white_url' => route('tenant.bg-remover.download', [$job->uuid, 'white'], false),
                                        ] : null;
                                        if ($isReady && $firstCompletedJobPayload === null) {
                                            $firstCompletedJobPayload = $jobPayload;
                                        }
                                    @endphp
                                    <tr data-job-uuid="{{ $job->uuid }}">
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                @if($isReady && $job->transparent_png_path)
                                                    <img src="{{ route('tenant.bg-remover.preview', [$job->uuid, 'transparent']) }}?v={{ $ver }}"
                                                         alt="thumb" class="rounded border job-row-thumb" style="width: 44px; height: 44px; object-fit: contain; background: #f8fafc;">
                                                @else
                                                    <div class="rounded border d-flex align-items-center justify-content-center bg-light text-muted" style="width: 44px; height: 44px;">
                                                        <i class="bi bi-image"></i>
                                                    </div>
                                                @endif
                                                <div>
                                                    <div class="fw-semibold small text-truncate" style="max-width: 120px;" title="{{ $job->original_filename }}">
                                                        {{ $job->original_filename }}
                                                    </div>
                                                    <div class="text-muted" style="font-size: 0.72rem;">
                                                        {{ $job->created_at->diffForHumans() }}
                                                    </div>
                                                    <div class="job-linked-product-slot mt-1">
                                                        @if($linkedMeta)
                                                            <a href="{{ $linkedMeta['edit_product_url'] ?? '#' }}" class="badge bg-primary-subtle text-primary text-decoration-none text-truncate d-inline-block" style="max-width: 135px;" title="{{ $linkedMeta['product_name'] ?? '' }}">
                                                                <i class="bi bi-box-seam me-1"></i>{{ $linkedMeta['product_name'] ?? 'Linked' }}
                                                            </a>
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td>
                                            @if($isReady)
                                                <span class="badge bg-success-subtle text-success">{{ $isSw ? 'Imekamilika' : 'Completed' }}</span>
                                            @elseif(in_array($job->status, ['queued', 'processing']))
                                                <span class="badge bg-warning-subtle text-warning">{{ $isSw ? 'Inachakatwa...' : 'Processing...' }}</span>
                                            @elseif($job->status === 'failed')
                                                <span class="badge bg-danger-subtle text-danger" title="{{ $job->error_message }}">{{ $isSw ? 'Imefeli (Quota imerudishwa)' : 'Failed (Quota Refunded)' }}</span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary">{{ $isSw ? 'Imepitwa na muda' : 'Expired' }}</span>
                                            @endif
                                        </td>
                                        <td class="text-end">
                                            @if($isReady)
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-success btn-edit-history-job"
                                                            data-job='@json($jobPayload)' title="{{ $isSw ? 'Hariri au Unganisha na Bidhaa' : 'Edit or Link to Product in Studio' }}">
                                                        <i class="bi bi-brush"></i> {{ $isSw ? 'Hariri / Link' : 'Edit / Link' }}
                                                    </button>
                                                    <a href="{{ route('tenant.bg-remover.download', [$job->uuid, 'transparent']) }}"
                                                       class="btn btn-outline-primary" title="Download Transparent PNG">
                                                        PNG
                                                    </a>
                                                    <a href="{{ route('tenant.bg-remover.download', [$job->uuid, 'white']) }}"
                                                       class="btn btn-outline-secondary" title="Download White BG">
                                                        White
                                                    </a>
                                                </div>
                                            @else
                                                <span class="text-muted small">—</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr id="empty-jobs-row">
                                        <td colspan="3" class="text-center text-muted py-5">
                                            <i class="bi bi-images fs-2 d-block mb-2 opacity-50"></i>
                                            {{ $isSw ? 'Bado hujachakata picha yoyote.' : 'No images processed yet.' }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($jobs->hasPages())
                    <div class="card-footer bg-transparent border-top">
                        {{ $jobs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const isSw = @json($isSw);
    const i18n = {
        eraseTool: isSw ? 'Brashi ya Kufuta (Erase)' : 'Erase Brush',
        magicTool: isSw ? 'Futa Rangi (1-Click Magic)' : '1-Click Magic Erase',
        restoreTool: isSw ? 'Brashi ya Kurudisha (Restore)' : 'Restore Brush',
        panTool: isSw ? 'Sogeza Picha (Pan Mode)' : 'Pan / Move Mode',
        resetToast: isSw ? 'Marekebisho yamerudishwa kwenye matokeo ya awali ya AI.' : 'Reset to initial AI background cutout.',
        loadErr: isSw ? 'Imeshindikana kupakia picha kwenye kihariri.' : 'Failed to load image into the studio editor.',
        saveBusy: isSw ? 'Inahifadhi...' : 'Saving...',
        saveOk: isSw ? 'Marekebisho yamehifadhiwa kikamilifu!' : 'Changes saved successfully!',
        saveErr: isSw ? 'Imeshindikana kuhifadhi marekebisho.' : 'Failed to save edited image.',
        recleanBusy: isSw ? 'Inasafisha...' : 'Cleaning...',
        justNow: isSw ? 'Sasa hivi' : 'Just now',
        completedBadge: isSw ? 'Imekamilika' : 'Completed',
        editBtn: isSw ? 'Hariri' : 'Edit',
        expandStudio: isSw ? 'Panua Studio' : 'Expand Studio',
        collapseStudio: isSw ? 'Rudisha Ukubwa' : 'Normal View',
    };

    const form = document.getElementById('bg-upload-form');
    const fileInput = document.getElementById('bg-image-input');
    const dropzone = document.getElementById('bg-dropzone');
    const selectBtn = document.getElementById('bg-select-btn');
    const errorBox = document.getElementById('studio-error');
    const toastBox = document.getElementById('studio-toast');
    const processingBox = document.getElementById('studio-processing-box');
    const previewStage = document.getElementById('studio-preview-stage');
    const studioMainRow = document.getElementById('studio-main-row');
    const studioLeftCol = document.getElementById('studio-left-col');
    const studioRightCol = document.getElementById('studio-right-col');
    const btnExpandStudio = document.getElementById('btn-expand-studio');
    const expandStudioLabel = document.getElementById('expand-studio-label');

    const originalImg = document.getElementById('preview-original-img');
    const afterCanvasContainer = document.getElementById('after-canvas');
    const editorCanvas = document.getElementById('editor-canvas');
    const ctx = editorCanvas.getContext('2d', { willReadFrequently: true });

    // Offscreen canvases for Restore Brush & Reset
    const origSourceCanvas = document.createElement('canvas');
    const origSourceCtx = origSourceCanvas.getContext('2d', { willReadFrequently: true });
    const initialAiCanvas = document.createElement('canvas');
    const initialAiCtx = initialAiCanvas.getContext('2d', { willReadFrequently: true });
    const strokeHelperCanvas = document.createElement('canvas');
    const strokeHelperCtx = strokeHelperCanvas.getContext('2d');

    const brushCursorRing = document.getElementById('brush-cursor-ring');
    const brushSizeInput = document.getElementById('brush-size-input');
    const brushSizeLabel = document.getElementById('brush-size-label');
    const brushSoftnessInput = document.getElementById('brush-softness-input');
    const brushSoftnessLabel = document.getElementById('brush-softness-label');
    const magicToleranceInput = document.getElementById('magic-tolerance-input');
    const magicToleranceLabel = document.getElementById('magic-tolerance-label');

    // Zoom & Pan controls
    const zoomRangeInput = document.getElementById('zoom-range-input');
    const zoomLevelLabel = document.getElementById('zoom-level-label');
    const btnZoomIn = document.getElementById('btn-zoom-in');
    const btnZoomOut = document.getElementById('btn-zoom-out');
    const btnZoomReset = document.getElementById('btn-zoom-reset');

    const btnUndo = document.getElementById('btn-undo');
    const btnRedo = document.getElementById('btn-redo');
    const btnResetEdit = document.getElementById('btn-reset-edit');
    const btnSaveEdit = document.getElementById('btn-save-edit');
    const btnReprocessAi = document.getElementById('btn-reprocess-ai');
    const dlTransparentBtn = document.getElementById('download-transparent-btn');
    const dlWhiteBtn = document.getElementById('download-white-btn');
    const activeToolBadge = document.getElementById('active-tool-badge');
    const customBgColorInput = document.getElementById('bg-custom-color');

    let currentJob = null;
    let pollTimer = null;
    let activeTool = 'erase'; // 'erase' | 'magic' | 'restore' | 'pan'
    let activeBgMode = 'transparent';
    let activeBgColor = '#ffffff';
    let isDrawing = false;
    let isPanning = false;
    let spacebarHeld = false;
    let lastPt = null;
    let panStartClient = null;
    let zoomScale = 1.0;
    let panX = 0;
    let panY = 0;
    let isExpanded = false;
    let undoStack = [];
    let redoStack = [];
    const MAX_HISTORY = 15;

    function showError(msg) {
        errorBox.textContent = msg;
        errorBox.classList.remove('d-none');
    }

    function clearError() {
        errorBox.textContent = '';
        errorBox.classList.add('d-none');
    }

    function showToast(msg) {
        if (!toastBox) return;
        toastBox.innerHTML = `<i class="bi bi-check-circle-fill me-1"></i> ${msg}`;
        toastBox.classList.remove('d-none');
        setTimeout(() => toastBox.classList.add('d-none'), 4000);
    }

    // Expand / Collapse Studio Workspace
    btnExpandStudio?.addEventListener('click', () => {
        isExpanded = !isExpanded;
        studioMainRow.classList.toggle('studio-expanded', isExpanded);
        if (isExpanded) {
            studioLeftCol.className = 'col-lg-12';
            studioRightCol.className = 'col-lg-12';
            expandStudioLabel.textContent = i18n.collapseStudio;
        } else {
            studioLeftCol.className = 'col-lg-8';
            studioRightCol.className = 'col-lg-4';
            expandStudioLabel.textContent = i18n.expandStudio;
        }
    });

    // Zoom & Pan Transform
    function applyZoomTransform() {
        if (zoomScale <= 1.01) {
            zoomScale = 1.0;
            panX = 0;
            panY = 0;
        }
        editorCanvas.style.transform = `translate(${panX}px, ${panY}px) scale(${zoomScale})`;
        const pct = Math.round(zoomScale * 100);
        if (zoomRangeInput) zoomRangeInput.value = pct;
        if (zoomLevelLabel) zoomLevelLabel.textContent = pct + '%';
    }

    function setZoomLevel(newScale) {
        zoomScale = Math.max(1.0, Math.min(5.0, newScale));
        applyZoomTransform();
    }

    zoomRangeInput?.addEventListener('input', () => {
        setZoomLevel(parseFloat(zoomRangeInput.value) / 100);
    });

    btnZoomIn?.addEventListener('click', () => setZoomLevel(zoomScale + 0.35));
    btnZoomOut?.addEventListener('click', () => setZoomLevel(zoomScale - 0.35));
    btnZoomReset?.addEventListener('click', () => {
        zoomScale = 1.0;
        panX = 0;
        panY = 0;
        applyZoomTransform();
    });

    // Mouse wheel zoom directly over the AFTER canvas container
    afterCanvasContainer?.addEventListener('wheel', (e) => {
        e.preventDefault();
        const delta = e.deltaY < 0 ? 0.22 : -0.22;
        setZoomLevel(zoomScale + delta);
    }, { passive: false });

    function updateQuotaDisplay(quota) {
        if (!quota) return;
        const remEl = document.getElementById('quota-remaining');
        const usedEl = document.getElementById('quota-used');
        const resEl = document.getElementById('quota-reserved');
        const pctEl = document.getElementById('quota-percent');
        const barEl = document.getElementById('quota-progress-bar');

        if (remEl) remEl.textContent = new Intl.NumberFormat().format(quota.remaining_images);
        if (usedEl) usedEl.textContent = quota.images_used;
        if (resEl) resEl.textContent = quota.images_reserved;
        if (pctEl) pctEl.textContent = quota.usage_percent + '%';
        if (barEl) barEl.style.width = quota.usage_percent + '%';
    }

    function pushUndoSnapshot() {
        if (!editorCanvas.width || !editorCanvas.height) return;
        undoStack.push(ctx.getImageData(0, 0, editorCanvas.width, editorCanvas.height));
        if (undoStack.length > MAX_HISTORY) undoStack.shift();
        redoStack = [];
        syncHistoryButtons();
    }

    function syncHistoryButtons() {
        btnUndo.disabled = undoStack.length === 0;
        btnRedo.disabled = redoStack.length === 0;
    }

    btnUndo?.addEventListener('click', () => {
        if (undoStack.length === 0) return;
        redoStack.push(ctx.getImageData(0, 0, editorCanvas.width, editorCanvas.height));
        const prev = undoStack.pop();
        ctx.putImageData(prev, 0, 0);
        syncHistoryButtons();
    });

    btnRedo?.addEventListener('click', () => {
        if (redoStack.length === 0) return;
        undoStack.push(ctx.getImageData(0, 0, editorCanvas.width, editorCanvas.height));
        const next = redoStack.pop();
        ctx.putImageData(next, 0, 0);
        syncHistoryButtons();
    });

    btnResetEdit?.addEventListener('click', () => {
        if (!initialAiCanvas.width) return;
        pushUndoSnapshot();
        ctx.clearRect(0, 0, editorCanvas.width, editorCanvas.height);
        ctx.drawImage(initialAiCanvas, 0, 0);
        showToast(i18n.resetToast);
    });

    document.addEventListener('keydown', (e) => {
        if (e.code === 'Space' && document.activeElement?.tagName !== 'INPUT') {
            spacebarHeld = true;
            editorCanvas.style.cursor = 'grab';
        }
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'z') {
            e.preventDefault();
            btnUndo?.click();
        } else if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'y') {
            e.preventDefault();
            btnRedo?.click();
        }
    });

    document.addEventListener('keyup', (e) => {
        if (e.code === 'Space') {
            spacebarHeld = false;
            editorCanvas.style.cursor = activeTool === 'pan' ? 'grab' : 'crosshair';
        }
    });

    // Tool switching
    const toolNames = {
        erase: i18n.eraseTool,
        magic: i18n.magicTool,
        restore: i18n.restoreTool,
        pan: i18n.panTool
    };

    document.querySelectorAll('[data-tool]').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('[data-tool]').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');
            activeTool = btn.getAttribute('data-tool');
            if (activeToolBadge) activeToolBadge.textContent = toolNames[activeTool] || activeTool;
            editorCanvas.style.cursor = activeTool === 'pan' ? 'grab' : 'crosshair';
        });
    });

    // Background mode & color swatches
    function applyBackgroundPreview() {
        if (activeBgMode === 'transparent') {
            afterCanvasContainer.classList.remove('white-bg-canvas');
            afterCanvasContainer.style.background = '';
        } else {
            afterCanvasContainer.classList.add('white-bg-canvas');
            afterCanvasContainer.style.setProperty('background', activeBgColor, 'important');
        }
    }

    document.querySelectorAll('.bg-swatch-btn').forEach(swatch => {
        swatch.addEventListener('click', () => {
            document.querySelectorAll('.bg-swatch-btn').forEach(s => s.classList.remove('active'));
            swatch.classList.add('active');
            activeBgMode = swatch.getAttribute('data-bg-mode');
            if (activeBgMode === 'color') {
                activeBgColor = swatch.getAttribute('data-bg-color') || '#ffffff';
                if (customBgColorInput) customBgColorInput.value = activeBgColor;
            }
            applyBackgroundPreview();
        });
    });

    customBgColorInput?.addEventListener('input', (e) => {
        document.querySelectorAll('.bg-swatch-btn').forEach(s => s.classList.remove('active'));
        activeBgMode = 'color';
        activeBgColor = e.target.value;
        applyBackgroundPreview();
    });

    // Sliders
    brushSizeInput?.addEventListener('input', () => {
        brushSizeLabel.textContent = brushSizeInput.value + 'px';
    });
    brushSoftnessInput?.addEventListener('input', () => {
        brushSoftnessLabel.textContent = brushSoftnessInput.value + '%';
    });
    magicToleranceInput?.addEventListener('input', () => {
        magicToleranceLabel.textContent = magicToleranceInput.value;
    });

    // Works accurately at ANY zoom & pan transform because getBoundingClientRect() returns the transformed screen rect
    function getCanvasCoordinates(clientX, clientY) {
        const rect = editorCanvas.getBoundingClientRect();
        const scaleX = editorCanvas.width / rect.width;
        const scaleY = editorCanvas.height / rect.height;
        return {
            x: (clientX - rect.left) * scaleX,
            y: (clientY - rect.top) * scaleY,
            scale: (scaleX + scaleY) / 2
        };
    }

    function paintBrushDab(x, y, radius, softnessPct) {
        const innerRatio = Math.max(0.05, 1 - (softnessPct / 100) * 0.9);

        if (activeTool === 'erase') {
            ctx.save();
            ctx.globalCompositeOperation = 'destination-out';
            const grad = ctx.createRadialGradient(x, y, radius * innerRatio, x, y, radius);
            grad.addColorStop(0, 'rgba(0,0,0,1)');
            grad.addColorStop(1, softnessPct > 0 ? 'rgba(0,0,0,0)' : 'rgba(0,0,0,1)');
            ctx.fillStyle = grad;
            ctx.beginPath();
            ctx.arc(x, y, radius, 0, Math.PI * 2);
            ctx.fill();
            ctx.restore();
        } else if (activeTool === 'restore' && origSourceCanvas.width) {
            strokeHelperCtx.clearRect(0, 0, strokeHelperCanvas.width, strokeHelperCanvas.height);
            strokeHelperCtx.save();
            const grad = strokeHelperCtx.createRadialGradient(x, y, radius * innerRatio, x, y, radius);
            grad.addColorStop(0, 'rgba(0,0,0,1)');
            grad.addColorStop(1, softnessPct > 0 ? 'rgba(0,0,0,0)' : 'rgba(0,0,0,1)');
            strokeHelperCtx.fillStyle = grad;
            strokeHelperCtx.beginPath();
            strokeHelperCtx.arc(x, y, radius, 0, Math.PI * 2);
            strokeHelperCtx.fill();

            strokeHelperCtx.globalCompositeOperation = 'source-in';
            strokeHelperCtx.drawImage(origSourceCanvas, 0, 0);
            strokeHelperCtx.restore();

            ctx.save();
            ctx.globalCompositeOperation = 'source-over';
            ctx.drawImage(strokeHelperCanvas, 0, 0);
            ctx.restore();
        }
    }

    function paintBrushLine(fromPt, toPt) {
        const displayRadius = parseFloat(brushSizeInput.value || '26') / 2;
        const canvasRadius = Math.max(1.5, displayRadius * toPt.scale);
        const softness = parseFloat(brushSoftnessInput.value || '55');

        const dx = toPt.x - fromPt.x;
        const dy = toPt.y - fromPt.y;
        const dist = Math.hypot(dx, dy);
        const step = Math.max(0.8, canvasRadius * 0.22);
        const steps = Math.ceil(dist / step);

        for (let i = 0; i <= steps; i++) {
            const t = steps === 0 ? 0 : i / steps;
            paintBrushDab(fromPt.x + dx * t, fromPt.y + dy * t, canvasRadius, softness);
        }
    }

    function magicFloodErase(startX, startY) {
        const w = editorCanvas.width;
        const h = editorCanvas.height;
        const sx = Math.round(startX);
        const sy = Math.round(startY);
        if (sx < 0 || sx >= w || sy < 0 || sy >= h) return;

        const imgData = ctx.getImageData(0, 0, w, h);
        const data = imgData.data;
        const startIdx = (sy * w + sx) * 4;

        if (data[startIdx + 3] === 0) return;

        pushUndoSnapshot();

        const targetR = data[startIdx];
        const targetG = data[startIdx + 1];
        const targetB = data[startIdx + 2];
        const tolerance = parseFloat(magicToleranceInput.value || '38');
        const tolSq = (tolerance * 1.8) * (tolerance * 1.8);

        const visited = new Uint8Array(w * h);
        const queue = new Int32Array(w * h);
        let head = 0;
        let tail = 0;

        const startPos = sy * w + sx;
        visited[startPos] = 1;
        queue[tail++] = startPos;

        while (head < tail) {
            const pos = queue[head++];
            const idx = pos * 4;
            data[idx + 3] = 0;

            const x = pos % w;
            const y = (pos - x) / w;

            const neighbors = [];
            if (x > 0) neighbors.push(pos - 1);
            if (x < w - 1) neighbors.push(pos + 1);
            if (y > 0) neighbors.push(pos - w);
            if (y < h - 1) neighbors.push(pos + w);

            for (let i = 0; i < neighbors.length; i++) {
                const nPos = neighbors[i];
                if (visited[nPos]) continue;
                visited[nPos] = 1;

                const nIdx = nPos * 4;
                if (data[nIdx + 3] === 0) continue;

                const dr = data[nIdx] - targetR;
                const dg = data[nIdx + 1] - targetG;
                const db = data[nIdx + 2] - targetB;
                const distSq = dr * dr + dg * dg + db * db;

                if (distSq <= tolSq) {
                    queue[tail++] = nPos;
                } else if (distSq <= tolSq * 1.35) {
                    data[nIdx + 3] = Math.round(data[nIdx + 3] * 0.45);
                }
            }
        }

        ctx.putImageData(imgData, 0, 0);
    }

    // Pointer events on editorCanvas (Brush + Pan)
    editorCanvas.addEventListener('pointermove', (e) => {
        if (!spacebarHeld && (activeTool === 'erase' || activeTool === 'restore')) {
            const size = parseFloat(brushSizeInput.value || '26');
            brushCursorRing.style.width = size + 'px';
            brushCursorRing.style.height = size + 'px';
            brushCursorRing.style.left = e.clientX + 'px';
            brushCursorRing.style.top = e.clientY + 'px';
            brushCursorRing.style.display = 'block';
            brushCursorRing.style.borderColor = activeTool === 'erase' ? '#ef4444' : '#10b981';
        } else {
            brushCursorRing.style.display = 'none';
        }

        if (isPanning && panStartClient) {
            e.preventDefault();
            panX = panStartClient.origPanX + (e.clientX - panStartClient.x);
            panY = panStartClient.origPanY + (e.clientY - panStartClient.y);
            applyZoomTransform();
            return;
        }

        if (!isDrawing) return;
        e.preventDefault();
        const pt = getCanvasCoordinates(e.clientX, e.clientY);
        paintBrushLine(lastPt || pt, pt);
        lastPt = pt;
    });

    editorCanvas.addEventListener('pointerleave', () => {
        brushCursorRing.style.display = 'none';
    });

    editorCanvas.addEventListener('pointerdown', (e) => {
        // Pan if Pan tool is active, Spacebar is held, or middle mouse button is pressed
        if (activeTool === 'pan' || spacebarHeld || e.button === 1) {
            e.preventDefault();
            editorCanvas.setPointerCapture(e.pointerId);
            isPanning = true;
            panStartClient = { x: e.clientX, y: e.clientY, origPanX: panX, origPanY: panY };
            editorCanvas.style.cursor = 'grabbing';
            return;
        }

        if (e.button !== 0 && e.pointerType === 'mouse') return;
        const pt = getCanvasCoordinates(e.clientX, e.clientY);

        if (activeTool === 'magic') {
            e.preventDefault();
            magicFloodErase(pt.x, pt.y);
            return;
        }

        if (activeTool === 'erase' || activeTool === 'restore') {
            e.preventDefault();
            editorCanvas.setPointerCapture(e.pointerId);
            pushUndoSnapshot();
            isDrawing = true;
            lastPt = pt;
            paintBrushLine(pt, pt);
        }
    });

    window.addEventListener('pointerup', () => {
        if (isPanning) {
            isPanning = false;
            panStartClient = null;
            editorCanvas.style.cursor = (activeTool === 'pan' || spacebarHeld) ? 'grab' : 'crosshair';
        }
        isDrawing = false;
        lastPt = null;
    });

    function loadImageElement(url) {
        return new Promise((resolve, reject) => {
            const img = new Image();
            img.crossOrigin = 'anonymous';
            img.onload = () => resolve(img);
            img.onerror = reject;
            img.src = url;
        });
    }

    async function renderCompletedJob(job) {
        currentJob = job;
        processingBox.classList.add('d-none');
        previewStage.classList.remove('d-none');
        clearError();

        zoomScale = 1.0;
        panX = 0;
        panY = 0;
        applyZoomTransform();

        document.getElementById('preview-filename').textContent = job.original_filename;
        document.getElementById('preview-meta').textContent =
            (job.width && job.height ? `${job.width}×${job.height}px` : '') +
            (job.processing_time_ms ? ` • ${(job.processing_time_ms / 1000).toFixed(1)}s` : '');

        renderLinkedProductState(job.linked_product || null, job.original_filename || '');
        originalImg.src = job.original_preview_url;

        try {
            const [cutImg, origLoadedImg] = await Promise.all([
                loadImageElement(job.transparent_preview_url),
                loadImageElement(job.original_preview_url)
            ]);

            const w = cutImg.naturalWidth || cutImg.width;
            const h = cutImg.naturalHeight || cutImg.height;

            editorCanvas.width = w;
            editorCanvas.height = h;
            ctx.clearRect(0, 0, w, h);
            ctx.drawImage(cutImg, 0, 0, w, h);

            initialAiCanvas.width = w;
            initialAiCanvas.height = h;
            initialAiCtx.clearRect(0, 0, w, h);
            initialAiCtx.drawImage(cutImg, 0, 0, w, h);

            origSourceCanvas.width = w;
            origSourceCanvas.height = h;
            origSourceCtx.clearRect(0, 0, w, h);
            origSourceCtx.drawImage(origLoadedImg, 0, 0, w, h);

            strokeHelperCanvas.width = w;
            strokeHelperCanvas.height = h;

            undoStack = [];
            redoStack = [];
            syncHistoryButtons();
        } catch (err) {
            showError(i18n.loadErr);
        }

        // Prepend or update row inside history table
        const tbody = document.getElementById('jobs-table-body');
        if (tbody) {
            const emptyRow = document.getElementById('empty-jobs-row');
            if (emptyRow) emptyRow.remove();

            let row = tbody.querySelector(`tr[data-job-uuid="${job.uuid}"]`);
            const escapedJob = JSON.stringify(job).replace(/'/g, '&#39;');
            const linkedBadgeHtml = job.linked_product
                ? `<a href="${job.linked_product.edit_product_url || '#'}" class="badge bg-primary-subtle text-primary text-decoration-none text-truncate d-inline-block" style="max-width: 135px;" title="${job.linked_product.product_name || ''}">
                       <i class="bi bi-box-seam me-1"></i>${job.linked_product.product_name || 'Linked'}
                   </a>`
                : '';
            const rowHtml = `
                <td>
                    <div class="d-flex align-items-center gap-2">
                        <img src="${job.transparent_preview_url}" alt="" class="rounded border job-row-thumb" style="width: 44px; height: 44px; object-fit: contain; background: #f8fafc;">
                        <div>
                            <div class="fw-semibold small text-truncate" style="max-width: 120px;" title="${job.original_filename}">
                                ${job.original_filename}
                            </div>
                            <div class="text-muted" style="font-size: 0.72rem;">${i18n.justNow}</div>
                            <div class="job-linked-product-slot mt-1">${linkedBadgeHtml}</div>
                        </div>
                    </div>
                </td>
                <td><span class="badge bg-success-subtle text-success">${i18n.completedBadge}</span></td>
                <td class="text-end">
                    <div class="btn-group btn-group-sm">
                        <button type="button" class="btn btn-outline-success btn-edit-history-job" data-job='${escapedJob}'>
                            <i class="bi bi-brush"></i> ${isSw ? 'Hariri / Link' : 'Edit / Link'}
                        </button>
                        <a href="${job.download_transparent_url}" class="btn btn-outline-primary" title="Download Transparent PNG">PNG</a>
                        <a href="${job.download_white_url}" class="btn btn-outline-secondary" title="Download White BG">White</a>
                    </div>
                </td>
            `;
            if (row) {
                row.innerHTML = rowHtml;
            } else {
                row = document.createElement('tr');
                row.setAttribute('data-job-uuid', job.uuid);
                row.innerHTML = rowHtml;
                tbody.prepend(row);
            }
        }
    }

    // Product Search & Direct Link to Product
    const productSearchInput = document.getElementById('product-search-input');
    const linkProductSelect = document.getElementById('link-product-select');
    const linkProductVariant = document.getElementById('link-product-variant');
    const linkProductTarget = document.getElementById('link-product-target');
    const linkProductSyncBranches = document.getElementById('link-product-sync-branches');
    const btnLinkProduct = document.getElementById('btn-link-product');
    const linkedProductCurrentBadge = document.getElementById('linked-product-current-badge');
    const productSearchUrl = @json(route('tenant.bg-remover.products.search', [], false));
    let productSearchDebounce = null;

    function renderLinkedProductState(linkedMeta, filenameHint = '') {
        if (!linkedProductCurrentBadge) return;
        if (linkedMeta && linkedMeta.product_id) {
            if (linkProductSelect) {
                linkProductSelect.value = String(linkedMeta.product_id);
            }
            const slotLabel = linkedMeta.target === 'gallery'
                ? (isSw ? `Gallery #${linkedMeta.gallery_position || ''}` : `Gallery #${linkedMeta.gallery_position || ''}`)
                : (isSw ? 'Picha Kuu' : 'Main Photo');
            linkedProductCurrentBadge.className = 'd-flex align-items-center gap-2 bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1 small';
            linkedProductCurrentBadge.innerHTML = `
                <i class="bi bi-check-circle-fill"></i>
                <span>${isSw ? 'Imeunganishwa:' : 'Linked to:'} <strong>${linkedMeta.product_name}</strong> (${slotLabel})</span>
                <a href="${linkedMeta.edit_product_url || '#'}" class="btn btn-xs btn-success rounded-pill py-0 px-2 ms-1 text-white text-decoration-none" style="font-size: 0.72rem;">
                    <i class="bi bi-box-arrow-up-right me-1"></i>${isSw ? 'Fungua Bidhaa' : 'View Product'}
                </a>
            `;
            return;
        }

        linkedProductCurrentBadge.className = 'd-none';
        linkedProductCurrentBadge.innerHTML = '';

        // Auto-select product if filename matches SKU or name
        if (filenameHint && linkProductSelect && !linkProductSelect.value) {
            const stem = filenameHint.replace(/\.[^.]+$/, '').toLowerCase().trim();
            if (stem.length >= 3) {
                for (const opt of linkProductSelect.options) {
                    if (!opt.value) continue;
                    const pSku = (opt.getAttribute('data-sku') || '').toLowerCase().trim();
                    const pName = (opt.getAttribute('data-name') || '').toLowerCase().trim();
                    if ((pSku && pSku === stem) || (pName && (pName === stem || pName.includes(stem)))) {
                        linkProductSelect.value = opt.value;
                        break;
                    }
                }
            }
        }
    }

    productSearchInput?.addEventListener('input', () => {
        const q = productSearchInput.value.trim();
        if (productSearchDebounce) clearTimeout(productSearchDebounce);
        productSearchDebounce = setTimeout(async () => {
            try {
                const res = await fetch(`${productSearchUrl}?q=${encodeURIComponent(q)}`, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                if (!res.ok) return;
                const data = await res.json();
                if (!data.ok || !Array.isArray(data.products) || !linkProductSelect) return;

                const currentVal = linkProductSelect.value;
                const placeholderText = isSw ? '-- Chagua Bidhaa Hapa --' : '-- Select a Product --';
                linkProductSelect.innerHTML = `<option value="">${placeholderText} (${data.products.length})</option>`;

                data.products.forEach((p) => {
                    const opt = document.createElement('option');
                    opt.value = String(p.id);
                    opt.setAttribute('data-name', p.name || '');
                    opt.setAttribute('data-sku', p.sku || '');
                    opt.setAttribute('data-branch', p.branch_name || '');
                    const skuPart = p.sku ? ` (${p.sku})` : '';
                    const branchPart = p.branch_name ? ` — ${p.branch_name}` : '';
                    const pricePart = ` — TZS ${Number(p.sell_price || 0).toLocaleString()}`;
                    opt.textContent = `${p.name}${skuPart}${branchPart}${pricePart}`;
                    linkProductSelect.appendChild(opt);
                });

                if (currentVal && [...linkProductSelect.options].some(o => o.value === currentVal)) {
                    linkProductSelect.value = currentVal;
                } else if (data.products.length === 1) {
                    linkProductSelect.value = String(data.products[0].id);
                }
            } catch (e) {}
        }, 220);
    });

    btnLinkProduct?.addEventListener('click', async () => {
        clearError();
        if (!currentJob || !editorCanvas.width) return;

        const productId = linkProductSelect?.value;
        if (!productId) {
            showError(isSw ? 'Tafadhali chagua bidhaa kwanza kabla ya kuunganisha picha.' : 'Please select a product first before linking the image.');
            linkProductSelect?.focus();
            return;
        }

        const linkUrl = currentJob.link_product_url || `/tenant/bg-remover/jobs/${currentJob.uuid}/link-product`;
        const origHtml = btnLinkProduct.innerHTML;
        btnLinkProduct.disabled = true;
        btnLinkProduct.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> ${isSw ? 'Inaunganisha...' : 'Linking...'}`;

        try {
            // Capture the current edited canvas so any brush/magic-erase changes are automatically saved & linked!
            const chosenColor = activeBgMode === 'color' ? activeBgColor : '#ffffff';
            const whiteCanvas = buildCompositeCanvas(chosenColor);
            const [transBlob, whiteBlob] = await Promise.all([
                canvasToBlob(editorCanvas),
                canvasToBlob(whiteCanvas)
            ]);

            const fd = new FormData();
            fd.append('_token', form.querySelector('input[name="_token"]').value);
            fd.append('product_id', productId);
            fd.append('variant', linkProductVariant?.value || 'white');
            fd.append('target', linkProductTarget?.value || 'main');
            fd.append('sync_matching', linkProductSyncBranches?.checked ? '1' : '0');
            fd.append('transparent_image', transBlob, 'transparent.png');
            fd.append('white_image', whiteBlob, 'white_bg.png');

            const res = await fetch(linkUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });

            const data = await res.json();
            if (!res.ok || !data.ok) {
                showError(data.message || (isSw ? 'Imeshindikana kuunganisha picha na bidhaa.' : 'Failed to link image to product.'));
                return;
            }

            currentJob = data.job;
            renderLinkedProductState(data.linked_product);
            showToast(data.message);

            // Update the row in the Recent Processed Images table
            const row = document.querySelector(`tr[data-job-uuid="${currentJob.uuid}"]`);
            if (row) {
                const thumb = row.querySelector('.job-row-thumb');
                if (thumb && currentJob.transparent_preview_url) {
                    thumb.src = currentJob.transparent_preview_url;
                }
                const slot = row.querySelector('.job-linked-product-slot');
                if (slot && data.linked_product) {
                    slot.innerHTML = `
                        <a href="${data.linked_product.edit_product_url || '#'}" class="badge bg-primary-subtle text-primary text-decoration-none text-truncate d-inline-block" style="max-width: 135px;" title="${data.linked_product.product_name || ''}">
                            <i class="bi bi-box-seam me-1"></i>${data.linked_product.product_name}
                        </a>
                    `;
                }
                const editBtn = row.querySelector('.btn-edit-history-job');
                if (editBtn) {
                    editBtn.setAttribute('data-job', JSON.stringify(currentJob));
                }
            }
        } catch (err) {
            showError(isSw ? 'Hitilafu ya mtandao wakati wa kuunganisha picha na bidhaa.' : 'Network error while linking image to product.');
        } finally {
            btnLinkProduct.disabled = false;
            btnLinkProduct.innerHTML = origHtml;
        }
    });

    // Re-run AI cleanup on current job
    btnReprocessAi?.addEventListener('click', async () => {
        if (!currentJob) return;
        const url = currentJob.reprocess_url || `/tenant/bg-remover/jobs/${currentJob.uuid}/reprocess`;
        const origHtml = btnReprocessAi.innerHTML;
        btnReprocessAi.disabled = true;
        btnReprocessAi.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span>${i18n.recleanBusy}`;
        try {
            const fd = new FormData();
            fd.append('_token', form.querySelector('input[name="_token"]').value);
            const res = await fetch(url, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });
            const data = await res.json();
            if (res.ok && data.ok) {
                await renderCompletedJob(data.job);
                showToast(data.message);
            } else {
                showError(data.message || 'Re-processing failed.');
            }
        } catch (err) {
            showError('Network error while re-cleaning image.');
        } finally {
            btnReprocessAi.disabled = false;
            btnReprocessAi.innerHTML = origHtml;
        }
    });

    // Delegate click on "Edit" buttons in history table
    document.getElementById('jobs-table-body')?.addEventListener('click', (e) => {
        const btn = e.target.closest('.btn-edit-history-job');
        if (!btn) return;
        try {
            const jobData = JSON.parse(btn.getAttribute('data-job'));
            if (jobData) {
                renderCompletedJob(jobData);
                previewStage.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
            }
        } catch (err) {}
    });

    function buildCompositeCanvas(bgColorHex) {
        const out = document.createElement('canvas');
        out.width = editorCanvas.width;
        out.height = editorCanvas.height;
        const octx = out.getContext('2d');
        octx.fillStyle = bgColorHex || '#ffffff';
        octx.fillRect(0, 0, out.width, out.height);
        octx.drawImage(editorCanvas, 0, 0);
        return out;
    }

    function canvasToBlob(canvasEl) {
        return new Promise((resolve) => canvasEl.toBlob(resolve, 'image/png'));
    }

    dlTransparentBtn?.addEventListener('click', () => {
        if (!currentJob || !editorCanvas.width) return;
        const baseName = (currentJob.original_filename || 'image').replace(/\.[^.]+$/, '');
        const link = document.createElement('a');
        link.download = `${baseName}-transparent.png`;
        link.href = editorCanvas.toDataURL('image/png');
        link.click();
    });

    dlWhiteBtn?.addEventListener('click', () => {
        if (!currentJob || !editorCanvas.width) return;
        const chosenColor = activeBgMode === 'color' ? activeBgColor : '#ffffff';
        const comp = buildCompositeCanvas(chosenColor);
        const baseName = (currentJob.original_filename || 'image').replace(/\.[^.]+$/, '');
        const suffix = chosenColor.toLowerCase() === '#ffffff' ? 'white-bg' : 'custom-bg';
        const link = document.createElement('a');
        link.download = `${baseName}-${suffix}.png`;
        link.href = comp.toDataURL('image/png');
        link.click();
    });

    btnSaveEdit?.addEventListener('click', async () => {
        if (!currentJob || !editorCanvas.width) return;
        const saveUrl = currentJob.save_edit_url || `/tenant/bg-remover/jobs/${currentJob.uuid}/save-edit`;
        const origHtml = btnSaveEdit.innerHTML;
        btnSaveEdit.disabled = true;
        btnSaveEdit.innerHTML = `<span class="spinner-border spinner-border-sm me-1"></span> ${i18n.saveBusy}`;

        try {
            const chosenColor = activeBgMode === 'color' ? activeBgColor : '#ffffff';
            const whiteCanvas = buildCompositeCanvas(chosenColor);
            const [transBlob, whiteBlob] = await Promise.all([
                canvasToBlob(editorCanvas),
                canvasToBlob(whiteCanvas)
            ]);

            const fd = new FormData();
            fd.append('_token', form.querySelector('input[name="_token"]').value);
            fd.append('transparent_image', transBlob, 'transparent.png');
            fd.append('white_image', whiteBlob, 'white_bg.png');

            const res = await fetch(saveUrl, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: fd
            });
            const data = await res.json();
            if (!res.ok || !data.ok) {
                showError(data.message || i18n.saveErr);
            } else {
                currentJob = data.job;
                showToast(data.message || i18n.saveOk);
                const rowThumb = document.querySelector(`tr[data-job-uuid="${currentJob.uuid}"] .job-row-thumb`);
                if (rowThumb) rowThumb.src = currentJob.transparent_preview_url;
            }
        } catch (err) {
            showError(i18n.saveErr);
        } finally {
            btnSaveEdit.disabled = false;
            btnSaveEdit.innerHTML = origHtml;
        }
    });

    function pollJobStatus(statusUrl) {
        if (pollTimer) clearInterval(pollTimer);
        let inFlight = false;

        const checkNow = async () => {
            if (inFlight) return;
            inFlight = true;
            try {
                const res = await fetch(statusUrl, { headers: { 'Accept': 'application/json' } });
                if (!res.ok) return;
                const data = await res.json();
                if (data.quota) updateQuotaDisplay(data.quota);

                if (data.job.status === 'completed') {
                    clearInterval(pollTimer);
                    renderCompletedJob(data.job);
                } else if (data.job.status === 'failed') {
                    clearInterval(pollTimer);
                    processingBox.classList.add('d-none');
                    showError(data.job.error_message || 'Background removal failed. Your quota has been refunded.');
                }
            } catch (e) {
            } finally {
                inFlight = false;
            }
        };

        setTimeout(checkNow, 150);
        pollTimer = setInterval(checkNow, 1200);
    }

    async function uploadFile(file) {
        clearError();
        if (!file) return;

        const formData = new FormData();
        formData.append('image', file);
        formData.append('_token', form.querySelector('input[name="_token"]').value);

        processingBox.classList.remove('d-none');
        previewStage.classList.add('d-none');

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                body: formData
            });

            const payload = await response.json();
            if (!response.ok || !payload.ok) {
                processingBox.classList.add('d-none');
                const errMsg = payload.message || (payload.errors?.image ? payload.errors.image[0] : 'Failed to upload image.');
                showError(errMsg);
                return;
            }

            if (payload.quota) updateQuotaDisplay(payload.quota);

            if (payload.job.status === 'completed') {
                renderCompletedJob(payload.job);
            } else if (payload.job.status === 'failed') {
                processingBox.classList.add('d-none');
                showError(payload.job.error_message || 'Processing failed.');
            } else {
                pollJobStatus(payload.job.status_url);
            }
        } catch (err) {
            processingBox.classList.add('d-none');
            showError('Network error occurred while uploading the image.');
        }
    }

    dropzone?.addEventListener('click', () => {
        if (selectBtn && selectBtn.disabled) return;
        fileInput.click();
    });

    fileInput?.addEventListener('change', () => {
        if (fileInput.files.length > 0) {
            uploadFile(fileInput.files[0]);
            fileInput.value = '';
        }
    });

    dropzone?.addEventListener('dragover', (e) => {
        e.preventDefault();
        dropzone.classList.add('dragover');
    });

    dropzone?.addEventListener('dragleave', () => {
        dropzone.classList.remove('dragover');
    });

    dropzone?.addEventListener('drop', (e) => {
        e.preventDefault();
        dropzone.classList.remove('dragover');
        if (selectBtn && selectBtn.disabled) return;
        if (e.dataTransfer.files.length > 0) {
            uploadFile(e.dataTransfer.files[0]);
        }
    });

    // Automatically open the most recent completed job in the Studio Editor on page load
    @if(!empty($firstCompletedJobPayload))
        renderCompletedJob(@json($firstCompletedJobPayload));
    @endif
});
</script>
@endpush
