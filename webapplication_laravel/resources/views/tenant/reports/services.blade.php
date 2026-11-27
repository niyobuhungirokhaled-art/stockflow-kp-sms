@extends('layouts.business')

@section('title', __('messages.service_report'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h3 class="mb-1 text-primary fw-bold">{{ __('messages.service_report') }}</h3>
                        <p class="text-muted mb-0">Overview of service performance and revenue.</p>
                    </div>

                    <div class="d-flex align-items-center gap-2 flex-wrap">
                        <form action="{{ route('tenant.reports.services') }}" method="GET" class="d-flex gap-2 flex-wrap">
                            <select name="branch_id" class="form-select form-select-sm" style="width: auto;">
                                <option value="">{{ __('messages.all_branches') }}</option>
                                @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ ($filters['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            <select name="date_range" class="form-select form-select-sm" style="width: auto;">
                                <option value="today" {{ ($filters['date_range'] ?? '') == 'today' ? 'selected' : '' }}>Today</option>
                                <option value="this_month" {{ ($filters['date_range'] ?? '') == 'this_month' ? 'selected' : '' }}>This Month</option>
                                <option value="all" {{ ($filters['date_range'] ?? '') == 'all' ? 'selected' : '' }}>All Time</option>
                            </select>
                            <button type="submit" class="btn btn-primary btn-sm px-4">
                                <i class="fas fa-filter me-1"></i> Filter
                            </button>
                        </form>
                        <div class="vr mx-2"></div>
                        <a href="{{ route('tenant.reports.services.export-excel', $filters) }}" class="btn btn-outline-success btn-sm px-3">
                            <i class="fas fa-file-excel me-1"></i> Excel
                        </a>
                        <a href="{{ route('tenant.reports.services.export-pdf', $filters) }}" class="btn btn-outline-danger btn-sm px-3">
                            <i class="fas fa-file-pdf me-1"></i> PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row mb-4">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 text-white h-100" style="background: linear-gradient(135deg, #4f46e5 0%, #312e81 100%); position: relative; overflow: hidden;">
            <div style="position: absolute; top: -20px; right: -20px; opacity: 0.1;"><i class="fas fa-layer-group" style="font-size: 100px;"></i></div>
            <div class="card-body p-4 position-relative z-1 d-flex flex-column justify-content-between">
                <div class="mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 48px; height: 48px; background: rgba(255,255,255,0.2);">
                        <i class="fas fa-clipboard-list fs-5"></i>
                    </div>
                </div>
                <div>
                    <h6 class="text-uppercase mb-1 opacity-75 fw-bold" style="letter-spacing: 1px; font-size: 0.75rem;">Total Transactions</h6>
                    <h2 class="mb-0 fw-black fs-1" style="font-weight: 800;">{{ number_format($summary['total_count']) }}</h2>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 text-white h-100" style="background: linear-gradient(135deg, #0284c7 0%, #0369a1 100%); position: relative; overflow: hidden;">
            <div style="position: absolute; top: -20px; right: -20px; opacity: 0.1;"><i class="fas fa-chart-pie" style="font-size: 100px;"></i></div>
            <div class="card-body p-4 position-relative z-1 d-flex flex-column justify-content-between">
                <div class="mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 48px; height: 48px; background: rgba(255,255,255,0.2);">
                        <i class="fas fa-money-bill-wave fs-5"></i>
                    </div>
                </div>
                <div>
                    <h6 class="text-uppercase mb-1 opacity-75 fw-bold" style="letter-spacing: 1px; font-size: 0.75rem;">Total Revenue</h6>
                    <h2 class="mb-0 fw-black fs-2" style="font-weight: 800;">{{ number_format($summary['total_revenue'], 2) }}</h2>
                    <small class="opacity-75">{{ business_setting('currency', 'TZS') }}</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 text-white h-100" style="background: linear-gradient(135deg, #10b981 0%, #047857 100%); position: relative; overflow: hidden;">
            <div style="position: absolute; top: -20px; right: -20px; opacity: 0.1;"><i class="fas fa-check-double" style="font-size: 100px;"></i></div>
            <div class="card-body p-4 position-relative z-1 d-flex flex-column justify-content-between">
                <div class="mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 48px; height: 48px; background: rgba(255,255,255,0.2);">
                        <i class="fas fa-hand-holding-usd fs-5"></i>
                    </div>
                </div>
                <div>
                    <h6 class="text-uppercase mb-1 opacity-75 fw-bold" style="letter-spacing: 1px; font-size: 0.75rem;">Amount Paid</h6>
                    <h2 class="mb-0 fw-black fs-2" style="font-weight: 800;">{{ number_format($summary['total_paid'], 2) }}</h2>
                    <small class="opacity-75">{{ business_setting('currency', 'TZS') }}</small>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm rounded-4 text-white h-100" style="background: linear-gradient(135deg, #f43f5e 0%, #be123c 100%); position: relative; overflow: hidden;">
            <div style="position: absolute; top: -20px; right: -20px; opacity: 0.1;"><i class="fas fa-exclamation-circle" style="font-size: 100px;"></i></div>
            <div class="card-body p-4 position-relative z-1 d-flex flex-column justify-content-between">
                <div class="mb-3">
                    <div class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 48px; height: 48px; background: rgba(255,255,255,0.2);">
                        <i class="fas fa-file-invoice-dollar fs-5"></i>
                    </div>
                </div>
                <div>
                    <h6 class="text-uppercase mb-1 opacity-75 fw-bold" style="letter-spacing: 1px; font-size: 0.75rem;">Amount Due</h6>
                    <h2 class="mb-0 fw-black fs-2" style="font-weight: 800;">{{ number_format($summary['total_due'], 2) }}</h2>
                    <small class="opacity-75">{{ business_setting('currency', 'TZS') }}</small>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-5">
        <div class="card border-0 shadow-sm rounded-4 mb-4">
            <div class="card-header bg-white border-0 p-4 pb-0 rounded-top-4">
                <h5 class="mb-0 fw-bold text-slate-800"><i class="fas fa-chart-bar text-primary me-2"></i> Revenue by Service</h5>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-slate-500 text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">
                            <tr>
                                <th class="border-0 rounded-start-2">Service</th>
                                <th class="text-center border-0">Volume</th>
                                <th class="text-end border-0 rounded-end-2">Revenue</th>
                            </tr>
                        </thead>
                        <tbody class="border-top-0">
                            @foreach($serviceBreakdown as $id => $data)
                            <tr>
                                <td class="fw-semibold text-slate-700 py-3">{{ $data['name'] }}</td>
                                <td class="text-center py-3">
                                    <span class="badge bg-slate-100 text-slate-600 rounded-pill px-2">{{ $data['count'] }}</span>
                                </td>
                                <td class="text-end fw-bold text-slate-800 py-3">
                                    {{ number_format($data['revenue'], 2) }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-7">
        <div class="card border-0 shadow-sm rounded-4">
            <div class="card-header bg-white border-0 p-4 pb-0 rounded-top-4">
                <h5 class="mb-0 fw-bold text-slate-800"><i class="fas fa-history text-info me-2"></i> Recent Activity</h5>
            </div>
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light text-slate-500 text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">
                            <tr>
                                <th class="border-0 rounded-start-2">Date</th>
                                <th class="border-0">Service</th>
                                <th class="border-0">Customer</th>
                                <th class="border-0 text-center">Status</th>
                                <th class="text-end border-0 rounded-end-2">Total</th>
                            </tr>
                        </thead>
                        <tbody class="border-top-0">
                            @foreach($records->take(10) as $record)
                            <tr style="cursor: pointer; transition: all 0.2s ease;" onclick="window.location='{{ route('tenant.service-requests.show', $record->id) }}'" class="position-relative" onmouseover="this.style.backgroundColor='#f8fafc'" onmouseout="this.style.backgroundColor='transparent'">
                                <td class="py-3 text-slate-500 small">{{ $record->requested_date->format('d M, Y') }}</td>
                                <td class="py-3 fw-bold text-slate-800 text-primary-hover">{{ $record->service->name }}</td>
                                <td class="py-3">
                                    <div class="d-flex align-items-center">
                                        <div class="rounded-circle bg-slate-100 text-slate-500 d-flex justify-content-center align-items-center me-2 fw-bold" style="width: 28px; height: 28px; font-size: 11px;">
                                            {{ substr($record->customer->name ?? 'G', 0, 1) }}
                                        </div>
                                        <span class="text-slate-600 small">{{ $record->customer->name ?? 'Guest' }}</span>
                                    </div>
                                </td>
                                <td class="py-3 text-center">
                                    @if($record->payment_status === 'paid')
                                    <span class="badge bg-success-soft text-success rounded-pill px-2" style="background-color: #dcfce7; color: #15803d;"><i class="fas fa-check-circle me-1"></i>Paid</span>
                                    @elseif($record->payment_status === 'partial')
                                    <span class="badge bg-info-soft text-info rounded-pill px-2" style="background-color: #cffafe; color: #0369a1;"><i class="fas fa-adjust me-1"></i>Partial</span>
                                    @else
                                    <span class="badge bg-danger-soft text-danger rounded-pill px-2" style="background-color: #fee2e2; color: #b91c1c;"><i class="fas fa-exclamation-circle me-1"></i>Due</span>
                                    @endif
                                </td>
                                <td class="text-end fw-black text-primary py-3">
                                    {{ number_format($record->total_billed_amount, 2) }}
                                    <i class="fas fa-chevron-right ms-2 text-slate-300 small"></i>
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection