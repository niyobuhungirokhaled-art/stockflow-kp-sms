@extends('layouts.business')

@section('title', __('messages.expense_report'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <div>
                        <h3 class="mb-1">{{ __('messages.expense_analysis') }}</h3>
                        <p class="text-muted mb-0 small">{{ __('messages.track_optimize_costs') }}</p>
                    </div>
                    <form action="{{ route('tenant.reports.expenses') }}" method="GET" class="d-flex gap-2">
                        <select name="date_range" class="form-select border-0 bg-light rounded-pill px-3 shadow-none" onchange="this.form.submit()">
                            <option value="today" {{ ($filters['date_range'] ?? '') == 'today' ? 'selected' : '' }}>{{ __('messages.today') ?? 'Today' }}</option>
                            <option value="this_week" {{ ($filters['date_range'] ?? '') == 'this_week' ? 'selected' : '' }}>{{ __('messages.this_week') ?? 'This Week' }}</option>
                            <option value="this_month" {{ ($filters['date_range'] ?? '') == 'this_month' ? 'selected' : '' }}>{{ __('messages.this_month') ?? 'This Month' }}</option>
                            <option value="last_month" {{ ($filters['date_range'] ?? '') == 'last_month' ? 'selected' : '' }}>{{ __('messages.last_month') ?? 'Last Month' }}</option>
                        </select>
                        @if(count($branches) > 1)
                        <select name="branch_id" class="form-select border-0 bg-light rounded-pill px-3 shadow-none" onchange="this.form.submit()">
                            <option value="">{{ __('messages.all_branches') }}</option>
                            @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ ($filters['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        @endif
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100 bg-danger text-white">
            <div class="card-body p-4 text-center d-flex flex-column justify-content-center">
                <div class="p-3 bg-white bg-opacity-25 rounded-circle mx-auto mb-3" style="width: 70px; height: 70px; display: flex; align-items: center; justify-content: center;">
                    <i class="fas fa-receipt fa-2x"></i>
                </div>
                <h6 class="text-uppercase small mb-2 opacity-75 fw-bold">{{ __('messages.total_expenses') }}</h6>
                <h2 class="mb-0 fw-bold">{{ number_format($summary['total_amount'], 2) }} {{ business_setting('currency', 'TZS') }}</h2>
                <div class="mt-3 small opacity-75">{{ __('messages.recorded_entries', ['count' => number_format($summary['count'])]) }}</div>
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white border-0 py-3">
                <h5 class="mb-0 fw-bold text-primary">{{ __('messages.expenses_by_category') }}</h5>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="bg-light">
                            <tr>
                                <th class="ps-4">{{ __('messages.category') }}</th>
                                <th class="text-center">{{ __('messages.items_count') }}</th>
                                <th class="text-end">{{ __('messages.total_amount') }}</th>
                                <th class="text-end pe-4" style="width: 200px;">{{ __('messages.weight') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($categoryBreakdown as $cat)
                            @php
                            $percentage = $summary['total_amount'] > 0 ? ($cat->total_amount / $summary['total_amount']) * 100 : 0;
                            @endphp
                            <tr>
                                <td class="ps-4 fw-bold">{{ $cat->category ?? 'General' }}</td>
                                <td class="text-center text-muted">{{ $cat->expense_count }}</td>
                                <td class="text-end fw-bold text-danger">{{ number_format($cat->total_amount, 2) }}</td>
                                <td class="text-end pe-4">
                                    <div class="d-flex align-items-center justify-content-end">
                                        <div class="progress flex-grow-1 me-2" style="height: 6px;">
                                            <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $percentage }}%"></div>
                                        </div>
                                        <small class="fw-bold text-muted" style="width: 40px;">{{ round($percentage) }}%</small>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="4" class="text-center py-5 text-muted">{{ __('messages.no_expense_data') }}</td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="card-footer bg-white border-0 py-4 text-center">
                <footer class="text-muted small">
                    {{ business_setting('receipt_footer', __('messages.cut_unnecessary_costs_is_the_fastest_way_to_increase_profit')) }}
                </footer>
            </div>
        </div>
    </div>
</div>
@endsection