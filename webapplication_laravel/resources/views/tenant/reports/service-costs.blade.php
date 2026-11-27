@extends('layouts.business')

@section('title', __('messages.service_costs') ?? 'Service Costs Breakdown')

@section('content')
<div class="container-fluid px-4 py-5" style="background-color: #f8fafc; min-height: 100vh;">
    <!-- Header Section -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h1 class="fw-black text-slate-900 mb-1" style="font-weight: 800; letter-spacing: -1px; color: #0f172a;">{{ __('messages.service_costs') ?? 'Service Costs Breakdown' }}</h1>
            <p class="text-slate-500 mb-0">{{ __('service_reports.consumables_only') }}</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.reports.profit') }}" class="btn btn-outline-secondary bg-white shadow-sm border-0 rounded-pill px-4">
                <i class="fas fa-arrow-left me-2"></i> Back to Profit Report
            </a>
        </div>
    </div>

    <!-- Summary Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm rounded-4 text-white h-100" style="background: linear-gradient(135deg, #f43f5e 0%, #be123c 100%); position: relative; overflow: hidden;">
                <div style="position: absolute; top: -20px; right: -20px; opacity: 0.1;"><i class="fas fa-tools" style="font-size: 100px;"></i></div>
                <div class="card-body p-4 position-relative z-1 d-flex flex-column justify-content-between">
                    <div class="mb-3">
                        <div class="d-inline-flex align-items-center justify-content-center rounded-circle" style="width: 48px; height: 48px; background: rgba(255,255,255,0.2);">
                            <i class="fas fa-file-invoice-dollar fs-5"></i>
                        </div>
                    </div>
                    <div>
                        <h6 class="text-uppercase mb-1 opacity-75 fw-bold" style="letter-spacing: 1px; font-size: 0.75rem;">Total Material Costs</h6>
                        <h2 class="mb-0 fw-black fs-2" style="font-weight: 800;">{{ number_format($totalCost, 2) }}</h2>
                        <small class="opacity-75">{{ business_setting('currency', 'TZS') }}</small>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-8">
            <div class="card border-0 shadow-sm rounded-4 h-100">
                <div class="card-body p-4 d-flex align-items-center">
                    <div>
                        <h5 class="fw-bold text-slate-800 mb-2"><i class="fas fa-filter text-primary me-2"></i> Current Filters</h5>
                        <p class="text-slate-500 mb-0">
                            <strong>Time Period:</strong> 
                            @if(($filters['date_range'] ?? '') == 'custom')
                                {{ $filters['from_date'] ?? 'Any' }} to {{ $filters['to_date'] ?? 'Any' }}
                            @else
                                {{ ucfirst(str_replace('_', ' ', $filters['date_range'] ?? 'today')) }}
                            @endif
                            <br>
                            <strong>Branch:</strong> {{ empty($filters['branch_id']) ? 'All Branches' : $branches->firstWhere('id', $filters['branch_id'])->name ?? 'N/A' }}
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Materials Table -->
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-header bg-white border-0 p-4 pb-0 rounded-top-4">
            <h5 class="mb-0 fw-bold text-slate-800"><i class="fas fa-list text-info me-2"></i> Consumed Materials Details</h5>
        </div>
        <div class="card-body p-4">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="bg-light text-slate-500 text-uppercase" style="font-size: 0.75rem; letter-spacing: 1px;">
                        <tr>
                            <th class="border-0 rounded-start-2">Date</th>
                            <th class="border-0">Service Request</th>
                            <th class="border-0">Service Name</th>
                            <th class="border-0">Material / Tool</th>
                            <th class="border-0 text-center">Qty Used</th>
                            <th class="border-0 text-end">Unit Cost</th>
                            <th class="text-end border-0 rounded-end-2">Total Cost</th>
                        </tr>
                    </thead>
                    <tbody class="border-top-0">
                        @forelse($materials as $item)
                        <tr>
                            <td class="py-3 text-slate-500 small">{{ \Carbon\Carbon::parse($item->date)->format('d M, Y') }}</td>
                            <td class="py-3 fw-bold text-slate-800">#{{ $item->request_number }}</td>
                            <td class="py-3 text-primary">{{ $item->service_name }}</td>
                            <td class="py-3 fw-semibold">{{ $item->tool_name }}</td>
                            <td class="py-3 text-center">
                                <span class="badge bg-slate-100 text-dark rounded-pill px-3 fw-bold" style="color: black !important;">{{ $item->quantity }}</span>
                            </td>
                            <td class="text-end text-slate-600 py-3">
                                {{ number_format($item->cost_price, 2) }}
                            </td>
                            <td class="text-end fw-black text-danger py-3">
                                {{ number_format($item->total_cost, 2) }}
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="7" class="text-center py-5 text-muted">
                                <div class="mb-3"><i class="fas fa-box-open fs-1 text-slate-300"></i></div>
                                No materials were consumed in this period.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
