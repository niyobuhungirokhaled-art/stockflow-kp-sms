@if($expense->is_prepaid && $expense->service_starts_on && $expense->service_ends_on)
@php
    $coverageToday = now()->startOfDay();
    $coverageStart = $expense->service_starts_on->copy()->startOfDay();
    $coverageEnd = $expense->service_ends_on->copy()->startOfDay();
@endphp
<div class="small mt-1">
    <div class="text-body-secondary">{{ __('prepaid.coverage') }}: <span class="text-nowrap">{{ $coverageStart->translatedFormat('d M Y') }}</span> — <span class="text-nowrap">{{ $coverageEnd->translatedFormat('d M Y') }}</span></div>
    @if($expense->reversed_at)
        <span class="text-warning">{{ __('prepaid.cancelled') }}</span>
    @elseif($coverageToday->gt($coverageEnd))
        <span class="text-body-secondary">{{ __('prepaid.coverage_ended') }}</span>
    @else
        @if($coverageToday->lt($coverageStart))
            <span class="text-info">{{ __('prepaid.starts_in', ['days' => (int) $coverageToday->diffInDays($coverageStart)]) }}</span> ·
        @endif
        <span class="text-success" title="{{ __('prepaid.remaining_days_hint') }}">{{ __('prepaid.days_remaining', ['days' => (int) $coverageToday->max($coverageStart)->diffInDays($coverageEnd) + 1]) }}</span>
    @endif
</div>
@endif
