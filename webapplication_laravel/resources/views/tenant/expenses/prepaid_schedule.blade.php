@if($expense->is_prepaid)
@php
    $allocations = $expense->prepaidAllocations;
    $recognized = $allocations->whereNotNull('journal_entry_id')->whereNull('reversal_entry_id')->sum('amount');
    $remaining = $expense->reversed_at ? 0 : max(0, (float) $expense->amount - $recognized);
@endphp
<section class="border rounded-3 p-3 mb-3">
    <h6 class="fw-bold">{{ __('prepaid.title') }}</h6>
    <div class="mb-3">@include('tenant.expenses.prepaid_coverage')</div>
    <div class="row mb-3">
        <div class="col-sm-6">{{ __('prepaid.recognized') }}: <strong>{{ number_format($recognized, 2) }}</strong></div>
        <div class="col-sm-6">{{ __('prepaid.remaining') }}: <strong>{{ number_format($remaining, 2) }}</strong></div>
    </div>
    <h6>{{ __('prepaid.schedule') }}</h6>
    <div class="table-responsive"><table class="table table-sm"><thead><tr><th>{{ __('prepaid.period') }}</th><th>{{ __('prepaid.recognition_date') }}</th><th class="text-end">{{ __('prepaid.amount') }}</th><th>{{ __('prepaid.status') }}</th></tr></thead><tbody>
        @foreach($allocations as $allocation)
        <tr><td>{{ $allocation->starts_on->format('d M Y') }} — {{ $allocation->ends_on->format('d M Y') }}</td><td>{{ $allocation->recognition_date->format('d M Y') }}</td><td class="text-end">{{ number_format($allocation->amount, 2) }}</td><td>{{ __('prepaid.'.($allocation->reversal_entry_id ? 'reversed' : ($expense->reversed_at ? 'cancelled' : ($allocation->journal_entry_id || (float) $allocation->amount === 0.0 ? 'posted' : ($allocation->recognition_date->toDateString() <= now()->toDateString() ? 'due' : 'pending'))))) }}</td></tr>
        @endforeach
    </tbody></table></div>
</section>
@endif
