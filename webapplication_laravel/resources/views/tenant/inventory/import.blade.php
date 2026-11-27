@extends('layouts.business')

@section('title', __('messages.import_products'))

@push('styles')
<style>
    .sf-import-card {
        border-radius: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.03);
        background-color: #ffffff;
    }
    
    .sf-header-icon {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: linear-gradient(135deg, #4da3ff 0%, #1264f4 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        box-shadow: 0 8px 16px rgba(18, 100, 244, 0.2);
    }

    .sf-btn-back {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        color: #475569;
        font-weight: 600;
        padding: 8px 16px;
        transition: all 0.2s;
    }
    
    .sf-btn-back:hover {
        background-color: #f8fafc;
        color: #0f172a;
    }

    .sf-drag-drop-area {
        border: 2px dashed #cbd5e1;
        border-radius: 16px;
        background-color: #f8fafc;
        padding: 40px 20px;
        text-align: center;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .sf-drag-drop-area:hover, .sf-drag-drop-area.dragover {
        border-color: #3b82f6;
        background-color: #eff6ff;
    }

    .sf-custom-input-box {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 6px;
        display: flex;
        align-items: center;
        background-color: #ffffff;
    }

    .sf-btn-choose {
        background-color: #eff6ff;
        color: #2563eb;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        padding: 8px 16px;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: background-color 0.2s;
    }
    
    .sf-btn-choose:hover {
        background-color: #dbeafe;
    }

    .sf-tip-box {
        background-color: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 16px;
        padding: 24px;
    }
    
    .sf-tip-icon {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        background-color: #22c55e;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        box-shadow: 0 4px 10px rgba(34, 197, 94, 0.2);
    }
    
    .sf-btn-download {
        background-color: white;
        border: 1px solid #86efac;
        color: #16a34a;
        font-weight: 600;
        border-radius: 10px;
        padding: 10px 20px;
        transition: all 0.2s;
    }
    
    .sf-btn-download:hover {
        background-color: #f0fdf4;
        border-color: #4ade80;
    }
    
    .sf-btn-import {
        background: #2563eb;
        color: white;
        font-weight: 700;
        font-size: 16px;
        border-radius: 12px;
        padding: 16px;
        border: none;
        transition: background 0.2s;
    }
    
    .sf-btn-import:hover {
        background: #1d4ed8;
    }

    .sf-import-loading {
        position: fixed;
        inset: 0;
        z-index: 2000;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 24px;
        background: rgba(8, 17, 35, 0.72);
    }
    .sf-import-loading[hidden] { display: none; }
    .sf-import-loading-panel {
        width: min(100%, 380px);
        padding: 32px 24px;
        border-radius: 8px;
        background: #fff;
        text-align: center;
        box-shadow: 0 18px 48px rgba(0, 0, 0, 0.2);
    }
    html[data-bs-theme="dark"] .sf-import-loading-panel {
        background: #111c33;
        color: #f8fafc;
    }

    /* Guide Box & Table Styling */
    .sf-guide-box {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        padding: 20px;
    }
    .sf-guide-icon-pill {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        background: #eff6ff;
        color: #1264f4;
        display: grid;
        place-items: center;
        font-size: 1.15rem;
        flex-shrink: 0;
    }
    .sf-guide-title {
        color: #0f172a;
        font-size: 0.98rem;
    }
    .sf-guide-subtitle {
        color: #64748b;
        font-size: 0.8rem;
    }
    .sf-guide-badge-count {
        background: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        font-size: 0.75rem;
        padding: 4px 10px;
        border-radius: 20px;
        font-weight: 600;
    }
    .sf-guide-table {
        width: 100%;
        border-collapse: separate;
        border-spacing: 0;
        border-radius: 10px;
        overflow: hidden;
        border: 1px solid #e2e8f0;
        font-size: 0.84rem;
        margin-bottom: 0;
    }
    .sf-guide-table th {
        background: #f1f5f9;
        color: #334155;
        font-weight: 700;
        font-size: 0.74rem;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        padding: 12px 14px;
        border-bottom: 1px solid #e2e8f0;
    }
    .sf-guide-table td {
        padding: 12px 14px;
        border-bottom: 1px solid #f1f5f9;
        background-color: #ffffff;
        color: #1e293b;
        vertical-align: top;
        line-height: 1.45;
    }
    .sf-guide-table tr:last-child td {
        border-bottom: none;
    }
    .sf-code-tag {
        background-color: #f1f5f9;
        color: #0f172a;
        border: 1px solid #e2e8f0;
        padding: 1px 6px;
        border-radius: 4px;
        font-family: monospace;
        font-size: 0.8rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .sf-badge-req {
        background-color: #fee2e2;
        color: #b91c1c;
        border: 1px solid #fca5a5;
        font-weight: 700;
        font-size: 0.68rem;
        padding: 3px 8px;
        border-radius: 6px;
        text-transform: uppercase;
        display: inline-block;
        white-space: nowrap;
    }
    .sf-badge-opt {
        background-color: #f1f5f9;
        color: #475569;
        border: 1px solid #cbd5e1;
        font-weight: 600;
        font-size: 0.68rem;
        padding: 3px 8px;
        border-radius: 6px;
        text-transform: uppercase;
        display: inline-block;
        white-space: nowrap;
    }
    .sf-badge-crucial {
        background-color: #dcfce7;
        color: #15803d;
        border: 1px solid #86efac;
        font-weight: 700;
        font-size: 0.68rem;
        padding: 3px 8px;
        border-radius: 6px;
        text-transform: uppercase;
        display: inline-block;
        white-space: nowrap;
    }

    /* Dark Theme Overrides */
    html[data-bs-theme="dark"] .sf-guide-box {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-guide-icon-pill {
        background: #1e293b !important;
        color: #60a5fa !important;
    }
    html[data-bs-theme="dark"] .sf-guide-title {
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .sf-guide-subtitle {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .sf-guide-badge-count {
        background: #1e293b !important;
        color: #cbd5e1 !important;
        border-color: #334155 !important;
    }
    html[data-bs-theme="dark"] .sf-guide-table {
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-guide-table th {
        background-color: #152243 !important;
        color: #94a3b8 !important;
        border-bottom-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-guide-table td {
        background-color: #0b1329 !important;
        color: #cbd5e1 !important;
        border-bottom-color: #172445 !important;
    }
    html[data-bs-theme="dark"] .sf-code-tag {
        background-color: #1e293b !important;
        color: #38bdf8 !important;
        border-color: #334155 !important;
    }
    html[data-bs-theme="dark"] .sf-badge-req {
        background-color: rgba(239, 68, 68, 0.2) !important;
        color: #f87171 !important;
        border-color: rgba(239, 68, 68, 0.35) !important;
    }
    html[data-bs-theme="dark"] .sf-badge-opt {
        background-color: rgba(148, 163, 184, 0.15) !important;
        color: #94a3b8 !important;
        border-color: rgba(148, 163, 184, 0.25) !important;
    }
    html[data-bs-theme="dark"] .sf-badge-crucial {
        background-color: rgba(16, 185, 129, 0.2) !important;
        color: #34d399 !important;
        border-color: rgba(16, 185, 129, 0.35) !important;
    }

    html[data-bs-theme="dark"] .sf-import-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .sf-btn-back {
        border-color: #334155;
        color: #cbd5e1;
    }
    html[data-bs-theme="dark"] .sf-btn-back:hover {
        background-color: #1e293b;
        color: #ffffff;
    }
    html[data-bs-theme="dark"] .sf-drag-drop-area {
        border-color: #334155;
        background-color: #0e172e;
    }
    html[data-bs-theme="dark"] .sf-drag-drop-area:hover,
    html[data-bs-theme="dark"] .sf-drag-drop-area.dragover {
        border-color: #3b82f6;
        background-color: #1e293b;
    }
    html[data-bs-theme="dark"] .sf-custom-input-box {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .sf-btn-choose {
        background-color: #1e293b;
        color: #60a5fa;
    }
    html[data-bs-theme="dark"] .sf-btn-choose:hover {
        background-color: #334155;
    }
    html[data-bs-theme="dark"] .sf-tip-box {
        background-color: #064e3b;
        border-color: #047857;
    }
    html[data-bs-theme="dark"] .sf-tip-box .text-dark,
    html[data-bs-theme="dark"] .sf-tip-box h6 {
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .sf-tip-box .text-muted,
    html[data-bs-theme="dark"] .sf-tip-box p {
        color: #a7f3d0 !important;
    }
    html[data-bs-theme="dark"] .sf-btn-download {
        background-color: #065f46;
        border-color: #10b981;
        color: #ffffff;
    }
    html[data-bs-theme="dark"] .sf-btn-download:hover {
        background-color: #047857;
        border-color: #34d399;
    }
    html[data-bs-theme="dark"] .text-dark {
        color: #ffffff !important;
    }
    html[data-bs-theme="dark"] .text-muted {
        color: #94a3b8 !important;
    }
    html[data-bs-theme="dark"] .form-select,
    html[data-bs-theme="dark"] .form-control {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .form-select:focus,
    html[data-bs-theme="dark"] .form-control:focus {
        border-color: #3b82f6 !important;
        box-shadow: 0 0 0 0.25rem rgba(59, 130, 246, 0.25) !important;
    }
    html[data-bs-theme="dark"] .sf-guide-table td strong {
        color: #f8fafc !important;
    }
</style>
@endpush

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <div class="card border-0 sf-import-card p-2 mb-5">
            <div class="card-body p-4 p-lg-5">
                
                <!-- Header Section -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4 mb-5">
                    <div class="d-flex align-items-center gap-4">
                        <div class="sf-header-icon">
                            <i class="bi bi-cloud-arrow-up-fill"></i>
                        </div>
                        <div>
                            <h3 class="mb-1 fw-bold text-dark">{{ __('messages.import_products') ?? 'Import Products' }}</h3>
                            <p class="text-muted mb-0 fw-medium">{{ __('messages.import_products_desc') ?? 'Sync yours products from one excel or csv file.' }}</p>
                        </div>
                    </div>
                    <a href="{{ route('tenant.inventory.index') }}" class="sf-btn-back text-decoration-none d-inline-flex align-items-center gap-2">
                        <i class="bi bi-chevron-left"></i> {{ __('messages.back_to_inventory') ?? 'Back to Inventory' }}
                    </a>
                </div>

                <form action="{{ route('tenant.inventory.import') }}" method="POST" enctype="multipart/form-data" id="importForm">
                    @csrf

                    <div class="mb-4">
                        <label for="importMode" class="form-label fw-bold text-dark">What would you like to do? <span class="fw-normal opacity-75">/ Ungependa kufanya nini?</span></label>
                        <select id="importMode" name="import_mode" class="form-select" aria-describedby="importModeHelp">
                            <option value="insert" {{ old('import_mode', request('mode')) !== 'update' ? 'selected' : '' }}>Insert new products / Sajili bidhaa mpya</option>
                            <option value="update" {{ old('import_mode', request('mode')) === 'update' ? 'selected' : '' }}>Update existing products / Sasisha bidhaa zilizopo</option>
                        </select>
                        <div id="importModeHelp" class="form-text">Create products using the new-product template. / Sajili bidhaa mpya kwa kiolezo rasmi.</div>
                    </div>

                    <!-- Drag & Drop Area -->
                    <div class="sf-drag-drop-area mb-5" onclick="document.getElementById('fileUpload').click()" id="dropZone">
                        <i class="bi bi-cloud-arrow-up text-primary mb-3 d-block" style="font-size: 48px;"></i>
                        <h5 class="fw-bold text-dark mb-2">Drag & drop your file here <span class="fw-normal opacity-75">/ Buruta na uweke faili hapa</span></h5>
                        <p class="text-muted mb-3">or click to browse <span class="opacity-75">/ au bonyeza hapa ili kuchagua faili</span></p>
                        <p class="small text-muted mb-0">Supports .xlsx, .xls and .csv files <span class="opacity-75">/ Inasaidia faili za .xlsx, .xls na .csv</span></p>
                    </div>

                    <div class="row g-4 mb-5">
                        <!-- Selected Branch -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark mb-2" style="font-size: 13px;">Target Branch <span class="fw-normal opacity-75">/ Tawi Lengwa</span></label>
                            <div class="sf-custom-input-box py-1">
                                <span class="text-muted px-3"><i class="bi bi-buildings"></i></span>
                                @php
                                    $activeBranch = collect($branches)->firstWhere('id', $selectedBranch);
                                @endphp
                                <span class="fw-medium text-dark py-2 d-block w-100">{{ $activeBranch ? $activeBranch->name : 'Main Branch' }}</span>
                                <input type="hidden" name="branch_id" value="{{ $selectedBranch }}">
                            </div>
                        </div>

                        <!-- Select File -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark mb-2" style="font-size: 13px;">Select Excel / CSV File <span class="fw-normal opacity-75">/ Chagua Faili</span></label>
                            <div class="sf-custom-input-box">
                                <button type="button" class="sf-btn-choose" onclick="document.getElementById('fileUpload').click()">
                                    <i class="bi bi-file-earmark-text"></i> Choose File / Chagua Faili
                                </button>
                                <span class="text-muted small fw-medium ms-3" id="fileName">No file chosen / Bado hujaweka faili</span>
                                <input type="file" id="fileUpload" name="file" class="d-none" accept=".xlsx,.xls,.csv" required onchange="handleFileSelect(this)">
                            </div>
                            <div class="form-text mt-2 small text-muted">
                                Max file size: 2MB (.xlsx, .xls, .csv) <span class="opacity-75">| Ukubwa wa faili usizidi 2MB</span>
                            </div>
                        </div>
                    </div>

                    <!-- Tip Box -->
                    <div class="sf-tip-box mb-4">
                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
                            <div class="d-flex align-items-start gap-4">
                                <div class="sf-tip-icon flex-shrink-0">
                                    <i class="bi bi-file-earmark-spreadsheet"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-2" style="font-size: 16px;" id="templateTitle">New-product template (Unit & Stock Enhanced)</h6>
                                    <p class="text-muted mb-0 fw-medium" style="max-width: 500px; font-size: 14px; line-height: 1.5;" id="templateHelp">Download the template and fill in the product details, including units, packages, and opening stock.</p>
                                </div>
                            </div>
                            <a href="{{ route('tenant.inventory.download-template') }}" id="templateDownload" class="sf-btn-download text-decoration-none d-inline-flex align-items-center justify-content-center gap-2 flex-shrink-0">
                                <i class="bi bi-download"></i> <span id="templateDownloadLabel">Download Template</span>
                            </a>
                        </div>
                    </div>

                    <!-- Column Guide / Instructions for Unit & Stock (Bilingual: English & Swahili) -->
                    <div class="sf-guide-box mb-4">
                        <div class="d-flex align-items-center justify-content-between mb-3 flex-wrap gap-2">
                            <div class="d-flex align-items-center gap-2.5">
                                <div class="sf-guide-icon-pill">
                                    <i class="bi bi-journal-bookmark-fill"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold mb-0 sf-guide-title">
                                        Columns & Unit Guide <span class="opacity-75 fw-normal">| Mwongozo wa Safu na Vipimo</span>
                                    </h6>
                                    <small class="sf-guide-subtitle">Full bilingual reference for Excel columns, unit packaging, and automatic purchase generation.</small>
                                </div>
                            </div>
                            <span class="badge sf-guide-badge-count"><i class="bi bi-file-earmark-excel me-1 text-success"></i> 14 Supported Columns</span>
                        </div>

                        <div class="table-responsive">
                            <table class="sf-guide-table">
                                <thead>
                                    <tr>
                                        <th style="width: 22%;">Column Header <span class="fw-normal opacity-75">(Jina la Safu)</span></th>
                                        <th style="width: 15%;">Requirement <span class="fw-normal opacity-75">(Hali)</span></th>
                                        <th>Explanation & Examples <span class="fw-normal opacity-75">(Maelezo na Mifano - English & Swahili)</span></th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr>
                                        <td>
                                            <span class="fw-bold text-primary">Name</span>
                                            <small class="d-block text-muted">Jina la Bidhaa</small>
                                        </td>
                                        <td><span class="sf-badge-req">Required / Lazima</span></td>
                                        <td>
                                            <div class="mb-1"><strong>EN:</strong> Product Name (e.g. <span class="sf-code-tag">Aluminium Sliding Profile 6m</span> or <span class="sf-code-tag">Coca Cola 500ml</span>).</div>
                                            <div class="text-muted small"><strong>SW:</strong> Jina kamili la bidhaa.</div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <span class="fw-bold text-dark">Category</span>
                                            <small class="d-block text-muted">Kundi la Bidhaa</small>
                                        </td>
                                        <td><span class="sf-badge-opt">Optional / Hiari</span></td>
                                        <td>
                                            <div class="mb-1"><strong>EN:</strong> Category name (e.g. <span class="sf-code-tag">Aluminium Profiles</span>, <span class="sf-code-tag">Soft Drinks</span>). Automatically created if not existing.</div>
                                            <div class="text-muted small"><strong>SW:</strong> Kundi la bidhaa. Mfumo utatengeneza kundi jipya kiotomatiki ikiwa halipo.</div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <span class="fw-bold text-primary">Unit</span>
                                            <small class="d-block text-muted">Kipimo Kikuu cha Rejareja</small>
                                        </td>
                                        <td><span class="sf-badge-req">Required / Lazima</span></td>
                                        <td>
                                            <div class="mb-1"><strong>EN: Base Inventory & Retail Unit:</strong> The fundamental unit counted in stock and sold to walk-in customers (e.g. <span class="sf-code-tag">Length</span>, <span class="sf-code-tag">Pcs</span>, <span class="sf-code-tag">Bottle</span>, <span class="sf-code-tag">kg</span>, <span class="sf-code-tag">Meter</span>).</div>
                                            <div class="text-muted small"><strong>SW: Kipimo cha msingi cha stoo na rejareja:</strong> Kipimo unachotumia kuhesabu bidhaa moja moja stoo na kuuzia rejareja.</div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <span class="fw-bold text-primary">Purchase Unit</span>
                                            <small class="d-block text-muted">Kipimo cha Kifurushi/Jumla</small>
                                        </td>
                                        <td><span class="sf-badge-opt">Optional / Hiari</span></td>
                                        <td>
                                            <div class="mb-1"><strong>EN: Packaging / Wholesale Unit:</strong> Used when purchasing in bulk from suppliers or selling in bulk packages (e.g. <span class="sf-code-tag">Bundle</span>, <span class="sf-code-tag">Box</span>, <span class="sf-code-tag">Carton</span>, <span class="sf-code-tag">Sack</span>, <span class="sf-code-tag">Crate</span>).</div>
                                            <div class="text-muted small"><strong>SW: Kipimo cha kifurushi cha manunuzi:</strong> Kipimo cha jumla unachonunulia kutoka kwa wasambazaji (mfano: Bundle, Box, Carton, Gunia).</div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <span class="fw-bold text-primary">Units in Package</span>
                                            <small class="d-block text-muted">Idadi Ndani ya Kifurushi</small>
                                        </td>
                                        <td><span class="sf-badge-opt">Optional / Hiari</span></td>
                                        <td>
                                            <div class="mb-1"><strong>EN: Conversion Factor:</strong> How many base units are inside 1 purchase package (e.g. 1 Bundle has <span class="sf-code-tag">10</span> Lengths, or 1 Box has <span class="sf-code-tag">24</span> Bottles). Defaults to <span class="sf-code-tag">1</span>.</div>
                                            <div class="text-muted small"><strong>SW: Idadi ya vipande ndani ya kifurushi kimoja:</strong> (mfano: Bando 1 lina Lengths <span class="sf-code-tag">10</span>, au Box 1 lina chupa <span class="sf-code-tag">24</span>). Default ni 1.</div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <span class="fw-bold text-dark">Package Sell Price</span>
                                            <small class="d-block text-muted">Bei ya Kifurushi Kizima</small>
                                        </td>
                                        <td><span class="sf-badge-opt">Optional / Hiari</span></td>
                                        <td>
                                            <div class="mb-1"><strong>EN: Package Wholesale Selling Price:</strong> The price when selling an entire whole package (e.g. selling price per full Box or Bundle).</div>
                                            <div class="text-muted small"><strong>SW: Bei ya kuuzia kifurushi kizima:</strong> (mfano bei ya kuuza Box zima la soda au Bando zima la profile).</div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <span class="fw-bold text-dark">Allows Decimal</span>
                                            <small class="d-block text-muted">Inaruhusu Desimali</small>
                                        </td>
                                        <td><span class="sf-badge-opt">Optional / Hiari</span></td>
                                        <td>
                                            <div class="mb-1"><strong>EN: Fractional Quantities:</strong> Set <span class="sf-code-tag">yes</span> if the item can be measured/sold in fractions (e.g. 0.5 kg, 1.5 meters). Otherwise set <span class="sf-code-tag">no</span>.</div>
                                            <div class="text-muted small"><strong>SW:</strong> Weka <span class="sf-code-tag">yes</span> kama bidhaa inauzika kwa nusu au robo (mfano 0.5 kg, 1.5 mita). Vinginevyo weka <span class="sf-code-tag">no</span>.</div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <span class="fw-bold text-dark">Buy Price / Sell Price</span>
                                            <small class="d-block text-muted">Bei ya Kununua / Kuuza</small>
                                        </td>
                                        <td><span class="sf-badge-req">Required / Lazima</span></td>
                                        <td>
                                            <div class="mb-1"><strong>EN: Cost & Selling Price per base unit:</strong> (e.g. Buy Price: <span class="sf-code-tag">28000</span>, Sell Price: <span class="sf-code-tag">42000</span> for 1 length/bottle). Commas like <span class="sf-code-tag">28,000</span> are cleanly supported.</div>
                                            <div class="text-muted small"><strong>SW:</strong> Bei ya kununua na bei ya kuuza rejareja kwa kipimo kikuu (kwa urefu 1 au chupa 1). Namba zenye mikato (mfano 28,000) zinaruhusiwa.</div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <span class="fw-bold text-success">Quantity (Stock)</span>
                                            <small class="d-block text-muted">Idadi ya Stoo</small>
                                        </td>
                                        <td><span class="sf-badge-crucial">Important for Stock</span></td>
                                        <td>
                                            <div class="mb-1.5"><strong>EN: Current Stock Available in Branch:</strong></div>
                                            <div class="p-2 rounded mb-2 border" style="background-color: rgba(16, 185, 129, 0.08); border-color: rgba(16, 185, 129, 0.25) !important;">
                                                <div class="fw-bold text-success mb-1">
                                                    <i class="bi bi-check-circle-fill me-1"></i> IF YOU ENTER A NUMBER > 0 (e.g. 50):
                                                </div>
                                                <div class="small">StockFlow automatically creates an official <strong>Purchase Record (Manunuzi)</strong> and immediately adds the stock into this branch!</div>
                                            </div>
                                            <div class="p-2 rounded border" style="background-color: rgba(239, 68, 68, 0.08); border-color: rgba(239, 68, 68, 0.25) !important;">
                                                <div class="fw-bold text-danger mb-1">
                                                    <i class="bi bi-exclamation-triangle-fill me-1"></i> IF LEFT BLANK OR 0:
                                                </div>
                                                <div class="small text-muted">Products are added to catalog with <strong>0 Stock</strong> and will NOT generate a purchase.</div>
                                            </div>
                                        </td>
                                    </tr>

                                    <tr>
                                        <td>
                                            <span class="fw-bold text-dark">Quantity Unit</span>
                                            <small class="d-block text-muted">Kipimo cha Idadi</small>
                                        </td>
                                        <td><span class="sf-badge-opt">Optional / Hiari</span></td>
                                        <td>
                                            <div class="mb-1"><strong>EN: Unit of the Quantity entered:</strong> Enter <span class="sf-code-tag">base</span> if quantity is in single units (e.g. 50 lengths). Enter <span class="sf-code-tag">purchase</span> if you entered whole boxes (e.g. 2 boxes with factor 24 will automatically calculate and load 48 bottles). Default is <span class="sf-code-tag">base</span>.</div>
                                            <div class="text-muted small"><strong>SW:</strong> Weka <span class="sf-code-tag">base</span> kama idadi ni ya vipande, au <span class="sf-code-tag">purchase</span> kama uliweka idadi ya maboksi/mabando. Default ni <span class="sf-code-tag">base</span>.</div>
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" id="importSubmit" class="sf-btn-import w-100 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-cloud-arrow-up"></i> <span id="submitLabel">Insert Products / Ingiza Bidhaa</span>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
<div id="importLoading" class="sf-import-loading" role="status" aria-live="polite" hidden>
    <div class="sf-import-loading-panel">
        <div class="spinner-border text-primary mb-3" aria-hidden="true"></div>
        <h5 class="fw-bold mb-2" id="loadingTitle">Processing products / Inasindika bidhaa...</h5>
        <p class="text-muted mb-0" id="loadingMessage">Please wait while your file is processed. / Tafadhali subiri faili linapakiwa.</p>
        <div class="d-flex justify-content-center gap-4 mt-4" id="importCounts">
            <div><strong class="d-block fs-4 text-success" id="createdCount">0</strong><small class="text-muted">Inserted <span class="d-block opacity-75">/ Zimeingizwa</span></small></div>
            <div><strong class="d-block fs-4 text-primary" id="updatedCount">0</strong><small class="text-muted">Updated <span class="d-block opacity-75">/ Zimesasishwa</span></small></div>
            <div><strong class="d-block fs-4 text-muted" id="skippedCount">0</strong><small class="text-muted">Skipped <span class="d-block opacity-75">/ Zimerukwa</span></small></div>
        </div>
        <a id="importResultLink" class="btn btn-primary mt-4 d-none" href="#">View Inventory / Angalia Bidhaa</a>
        <button type="button" id="importClose" class="btn btn-outline-secondary mt-4 d-none">Close / Funga</button>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function handleFileSelect(input) {
        const fileName = input.files[0] ? input.files[0].name : 'No file chosen / Bado hujaweka faili';
        document.getElementById('fileName').textContent = fileName;
    }

    document.addEventListener('DOMContentLoaded', function() {
        const form = document.getElementById('importForm');
        const mode = document.getElementById('importMode');
        const download = document.getElementById('templateDownload');
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileUpload');
        const submitButton = document.getElementById('importSubmit');
        const loading = document.getElementById('importLoading');
        const insertAction = @json(route('tenant.inventory.import'));
        const updateAction = @json(route('tenant.inventory.update-from-excel'));
        const insertTemplate = @json(route('tenant.inventory.download-template'));
        const updateTemplate = @json(route('tenant.inventory.download-products-template', ['branch_id' => $selectedBranch]));
        const progressUrl = @json(route('tenant.inventory.import-progress'));
        let submitting = false;
        let progressTimer = null;

        function showCounts(counts) {
            document.getElementById('createdCount').textContent = counts.created ?? 0;
            document.getElementById('updatedCount').textContent = counts.updated ?? 0;
            document.getElementById('skippedCount').textContent = counts.skipped ?? 0;
        }

        document.getElementById('importClose').addEventListener('click', function() {
            loading.hidden = true;
        });

        function syncMode() {
            const updating = mode.value === 'update';
            form.action = updating ? updateAction : insertAction;
            download.href = updating ? updateTemplate : insertTemplate;
            document.getElementById('importModeHelp').textContent = updating
                ? 'Update matching products by Product ID. Keep the Product ID column unchanged. / Sasisha bidhaa zilizopo kwa namba tambulishi (Product ID). Usibadilishe safu ya Product ID.'
                : 'Create products using the new-product template. / Sajili bidhaa mpya kwa kiolezo rasmi chenye vipimo na stoo.';
            document.getElementById('templateTitle').textContent = updating 
                ? 'Current products / Orodha ya Bidhaa Zilizopo' 
                : 'New-product template (Unit & Stock) / Kiolezo cha Bidhaa Mpya';
            document.getElementById('templateHelp').textContent = updating
                ? 'Download current products, edit prices/units/stock, then upload here. / Pakua bidhaa zilizopo, zihariri, kisha pakia tena hapa.'
                : 'Download the template and fill in product details, units, and opening stock. / Pakua kiolezo rasmi na ujaze taarifa za bidhaa, vipimo na stoo.';
            document.getElementById('templateDownloadLabel').textContent = updating 
                ? 'Download Current Products / Pakua Orodha' 
                : 'Download Template / Pakua Kiolezo';
            document.getElementById('submitLabel').textContent = updating 
                ? 'Update Products / Sasisha Bidhaa' 
                : 'Insert Products / Ingiza Bidhaa';
            fileInput.value = '';
            handleFileSelect(fileInput);
        }

        mode.addEventListener('change', syncMode);
        syncMode();

        form.addEventListener('submit', async function(event) {
            event.preventDefault();
            if (submitting) return;
            if (!fileInput.files.length) {
                fileInput.click();
                return;
            }
            if (!form.checkValidity()) return;

            submitting = true;
            submitButton.disabled = true;
            showCounts({created: 0, updated: 0, skipped: 0});
            document.getElementById('importResultLink').classList.add('d-none');
            document.getElementById('importClose').classList.add('d-none');
            loading.querySelector('.spinner-border').classList.remove('d-none');
            document.getElementById('loadingTitle').textContent = mode.value === 'update'
                ? 'Updating products / Inasasisha bidhaa...' : 'Importing products / Inaingiza bidhaa...';
            document.getElementById('loadingMessage').textContent = 'Uploading and processing your file. Please wait... / Faili linapakiwa na kusindika taarifa. Tafadhali subiri...';
            loading.hidden = false;

            const progressId = crypto.randomUUID();
            const data = new FormData(form);
            data.set('progress_id', progressId);
            progressTimer = setInterval(async function() {
                try {
                    const response = await fetch(`${progressUrl}?id=${encodeURIComponent(progressId)}`, {
                        headers: {Accept: 'application/json'},
                    });
                    if (response.ok) showCounts(await response.json());
                } catch (_) {
                    // The upload result remains authoritative if a poll fails.
                }
            }, 800);

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    body: data,
                    headers: {Accept: 'application/json'},
                });
                const result = await response.json();
                if (!response.ok) {
                    const validation = result.errors ? Object.values(result.errors).flat().join(' ') : null;
                    throw new Error(validation || result.message || 'Import failed. Please try again.');
                }
                showCounts(result);
                document.getElementById('loadingTitle').textContent = 'Import complete';
                document.getElementById('loadingMessage').textContent = 'Your inventory is ready.';
                const resultLink = document.getElementById('importResultLink');
                resultLink.href = result.redirect;
                resultLink.classList.remove('d-none');
            } catch (error) {
                document.getElementById('loadingTitle').textContent = 'Import could not finish';
                document.getElementById('loadingMessage').textContent = error.message;
                document.getElementById('importClose').classList.remove('d-none');
            } finally {
                clearInterval(progressTimer);
                progressTimer = null;
                loading.querySelector('.spinner-border').classList.add('d-none');
                submitting = false;
                submitButton.disabled = false;
            }
        });

        window.addEventListener('pageshow', function() {
            if (!submitting) {
                submitButton.disabled = false;
            }
        });

        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
            document.body.addEventListener(eventName, preventDefaults, false);
        });

        // Highlight drop zone when item is dragged over it
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, unhighlight, false);
        });

        // Handle dropped files
        dropZone.addEventListener('drop', handleDrop, false);

        function preventDefaults (e) {
            e.preventDefault();
            e.stopPropagation();
        }

        function highlight(e) {
            dropZone.classList.add('dragover');
        }

        function unhighlight(e) {
            dropZone.classList.remove('dragover');
        }

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length) {
                fileInput.files = files;
                handleFileSelect(fileInput);
            }
        }
    });
</script>
@endpush
