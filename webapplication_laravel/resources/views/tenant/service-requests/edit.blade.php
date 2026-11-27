@extends('layouts.business')

@section('title', __('messages.edit_service_request') . ' #' . $service_request->request_number)

@section('content')
@php
    $isFoodOrder = str_contains(strtolower($service_request->service->name ?? ''), 'food')
        || str_contains(strtolower($service_request->problem ?? ''), 'food')
        || str_contains(strtolower($service_request->problem ?? ''), 'room service');
    $currentServicePrice = (float) ($service_request->service_price ?? $service_request->base_service_charge ?? 0);
    $currentLabourCost = (float) ($service_request->labour_cost ?? $service_request->total_service_labor_cost ?? 0);
@endphp
<div class="container-fluid px-4 py-4" style="background-color: #f8fafc; min-height: 100vh;">
    <!-- Top Action Card -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
        <div class="card-body p-4 d-flex flex-wrap gap-3 justify-content-between align-items-center">
            <div>
                <a href="{{ route('tenant.service-requests.index') }}" class="text-decoration-none text-muted mb-2 d-inline-block small fw-bold">
                    <i class="bi bi-arrow-left me-1"></i> {{ __('service_request_edit.back') }}
                </a>
                <h3 class="mb-1 fw-bold text-dark">{{ __('messages.edit_service_request') }}</h3>
                <p class="text-muted mb-0 small">#{{ $service_request->request_number }} · {{ __('service_request_edit.intro') }}</p>
            </div>
            <a href="{{ route('tenant.service-requests.index') }}" class="btn btn-outline-secondary btn-sm px-3 rounded-3">
                <i class="bi bi-x-circle me-1"></i> {{ __('service_request_edit.cancel') }}
            </a>
        </div>
    </div>

    @if($service_request->isCompleted() && $service_request->isUnlockedForOwner())
        <div class="alert alert-warning">{{ __('service_request_show.unlocked_notice') }}</div>
    @endif

    <!-- Two-Column Layout -->
    <div class="row g-4">
        <!-- Left Column: Edit Form -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" style="border-radius: 16px;">
                <div class="card-body p-4">
                    <form action="{{ route('tenant.service-requests.update', $service_request->id) }}" method="POST" id="service-request-form">
                        @csrf
                        @method('PUT')

                        <h5 class="fw-bold mb-4 text-dark"><i class="bi bi-file-earmark-text text-primary me-2"></i>{{ __('service_request_edit.details') }}</h5>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="requested_date" class="form-label fw-semibold text-dark small">{{ __('messages.requested_date') }} <span class="text-danger">*</span></label>
                                <input type="datetime-local" name="requested_date" id="requested_date" class="form-control rounded-3 border-secondary-subtle @error('requested_date') is-invalid @enderror" value="{{ old('requested_date', \Carbon\Carbon::parse($service_request->requested_date)->format('Y-m-d\TH:i')) }}" required>
                                @error('requested_date')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label class="form-label fw-semibold text-dark small">{{ __('messages.branch') }}</label>
                                <input type="text" class="form-control rounded-3 border-secondary-subtle bg-light text-muted fw-medium" value="{{ $service_request->branch->name ?? __('messages.main_branch') }}" readonly disabled>
                                <input type="hidden" name="branch_id" value="{{ $service_request->branch_id }}">
                            </div>
                        </div>

                        <div class="row mt-2">
                            <div class="col-md-6 mb-3">
                                <label for="customer_id" class="form-label fw-semibold text-dark small">{{ __('messages.customer') }}</label>
                                <select name="customer_id" id="customer_id" class="form-select rounded-3 border-secondary-subtle @error('customer_id') is-invalid @enderror">
                                    <option value="">{{ __('messages.select_customer_optional') }}</option>
                                    @foreach($customers as $customer)
                                    <option value="{{ $customer->id }}" {{ old('customer_id', $service_request->customer_id) == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                                    @endforeach
                                </select>
                                @error('customer_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="service_id" class="form-label fw-semibold text-dark small">{{ __('messages.service') }} <span class="text-danger">*</span></label>
                                <select name="service_id" id="service_id" class="form-select rounded-3 border-secondary-subtle @error('service_id') is-invalid @enderror" required>
                                    <option value="">{{ __('messages.select_service') }}</option>
                                    @foreach($services as $service)
                                    <option value="{{ $service->id }}" data-price="{{ $service->price ?? $service->cost ?? 0 }}" {{ old('service_id', $service_request->service_id) == $service->id ? 'selected' : '' }}>{{ $service->name }}</option>
                                    @endforeach
                                </select>
                                @error('service_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <hr class="my-4" style="border-color: #e2e8f0;">

                        <h5 class="fw-bold mb-4 text-dark"><i class="bi bi-sliders2 text-primary me-2"></i>{{ __('service_request_edit.charges') }}</h5>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="service_price" class="form-label fw-semibold text-dark small">{{ __('service_request_edit.service_price') }} <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted border-secondary-subtle fw-bold small">{{ business_setting('currency', 'TZS') }}</span>
                                    <input type="number" step="0.01" name="service_price" id="service_price" min="0" class="form-control rounded-end-3 border-secondary-subtle fw-bold text-primary @error('service_price') is-invalid @enderror" value="{{ old('service_price', number_format($currentServicePrice, 2, '.', '')) }}" required>
                                </div>
                                <div class="form-text text-muted small mt-1">{{ __('service_request_edit.service_price_help') }}</div>
                                <input type="hidden" name="complexity_multiplier" id="complexity_multiplier" value="{{ old('complexity_multiplier', $service_request->complexity_multiplier ?? '1.0') }}">
                                @error('service_price')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="labour_cost" class="form-label fw-semibold text-dark small">{{ __('service_request_edit.labour_cost') }}</label>
                                <div class="input-group">
                                    <span class="input-group-text bg-light text-muted border-secondary-subtle fw-bold small">{{ business_setting('currency', 'TZS') }}</span>
                                    <input type="number" step="0.01" name="labour_cost" id="labour_cost" min="0" class="form-control rounded-end-3 border-secondary-subtle fw-semibold @error('labour_cost') is-invalid @enderror" value="{{ old('labour_cost', number_format($currentLabourCost, 2, '.', '')) }}">
                                </div>
                                <div class="form-text text-muted small mt-1">{{ __('service_request_edit.labour_help') }}</div>
                                @error('labour_cost')
                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="priority" class="form-label fw-semibold text-dark small">{{ __('messages.priority') }} <span class="text-danger">*</span></label>
                                <select name="priority" id="priority" class="form-select rounded-3 border-secondary-subtle @error('priority') is-invalid @enderror" required>
                                    <option value="low" {{ old('priority', $service_request->priority) == 'low' ? 'selected' : '' }}>{{ __('messages.low') }}</option>
                                    <option value="medium" {{ old('priority', $service_request->priority) == 'medium' ? 'selected' : '' }}>{{ __('messages.medium') }}</option>
                                    <option value="high" {{ old('priority', $service_request->priority) == 'high' ? 'selected' : '' }}>{{ __('messages.high') }}</option>
                                    <option value="urgent" {{ old('priority', $service_request->priority) == 'urgent' ? 'selected' : '' }}>{{ __('service_request_edit.urgent') }}</option>
                                </select>
                                @error('priority')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="col-md-6 mb-3">
                                <label for="{{ $service_request->isCompleted() ? 'completed-status' : 'status' }}" class="form-label fw-semibold text-dark small">{{ __('messages.status') }} <span class="text-danger">*</span></label>
                                @if($service_request->isCompleted())
                                <input type="hidden" name="status" value="completed">
                                <input type="text" id="completed-status" class="form-control" value="{{ __('messages.completed') }}" readonly>
                            @else
                            <select name="status" id="status" class="form-select rounded-3 border-secondary-subtle @error('status') is-invalid @enderror" required>
                                    <option value="pending" {{ old('status', $service_request->status) == 'pending' ? 'selected' : '' }}>{{ __('messages.pending') }}</option>
                                    <option value="in_progress" {{ old('status', $service_request->status) == 'in_progress' ? 'selected' : '' }}>{{ __('messages.in_progress') }}</option>
                                    <option value="completed" {{ old('status', $service_request->status) == 'completed' ? 'selected' : '' }}>{{ __('messages.completed') }}</option>
                                    <option value="cancelled" {{ old('status', $service_request->status) == 'cancelled' ? 'selected' : '' }}>{{ __('messages.cancelled') }}</option>
                                </select>
                            @endif
                                @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>

                        <!-- Products / Items Used Repeater Section -->
                        <div class="mb-4 p-3 rounded-3 border" style="background-color: #f8fafc; border-color: #e2e8f0;">
                            <div class="d-flex flex-wrap gap-3 justify-content-between align-items-center mb-2">
                                <div>
                                    <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2">
                                        <i class="bi bi-box-seam text-primary"></i>
                                        <span>{{ __('service_request_edit.items') }}</span>
                                    </h6>
                                    <small class="text-muted">{{ __('service_request_edit.items_help') }}</small>
                                </div>
                                <button type="button" class="btn btn-sm btn-outline-primary px-3 py-1 rounded-2" id="btnEditAddItem">
                                    <i class="bi bi-plus-lg me-1"></i> {{ __('service_request_edit.add_product') }}
                                </button>
                            </div>

                            <div id="editItemsContainer" class="d-flex flex-column gap-2 mt-3">
                                <!-- Pre-populated or added dynamically -->
                            </div>
                            <div id="editItemsEmpty" class="text-muted text-center py-2 bg-white rounded-2 border border-dashed small" style="display: {{ $service_request->products->isEmpty() ? 'block' : 'none' }};">
                                {{ __('service_request_edit.empty_items') }}
                            </div>
                        </div>

                        @include('tenant.service-requests.partials.external-materials')

                        <div class="mb-4 mt-2">
                            <label for="problem" class="form-label fw-semibold text-dark small">{{ __('messages.problem_description') }}</label>
                            <textarea name="problem" id="problem" rows="3" class="form-control rounded-3 border-secondary-subtle @error('problem') is-invalid @enderror" placeholder="{{ __('messages.problem_placeholder') }}">{{ old('problem', $service_request->problem) }}</textarea>
                            @error('problem')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if($service_request->tools->count() > 0 && !$isFoodOrder)
                        <div id="tools-return-section" class="mb-4 p-4 rounded-3 border" style="background-color: #f8fafc; border-color: #e2e8f0; display: {{ old('status', $service_request->status) == 'completed' ? 'block' : 'none' }};">
                            <h5 class="fw-bold text-dark mb-2"><i class="bi bi-tools text-indigo me-2"></i>{{ __('service_request_edit.return_tools') }}</h5>
                            <p class="text-muted small mb-4">{{ __('service_request_edit.return_help') }}</p>
                            
                            <div class="table-responsive">
                                <table class="table table-borderless table-sm align-middle mb-0">
                                    <thead class="table-light rounded-3">
                                        <tr>
                                            <th class="ps-3 py-2 text-muted small text-uppercase">{{ __('service_request_edit.tool_name') }}</th>
                                            <th class="py-2 text-muted small text-uppercase">{{ __('service_request_edit.type') }}</th>
                                            <th class="py-2 text-muted small text-uppercase">{{ __('service_request_edit.dispatched') }}</th>
                                            <th class="py-2 text-muted small text-uppercase">{{ __('service_request_edit.used_condition') }}</th>
                                            <th class="pe-3 py-2 text-muted small text-uppercase">{{ __('messages.status') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($service_request->tools as $index => $tool)
                                        <tr class="border-bottom" style="border-color: #f1f5f9;">
                                            <td class="ps-3 py-3">
                                                <input type="hidden" name="tools[{{ $index }}][id]" value="{{ $tool->id }}">
                                                <div class="fw-bold text-dark">{{ $tool->name }}</div>
                                                <div class="text-muted small" style="font-size: 0.75rem;">{{ $tool->code }}</div>
                                            </td>
                                            <td class="py-3">
                                                @if($tool->type == 'consumable')
                                                <span class="badge bg-info-subtle text-info px-2.5 py-1 rounded-2">{{ __('service_request_edit.consumable') }}</span>
                                                @else
                                                <span class="badge bg-secondary-subtle text-secondary px-2.5 py-1 rounded-2">{{ __('service_request_edit.equipment') }}</span>
                                                @endif
                                            </td>
                                            <td class="py-3 fw-semibold text-dark">{{ $tool->pivot->quantity_used }} {{ $tool->unit }}</td>
                                            <td class="py-3">
                                                @if($tool->pivot->is_returned)
                                                    @if($tool->type == 'consumable')
                                                        {{ $tool->pivot->quantity_used }} {{ $tool->unit }} ({{ __('service_request_edit.final') }})
                                                    @else
                                                        {{ __('service_request_edit.' . $tool->pivot->return_condition) }}
                                                    @endif
                                                @else
                                                    @if($tool->type == 'consumable')
                                                        <div class="input-group input-group-sm" style="width: 150px;">
                                                            <input type="number" name="tools[{{ $index }}][actual_quantity_used]" class="form-control border-secondary-subtle" value="{{ old('tools.'.$index.'.actual_quantity_used', $tool->pivot->quantity_used) }}" min="0">
                                                            <span class="input-group-text border-secondary-subtle">{{ $tool->unit }}</span>
                                                        </div>
                                                    @else
                                                        <select name="tools[{{ $index }}][return_condition]" class="form-select form-select-sm border-secondary-subtle" style="width: 150px;">
                                                            <option value="good" {{ old('tools.'.$index.'.return_condition', $tool->condition) == 'good' ? 'selected' : '' }}>{{ __('service_request_edit.good') }}</option>
                                                            <option value="damaged" {{ old('tools.'.$index.'.return_condition', $tool->condition) == 'damaged' ? 'selected' : '' }}>{{ __('service_request_edit.damaged') }}</option>
                                                            <option value="lost" {{ old('tools.'.$index.'.return_condition', $tool->condition) == 'lost' ? 'selected' : '' }}>{{ __('service_request_edit.lost') }}</option>
                                                        </select>
                                                    @endif
                                                @endif
                                            </td>
                                            <td class="pe-3 py-3">
                                                @if($tool->pivot->is_returned)
                                                    <span class="badge bg-success-subtle text-success px-2 py-1 rounded-pill"><i class="bi bi-check-circle-fill me-1"></i> {{ __('service_request_edit.processed') }}</span>
                                                @else
                                                    <span class="badge bg-warning-subtle text-warning px-2 py-1 rounded-pill"><i class="bi bi-clock-history me-1"></i> {{ __('messages.pending') }}</span>
                                                @endif
                                            </td>
                                        </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @endif

                        <div class="d-grid mt-4">
                            <button type="submit" class="btn btn-primary py-3 fw-bold rounded-3" style="background-color: #1264f4; border-color: #1264f4;">
                                <i class="bi bi-save me-2"></i> {{ __('service_request_edit.save') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Right Column: Sidebar Details -->
        <div class="col-lg-4">
            <!-- Customer Details Card -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-person-badge text-primary me-2"></i> {{ __('service_request_edit.customer_details') }}</h5>
                </div>
                <div class="card-body p-4">
                    <div class="d-flex align-items-center mb-4">
                        <div class="avatar-simple me-3 rounded-circle shadow-sm" style="width: 48px; height: 48px; background-color: #edf4ff; display: flex; align-items: center; justify-content: center; font-size: 18px; font-weight: 700; color: #1264f4;">
                            {{ substr($service_request->customer->name ?? 'G', 0, 1) }}
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-0">{{ $service_request->customer->name ?? __('messages.guest_user') }}</h6>
                            <span class="text-muted small"><i class="bi bi-telephone me-1"></i>{{ $service_request->customer->phone ?? __('service_request_edit.no_phone') }}</span>
                        </div>
                    </div>

                    <hr class="text-slate-200" style="border-color: #f1f5f9;">

                    <label class="text-muted small fw-bold text-uppercase d-block mb-1">{{ __('service_request_edit.assigned_branch') }}</label>
                    <div class="d-flex align-items-center">
                        <i class="bi bi-shop text-muted me-2"></i>
                        <span class="fw-medium text-dark">{{ $service_request->branch->name ?? __('messages.main_branch') }}</span>
                    </div>
                </div>
            </div>


            @if(!$isFoodOrder)
            <!-- Technicians Card (For Technical Services Only) -->
            <div class="card border-0 shadow-sm mb-4" style="border-radius: 16px;">
                <div class="card-header bg-white border-bottom-0 pt-4 pb-0 px-4">
                    <h5 class="fw-bold text-dark mb-0"><i class="bi bi-people text-primary me-2"></i> {{ __('service_request_edit.technicians') }}</h5>
                </div>
                <div class="card-body p-4">
                    @if($service_request->technicians && $service_request->technicians->isNotEmpty())
                        <div class="d-flex flex-column gap-3">
                            @foreach($service_request->technicians as $tech)
                            <div class="d-flex align-items-center p-2 rounded-3 border" style="background-color: #f8fafc; border-color: #edf2f7;">
                                <div class="avatar-simple me-3 rounded-circle shadow-sm" style="width: 36px; height: 36px; background-color: #edf4ff; display: flex; align-items: center; justify-content: center; font-size: 14px; font-weight: 700; color: #1264f4;">
                                    {{ substr($tech->name, 0, 1) }}
                                </div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-0" style="font-size: 0.9rem;">{{ $tech->name }}</h6>
                                    <span class="text-muted small" style="font-size: 0.75rem;"><i class="bi bi-envelope me-1"></i>{{ $tech->email }}</span>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    @else
                        <div class="text-center py-4">
                            <div class="rounded-circle bg-light d-flex align-items-center justify-content-center mx-auto mb-3" style="width: 48px; height: 48px;">
                                <i class="bi bi-person-slash text-muted fs-4"></i>
                            </div>
                            <h6 class="fw-bold text-dark">{{ __('service_request_edit.unassigned') }}</h6>
                            <p class="text-muted small mb-0">{{ __('service_request_edit.no_technicians') }}</p>
                        </div>
                    @endif
                </div>
            </div>
            @endif

            @if($isFoodOrder)
            <!-- Food Order Summary Card -->
            <div class="card border-0 shadow-sm" style="border-radius: 16px; background-color: #fff8eb; border: 1px solid #fde68a !important;">
                <div class="card-body p-4">
                    <h6 class="fw-bold text-warning-emphasis mb-3 text-uppercase" style="font-size: 0.8rem; letter-spacing: 0.05em;">{{ __('service_request_edit.food_summary') }}</h6>
                    
                    <div class="d-flex justify-content-between mb-2">
                        <span class="text-muted">{{ __('service_request_edit.order_price') }}</span>
                        <span class="fw-bold text-dark">{{ number_format($currentServicePrice, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                    </div>
                    
                    <hr style="border-color: #fde68a;">
                    
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-extrabold text-warning-emphasis" style="font-size: 0.95rem;">{{ __('service_request_edit.order_total') }}</span>
                        <span class="fw-black text-warning-emphasis fs-5">{{ number_format($currentServicePrice, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                    </div>
                </div>
            </div>
            @else
            <!-- Service Cost Analysis Summary Card -->
            <div class="card border-0 shadow-sm" style="border-radius: 16px; background-color: #f8fafc; border: 1px solid #e2e8f0 !important;">
                <div class="card-body p-4">
                    <div class="d-flex flex-wrap gap-2 justify-content-between align-items-center mb-3">
                        <h6 class="fw-bold text-dark mb-0 text-uppercase d-flex align-items-center gap-1.5" style="font-size: 0.8rem; letter-spacing: 0.05em;">
                            <i class="bi bi-pie-chart text-primary"></i> {{ __('service_request_edit.summary') }}
                        </h6>
                        <span class="badge {{ $service_request->estimated_profit >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} fw-bold px-2 py-1" id="editProfitBadge" style="font-size: 0.75rem;">
                            {{ __('service_request_edit.profit') }}: {{ $service_request->estimated_profit >= 0 ? '+' : '' }}{{ number_format($service_request->estimated_profit, 2) }} {{ business_setting('currency', 'TZS') }}
                        </span>
                    </div>

                    <!-- Internal Costs -->
                    <div class="p-3 rounded-2 bg-white border mb-3">
                        <small class="text-muted fw-bold text-uppercase d-block mb-2" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('service_request_edit.business_costs') }}</small>
                        <div class="d-flex justify-content-between mb-1" style="font-size: 0.85rem;">
                            <span class="text-muted">{{ __('service_request_edit.labour_cost') }}</span>
                            <span class="fw-semibold text-dark" id="editSummaryLabour">{{ number_format($service_request->total_service_labor_cost, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1" style="font-size: 0.85rem;">
                            <span class="text-muted">{{ __('service_request_edit.products_cost') }}</span>
                            <span class="fw-semibold text-dark" id="editSummaryItemsCost">{{ number_format($service_request->total_material_cost, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between pt-1 border-top mt-1" style="font-size: 0.85rem;">
                            <span class="fw-bold text-dark">{{ __('service_request_edit.total_cost') }}</span>
                            <span class="fw-bold text-danger" id="editSummaryTotalCost">{{ number_format($service_request->total_actual_cost, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                        </div>
                    </div>

                    <!-- Customer Billing -->
                    <div class="p-3 rounded-2 bg-white border mb-3">
                        <small class="text-muted fw-bold text-uppercase d-block mb-2" style="font-size: 10px; letter-spacing: 0.5px;">{{ __('service_request_edit.customer_bill') }}</small>
                        <div class="d-flex justify-content-between mb-1" style="font-size: 0.85rem;">
                            <span class="text-muted">{{ __('service_request_edit.service_price') }}</span>
                            <span class="fw-semibold text-dark" id="editSummaryServicePrice">{{ number_format($service_request->base_service_charge, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between mb-1" style="font-size: 0.85rem;">
                            <span class="text-muted">{{ __('service_request_edit.extra_products') }}</span>
                            <span class="fw-semibold text-dark" id="editSummaryBillableItems">{{ number_format($service_request->billable_materials_price, 2) }}</span>
                        </div>
                        <div class="d-flex justify-content-between pt-1 border-top mt-1" style="font-size: 0.9rem;">
                            <span class="fw-extrabold text-dark">{{ __('service_request_edit.customer_total') }}</span>
                            <span class="fw-black text-primary" id="editSummaryFinalBill">{{ number_format($service_request->final_customer_cost, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                        </div>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</div>
<div class="modal fade" id="addProductModal" tabindex="-1" aria-labelledby="addProductModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="add-product-form" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="addProductModalLabel">{{ __('service_request_edit.add_product') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('messages.close') }}"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label for="draft_product" class="form-label">{{ __('service_request_edit.select_product') }}</label>
                    <select id="draft_product" class="form-select" required></select>
                </div>
                <div class="mb-3">
                    <label for="draft_unit" class="form-label">{{ __('service_request_edit.unit') }}</label>
                    <select id="draft_unit" class="form-select"></select>
                    <div class="form-text">{{ __('service_request_edit.stock_quantity') }}: <span id="draft_base_quantity"></span></div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6">
                        <label for="draft_quantity" class="form-label">{{ __('service_request_edit.quantity') }}</label>
                        <input id="draft_quantity" type="number" class="form-control" min="0.01" step="0.01" value="1" required>
                    </div>
                    <div class="col-sm-6">
                        <label for="draft_price" class="form-label">{{ __('service_request_edit.unit_price') }}</label>
                        <input id="draft_price" type="number" class="form-control" min="0" step="0.01" value="0" required>
                    </div>
                </div>
                <div class="form-check">
                    <input id="draft_billable" type="checkbox" class="form-check-input" checked>
                    <label for="draft_billable" class="form-check-label">{{ __('service_request_edit.charge_customer') }}</label>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                <button type="submit" class="btn btn-primary">{{ __('service_request_edit.add_product') }}</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        @include('tenant.service-requests.partials.product-select-script')
        document.addEventListener('external-materials-changed', recalculateEditCostSummary);
        const statusSelect = document.getElementById('status');
        const toolsSection = document.getElementById('tools-return-section');
        
        if (statusSelect && toolsSection) {
            statusSelect.addEventListener('change', function() {
                if (this.value === 'completed') {
                    toolsSection.style.display = 'block';
                } else {
                    toolsSection.style.display = 'none';
                }
            });
        }

        const serviceSelect = document.getElementById('service_id');
        const priceInput = document.getElementById('service_price');
        const labourInput = document.getElementById('labour_cost');
        const multiplierInput = document.getElementById('complexity_multiplier');
        const currency = @json(business_setting('currency', 'TZS'));
        const labels = @json(__('service_request_edit'));

        if (serviceSelect) {
            serviceSelect.addEventListener('change', function() {
                const opt = this.options[this.selectedIndex];
                if (opt && opt.value) {
                    const basePrice = parseFloat(opt.getAttribute('data-price')) || 0;
                    priceInput.value = basePrice.toFixed(2);
                    multiplierInput.value = '1.0';
                }
                recalculateEditCostSummary();
            });
        }

        if (priceInput) priceInput.addEventListener('input', recalculateEditCostSummary);
        if (labourInput) labourInput.addEventListener('input', recalculateEditCostSummary);

        // Products / Items Used Repeater
        @php
            $editProductsJson = $products->map(function($p) {
                return [
                    'id' => $p->id,
                    'name' => $p->name,
                    'units' => app(\App\Services\Tenant\ServiceRequestProductUnits::class)->options($p),
                    'allows_decimal' => $p->acceptsDecimalQuantity(),
                    'cost' => (float)($p->buy_price ?? 0),
                    'price' => (float)($p->sell_price ?? $p->price ?? 0),
                ];
            })->values();

            $initialProductsJson = $service_request->products->map(function($p) {
                return [
                    'product_id' => $p->id,
                    'material_id' => $p->pivot->id,
                    'conversion_factor' => $p->pivot->conversion_factor,
                    'unit_name' => $p->pivot->input_unit_name,
                    'unit_id' => $p->pivot->input_unit_id ?? $p->unit_id,
                    'quantity' => (float)($p->pivot->input_quantity ?? $p->pivot->quantity ?? 1),
                    'unit_cost' => (float)($p->pivot->unit_cost ?? $p->buy_price ?? 0) * (float)($p->pivot->conversion_factor ?? 1),
                    'unit_price' => (float)($p->pivot->input_price ?? $p->pivot->unit_price ?? $p->sell_price ?? $p->price ?? 0),
                    'is_billable' => (bool)($p->pivot->is_billable ?? true),
                ];
            })->values();
        @endphp
        const availableProducts = @json($editProductsJson);
        @include('tenant.service-requests.partials.product-unit-script')
        const initialProducts = @json(array_values(old('items_used', $initialProductsJson->all())));

        const btnEditAddItem = document.getElementById('btnEditAddItem');
        const editItemsContainer = document.getElementById('editItemsContainer');
        const editItemsEmpty = document.getElementById('editItemsEmpty');
        let editItemIndex = 0;

        function escapeHtml(value) {
            const element = document.createElement('span');
            element.textContent = String(value);
            return element.innerHTML;
        }

        function renderProductOptions(selectedId) {
            let html = `<option value="">${labels.select_product}</option>`;
            availableProducts.forEach(p => {
                const sel = (selectedId && p.id == selectedId) ? 'selected' : '';
                html += `<option value="${p.id}" data-cost="${p.cost}" data-price="${p.price}" ${sel}>${escapeHtml(p.name)} — ${p.price.toLocaleString()} ${escapeHtml(currency)}</option>`;
            });
            return html;
        }

        function addEditItemRow(data = {}) {
            if (editItemsEmpty) editItemsEmpty.style.display = 'none';
            const idx = editItemIndex++;
            const row = document.createElement('div');
            row.className = 'p-3 rounded-2 border bg-white shadow-xs edit-item-row';
            row.id = `edit-item-row-${idx}`;
            row.innerHTML = `
                <div class="row g-3 align-items-end">
                    <div class="col-12">
                        <label for="edit_product_${idx}" class="form-label small">${labels.select_product}</label>
                        <select id="edit_product_${idx}" name="items_used[${idx}][product_id]" class="form-select form-select-sm item-product-select" required>
                            ${renderProductOptions(data.product_id || '')}
                        </select>
                    </div>
                    <div class="col-12">
                        <input type="hidden" name="items_used[${idx}][material_id]" value="${Number(data.material_id) || ''}">
                        <label for="edit_unit_${idx}" class="form-label">${labels.unit}</label>
                        <select id="edit_unit_${idx}" name="items_used[${idx}][unit_id]" class="form-select item-unit-select"></select>
                        <small class="text-muted">${labels.stock_quantity}: <span class="item-base-quantity"></span></small>
                    </div>
                    <div class="col-sm-6">
                        <label for="edit_quantity_${idx}" class="form-label small">${labels.quantity}</label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.01" min="0.01" id="edit_quantity_${idx}" name="items_used[${idx}][quantity]" class="form-control item-qty-input" value="${data.quantity !== undefined ? data.quantity : 1}" required>
                        </div>
                    </div>
                    <input type="hidden" id="edit_unit_cost_${idx}" name="items_used[${idx}][unit_cost]" class="form-control item-cost-input" value="${data.unit_cost !== undefined ? data.unit_cost : '0.00'}">
                    <div class="col-sm-6">
                        <label for="edit_unit_price_${idx}" class="form-label small">${labels.unit_price}</label>
                        <div class="input-group input-group-sm">
                            <input type="number" step="0.01" min="0" id="edit_unit_price_${idx}" name="items_used[${idx}][unit_price]" class="form-control item-price-input" value="${data.unit_price !== undefined ? data.unit_price : '0.00'}" title="${labels.unit_price}">
                        </div>
                    </div>
                    <div class="col-12 d-flex justify-content-between align-items-center">
                        <div class="form-check form-check-inline m-0">
                            <input class="form-check-input item-billable-check" type="checkbox" name="items_used[${idx}][is_billable]" value="1" id="edit_billable_${idx}" ${[true, 1, '1'].includes(data.is_billable ?? true) ? 'checked' : ''}>
                            <label class="form-check-label small" for="edit_billable_${idx}">${labels.charge_customer}</label>
                        </div>
                        <button type="button" class="btn btn-sm btn-outline-danger py-0 px-2 rounded-2 btn-remove-item" title="${labels.remove}" aria-label="${labels.remove}">
                            <i class="bi bi-x"></i>
                        </button>
                    </div>
                </div>
            `;

            editItemsContainer.appendChild(row);

            const prodSelect = row.querySelector('.item-product-select');
            const qtyInput = row.querySelector('.item-qty-input');
            const costInput = row.querySelector('.item-cost-input');
            const priceInput = row.querySelector('.item-price-input');
            const billableCheck = row.querySelector('.item-billable-check');
            const removeBtn = row.querySelector('.btn-remove-item');

            const refreshUnits = materialUnitPicker(prodSelect, row.querySelector('.item-unit-select'),
                qtyInput, costInput, priceInput, row.querySelector('.item-base-quantity'), data.unit_id, recalculateEditCostSummary, data);
            enhanceProductSelect(prodSelect, function() { refreshUnits(true); });

            qtyInput.addEventListener('input', recalculateEditCostSummary);
            costInput.addEventListener('input', recalculateEditCostSummary);
            priceInput.addEventListener('input', recalculateEditCostSummary);
            billableCheck.addEventListener('change', recalculateEditCostSummary);

            removeBtn.addEventListener('click', function() {
                destroyProductSelect(prodSelect);
                row.remove();
                if (editItemsContainer.children.length === 0 && editItemsEmpty) {
                    editItemsEmpty.style.display = 'block';
                }
                recalculateEditCostSummary();
            });

            recalculateEditCostSummary();
        }

        if (initialProducts && initialProducts.length > 0) {
            initialProducts.forEach(item => addEditItemRow(item));
        }

        const productModalElement = document.getElementById('addProductModal');
        const productForm = document.getElementById('add-product-form');
        const draftProduct = document.getElementById('draft_product');
        const draftQuantity = document.getElementById('draft_quantity');
        const draftPrice = document.getElementById('draft_price');
        const draftBillable = document.getElementById('draft_billable');
        draftProduct.innerHTML = renderProductOptions('');
        const draftUnit = document.getElementById('draft_unit');
        const refreshDraftUnits = materialUnitPicker(draftProduct, draftUnit, draftQuantity, null, draftPrice,
            document.getElementById('draft_base_quantity'), null, function() {});
        enhanceProductSelect(draftProduct, function() { refreshDraftUnits(true); });

        btnEditAddItem.addEventListener('click', function() {
            productForm.reset();
            draftProduct.value = '';
            draftProduct.dispatchEvent(new Event('change'));
            if (window.jQuery?.fn.select2) {
                window.jQuery(draftProduct).trigger('change.select2');
            }
            bootstrap.Modal.getOrCreateInstance(productModalElement).show();
        });

        productModalElement.addEventListener('shown.bs.modal', function() {
            if (window.jQuery?.fn.select2) {
                window.jQuery(draftProduct).select2('focus');
            } else {
                draftProduct.focus();
            }
        });

        productForm.addEventListener('submit', function(event) {
            event.preventDefault();
            if (!productForm.reportValidity()) return;
            const selected = draftProduct.options[draftProduct.selectedIndex];
            addEditItemRow({
                product_id: draftProduct.value,
                unit_id: draftUnit.value,
                quantity: draftQuantity.value,
                unit_cost: Number(draftUnit.options[draftUnit.selectedIndex]?.dataset.cost) || 0,
                unit_price: draftPrice.value,
                is_billable: draftBillable.checked,
            });
            bootstrap.Modal.getInstance(productModalElement).hide();
        });

        productModalElement.addEventListener('hidden.bs.modal', function() {
            btnEditAddItem.focus();
        });


        recalculateEditCostSummary();

        function recalculateEditCostSummary() {
            const sPrice = parseFloat(priceInput?.value) || 0;
            const lCost = parseFloat(labourInput?.value) || 0;

            let totalItemsCost = 0;
            let totalBillableItems = 0;

            if (editItemsContainer) {
                const rows = editItemsContainer.querySelectorAll('.edit-item-row');
                rows.forEach(r => {
                    const qty = parseFloat(r.querySelector('.item-qty-input')?.value) || 0;
                    const uCost = parseFloat(r.querySelector('.item-cost-input')?.value) || 0;
                    const uPrice = parseFloat(r.querySelector('.item-price-input')?.value) || 0;
                    const isBillable = r.querySelector('.item-billable-check')?.checked;

                    totalItemsCost += (qty * uCost);
                    if (isBillable) {
                        totalBillableItems += (qty * uPrice);
                    }
                });
            }

            const totalInternalCost = lCost + totalItemsCost;
            totalBillableItems += window.serviceRequestExternalCharge ? window.serviceRequestExternalCharge() : 0;
            const finalCustomerBill = sPrice + totalBillableItems;
            const estimatedProfit = finalCustomerBill - totalInternalCost
                - (window.serviceRequestExternalCharge ? window.serviceRequestExternalCharge() : 0);

            const sumLabour = document.getElementById('editSummaryLabour');
            const sumItemsCost = document.getElementById('editSummaryItemsCost');
            const sumTotalCost = document.getElementById('editSummaryTotalCost');
            const sumServicePrice = document.getElementById('editSummaryServicePrice');
            const sumBillableItems = document.getElementById('editSummaryBillableItems');
            const sumFinalBill = document.getElementById('editSummaryFinalBill');
            const profitBadge = document.getElementById('editProfitBadge');

            if (sumLabour) sumLabour.textContent = lCost.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (sumItemsCost) sumItemsCost.textContent = totalItemsCost.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (sumTotalCost) sumTotalCost.textContent = totalInternalCost.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;

            if (sumServicePrice) sumServicePrice.textContent = sPrice.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (sumBillableItems) sumBillableItems.textContent = totalBillableItems.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            if (sumFinalBill) sumFinalBill.textContent = finalCustomerBill.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;

            if (profitBadge) {
                profitBadge.textContent = labels.profit + ': ' + (estimatedProfit >= 0 ? '+' : '') + estimatedProfit.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;
                profitBadge.className = estimatedProfit >= 0
                    ? 'badge bg-success-subtle text-success fw-bold px-2 py-1'
                    : 'badge bg-danger-subtle text-danger fw-bold px-2 py-1';
            }
        }
    });
</script>
@endpush
