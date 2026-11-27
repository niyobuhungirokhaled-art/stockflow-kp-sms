@extends('layouts.business')

@section('title', __('messages.assign_technicians') . ' & ' . __('messages.branch_tools'))

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    :root {
        --ds-primary: #1264f4;
        --ds-success: #08a66c;
        --ds-warning: #fd7e14;
        --ds-danger: #ef3340;
        --ds-border-color: #e2e8f0;
    }

    .ds-card {
        background: #ffffff;
        border: 1px solid var(--ds-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        margin-bottom: 24px;
    }

    .ds-card-header {
        padding: 20px 24px;
        border-bottom: 1px solid var(--ds-border-color);
        background-color: transparent;
    }

    .ds-card-body {
        padding: 24px;
    }

    .ds-metric-box {
        background: #ffffff;
        border: 1px solid var(--ds-border-color);
        border-radius: 12px;
        padding: 16px 20px;
        display: flex;
        align-items: center;
        gap: 14px;
        height: 100%;
    }

    .ds-metric-icon {
        width: 40px;
        height: 40px;
        border-radius: 8px;
        display: grid;
        place-items: center;
        font-size: 1.15rem;
    }

    /* Custom select2 overrides */
    .select2-container--default .select2-selection--multiple,
    .select2-container--default .select2-selection--single {
        border: 1px solid #cbd5e1 !important;
        border-radius: 8px !important;
        min-height: 44px !important;
        padding: 4px 12px !important;
        background-color: #ffffff !important;
    }
    .select2-container--default.select2-container--focus .select2-selection--multiple,
    .select2-container--default.select2-container--focus .select2-selection--single {
        border-color: var(--ds-primary) !important;
        box-shadow: 0 0 0 3px rgba(18, 100, 244, 0.15) !important;
    }
    .select2-container--default .select2-selection--multiple .select2-selection__choice {
        display: none !important; /* Hide default Select2 tags since we render beautiful custom cards */
    }
    .select2-dropdown {
        border: 1px solid #e2e8f0 !important;
        border-radius: 8px !important;
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08) !important;
    }

    /* Technician custom cards */
    .tech-card-chip {
        background: #ffffff;
        border: 1px solid var(--ds-border-color);
        border-radius: 10px;
        padding: 12px 16px;
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 12px;
        flex: 1;
        min-width: 200px;
        box-shadow: 0 1px 2px rgba(0, 0, 0, 0.02);
    }
    .tech-card-avatar {
        width: 36px;
        height: 36px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-weight: bold;
        font-size: 0.85rem;
    }

    .tool-row-item {
        border: 1px solid var(--ds-border-color);
        background: #ffffff;
        border-radius: 10px;
        transition: all 0.2s ease;
    }
    .tool-row-item:hover {
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.02);
    }
    /* Hide number input spinners */
    .tool-qty-input::-webkit-outer-spin-button,
    .tool-qty-input::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }
    .tool-qty-input[type=number] {
        -moz-appearance: textfield;
    }
</style>
@endpush

@section('content')
@php
    $slaDays = $service_request->priority === 'high' ? 1 : ($service_request->priority === 'medium' ? 3 : 5);
    $slaDueDate = $service_request->requested_date->addDays($slaDays)->format('d M, Y');
@endphp

