@extends('layouts.business')

@section('title', __('messages.services'))

@section('content')
@php
    $businessId = auth()->user()->business_id;
    $allServicesQuery = \App\Models\Service::where('business_id', $businessId);
    $totalServicesCount = (clone $allServicesQuery)->count();
    $activeServicesCount = (clone $allServicesQuery)->where('status', true)->count();
    $onlineServicesCount = (clone $allServicesQuery)->where('is_online_visible', true)->count();
    $categoriesCount = \App\Models\ServiceCategory::where('business_id', $businessId)->count();
    $currency = business_setting('currency', 'TZS');
@endphp

<style>
    .sf-stat-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.02);
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 18px 20px;
        height: 100%;
    }
    .sf-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        font-size: 1.25rem;
        flex-shrink: 0;
    }
    .sf-icon-blue { color: #1264f4; background: #f0f6ff; }
    .sf-icon-green { color: #08a66c; background: #e8faf5; }
    .sf-icon-orange { color: #fd7e14; background: #fff8eb; }
    .sf-icon-purple { color: #7c3aed; background: #f3e8ff; }

    .sr-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04);
        overflow: hidden;
    }
    .sr-badge-active {
        background: #dcfce7;
        color: #15803d;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }
    .sr-badge-inactive {
        background: #fee2e2;
        color: #ef3340;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }
    html[data-bs-theme="dark"] .sf-stat-card,
    html[data-bs-theme="dark"] .sr-card,
    html[data-bs-theme="dark"] .card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .table {
        color: #cbd5e1 !important;
        --bs-table-bg: transparent !important;
        --bs-table-hover-bg: #0f1a36 !important;
    }
    html[data-bs-theme="dark"] .table thead {
        background-color: #0e172e !important;
        color: #94a3b8 !important;
    }
</style>

@if(session('success'))
<div class="alert alert-success alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4 d-flex align-items-center gap-2" role="alert">
    <i class="bi bi-check-circle-fill fs-5"></i>
    <div>{{ session('success') }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger alert-dismissible fade show rounded-3 border-0 shadow-sm mb-4 d-flex align-items-center gap-2" role="alert">
    <i class="bi bi-exclamation-circle-fill fs-5"></i>
    <div>{{ session('error') }}</div>
    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
</div>
@endif

<!-- Header Card -->
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.services') }}</h3>
            <div class="d-flex align-items-center gap-1 text-muted small">
                <span class="badge bg-primary-soft text-primary px-2.5 py-1 fw-bold rounded-2" style="background: #edf4ff; color: #1264f4;">{{ __('messages.dashboard') }}</span>
                <i class="bi bi-chevron-right text-muted" style="font-size: 10px;"></i>
                <span>{{ __('messages.manage_services') }}</span>
            </div>
        </div>

        <div class="d-flex align-items-center flex-wrap gap-2">
            <button type="button" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#importModal" style="font-size: 0.85rem; border-radius: 8px;">
                <i class="bi bi-upload text-primary"></i>
                <span>{{ __('messages.import') }}</span>
            </button>
            <a href="{{ route('tenant.services.export.excel') }}" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold" style="font-size: 0.85rem; border-radius: 8px;">
                <i class="bi bi-file-earmark-excel text-success"></i>
                <span>{{ __('messages.export_excel') }}</span>
            </a>
            <a href="{{ route('tenant.services.export.pdf') }}" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold" style="font-size: 0.85rem; border-radius: 8px;">
                <i class="bi bi-file-earmark-pdf text-danger"></i>
                <span>{{ __('messages.export_pdf') }}</span>
            </a>
            <a href="{{ route('tenant.services.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
                <i class="bi bi-plus-lg"></i>
                <span>{{ __('messages.add_service') }}</span>
            </a>
        </div>
    </div>
</div>

<!-- Stat Cards -->
<div class="row row-cols-1 row-cols-sm-2 row-cols-md-4 g-3 mb-4">
    <div class="col">
        <div class="sf-stat-card">
            <div class="sf-icon-box sf-icon-blue">
                <i class="bi bi-sliders"></i>
            </div>
            <div>
                <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.total_services') }}</small>
                <h4 class="mb-0 fw-extrabold text-dark mt-1">{{ $totalServicesCount }}</h4>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="sf-stat-card">
            <div class="sf-icon-box sf-icon-green">
                <i class="bi bi-check2-circle"></i>
            </div>
            <div>
                <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.active') }}</small>
                <h4 class="mb-0 fw-extrabold text-dark mt-1">{{ $activeServicesCount }}</h4>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="sf-stat-card">
            <div class="sf-icon-box sf-icon-purple">
                <i class="bi bi-globe2"></i>
            </div>
            <div>
                <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.show_online') }}</small>
                <h4 class="mb-0 fw-extrabold text-dark mt-1">{{ $onlineServicesCount }}</h4>
            </div>
        </div>
    </div>
    <div class="col">
        <div class="sf-stat-card">
            <div class="sf-icon-box sf-icon-orange">
                <i class="bi bi-collection"></i>
            </div>
            <div>
                <small class="text-muted d-block text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.categories') }}</small>
                <h4 class="mb-0 fw-extrabold text-dark mt-1">{{ $categoriesCount }}</h4>
            </div>
        </div>
    </div>
</div>

<!-- Services Table Card -->
<div class="sr-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: #f8fafc;">
                <tr>
                    <th class="ps-4 py-3 text-muted text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.name') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.category') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.duration') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.service_price') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.labour_cost') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.estimated_margin') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.status') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.show_online') }}</th>
                    <th class="pe-4 py-3 text-muted text-uppercase small fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @php $previousCategoryId = null; $firstService = true; @endphp
                @forelse($services as $service)
                @if($firstService || $previousCategoryId !== $service->service_category_id)
                <tr class="table-light">
                    <th colspan="9" scope="rowgroup" class="ps-4 py-3">
                        <i class="bi bi-folder2-open text-primary me-2" aria-hidden="true"></i>{{ $service->category->name ?? __('messages.general') }}
                    </th>
                </tr>
                @endif
                @php
                    $firstService = false;
                    $previousCategoryId = $service->service_category_id;
                    $srvPrice = (float) ($service->price ?? $service->cost ?? 0);
                    $srvLabour = (float) ($service->cost ?? 0);
                    $srvMargin = $srvPrice - $srvLabour;
                @endphp
                <tr>
                    <td class="ps-4 py-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="sf-icon-box sf-icon-blue" style="width: 38px; height: 38px; font-size: 1rem;">
                                <i class="bi bi-tools"></i>
                            </div>
                            <span class="fw-bold text-dark">{{ $service->name }}</span>
                        </div>
                    </td>
                    <td class="py-3">
                        <span class="badge bg-light text-secondary border fw-semibold px-2.5 py-1 rounded-2">
                            {{ $service->category->name ?? __('messages.general') }}
                        </span>
                    </td>
                    <td class="py-3 text-muted fw-medium">
                        <i class="bi bi-clock me-1"></i>{{ $service->readable_duration }}
                    </td>
                    <td class="py-3 text-end fw-bold" style="color: #1264f4;">
                        {{ number_format($srvPrice, 2) }} <small class="text-muted">{{ $currency }}</small>
                    </td>
                    <td class="py-3 text-end fw-semibold text-secondary">
                        {{ number_format($srvLabour, 2) }} <small class="text-muted">{{ $currency }}</small>
                    </td>
                    <td class="py-3 text-end">
                        <span class="badge {{ $srvMargin >= 0 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }} fw-bold px-2.5 py-1 rounded-2">
                            {{ $srvMargin >= 0 ? '+' : '' }}{{ number_format($srvMargin, 2) }} {{ $currency }}
                        </span>
                    </td>
                    <td class="py-3 text-center">
                        <span class="{{ $service->status ? 'sr-badge-active' : 'sr-badge-inactive' }}">
                            {{ $service->status ? __('messages.active_status') : __('messages.inactive_status') }}
                        </span>
                    </td>
                    <td class="py-3 text-center">
                        <div class="form-check form-switch d-flex justify-content-center m-0 p-0">
                            <input class="form-check-input toggle-online-btn" style="cursor: pointer;" type="checkbox" data-service-id="{{ $service->id }}" {{ $service->is_online_visible ? 'checked' : '' }}>
                        </div>
                    </td>
                    <td class="pe-4 py-3 text-end">
                        <div class="d-inline-flex align-items-center gap-1">
                            <a href="{{ route('tenant.services.edit', $service->id) }}" class="btn btn-sm btn-light border text-primary" title="{{ __('messages.edit') }}">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            <form action="{{ route('tenant.services.destroy', $service->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('messages.delete_service_confirm') }}')">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="{{ __('messages.delete') }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                        {{ __('messages.no_services_found') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($services->hasPages())
    <div class="p-3 border-top">
        {{ $services->links() }}
    </div>
    @endif
</div>

<!-- Import Modal -->
<div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            <form action="{{ route('tenant.services.import') }}" method="POST" enctype="multipart/form-data">
                @csrf
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="importModalLabel">Import Services</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="mb-4 text-center">
                        <i class="bi bi-file-earmark-excel fs-1 text-success mb-2 d-block"></i>
                        <p class="text-muted small">Upload an Excel or CSV file containing your services.</p>
                        <a href="{{ route('tenant.services.import.template') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                            <i class="bi bi-download me-1"></i> {{ __('messages.download_template') }}
                        </a>
                    </div>
                    
                    @if($branches->count() === 1)
                        <input type="hidden" name="branch_id" id="import_branch_id" value="{{ $branches->first()->id }}">
                    @else
                        <div class="mb-4">
                            <label for="import_branch_id" class="form-label fw-semibold">Target Branch</label>
                            <select name="branch_id" id="import_branch_id" class="form-select rounded-3">
                                <option value="">{{ __('messages.all_branches') }}</option>
                                @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endif

                    <div class="mb-3">
                        <label for="import_file" class="form-label fw-semibold">Choose File <span class="text-danger">*</span></label>
                        <input type="file" name="file" id="import_file" class="form-control rounded-3" accept=".xlsx,.xls,.csv" required>
                        <div class="form-text text-muted small mt-1">Formats: .xlsx, .xls, .csv (Max 10MB)</div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 justify-content-end">
                    <button type="button" class="btn btn-light border px-4 py-2 rounded-3" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-primary px-4 py-2 rounded-3 text-white" style="background-color: #1264f4;">
                        <i class="bi bi-upload me-1"></i> Import Services
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const toggleButtons = document.querySelectorAll('.toggle-online-btn');
        
        toggleButtons.forEach(button => {
            button.addEventListener('change', async function() {
                const serviceId = this.getAttribute('data-service-id');
                const isChecked = this.checked;
                const originalState = !isChecked;
                
                try {
                    const response = await fetch(`/tenant/services/${serviceId}/toggle-online`, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-TOKEN': '{{ csrf_token() }}'
                        }
                    });
                    
                    const data = await response.json();
                    
                    if (!response.ok || !data.success) {
                        throw new Error(data.message || 'Ilishindwa kuhuisha');
                    }
                } catch (error) {
                    console.error('Error:', error);
                    this.checked = originalState;
                    alert('Imeshindwa kubadilisha. Tafadhali jaribu tena. (' + error.message + ')');
                }
            });
        });
    });
</script>
@endpush