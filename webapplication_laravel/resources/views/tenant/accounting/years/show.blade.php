@extends('layouts.business')
@section('title', $year->name.' · '.__('accounting.financial_years'))
@include('tenant.accounting.years.styles')

@section('content')
@php
    $closedCount = $year->periods->where('status', 'closed')->count();
    $today = now()->toDateString();
@endphp
<div class="coa-page">
    <header class="coa-header">
        <div><div class="coa-eyebrow">{{ __('accounting.financial_years') }}<span class="fy-status fy-status-{{ $year->status }}">{{ __('accounting.'.$year->status) }}</span></div><h1>{{ $year->name }}</h1><p>{{ $year->starts_on->format('d M Y') }} — {{ $year->ends_on->format('d M Y') }}</p></div>
        <div class="fy-actions">
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewCalendar(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.years.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('accounting.back_years') }}</a>@endif
            @if($year->status === 'open' && $canClose)<button class="coa-button" type="button" data-calendar-action="{{ route('tenant.accounting.years.close', $year) }}" data-calendar-title="{{ __('accounting.close_year') }}: {{ $year->name }}" @disabled($closedCount !== $year->periods->count())><i class="bi bi-lock" aria-hidden="true"></i>{{ __('accounting.close_year') }}</button>@endif
            @if($year->status === 'closed' && $canReopen)<button class="coa-button coa-button-primary" type="button" data-calendar-action="{{ route('tenant.accounting.years.reopen', $year) }}" data-calendar-title="{{ __('accounting.reopen_year') }}: {{ $year->name }}"><i class="bi bi-unlock" aria-hidden="true"></i>{{ __('accounting.reopen_year') }}</button>@endif
        </div>
    </header>
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="fy-stats">
        <div class="coa-panel fy-stat"><span class="fy-muted">{{ __('accounting.periods') }}</span><strong>{{ $year->periods->count() }}</strong></div>
        <div class="coa-panel fy-stat"><span class="fy-muted">{{ __('accounting.open_periods') }}</span><strong>{{ $year->periods->count() - $closedCount }}</strong></div>
        <div class="coa-panel fy-stat"><span class="fy-muted">{{ __('accounting.closed_periods') }}</span><strong>{{ $closedCount }}</strong></div>
    </div>
    <p class="fy-notice"><i class="bi bi-info-circle me-1" aria-hidden="true"></i>{{ $year->status === 'closed' ? __('accounting.reopen_year_hint') : __('accounting.close_year_hint') }}</p>
    <section class="coa-panel fy-section" aria-labelledby="year-periods-title">
        <div class="coa-panel-heading"><div class="coa-section-title"><span class="coa-section-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></span><div><h2 id="year-periods-title">{{ __('accounting.monthly_periods') }}</h2><p>{{ __('accounting.period_status_hint') }}</p></div></div></div>
        <div class="fy-table-scroll"><table class="fy-table">
            <thead><tr><th>{{ __('accounting.period') }}</th><th>{{ __('accounting.date_range') }}</th><th>{{ __('accounting.status') }}</th><th>{{ __('accounting.actions') }}</th></tr></thead>
            <tbody>@foreach($year->periods as $period)
                @php($isCurrent = $today >= $period->starts_on->toDateString() && $today <= $period->ends_on->toDateString())
                <tr class="{{ $isCurrent ? 'fy-current' : '' }}">
                    <td><span class="fy-muted me-2">P{{ str_pad($period->period_number, 2, '0', STR_PAD_LEFT) }}</span><strong>{{ $period->starts_on->translatedFormat('F Y') }}</strong>@if($isCurrent)<span class="fy-now">{{ __('accounting.current_period') }}</span>@endif</td>
                    <td class="fy-date-range">{{ $period->starts_on->format('d M Y') }} — {{ $period->ends_on->format('d M Y') }}</td>
                    <td><span class="fy-status fy-status-{{ $period->status }}"><i class="bi {{ $period->status === 'open' ? 'bi-unlock' : 'bi-lock' }}" aria-hidden="true"></i>{{ __('accounting.'.$period->status) }}</span></td>
                    <td>
                        @if($year->status === 'open' && (($period->status === 'open' && $canClose) || ($period->status === 'closed' && $canReopen)))
                            <button class="coa-button" type="button" data-calendar-action="{{ route('tenant.accounting.years.periods.'.($period->status === 'open' ? 'close' : 'reopen'), [$year, $period]) }}" data-calendar-title="{{ __('accounting.'.($period->status === 'open' ? 'close_period' : 'reopen_period')) }}: {{ $period->starts_on->translatedFormat('F Y') }}"><i class="bi {{ $period->status === 'open' ? 'bi-lock' : 'bi-unlock' }}" aria-hidden="true"></i>{{ __('accounting.'.($period->status === 'open' ? 'close_period' : 'reopen_period')) }}</button>
                        @else<span class="fy-muted">—</span>@endif
                    </td>
                </tr>
            @endforeach</tbody>
        </table></div>
    </section>
    <section class="coa-panel" id="calendar-history" aria-labelledby="year-history-title">
        <div class="coa-panel-heading"><div class="coa-section-title"><span class="coa-section-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span><div><h2 id="year-history-title">{{ __('accounting.calendar_history') }}</h2><p>{{ __('accounting.history_hint') }}</p></div></div></div>
        <div class="fy-table-scroll"><table class="fy-table"><thead><tr><th>{{ __('accounting.date') }}</th><th>{{ __('accounting.period') }}</th><th>{{ __('accounting.actions') }}</th><th>{{ __('accounting.changed_by') }}</th><th>{{ __('accounting.reason') }}</th></tr></thead><tbody>
            @forelse($events as $event)<tr><td class="fy-date-range">{{ $event->created_at->format('d M Y H:i') }}</td><td>{{ $event->period ? $event->period->starts_on->translatedFormat('F Y') : $year->name }}</td><td>{{ __('accounting.event_'.$event->action) }}</td><td>{{ $event->actor?->name ?? __('accounting.former_user') }}</td><td class="fy-reason">{{ $event->reason ?? '—' }}</td></tr>@empty<tr><td colspan="5" class="fy-muted">{{ __('accounting.no_history') }}</td></tr>@endforelse
        </tbody></table></div>
        @if($events->hasPages())<div class="coa-panel-footer">{{ $events->links() }}</div>@endif
    </section>
    <dialog id="calendar-dialog" class="coa-panel fy-dialog" aria-labelledby="calendar-dialog-title">
        <form id="calendar-action-form" method="POST">
            @csrf
            <h2 id="calendar-dialog-title"></h2><p>{{ __('accounting.action_reason_hint') }}</p>
            <label for="calendar-reason" class="form-label">{{ __('accounting.reason') }} *</label><textarea class="form-control" name="reason" id="calendar-reason" rows="3" maxlength="1000" required></textarea>
            <div class="fy-actions"><button class="coa-button" id="calendar-dialog-cancel" type="button">{{ __('accounting.cancel') }}</button><button class="coa-button coa-button-primary" type="submit">{{ __('accounting.confirm_action') }}</button></div>
        </form>
    </dialog>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const dialog = document.getElementById('calendar-dialog');
    if (!dialog) return;
    document.querySelectorAll('[data-calendar-action]').forEach(button => button.addEventListener('click', () => {
        document.getElementById('calendar-action-form').action = button.dataset.calendarAction;
        document.getElementById('calendar-dialog-title').textContent = button.dataset.calendarTitle;
        document.getElementById('calendar-reason').value = '';
        dialog.showModal();
    }));
    document.getElementById('calendar-dialog-cancel').addEventListener('click', () => dialog.close());
})();
</script>
@endpush
