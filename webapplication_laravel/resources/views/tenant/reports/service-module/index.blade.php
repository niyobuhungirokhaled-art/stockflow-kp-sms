@extends('layouts.business')
@section('title', __('service_reports.title'))
@section('content')
<div class="service-report-page">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <h4 class="fw-bold mb-0">{{ __('service_reports.title') }}</h4>
        @if($available)
            <div class="d-flex gap-2">
                @foreach(['csv', 'pdf'] as $format)
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('tenant.reports.service-module', array_merge($filters, ['report' => $type, 'export' => $format])) }}">{{ strtoupper($format) }}</a>
                @endforeach
            </div>
        @endif
    </div>

    @if($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('tenant.reports.service-module') }}" class="card shadow-none mb-3">
        <div class="card-body p-3">
            <div class="row g-3 align-items-end">
                <div class="col-sm-6 col-xl-3">
                    <label for="report-type" class="form-label small mb-1">{{ __('service_reports.report') }}</label>
                    <select name="report" id="report-type" class="form-select form-select-sm" onchange="if (this.form.elements.status) this.form.elements.status.disabled = true; this.form.requestSubmit();">
                        @foreach(\App\Services\Tenant\Reports\ServiceModuleReportService::TYPES as $reportType)
                            <option value="{{ $reportType }}" @selected($type === $reportType)>{{ __('service_reports.types.'.$reportType) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-sm-6 col-xl-3">
                    <label for="report-branch" class="form-label small mb-1">{{ __('service_reports.branch') }}</label>
                    <select name="branch_id" id="report-branch" class="form-select form-select-sm">
                        @if(auth()->user()->isBusinessOwner())
                            <option value="">{{ __('service_reports.all_branches') }}</option>
                        @endif
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected(($filters['branch_id'] ?? '') == $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                @foreach(['start_date', 'end_date'] as $dateField)
                    <div class="col-6 col-xl-2">
                        <label for="{{ $dateField }}" class="form-label small mb-1">{{ __('service_reports.'.$dateField) }}</label>
                        <input class="form-control form-control-sm" id="{{ $dateField }}" type="date" name="{{ $dateField }}" value="{{ $filters[$dateField] ?? '' }}">
                    </div>
                @endforeach
                @if($statuses)
                    <div class="col-sm-6 col-xl-2">
                        <label for="report-status" class="form-label small mb-1">{{ __('service_reports.status') }}</label>
                        <select class="form-select form-select-sm" id="report-status" name="status">
                            <option value="">{{ __('service_reports.all') }}</option>
                            @foreach($statuses as $status)
                                <option value="{{ $status }}" @selected(($filters['status'] ?? '') === $status)>{{ __('service_reports.statuses.'.$status) }}</option>
                            @endforeach
                        </select>
                    </div>
                @endif
                <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
                    <button type="submit" class="btn btn-sm btn-primary">{{ __('service_reports.filter') }}</button>
                    <a class="btn btn-sm btn-outline-secondary" href="{{ route('tenant.reports.service-module', ['report' => $type]) }}">{{ __('service_reports.reset') }}</a>
                </div>
            </div>
        </div>
    </form>
    <details class="small text-muted mb-4">
        <summary>{{ __('service_reports.date_help') }}</summary>
        <p class="mt-2 mb-0">{{ __('service_reports.date_note') }}</p>
    </details>

    @unless($available)
        <div class="alert alert-info">{{ __('service_reports.commissions_unavailable') }}</div>
    @else
        <div class="row g-3 mb-4">
            <div class="col-6 col-lg">
                <div class="card shadow-none h-100">
                    <div class="card-body p-3">
                        <div class="text-muted small mb-1">{{ __('service_reports.count') }}</div>
                        <div class="fs-5 fw-semibold">{{ number_format($count) }}</div>
                    </div>
                </div>
            </div>
            @foreach($totals as $key => $value)
                <div class="col-6 col-lg">
                    <div class="card shadow-none h-100">
                        <div class="card-body p-3">
                            <div class="text-muted small mb-1">{{ __('service_reports.'.$key) }}</div>
                            <div class="fs-5 fw-semibold text-break">{{ number_format($value, 2) }}</div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>
        <div class="card shadow-none">
            <div class="card-body p-3 border-bottom">
                <h6 class="fw-semibold mb-0">{{ __('service_reports.types.'.$type) }}</h6>
            </div>
            <div class="table-responsive">
                @include('tenant.reports.service-module.table')
            </div>
        </div>
        <div class="mt-3">{{ $rows->links() }}</div>
    @endunless
</div>
<style>
    .service-report-page .card { border-radius: 8px; }
    .service-report-page .table { font-size: .875rem; }
    .service-report-page .table th { font-size: .75rem; font-weight: 600; color: var(--bs-secondary-color, #64748b); white-space: nowrap; }
    .service-report-page .table th, .service-report-page .table td { padding: .85rem 1rem; }
    .service-report-page .fw-semibold { font-variant-numeric: tabular-nums; }
    .service-report-page summary { cursor: pointer; }
</style>
@endsection
