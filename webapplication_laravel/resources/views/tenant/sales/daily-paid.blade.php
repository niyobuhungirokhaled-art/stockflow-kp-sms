@extends('layouts.business')

@section('title', __('daily_paid.title'))

@section('content')
<style>
    .daily-calendar { min-width: 700px; table-layout: fixed; border-collapse: separate; border-spacing: 0; }
    .daily-calendar th { padding: .75rem; text-align: center; color: var(--bs-secondary-color); font-size: .8rem; }
    .daily-calendar td { height: 105px; padding: .7rem; vertical-align: top; border-top: 1px solid var(--bs-border-color); border-right: 1px solid var(--bs-border-color); }
    .daily-calendar td:last-child { border-right: 0; }
    .daily-calendar .calendar-empty { background: var(--bs-tertiary-bg); }
    .daily-calendar .calendar-date { font-weight: 600; color: var(--bs-secondary-color); }
    .daily-calendar .calendar-amount { display: block; margin-top: .65rem; font-weight: 700; color: var(--bs-primary); overflow-wrap: anywhere; }
    .daily-calendar .calendar-link { display: block; min-height: 80px; color: inherit; text-decoration: none; }
    .daily-calendar .calendar-link:hover .calendar-amount, .daily-calendar .calendar-link:focus-visible .calendar-amount { text-decoration: underline; }
    .daily-calendar .calendar-link:focus-visible { outline: 2px solid var(--bs-primary); outline-offset: 3px; }
    .daily-calendar .calendar-detail { display: block; margin-top: .25rem; color: var(--bs-secondary-color); font-size: .75rem; }
    .daily-calendar .calendar-no-sale { display: block; margin-top: .65rem; color: var(--bs-secondary-color); }
</style>
<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">{{ __('daily_paid.title') }}</h3>
            <p class="text-muted mb-0">{{ __('daily_paid.description') }}</p>
        </div>
        <a class="btn btn-outline-primary" href="{{ route('tenant.sales.index', request()->except(['view', 'page', 'days_page', 'export'])) }}">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> {{ __('daily_paid.back') }}
        </a>
    </div>
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex align-items-center gap-3 py-3 px-4">
            <span class="bg-primary-subtle text-primary rounded-3 p-3"><i class="bi bi-wallet2 fs-4" aria-hidden="true"></i></span>
            <div>
                <div class="small text-muted">{{ __('daily_paid.total_paid') }}</div>
                <div class="fs-4 fw-bold">{{ business_setting('currency', 'TZS') }} {{ number_format($dailyPaid->sum(fn ($days) => $days->sum('paid_total')), 2) }}</div>
            </div>
        </div>
    </div>
    @forelse($dailyPaid as $month => $days)
        <section class="card border-0 shadow-sm mb-4 overflow-hidden">
            <div class="card-header bg-body d-flex justify-content-between align-items-center flex-wrap gap-2 py-3 px-4">
                <h5 class="fw-bold mb-0"><i class="bi bi-calendar3 text-primary me-2" aria-hidden="true"></i>{{ \Carbon\Carbon::parse($month.'-01')->locale(app()->getLocale())->translatedFormat('F Y') }}</h5>
                <div class="text-end">
                    <div class="small text-muted">{{ __('daily_paid.month_total') }}</div>
                    <strong class="text-primary">{{ business_setting('currency', 'TZS') }} {{ number_format($days->sum('paid_total'), 2) }}</strong>
                </div>
            </div>
            @php
                $firstDay = \Carbon\Carbon::parse($month.'-01')->startOfMonth();
                $offset = $firstDay->dayOfWeekIso - 1;
                $cells = (int) (ceil(($offset + $firstDay->daysInMonth) / 7) * 7);
                $amountsByDate = $days->keyBy('sale_day');
                $monday = \Carbon\Carbon::parse('2026-01-05')->locale(app()->getLocale());
            @endphp
            <div class="table-responsive">
                <table class="daily-calendar w-100" aria-label="{{ $firstDay->copy()->locale(app()->getLocale())->translatedFormat('F Y') }}">
                    <thead><tr>
                        @for($weekday = 0; $weekday < 7; $weekday++)
                            <th scope="col">{{ $monday->copy()->addDays($weekday)->translatedFormat('D') }}</th>
                        @endfor
                    </tr></thead>
                    <tbody>
                    @for($week = 0; $week < $cells; $week += 7)
                        <tr>
                            @for($column = 0; $column < 7; $column++)
                                @php $dayNumber = $week + $column - $offset + 1; @endphp
                                @if($dayNumber < 1 || $dayNumber > $firstDay->daysInMonth)
                                    <td class="calendar-empty" aria-hidden="true"></td>
                                @else
                                    @php
                                        $date = $firstDay->copy()->day($dayNumber);
                                        $day = $amountsByDate->get($date->toDateString());
                                    @endphp
                                    <td aria-label="{{ $date->locale(app()->getLocale())->translatedFormat('d F Y') }}">
                                        @if($day)
                                            <a class="calendar-link" href="{{ route('tenant.sales.index', array_merge(request()->except(['view', 'page', 'days_page', 'export', 'date_range', 'start_date', 'end_date']), ['date_range' => 'custom', 'start_date' => $date->toDateString(), 'end_date' => $date->toDateString()])) }}" aria-label="{{ __('daily_paid.view_sales_for', ['date' => $date->translatedFormat('d F Y')]) }}">
                                                <span class="calendar-date">{{ $dayNumber }}</span>
                                                <span class="calendar-amount">{{ business_setting('currency', 'TZS') }} {{ number_format($day->paid_total, 2) }}</span>
                                                <span class="calendar-detail">{{ __('daily_paid.view_sales') }} &rarr;</span>
                                            </a>
                                        @else
                                            <span class="calendar-date">{{ $dayNumber }}</span>
                                            <span class="calendar-no-sale" aria-label="{{ __('daily_paid.no_sales') }}">&mdash;</span>
                                        @endif
                                    </td>
                                @endif
                            @endfor
                        </tr>
                    @endfor
                    </tbody>
                </table>
            </div>
        </section>
    @empty
        <div class="card border-0 shadow-sm text-center text-muted p-5">{{ __('messages.no_sales_found') }}</div>
    @endforelse
</div>
@endsection
