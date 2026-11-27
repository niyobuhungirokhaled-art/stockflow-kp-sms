@extends('layouts.business')
@section('title', __('accounting.financial_years'))
@include('tenant.accounting.years.styles')

@section('content')
<div class="coa-page">
    <header class="coa-header">
        <div><div class="coa-eyebrow">{{ __('accounting.module') }}<span class="coa-plan">Enterprise</span></div><h1>{{ __('accounting.financial_years') }}</h1><p>{{ __('accounting.calendar_intro') }}</p></div>
        @if($canManage)<a class="coa-button coa-button-primary" href="{{ route('tenant.accounting.years.create') }}"><i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('accounting.add_year') }}</a>@endif
    </header>
    <section class="coa-panel">
        @if($years->isEmpty())
            <div class="coa-empty"><div class="coa-empty-icon"><i class="bi bi-calendar3" aria-hidden="true"></i></div><h2>{{ __('accounting.no_years') }}</h2><p>{{ __('accounting.year_empty_hint') }}</p></div>
        @else
            <div class="fy-table-scroll"><table class="fy-table">
                <thead><tr><th>{{ __('accounting.year_name') }}</th><th>{{ __('accounting.date_range') }}</th><th>{{ __('accounting.periods') }}</th><th>{{ __('accounting.status') }}</th><th>{{ __('accounting.actions') }}</th></tr></thead>
                <tbody>@foreach($years as $year)<tr>
                    <td>@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewCalendar(auth()->user()))<a href="{{ route('tenant.accounting.years.show', $year) }}">{{ $year->name }}</a>@endif</td>
                    <td class="fy-date-range">{{ $year->starts_on->format('d M Y') }} — {{ $year->ends_on->format('d M Y') }}</td>
                    <td><span>{{ $year->closed_periods_count }} / {{ $year->periods_count }}</span><span class="fy-muted"> {{ __('accounting.closed') }}</span></td>
                    <td><span class="fy-status fy-status-{{ $year->status }}"><i class="bi {{ $year->status === 'open' ? 'bi-unlock' : 'bi-lock' }}" aria-hidden="true"></i>{{ __('accounting.'.$year->status) }}</span></td>
                    <td>@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewCalendar(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.years.show', $year) }}">{{ __('accounting.view_periods') }}<i class="bi bi-arrow-right" aria-hidden="true"></i></a>@endif</td>
                </tr>@endforeach</tbody>
            </table></div>
        @endif
    </section>
    @if($years->hasPages())<div class="mt-3">{{ $years->links() }}</div>@endif
</div>
@endsection