<form action="{{ route('tenant.service-requests.dispatch', $service_request->id) }}" method="POST" id="dispatchForm">
    @csrf

    <!-- Top Action Bar -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">Dispatch & Assignment</h3>
                <div class="d-flex align-items-center gap-2 text-muted small">
                    <span class="badge bg-primary-soft text-primary px-2.5 py-1 fw-bold rounded-2">Job Dispatch</span>
                    <span class="badge bg-light text-secondary px-2.5 py-1 fw-bold rounded-2">Request #{{ $service_request->request_number }}</span>
                </div>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('tenant.service-requests.index') }}" class="btn btn-outline-secondary px-4 py-2.5 fw-bold bg-white text-dark border-secondary-subtle" style="font-size: 0.85rem; border-radius: 8px;">
                    Back to Requests
                </a>
                <button type="submit" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2.5 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
                    <i class="bi bi-send"></i> Dispatch Job
                </button>
            </div>
        </div>
    </div>

    @if($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4 py-3 px-4 rounded-3">
        <i class="bi bi-exclamation-circle-fill fs-5 me-2"></i>
        <strong>Please correct the following errors:</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <!-- Key Metrics Row -->
    <div class="row row-cols-1 row-cols-md-5 g-3 mb-4">
        <!-- Priority -->
        <div class="col">
            <div class="ds-metric-box">
                <div class="ds-metric-icon" style="background-color: #fdefef; color: var(--ds-danger);">
                    <i class="bi bi-flag"></i>
                </div>
                <div>
                    <small class="text-muted d-block small text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.5px;">Priority</small>
                    <h6 class="mb-0 fw-bold text-dark mt-0.5">{{ ucfirst($service_request->priority) }}</h6>
                    <small class="text-muted" style="font-size: 10px;">{{ $service_request->priority === 'high' ? 'Urgent attention' : 'Normal attention' }}</small>
                </div>
            </div>
        </div>
        <!-- Status -->
        <div class="col">
            <div class="ds-metric-box">
                <div class="ds-metric-icon" style="background-color: #f0f6ff; color: var(--ds-primary);">
                    <i class="bi bi-file-earmark-text"></i>
                </div>
                <div>
                    <small class="text-muted d-block small text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.5px;">Status</small>
                    <h6 class="mb-0 fw-bold text-dark mt-0.5">{{ ucfirst(str_replace('_', ' ', $service_request->status)) }}</h6>
                    <small class="text-muted" style="font-size: 10px;">{{ $service_request->status === 'pending' ? 'Not dispatched' : 'In progress' }}</small>
                </div>
            </div>
        </div>
        <!-- Requested Date -->
        <div class="col">
            <div class="ds-metric-box">
                <div class="ds-metric-icon" style="background-color: #e8faf5; color: var(--ds-success);">
                    <i class="bi bi-calendar"></i>
                </div>
                <div>
                    <small class="text-muted d-block small text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.5px;">Requested Date</small>
                    <h6 class="mb-0 fw-bold text-dark mt-0.5">{{ $service_request->requested_date->format('d M, Y') }}</h6>
                    <small class="text-muted" style="font-size: 10px;">{{ $service_request->requested_date->format('H:i A') }}</small>
                </div>
            </div>
        </div>
        <!-- Target Completion -->
        <div class="col">
            <div class="ds-metric-box">
                <div class="ds-metric-icon" style="background-color: #fff8eb; color: var(--ds-warning);">
                    <i class="bi bi-calendar-check"></i>
                </div>
                <div>
                    <small class="text-muted d-block small text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.5px;">Target Completion</small>
                    <h6 class="mb-0 fw-bold text-dark mt-0.5" id="metric-target-date">
                        {{ $service_request->target_date ? $service_request->target_date->format('d M, Y') : 'Select date' }}
                    </h6>
                    <small class="text-muted" style="font-size: 10px;" id="metric-target-status">
                        {{ $service_request->target_date ? 'Target date set' : 'Not set' }}
                    </small>
                </div>
            </div>
        </div>
        <!-- Branch -->
        <div class="col">
            <div class="ds-metric-box">
                <div class="ds-metric-icon" style="background-color: #f0f6ff; color: var(--ds-primary);">
                    <i class="bi bi-building"></i>
                </div>
                <div>
                    <small class="text-muted d-block small text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.5px;">Branch</small>
                    <h6 class="mb-0 fw-bold text-dark mt-0.5">{{ $service_request->branch->name ?? 'Main Branch' }}</h6>
                    <small class="text-muted" style="font-size: 10px;">Main Branch</small>
                </div>
            </div>
        </div>
    </div>

    <!-- Main Grid -->
    <div class="row">
        <!-- Left Side: Summary -->
        <div class="col-lg-4">
            <div class="ds-card">
                <div class="ds-card-header d-flex align-items-center gap-2">
                    <i class="bi bi-clipboard-data text-primary fs-5"></i>
                    <h5 class="fw-bold text-dark mb-0">Request Summary</h5>
                </div>
                <div class="ds-card-body">
                    <div class="p-3 bg-light rounded-3 mb-4 d-flex justify-content-between align-items-center">
                        <div>
                            <span class="text-muted small d-block">Request Number</span>
                            <strong class="text-dark">#{{ $service_request->request_number }}</strong>
                        </div>
                        <a href="{{ route('tenant.service-requests.show', $service_request->id) }}" class="btn btn-sm btn-outline-secondary bg-white text-dark border-secondary-subtle px-2.5 py-1 fw-bold" style="font-size: 0.75rem; border-radius: 6px;">
                            View Details
                        </a>
                    </div>

                    <table class="table table-borderless align-middle mb-4" style="font-size: 0.85rem;">
                        <tr>
                            <td class="text-muted ps-0">Service Required</td>
                            <td class="text-end fw-bold text-dark pe-0">{{ $service_request->service->name }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Customer Name</td>
                            <td class="text-end fw-bold text-dark pe-0">{{ $service_request->customer->name ?? 'Walk-in Customer' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Branch Location</td>
                            <td class="text-end fw-bold text-primary pe-0">{{ $service_request->branch->name ?? 'Main Branch' }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Date Logged</td>
                            <td class="text-end fw-bold text-dark pe-0">{{ $service_request->requested_date->format('d M, Y H:i') }}</td>
                        </tr>
                        <tr>
                            <td class="text-muted ps-0">Priority</td>
                            <td class="text-end pe-0">
                                @if($service_request->priority === 'high')
                                    <span class="badge rounded-pill bg-danger-soft text-danger px-2.5 py-1 fw-bold" style="font-size: 10px;">High</span>
                                @elseif($service_request->priority === 'medium')
                                    <span class="badge rounded-pill bg-warning-soft text-warning px-2.5 py-1 fw-bold" style="font-size: 10px;">Medium</span>
                                @else
                                    <span class="badge rounded-pill bg-primary-soft text-primary px-2.5 py-1 fw-bold" style="font-size: 10px;">Low</span>
                                @endif
                            </td>
                        </tr>
                    </table>

                    @if($service_request->problem)
                    <div>
                        <label class="form-label text-muted small fw-semibold">Problem Description</label>
                        <div class="p-3 bg-light rounded-3 text-dark small" style="border: 1px dashed var(--ds-border-color); line-height: 1.6;">
                            {{ $service_request->problem }}
                        </div>
                    </div>
                    @endif
                </div>
            </div>
        </div>

        <!-- Right Side: Controls -->
        <div class="col-lg-8">
            <!-- Target Completion Date -->
            <div class="ds-card">
                <div class="ds-card-header d-flex align-items-center gap-2">
                    <i class="bi bi-calendar-event text-primary fs-5"></i>
                    <h5 class="fw-bold text-dark mb-0">Target Completion Date</h5>
                </div>
                <div class="ds-card-body">
                    <div class="row g-4">
                        <div class="col-md-7">
                            <label for="target_date" class="form-label fw-semibold text-dark small">Completion Target Date <span class="text-danger">*</span></label>
                            <input type="date" name="target_date" id="target_date" class="form-control rounded-3" value="{{ old('target_date', $service_request->target_date ? $service_request->target_date->format('Y-m-d') : '') }}" required>
                            <div class="form-text text-muted small mt-2">Define the scheduled completion target for this job.</div>
                        </div>
                        <div class="col-md-5">
                            <div class="p-3 rounded-3" style="background-color: #f6f5ff; border: 1px solid #e1dbff;">
                                <div class="d-flex align-items-center gap-2 mb-2">
                                    <i class="bi bi-info-circle text-primary fs-5"></i>
                                    <span class="fw-bold text-dark small">SLA Recommendation</span>
                                </div>
                                <div class="small mb-1">
                                    Recommended: <span class="fw-bold text-primary">{{ $slaDays }} {{ Str::plural('day', $slaDays) }}</span>
                                </div>
                                <div class="text-muted small mb-2">Based on priority & workload</div>
                                <div class="fw-bold text-dark small">Due by: {{ $slaDueDate }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Assign Technicians -->
            <div class="ds-card">
                <div class="ds-card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-people text-primary fs-5"></i>
                        <h5 class="fw-bold text-dark mb-0">Assign Technicians <span class="text-danger">*</span></h5>
                    </div>
                    <span class="badge bg-success-soft text-success px-2.5 py-1 rounded-2 fw-bold" id="techs-count-badge">0 Assigned</span>
                </div>
                <div class="ds-card-body">
                    <div class="mb-4">
                        <label class="form-label fw-semibold text-dark small">Search & Select Technicians</label>
                        @php
                            $assignedTechIds = is_array(old('technicians')) 
                                ? old('technicians') 
                                : (isset($assignedTechnicians) ? (is_array($assignedTechnicians) ? $assignedTechnicians : $assignedTechnicians->pluck('id')->toArray()) : []);
                        @endphp
                        <select name="technicians[]" id="technician-select" class="form-control select2-technicians" multiple="multiple" required data-placeholder="Search by name or select from list...">
                            @foreach($technicians as $tech)
                                @php
                                    $activeTasks = $tech->assignedServiceRequests->count();
                                    $isAssignedToThis = in_array($tech->id, $assignedTechIds);
                                    $statusText = $activeTasks > 0 && !$isAssignedToThis ? " (Busy: $activeTasks tasks)" : " (Available)";
                                    $disabledAttr = $activeTasks > 0 && !$isAssignedToThis ? 'disabled' : '';
                                    
                                    // Initials for avatar
                                    $techInitials = strtoupper(substr($tech->name, 0, 1));
                                    $avatarColor = '#1264f4';
                                    $avatarBg = '#f0f6ff';
                                    if ($tech->id % 3 == 0) {
                                        $avatarColor = '#08a66c';
                                        $avatarBg = '#e8faf5';
                                    } elseif ($tech->id % 3 == 1) {
                                        $avatarColor = '#fd7e14';
                                        $avatarBg = '#fff8eb';
                                    }
                                @endphp
                                <option value="{{ $tech->id }}" 
                                    data-name="{{ $tech->name }}" 
                                    data-role="{{ $tech->role === 'technician' ? 'Technician' : 'Senior Technician' }}"
                                    data-initials="{{ $techInitials }}"
                                    data-color="{{ $avatarColor }}"
                                    data-bg="{{ $avatarBg }}"
                                    {{ $isAssignedToThis ? 'selected' : '' }} {{ $disabledAttr }}>
                                    {{ $tech->name }}{{ $statusText }}
                                </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Custom Card List for Selected Technicians -->
                    <div id="selected-techs-container" class="d-flex flex-wrap gap-3">
                        <!-- Filled dynamically by JavaScript -->
                    </div>

                    <div class="mt-3">
                        <button type="button" id="trigger-tech-focus" class="btn btn-link btn-sm p-0 text-decoration-none fw-bold small" style="color: var(--ds-primary);">
                            <i class="bi bi-plus-lg me-1"></i> Add more technicians
                        </button>
                    </div>
                </div>
            </div>

            <!-- Assign Machine Tools -->
            <div class="ds-card">
                <div class="ds-card-header d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-tools text-primary fs-5"></i>
                        <h5 class="fw-bold text-dark mb-0">Assign Machine Tools</h5>
                    </div>
                    <span class="badge bg-primary-soft text-primary px-2.5 py-1 rounded-2 fw-bold" id="tools-count-badge">0 Tools Assigned</span>
                </div>
                <div class="ds-card-body">
                    <div class="row g-2 mb-4">
                        <div class="col-md-9">
                            <select id="tool-search" class="form-control select2-tools" data-placeholder="Search for a tool by name or code...">
                                <option value=""></option>
                                @foreach($tools as $tool)
                                    <option value="{{ $tool->id }}" 
                                        data-name="{{ $tool->name }}" 
                                        data-code="{{ $tool->code }}" 
                                        data-type="{{ $tool->type }}" 
                                        data-stock="{{ $tool->stock_quantity }}" 
                                        data-unit="{{ $tool->unit }}">
                                        {{ $tool->name }} - [{{ $tool->code }}] ({{ $tool->stock_quantity }} {{ $tool->unit }} available)
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-md-3">
                            <button type="button" id="add-tool-btn" class="btn btn-primary w-100 h-100 rounded-3 text-white fw-bold d-flex align-items-center justify-content-center gap-2 py-2" style="background-color: #1264f4; border-color: #1264f4; min-height: 44px;">
                                <i class="bi bi-plus-lg"></i> Add Tool
                            </button>
                        </div>
                    </div>

                    <div id="assigned-tools-container" class="d-flex flex-column gap-3">
                        @if(old('tools'))
                            @foreach(old('tools') as $toolId => $toolData)
                                @php
                                    $origTool = $tools->firstWhere('id', $toolId);
                                @endphp
                                @if($origTool)
                                    @php
                                        $typeBg = $origTool->type === 'consumable' ? 'rgba(14, 165, 233, 0.1)' : 'rgba(168, 85, 247, 0.1)';
                                        $typeColor = $origTool->type === 'consumable' ? '#0ea5e9' : '#a855f7';
                                        $typeText = ucfirst($origTool->type);
                                        $maxAttr = $origTool->type === 'consumable' ? 'max="' . $origTool->stock_quantity . '"' : '';
                                        $readonlyAttr = $origTool->type === 'non-consumable' ? 'readonly' : '';
                                    @endphp
                                    <div id="tool-row-{{ $origTool->id }}" class="tool-row-item p-3 d-flex align-items-center justify-content-between gap-3 flex-wrap">
                                        <div class="d-flex align-items-center gap-3">
                                            <div class="rounded-circle d-flex align-items-center justify-content-center bg-light text-secondary" style="width: 40px; height: 40px;">
                                                <i class="bi bi-wrench"></i>
                                            </div>
                                            <div>
                                                <h6 class="mb-0 text-dark fw-bold" style="font-size: 0.88rem;">{{ $origTool->name }}</h6>
                                                <small class="text-muted">
                                                    Code: <code>{{ $origTool->code }}</code> | 
                                                    <span class="badge" style="background-color: {{ $typeBg }}; color: {{ $typeColor }}; font-size: 10px;">{{ $typeText }}</span> | 
                                                    Stock: {{ $origTool->stock_quantity }} {{ $origTool->unit }}
                                                </small>
                                            </div>
                                        </div>
                                        
                                        <div class="d-flex align-items-center gap-3">
                                            <input type="hidden" name="tools[{{ $origTool->id }}][branch_tool_id]" value="{{ $origTool->id }}">
                                            <div class="d-flex align-items-center gap-2 tool-qty-wrapper">
                                                <span class="text-muted small fw-semibold">Qty:</span>
                                                <div class="d-flex align-items-center gap-1 border border-secondary-subtle rounded-3 p-1 bg-light">
                                                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none text-secondary decrement-qty-btn d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;" {{ $readonlyAttr ? 'disabled' : '' }}>
                                                        <i class="bi bi-dash"></i>
                                                    </button>
                                                    <input type="number" name="tools[{{ $origTool->id }}][quantity_used]" value="{{ $toolData['quantity_used'] }}" min="1" {!! $maxAttr !!} {{ $readonlyAttr }} class="form-control form-control-sm rounded-3 text-center border-0 bg-transparent p-0 tool-qty-input fw-bold" style="width: 40px;" required>
                                                    <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none text-secondary increment-qty-btn d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;" {{ $readonlyAttr ? 'disabled' : '' }}>
                                                        <i class="bi bi-plus"></i>
                                                    </button>
                                                </div>
                                            </div>
                                            <button type="button" class="btn btn-sm btn-outline-danger rounded-circle remove-tool-btn p-0 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                                <i class="bi bi-x fs-5"></i>
                                            </button>
                                        </div>
                                    </div>
                                @endif
                            @endforeach
                        @elseif(isset($assignedTools) && $assignedTools->count() > 0)
                            @foreach($assignedTools as $assignedTool)
                                @php
                                    $typeBg = $assignedTool->type === 'consumable' ? 'rgba(14, 165, 233, 0.1)' : 'rgba(168, 85, 247, 0.1)';
                                    $typeColor = $assignedTool->type === 'consumable' ? '#0ea5e9' : '#a855f7';
                                    $typeText = ucfirst($assignedTool->type);
                                    $maxAttr = $assignedTool->type === 'consumable' ? 'max="' . $assignedTool->stock_quantity . '"' : '';
                                    $readonlyAttr = $assignedTool->type === 'non-consumable' ? 'readonly' : '';
                                @endphp
                                <div id="tool-row-{{ $assignedTool->id }}" class="tool-row-item p-3 d-flex align-items-center justify-content-between gap-3 flex-wrap">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-light text-secondary" style="width: 40px; height: 40px;">
                                            <i class="bi bi-wrench"></i>
                                        </div>
                                        <div>
                                            <h6 class="mb-0 text-dark fw-bold" style="font-size: 0.88rem;">{{ $assignedTool->name }}</h6>
                                            <small class="text-muted">
                                                Code: <code>{{ $assignedTool->code }}</code> | 
                                                <span class="badge" style="background-color: {{ $typeBg }}; color: {{ $typeColor }}; font-size: 10px;">{{ $typeText }}</span> | 
                                                Stock: {{ $assignedTool->stock_quantity }} {{ $assignedTool->unit }}
                                            </small>
                                        </div>
                                    </div>
                                    
                                    <div class="d-flex align-items-center gap-3">
                                        <input type="hidden" name="tools[{{ $assignedTool->id }}][branch_tool_id]" value="{{ $assignedTool->id }}">
                                        <div class="d-flex align-items-center gap-2 tool-qty-wrapper">
                                            <span class="text-muted small fw-semibold">Qty:</span>
                                            <div class="d-flex align-items-center gap-1 border border-secondary-subtle rounded-3 p-1 bg-light">
                                                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none text-secondary decrement-qty-btn d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;" {{ $readonlyAttr ? 'disabled' : '' }}>
                                                    <i class="bi bi-dash"></i>
                                                </button>
                                                <input type="number" name="tools[{{ $assignedTool->id }}][quantity_used]" value="{{ $assignedTool->pivot->quantity_used }}" min="1" {!! $maxAttr !!} {{ $readonlyAttr }} class="form-control form-control-sm rounded-3 text-center border-0 bg-transparent p-0 tool-qty-input fw-bold" style="width: 40px;" required>
                                                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none text-secondary increment-qty-btn d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;" {{ $readonlyAttr ? 'disabled' : '' }}>
                                                    <i class="bi bi-plus"></i>
                                                </button>
                                            </div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger rounded-circle remove-tool-btn p-0 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                                            <i class="bi bi-x fs-5"></i>
                                        </button>
                                    </div>
                                </div>
                            @endforeach
                        @endif
                    </div>

                    <div id="empty-tools-state" class="p-3 rounded-3 text-primary d-flex align-items-center gap-2 mt-2 {{ (old('tools') || (isset($assignedTools) && $assignedTools->count() > 0)) ? 'd-none' : '' }}" style="background-color: #f0f6ff; border: 1px solid #dbeafe;">
                        <i class="bi bi-info-circle fs-5"></i>
                        <span class="small">No tools assigned yet. Use the search bar above to add tools required for this job.</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Bottom Info Card -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4">
            <div class="row row-cols-1 row-cols-md-3 g-3">
                <div class="col d-flex align-items-center gap-3 border-end border-secondary-subtle">
                    <i class="bi bi-clock-history text-muted fs-4"></i>
                    <div>
                        <small class="text-muted d-block small text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.5px;">Est. Duration</small>
                        <h6 class="mb-0 fw-bold text-dark mt-0.5">-</h6>
                        <small class="text-muted" style="font-size: 10px;">Not estimated</small>
                    </div>
                </div>
                <div class="col d-flex align-items-center gap-3 border-end border-secondary-subtle ps-md-4">
                    <i class="bi bi-award text-muted fs-4"></i>
                    <div>
                        <small class="text-muted d-block small text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.5px;">Required Skills</small>
                        <h6 class="mb-0 fw-bold text-dark mt-0.5">-</h6>
                        <small class="text-muted" style="font-size: 10px;">Not specified</small>
                    </div>
                </div>
                <div class="col d-flex align-items-center gap-3 ps-md-4">
                    <i class="bi bi-paperclip text-muted fs-4"></i>
                    <div>
                        <small class="text-muted d-block small text-uppercase fw-semibold" style="font-size: 10px; letter-spacing: 0.5px;">Attachments</small>
                        <h6 class="mb-0 fw-bold text-dark mt-0.5">0 Files</h6>
                        <small class="text-muted" style="font-size: 10px;">No attachments</small>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const techSelect = $('.select2-technicians');
        const toolSelect = $('.select2-tools');
        
        // Initialize Select2 for Technicians
        techSelect.select2({
            width: '100%',
            allowClear: true
        });

        // Initialize Select2 for Tools Search
        toolSelect.select2({
            width: '100%',
            allowClear: true
        });

        const techContainer = document.getElementById('selected-techs-container');
        const toolContainer = document.getElementById('assigned-tools-container');
        const emptyState = document.getElementById('empty-tools-state');
        
        const techsBadge = document.getElementById('techs-count-badge');
        const toolsBadge = document.getElementById('tools-count-badge');

        const targetDateInput = document.getElementById('target_date');
        const metricTargetDate = document.getElementById('metric-target-date');
        const metricTargetStatus = document.getElementById('metric-target-status');

        // Target Date change listener
        targetDateInput.addEventListener('change', function() {
            if (this.value) {
                const dateObj = new Date(this.value);
                const options = { day: '2-digit', month: 'short', year: 'numeric' };
                metricTargetDate.textContent = dateObj.toLocaleDateString('en-US', options);
                metricTargetStatus.textContent = 'Target date set';
            } else {
                metricTargetDate.textContent = 'Select date';
                metricTargetStatus.textContent = 'Not set';
            }
        });

        // Update Technicians display dynamically
        function updateTechsDisplay() {
            techContainer.innerHTML = '';
            const selectedOptions = techSelect.find(':selected');
            
            selectedOptions.each(function() {
                const id = $(this).val();
                const name = $(this).data('name');
                const role = $(this).data('role');
                const initials = $(this).data('initials');
                const color = $(this).data('color');
                const bg = $(this).data('bg');

                const html = `
                    <div class="tech-card-chip" id="tech-chip-${id}">
                        <div class="d-flex align-items-center gap-2">
                            <div class="tech-card-avatar" style="background-color: ${bg}; color: ${color};">
                                ${initials}
                            </div>
                            <div>
                                <div class="fw-bold text-dark mb-0.5" style="font-size: 0.85rem;">${name}</div>
                                <div class="text-muted" style="font-size: 0.72rem;">${role}</div>
                            </div>
                        </div>
                        <button type="button" class="btn-close remove-tech-btn" data-id="${id}" aria-label="Remove" style="font-size: 0.7rem;"></button>
                    </div>
                `;
                techContainer.insertAdjacentHTML('beforeend', html);
            });

            techsBadge.textContent = `${selectedOptions.length} Assigned`;
        }

        // Initialize techs on load
        updateTechsDisplay();

        // Focus technician dropdown when trigger link is clicked
        document.getElementById('trigger-tech-focus').addEventListener('click', function() {
            techSelect.select2('open');
        });

        // Trigger change when select2 choice is selected/unselected
        techSelect.on('change', function() {
            updateTechsDisplay();
        });

        // Remove tech handler via chip click
        techContainer.addEventListener('click', function(e) {
            const removeBtn = e.target.closest('.remove-tech-btn');
            if (removeBtn) {
                const id = removeBtn.getAttribute('data-id');
                // Unselect from select2
                const values = techSelect.val();
                const index = values.indexOf(id);
                if (index > -1) {
                    values.splice(index, 1);
                    techSelect.val(values).trigger('change');
                }
            }
        });

        // Tools Assignment
        function updateToolsCount() {
            const count = toolContainer.querySelectorAll('.tool-row-item').length;
            toolsBadge.textContent = `${count} Tools Assigned`;
            if (count > 0) {
                emptyState.classList.add('d-none');
            } else {
                emptyState.classList.remove('d-none');
            }
        }
        
        updateToolsCount(); // Initial tool count

        // Add Tool Button Logic
        document.getElementById('add-tool-btn').addEventListener('click', function() {
            const selectedOption = toolSelect.find(':selected');
            const toolId = selectedOption.val();
            
            if (!toolId) {
                alert('Please select a tool from the dropdown first.');
                return;
            }

            if (document.getElementById(`tool-row-${toolId}`)) {
                alert('This tool is already added to the list!');
                return;
            }

            const name = selectedOption.data('name');
            const code = selectedOption.data('code');
            const type = selectedOption.data('type');
            const stock = selectedOption.data('stock');
            const unit = selectedOption.data('unit');
            
            const typeBg = type === 'consumable' ? 'rgba(14, 165, 233, 0.1)' : 'rgba(168, 85, 247, 0.1)';
            const typeColor = type === 'consumable' ? '#0ea5e9' : '#a855f7';
            const typeText = type.charAt(0).toUpperCase() + type.slice(1);
            
            const maxAttr = type === 'consumable' ? `max="${stock}"` : '';
            const readonlyAttr = type === 'non-consumable' ? 'readonly' : '';

            const html = `
                <div id="tool-row-${toolId}" class="tool-row-item p-3 d-flex align-items-center justify-content-between gap-3 flex-wrap">
                    <div class="d-flex align-items-center gap-3">
                        <div class="rounded-circle d-flex align-items-center justify-content-center bg-light text-secondary" style="width: 40px; height: 40px;">
                            <i class="bi bi-wrench"></i>
                        </div>
                        <div>
                            <h6 class="mb-0 text-dark fw-bold" style="font-size: 0.88rem;">${name}</h6>
                            <small class="text-muted">
                                Code: <code>${code}</code> | 
                                <span class="badge" style="background-color: ${typeBg}; color: ${typeColor}; font-size: 10px;">${typeText}</span> | 
                                Stock: ${stock} ${unit}
                            </small>
                        </div>
                    </div>
                    
                    <div class="d-flex align-items-center gap-3">
                        <input type="hidden" name="tools[${toolId}][branch_tool_id]" value="${toolId}">
                        <div class="d-flex align-items-center gap-2 tool-qty-wrapper">
                            <span class="text-muted small fw-semibold">Qty:</span>
                            <div class="d-flex align-items-center gap-1 border border-secondary-subtle rounded-3 p-1 bg-light">
                                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none text-secondary decrement-qty-btn d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;" ${readonlyAttr ? 'disabled' : ''}>
                                    <i class="bi bi-dash"></i>
                                </button>
                                <input type="number" name="tools[${toolId}][quantity_used]" value="1" min="1" ${maxAttr} ${readonlyAttr} class="form-control form-control-sm rounded-3 text-center border-0 bg-transparent p-0 tool-qty-input fw-bold" style="width: 40px;" required>
                                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none text-secondary increment-qty-btn d-flex align-items-center justify-content-center" style="width: 24px; height: 24px;" ${readonlyAttr ? 'disabled' : ''}>
                                    <i class="bi bi-plus"></i>
                                </button>
                            </div>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger rounded-circle remove-tool-btn p-0 d-flex align-items-center justify-content-center" style="width: 32px; height: 32px;">
                            <i class="bi bi-x fs-5"></i>
                        </button>
                    </div>
                </div>
            `;

            toolContainer.insertAdjacentHTML('beforeend', html);
            toolSelect.val(null).trigger('change');
            updateToolsCount();
        });

        // Remove Tool handler
        toolContainer.addEventListener('click', function(e) {
            const removeBtn = e.target.closest('.remove-tool-btn');
            if (removeBtn) {
                const row = removeBtn.closest('.tool-row-item');
                row.remove();
                updateToolsCount();
            }
        });

        // Increment/Decrement Tool Qty Handler
        toolContainer.addEventListener('click', function(e) {
            const decBtn = e.target.closest('.decrement-qty-btn');
            if (decBtn) {
                const input = decBtn.closest('.tool-qty-wrapper').querySelector('.tool-qty-input');
                if (input && !input.readOnly) {
                    let val = parseInt(input.value) || 1;
                    if (val > 1) {
                        input.value = val - 1;
                        input.dispatchEvent(new Event('change'));
                    }
                }
            }
            
            const incBtn = e.target.closest('.increment-qty-btn');
            if (incBtn) {
                const input = incBtn.closest('.tool-qty-wrapper').querySelector('.tool-qty-input');
                if (input && !input.readOnly) {
                    let val = parseInt(input.value) || 1;
                    let max = parseInt(input.getAttribute('max')) || Infinity;
                    if (val < max) {
                        input.value = val + 1;
                        input.dispatchEvent(new Event('change'));
                    }
                }
            }
        });
    });
</script>
@endpush
@endsection