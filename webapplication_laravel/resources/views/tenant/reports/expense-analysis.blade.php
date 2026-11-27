@extends('layouts.business')
@section('title', __('expense_analysis.title'))
@push('styles')
<style>
    .sf-content:has(.expense-analysis-page) { padding-top: 8px; }
    .sf-content:has(.expense-analysis-page) #reverb-top-pinned-notifications:empty { display: none; }
    .expense-analysis-header { display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem; }
    .expense-analysis-header a { flex-shrink: 0; }
    .expense-analysis-page .card, .expense-analysis-page .row > * { min-width: 0; }
    @media (max-width: 575.98px) {
        .expense-analysis-header { align-items: flex-start; gap: .75rem; }
        .expense-analysis-header h1 { font-size: 1.3rem; }
        .expense-analysis-header a { padding-top: .3rem; }
        .expense-analysis-page .card-body { padding: .85rem; }
        .expense-analysis-page .fs-4 { font-size: 1.2rem !important; overflow-wrap: anywhere; }
        .expense-analysis-page .table { min-width: 540px; }
        .expense-trend-readout { flex-wrap: wrap; }
    }
    .expense-chart-scroll { overflow-x: auto; overscroll-behavior-x: contain; }
    .expense-trend { display: flex; align-items: end; gap: .35rem; padding: .5rem .25rem 0; border-bottom: 1px solid var(--bs-border-color); background: repeating-linear-gradient(to top, transparent 0, transparent 48px, var(--bs-border-color) 49px, transparent 50px); }
    .expense-trend-item { flex: 1 0 38px; min-width: 38px; max-width: 75px; height: 220px; padding: 0; border: 0; background: transparent; color: inherit; display: flex; flex-direction: column; align-items: center; justify-content: end; cursor: pointer; }
    .expense-trend-item:focus-visible { outline: 2px solid #60a5fa; outline-offset: -2px; }
    .expense-trend-bar { width: 65%; max-width: 32px; background: #3b82f6; transition: background-color .15s, opacity .15s; }
    .expense-trend-item:hover .expense-trend-bar, .expense-trend-item:focus-visible .expense-trend-bar, .expense-trend-item.is-selected .expense-trend-bar { background: #14b8a6; }
    .expense-trend-item.is-peak .expense-trend-bar { background: #8b5cf6; }
    .expense-trend-item.is-peak.is-selected .expense-trend-bar, .expense-trend-item.is-peak:hover .expense-trend-bar { background: #14b8a6; }
    .expense-trend-label { color: var(--bs-secondary-color); font-size: .7rem; white-space: nowrap; padding: .45rem 0; }
    .expense-trend-readout { display: flex; justify-content: space-between; gap: .75rem; align-items: center; padding: .75rem 1rem; background: var(--bs-tertiary-bg); border-left: 3px solid #3b82f6; }
    .expense-category-track { height: 9px; background: var(--bs-secondary-bg); }
    .expense-category-fill { height: 100%; background: #2563eb; }
    .expense-category-row + .expense-category-row { border-top: 1px solid var(--bs-border-color); }
</style>
@endpush
@section('content')
<div class="expense-analysis-page">
    <header class="expense-analysis-header">
        <a href="{{ route('tenant.reports.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('expense_analysis.back') }}</a>
        <div>
            <h1 class="h3 fw-bold mb-1">{{ __('expense_analysis.title') }}</h1>
            <p class="text-muted mb-0">{{ __('expense_analysis.subtitle') }}</p>
        </div>
    </header>
    <form method="GET" action="{{ route('tenant.reports.expense-analysis') }}" class="card card-body mb-4">
        <div class="row g-3 align-items-end">
            <div class="col-sm-6 col-lg-3"><label for="expense-from" class="form-label">{{ __('expense_analysis.from') }}</label><input id="expense-from" type="date" name="from" value="{{ old('from', $from) }}" class="form-control" required></div>
            <div class="col-sm-6 col-lg-3"><label for="expense-to" class="form-label">{{ __('expense_analysis.to') }}</label><input id="expense-to" type="date" name="to" value="{{ old('to', $to) }}" class="form-control" required></div>
            <div class="col-sm-6 col-lg-3"><label for="expense-branch" class="form-label">{{ __('expense_analysis.branch') }}</label><select id="expense-branch" name="branch_id" class="form-select"><option value="">{{ __('expense_analysis.all_branches') }}</option>@foreach($branches as $branch)<option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>@endforeach</select></div>
            <div class="col-sm-6 col-lg-3 d-flex gap-2"><button class="btn btn-primary" type="submit">{{ __('expense_analysis.apply') }}</button><a class="btn btn-outline-secondary" href="{{ route('tenant.reports.expense-analysis') }}">{{ __('expense_analysis.reset') }}</a></div>
        </div>
        @if($errors->any())<div class="text-danger mt-2" role="alert">{{ $errors->first() }}</div>@endif
    </form>
    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card card-body h-100"><span class="text-muted small">{{ __('expense_analysis.total') }}</span><strong class="fs-4">{{ number_format($total, 2) }} {{ business_setting('currency', 'TZS') }}</strong></div></div>
        <div class="col-md-4"><div class="card card-body h-100"><span class="text-muted small">{{ __('expense_analysis.entries') }}</span><strong class="fs-4">{{ number_format($count) }}</strong><span class="small text-muted">{{ __('expense_analysis.average') }}: {{ number_format($count ? $total / $count : 0, 2) }} {{ business_setting('currency', 'TZS') }}</span></div></div>
        <div class="col-md-4"><div class="card card-body h-100"><span class="text-muted small">{{ __('expense_analysis.largest') }}</span><strong class="fs-5">{{ $count ? ($categories->first()?->category ?: __('expense_analysis.uncategorized')) : '—' }}</strong>@if($count && $total > 0)<span class="small text-muted">{{ __('expense_analysis.top_share', ['category' => $categories->first()->category ?: __('expense_analysis.uncategorized'), 'share' => number_format($categories->first()->total * 100 / $total, 1)]) }}</span>@endif</div></div>
    </div>
    @if($count)
    <div class="row g-3 mb-4">
        <div class="col-xl-7"><section class="card"><div class="card-header"><h2 class="h5 mb-1">{{ __('expense_analysis.trend') }}</h2><p class="small text-muted mb-0">{{ __($daily ? 'expense_analysis.daily_trend' : 'expense_analysis.monthly_trend') }}</p></div>
            <div class="card-body"><p class="small text-muted mb-3">{{ __('expense_analysis.interact_hint') }}</p>
                @if(!$daily && \Carbon\Carbon::parse($from)->startOfMonth()->diffInMonths(\Carbon\Carbon::parse($to)->startOfMonth()) > 36)<p class="small text-muted mb-0">{{ __('expense_analysis.trend_sparse') }}</p>@endif
                @php
                    $trendMax = max(0, (float) $trend->max());
                    $peakPeriod = $trend->search(fn ($value) => (float) $value === $trendMax);
                    $peakLabel = \Carbon\Carbon::parse($daily ? $peakPeriod : $peakPeriod.'-01')->translatedFormat($daily ? 'd M Y' : 'M Y');
                    $chartCurrency = business_setting('currency', 'TZS');
                @endphp
                <div class="expense-trend-readout mb-2" aria-live="polite"><div><div class="small text-muted">{{ __('expense_analysis.selected_period') }}</div><strong id="expense-trend-date">{{ $peakLabel }}</strong></div><strong id="expense-trend-amount">{{ number_format($trendMax, 2) }} {{ $chartCurrency }}</strong></div>
                <div class="small text-muted mb-2">{{ __('expense_analysis.peak') }}: <strong>{{ $peakLabel }}</strong> · {{ number_format($trendMax, 2) }} {{ $chartCurrency }}</div>
                <div class="expense-chart-scroll"><div class="expense-trend" role="group" aria-label="{{ __('expense_analysis.trend') }}">
                    @foreach($trend as $period => $amount)
                    @php $periodDate = \Carbon\Carbon::parse($daily ? $period : $period.'-01'); $periodLabel = $periodDate->translatedFormat($daily ? 'd M' : 'M Y'); $fullPeriodLabel = $periodDate->translatedFormat($daily ? 'd M Y' : 'M Y'); $displayAmount = number_format($amount, 2).' '.$chartCurrency; $barHeight = $trendMax > 0 ? max(0, min(100, $amount / $trendMax * 100)) : 0; @endphp
                    <button type="button" class="expense-trend-item {{ $period === $peakPeriod ? 'is-peak is-selected' : '' }}" data-period="{{ $fullPeriodLabel }}" data-amount="{{ $displayAmount }}" aria-pressed="{{ $period === $peakPeriod ? 'true' : 'false' }}" aria-label="{{ $fullPeriodLabel }}: {{ $displayAmount }}" title="{{ $fullPeriodLabel }}: {{ $displayAmount }}"><span class="expense-trend-bar" style="height: {{ $barHeight * 1.7 }}px" aria-hidden="true"></span><span class="expense-trend-label" aria-hidden="true">{{ $periodLabel }}</span></button>
                    @endforeach
                </div></div>
            </div></section></div>
        <div class="col-xl-5"><section class="card h-100"><div class="card-header"><h2 class="h5 mb-1">{{ __('expense_analysis.category_graph') }}</h2><p class="small text-muted mb-0">{{ __('expense_analysis.categories') }}</p></div><div class="card-body">
            @foreach($categories->take(6) as $category)
            @php $share = $total > 0 ? max(0, min(100, $category->total * 100 / $total)) : 0; @endphp
            <div class="expense-category-row py-2"><div class="d-flex justify-content-between gap-3 mb-1"><span class="fw-semibold">{{ $category->category ?: __('expense_analysis.uncategorized') }}</span><span class="text-nowrap">{{ number_format($share, 1) }}%</span></div><div class="expense-category-track" aria-hidden="true"><div class="expense-category-fill" style="width: {{ $share }}%"></div></div><div class="small text-muted mt-1">{{ number_format($category->total, 2) }} {{ business_setting('currency', 'TZS') }}</div></div>
            @endforeach
        </div></section></div>
    </div>
    @endif
    <div class="card mb-4"><div class="card-header"><h2 class="h5 mb-0">{{ __('expense_analysis.categories') }}</h2></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>{{ __('expense_analysis.category') }}</th><th class="text-end">{{ __('expense_analysis.amount') }}</th><th class="text-end">{{ __('expense_analysis.share') }}</th></tr></thead><tbody>
        @forelse($categories as $category)<tr><td>{{ $category->category ?: __('expense_analysis.uncategorized') }}</td><td class="text-end">{{ number_format($category->total, 2) }}</td><td class="text-end">{{ $total > 0 ? number_format($category->total * 100 / $total, 1) : '0.0' }}%</td></tr>@empty<tr><td colspan="3" class="text-center text-muted py-4">{{ __('expense_analysis.empty') }}</td></tr>@endforelse
    </tbody></table></div></div>
    <div class="card"><div class="card-header"><h2 class="h5 mb-0">{{ __('expense_analysis.recent') }}</h2><small class="text-muted">{{ __('expense_analysis.excluded') }}</small></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th>{{ __('expense_analysis.date') }}</th><th>{{ __('expense_analysis.description') }}</th><th>{{ __('expense_analysis.category') }}</th><th>{{ __('expense_analysis.branch') }}</th><th class="text-end">{{ __('expense_analysis.amount') }}</th></tr></thead><tbody>
        @forelse($expenses as $expense)<tr><td>{{ $expense->expense_date->format('d M Y') }}</td><td>{{ $expense->title }}</td><td>{{ $expense->category ?: __('expense_analysis.uncategorized') }}</td><td>{{ $expense->branch?->name ?? '—' }}</td><td class="text-end">{{ number_format($expense->amount, 2) }}</td></tr>@empty<tr><td colspan="5" class="text-center text-muted py-4">{{ __('expense_analysis.empty') }}</td></tr>@endforelse
    </tbody></table></div>@if($expenses->hasPages())<div class="card-footer">{{ $expenses->links() }}</div>@endif</div>
</div>
@endsection
@push('scripts')
<script>
    (() => {
        const chart = document.querySelector('.expense-trend');
        const date = document.getElementById('expense-trend-date');
        const amount = document.getElementById('expense-trend-amount');
        if (!chart || !date || !amount) return;
        let selected = chart.querySelector('.expense-trend-item.is-selected');
        const show = (button) => {
            if (!button) return;
            date.textContent = button.dataset.period;
            amount.textContent = button.dataset.amount;
        };
        chart.addEventListener('mouseover', (event) => show(event.target.closest('.expense-trend-item')));
        chart.addEventListener('focusin', (event) => show(event.target.closest('.expense-trend-item')));
        chart.addEventListener('mouseleave', () => show(selected));
        chart.addEventListener('focusout', (event) => {
            if (!chart.contains(event.relatedTarget)) show(selected);
        });
        chart.addEventListener('click', (event) => {
            const button = event.target.closest('.expense-trend-item');
            if (!button) return;
            if (selected) { selected.classList.remove('is-selected'); selected.setAttribute('aria-pressed', 'false'); }
            selected = button;
            selected.classList.add('is-selected');
            selected.setAttribute('aria-pressed', 'true');
            show(selected);
        });
    })();
</script>
@endpush
