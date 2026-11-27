@extends('layouts.business')

@section('title', __('messages.service_records'))

@section('content')
<style>
    .sr-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04);
        overflow: hidden;
    }
    .sf-icon-box {
        width: 40px;
        height: 40px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        font-size: 1.1rem;
        color: #1264f4;
        background: #f0f6ff;
        flex-shrink: 0;
    }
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
    html[data-bs-theme="dark"] .bg-light {
        background-color: #0e172e !important;
    }
    html[data-bs-theme="dark"] .form-control,
    html[data-bs-theme="dark"] .form-select {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
</style>

<!-- Header Card -->
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.service_records') }}</h3>
            <div class="d-flex align-items-center gap-1 text-muted small">
                <span class="badge bg-primary-soft text-primary px-2.5 py-1 fw-bold rounded-2" style="background: #edf4ff; color: #1264f4;">{{ __('messages.dashboard') }}</span>
                <i class="bi bi-chevron-right text-muted" style="font-size: 10px;"></i>
                <span>{{ __('messages.manage_service_records') }}</span>
            </div>
        </div>
        <a href="{{ route('tenant.service-records.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
            <i class="bi bi-plus-lg"></i>
            <span>{{ __('messages.add_service_record') }}</span>
        </a>
    </div>
</div>

<!-- Filter Card -->
<div class="card border-0 shadow-sm rounded-3 mb-4">
    <div class="card-body p-3">
        <form action="{{ route('tenant.service-records.index') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-lg-3 col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-light border-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="service_name" class="form-control bg-light border-0 shadow-none" value="{{ request('service_name') }}" placeholder="{{ __('messages.search_service_name_placeholder') }}" style="font-size: 0.85rem;">
                </div>
            </div>

            <div class="col-lg-4 col-md-5">
                <div class="input-group">
                    <span class="input-group-text bg-light border-0 small fw-bold text-muted">{{ __('messages.from') }}</span>
                    <input type="date" name="start_date" class="form-control bg-light border-0 shadow-none" value="{{ request('start_date') }}" style="font-size: 0.85rem;">
                    <span class="input-group-text bg-light border-0 small fw-bold text-muted">{{ __('messages.to') }}</span>
                    <input type="date" name="end_date" class="form-control bg-light border-0 shadow-none" value="{{ request('end_date') }}" style="font-size: 0.85rem;">
                </div>
            </div>

            <div class="col-lg-1 col-md-3">
                <select name="month" class="form-select bg-light border-0 shadow-none" style="font-weight: 500; font-size: 0.85rem;">
                    <option value="">{{ __('messages.month') }}</option>
                    @foreach(range(1, 12) as $m)
                    <option value="{{ $m }}" {{ request('month') == $m ? 'selected' : '' }}>
                        {{ date('M', mktime(0, 0, 0, $m, 1)) }}
                    </option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-2 col-md-3">
                <select name="category_id" class="form-select bg-light border-0 shadow-none" style="font-weight: 500; font-size: 0.85rem;">
                    <option value="">{{ __('messages.all_categories') }}</option>
                    @foreach($categories as $category)
                    <option value="{{ $category->id }}" {{ request('category_id') == $category->id ? 'selected' : '' }}>{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-lg-2 ms-auto text-end d-flex gap-2">
                <a href="{{ route('tenant.service-records.index') }}" class="btn btn-outline-secondary px-3 py-2 border-0 bg-light" title="{{ __('messages.reset_filters') }}">
                    <i class="bi bi-arrow-counterclockwise"></i>
                </a>
                <button type="submit" class="btn btn-primary flex-grow-1 border-0 shadow-sm fw-bold px-3 py-2" style="background-color: #1264f4; border-radius: 8px; font-size: 0.85rem;">
                    {{ __('messages.apply') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Table Section -->
<div class="sr-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: #f8fafc;">
                <tr>
                    <th class="ps-4 py-3 text-muted text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.service_details') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.customer_info') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.duration') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.verification') }}</th>
                    <th class="pe-4 py-3 text-muted text-uppercase small fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.manage') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($records as $record)
                <tr>
                    <td class="ps-4 py-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="sf-icon-box">
                                <i class="bi bi-journal-check"></i>
                            </div>
                            <div>
                                <div class="fw-bold text-dark">{{ $record->service->name ?? __('messages.unknown') }}</div>
                                <small class="text-muted">#{{ $record->record_no }} • {{ $record->started_at ? \Carbon\Carbon::parse($record->started_at)->format('d M, Y') : '' }}</small>
                            </div>
                        </div>
                    </td>
                    <td class="py-3">
                        <div class="d-flex align-items-center gap-2">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold" style="width: 32px; height: 32px; background-color: #f1f5f9; font-size: 12px; color: #64748b;">
                                {{ substr($record->customer->name ?? 'G', 0, 1) }}
                            </div>
                            <div>
                                <div class="fw-semibold text-dark">{{ $record->customer->name ?? __('messages.guest_user') }}</div>
                                <small class="text-muted"><i class="bi bi-wrench me-1"></i>{{ $record->technician->name ?? __('messages.system') }}</small>
                            </div>
                        </div>
                    </td>
                    <td class="py-3 text-center">
                        <span class="fw-semibold text-dark">{{ $record->formatted_duration }}</span>
                    </td>
                    <td class="py-3 text-end">
                        @if($record->isVerified())
                        <span class="badge px-2.5 py-1 fw-semibold" style="background-color: #dcfce7; color: #15803d; font-size: 11px; border-radius: 6px;">
                            <i class="bi bi-check-circle-fill me-1"></i> {{ __('messages.verified') }}
                        </span>
                        @else
                        <span class="badge px-2.5 py-1 fw-semibold" style="background-color: #fef3c7; color: #b45309; font-size: 11px; border-radius: 6px;">
                            <i class="bi bi-clock me-1"></i> {{ __('messages.unverified') }}
                        </span>
                        @endif
                    </td>
                    <td class="pe-4 py-3 text-end">
                        <div class="d-inline-flex align-items-center gap-1">
                            @if(!$record->isVerified())
                            <form action="{{ route('tenant.service-records.verify', $record->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('messages.confirm_verify_record') }}')">
                                @csrf
                                <button type="submit" class="btn btn-sm btn-light border text-success" title="{{ __('messages.verify') }}">
                                    <i class="bi bi-check2-all"></i>
                                </button>
                            </form>
                            @endif
                            <a href="{{ route('tenant.service-records.edit', $record->id) }}" class="btn btn-sm btn-light border text-primary" title="{{ __('messages.edit') }}">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            <form action="{{ route('tenant.service-records.destroy', $record->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('messages.archive_record_confirm') }}')">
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
                    <td colspan="5" class="py-5 text-center text-muted">
                        <i class="bi bi-journal-x fs-1 d-block mb-2 opacity-50"></i>
                        <h6 class="fw-bold text-dark mb-1">{{ __('messages.no_matching_records') }}</h6>
                        <p class="small text-muted mb-3">{{ __('messages.no_matching_service_records_help') }}</p>
                        <a href="{{ route('tenant.service-records.index') }}" class="btn btn-sm btn-light border px-3">{{ __('messages.clear_all_filters') }}</a>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($records->hasPages())
    <div class="p-3 border-top d-flex align-items-center justify-content-between flex-wrap gap-2">
        <div class="text-muted small">
            {{ __('messages.showing') }} <strong>{{ $records->firstItem() }}</strong> - <strong>{{ $records->lastItem() }}</strong> {{ __('messages.of') }} <strong>{{ $records->total() }}</strong>
        </div>
        <div>
            {{ $records->links('pagination::bootstrap-5') }}
        </div>
    </div>
    @endif
</div>
@endsection