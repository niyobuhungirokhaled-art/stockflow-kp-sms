@extends('layouts.business')
@section('title', __('accounting.add_year'))
@include('tenant.accounting.years.styles')

@section('content')
<div class="coa-page">
    <header class="coa-header"><div><div class="coa-eyebrow">{{ __('accounting.module') }}<span class="coa-plan">Enterprise</span></div><h1>{{ __('accounting.add_year') }}</h1><p>{{ __('accounting.calendar_intro') }}</p></div>@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewCalendar(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.years.index') }}"><i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('accounting.back_years') }}</a>@endif</header>
    <div class="coa-form-layout">
        <section class="coa-panel">
            <div class="coa-form-heading"><h2>{{ __('accounting.year_details') }}</h2><p>{{ __('accounting.required_hint') }}</p></div>
            <form method="POST" action="{{ route('tenant.accounting.years.store') }}">
                @csrf
                <div class="coa-form-fields">
                    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                    <div class="mb-3"><label for="year-name" class="form-label">{{ __('accounting.year_name') }} *</label><input id="year-name" name="name" class="form-control" maxlength="100" required value="{{ old('name') }}" placeholder="FY 2026/27"></div>
                    <div class="row g-3">
                        <div class="col-md-6"><label for="year-start" class="form-label">{{ __('accounting.starts_on') }} *</label><input id="year-start" name="starts_on" type="date" class="form-control" required value="{{ old('starts_on') }}"></div>
                        <div class="col-md-6"><label for="year-end" class="form-label">{{ __('accounting.ends_on') }} *</label><input id="year-end" name="ends_on" type="date" class="form-control" required value="{{ old('ends_on') }}"></div>
                    </div>
                    <p class="form-text mt-3">{{ __('accounting.dates_fixed_hint') }}</p>
                </div>
                <div class="coa-form-footer">@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewCalendar(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.years.index') }}">{{ __('accounting.cancel') }}</a>@endif<button class="coa-button coa-button-primary" type="submit"><i class="bi bi-check2" aria-hidden="true"></i>{{ __('accounting.create_year') }}</button></div>
            </form>
        </section>
        <aside class="coa-panel coa-guide"><h2 class="coa-guide-heading"><i class="bi bi-calendar3" aria-hidden="true"></i>{{ __('accounting.monthly_periods') }}</h2><div class="coa-guide-section"><p>{{ __('accounting.period_generation_hint') }}</p></div><div class="coa-guide-section"><h3>{{ __('accounting.year_rules') }}</h3><p>{{ __('accounting.year_rules_hint') }}</p></div></aside>
    </div>
</div>
@endsection

@push('scripts')
<script>
(() => {
    const startInput = document.getElementById('year-start');
    const endInput = document.getElementById('year-end');

    function fillEndDate() {
        if (!startInput.value || !startInput.validity.valid) return;

        // Use UTC so daylight-saving changes cannot shift the calendar date.
        const end = new Date(`${startInput.value}T00:00:00Z`);
        end.setUTCFullYear(end.getUTCFullYear() + 1);
        end.setUTCDate(end.getUTCDate() - 1);
        endInput.value = end.toISOString().slice(0, 10);
    }

    startInput.addEventListener('change', fillEndDate);
    if (!endInput.value) fillEndDate();
})();
</script>
@endpush
