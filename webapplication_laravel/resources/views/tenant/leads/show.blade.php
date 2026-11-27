@extends('layouts.business')
@section('title', $lead->customer_name)
@include('tenant.leads.styles')
@section('content')
<div class="leads-page">
    @include('tenant.leads.alerts')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div><a class="small ld-muted" href="{{ route('tenant.leads.index') }}">← {{ __('leads.title') }}</a><h1 class="h3 ld-title mt-2 mb-1">{{ $lead->customer_name }}</h1><div class="small ld-muted">{{ $lead->branch?->name }} · {{ __('leads.'.$lead->source) }} · {{ __('leads.'.$lead->status) }}</div></div>
        <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-primary" href="tel:{{ $lead->phone }}"><i class="bi bi-telephone me-1"></i>{{ __('leads.call') }}</a><a class="btn btn-outline-success" href="https://wa.me/{{ preg_replace('/\D/', '', $lead->phone) }}" target="_blank" rel="noopener noreferrer"><i class="bi bi-whatsapp me-1"></i>WhatsApp</a>
            @if($access->allows(auth()->user(), 'edit') && !$lead->converted_at)<a class="btn btn-primary" href="{{ route('tenant.leads.edit', $lead) }}">{{ __('leads.edit') }}</a>@endif
        </div>
    </div>
    <div class="row g-4">
        <div class="col-lg-8">
            <div class="ld-card mb-4"><div class="ld-section"><h2 class="h6 mb-0">{{ __('leads.customer_details') }}</h2></div><div class="p-4">
                <div class="row g-3"><div class="col-sm-4"><div class="small ld-muted">{{ __('leads.phone') }}</div><strong>{{ $lead->phone }}</strong></div><div class="col-sm-4"><div class="small ld-muted">{{ __('leads.email') }}</div><span class="text-break">{{ $lead->email ?? '—' }}</span></div><div class="col-sm-4"><div class="small ld-muted">{{ __('leads.value') }}</div><strong>{{ number_format($lead->estimated_value, 2) }} {{ business_setting('currency', 'TZS') }}</strong></div></div>
                @if($lead->notes)<p class="ld-note small mt-4 mb-0">{{ $lead->notes }}</p>@endif
                @if($lead->customer_id && (auth()->user()->hasPermission('manage_customers') || auth()->user()->hasPermission('view_customers')))<a class="small d-inline-block mt-3" href="{{ route('tenant.customers.show', $lead->customer_id) }}">{{ __('leads.open_customer') }}</a>@endif
            </div></div>
            <div class="ld-card mb-4"><div class="ld-section"><h2 class="h6 mb-0">{{ __('leads.products') }}</h2></div><div class="table-responsive"><table class="table align-middle mb-0"><thead><tr><th class="ps-4">{{ __('leads.product') }}</th><th>{{ __('leads.quantity') }}</th><th>{{ __('leads.unit_price') }}</th><th class="pe-4 text-end">{{ __('leads.total') }}</th></tr></thead><tbody>@forelse($lead->items as $item)<tr><td class="ps-4">{{ $item->product_name }}</td><td>{{ number_format($item->quantity, 3) }}</td><td>{{ number_format($item->price, 2) }}</td><td class="pe-4 text-end">{{ number_format($item->quantity * $item->price, 2) }}</td></tr>@empty<tr><td colspan="4" class="text-center ld-muted py-4">{{ __('leads.no_products') }}</td></tr>@endforelse</tbody></table></div></div>
            <div class="ld-card"><div class="ld-section"><h2 class="h6 mb-0">{{ __('leads.activities') }}</h2></div><div class="p-4">
                @if($access->allows(auth()->user(), 'edit'))
                    <form method="POST" action="{{ route('tenant.leads.activities.store', $lead) }}" class="mb-4">
                        @csrf
                        <div class="d-flex gap-2 mb-2"><label class="visually-hidden" for="activity_type">{{ __('leads.type') }}</label><select name="type" id="activity_type" class="form-select" style="max-width:190px">@foreach(['note','call','whatsapp','message','meeting'] as $type)<option value="{{ $type }}">{{ __('leads.'.$type) }}</option>@endforeach</select></div>
                        <label class="visually-hidden" for="activity_body">{{ __('leads.activity_body') }}</label><textarea class="form-control mb-2" id="activity_body" name="body" rows="3" required maxlength="5000" placeholder="{{ __('leads.activity_hint') }}"></textarea><button class="btn btn-primary btn-sm" type="submit">{{ __('leads.add_activity') }}</button>
                    </form>
                @endif
                @forelse($activities as $activity)
                    <div class="ld-activity"><div class="small mb-1"><span class="badge bg-secondary-subtle text-secondary me-1">{{ __('leads.'.$activity->type) }}</span><strong>{{ $activity->creator?->name ?? '—' }}</strong><span class="ld-muted ms-2">{{ $activity->created_at->format('d M Y H:i') }}</span></div><p class="ld-note small mb-0">{{ $activity->body }}</p></div>
                @empty<p class="small ld-muted">{{ __('leads.no_activities') }}</p>@endforelse
                @if($activities->hasPages())<div class="mt-3">{{ $activities->links() }}</div>@endif
            </div></div>
        </div>
        <div class="col-lg-4">
            <div class="ld-card p-4 mb-4"><div class="small ld-muted">{{ __('leads.salesperson') }}</div><strong>{{ $lead->assignee?->name ?? __('leads.unassigned') }}</strong><div class="small ld-muted mt-2">{{ __('leads.creator') }}: {{ $lead->creator?->name ?? '—' }}</div>
                @if($access->allows(auth()->user(), 'edit'))<form class="mt-4" method="POST" action="{{ route('tenant.leads.status', $lead) }}">@csrf @method('PATCH')<label for="update_status" class="form-label">{{ __('leads.status') }}</label><div class="d-flex gap-2"><select class="form-select" id="update_status" name="status">@foreach(\App\Models\SalesLead::STATUSES as $status)<option value="{{ $status }}" @selected($lead->status === $status)>{{ __('leads.'.$status) }}</option>@endforeach</select><button type="submit" class="btn btn-outline-primary">{{ __('leads.update') }}</button></div></form>@endif
            </div>
            <div class="ld-card p-4 mb-4"><h2 class="h6 mb-3">{{ __('leads.follow_ups') }}</h2>
                @forelse($followUps as $followUp)<div class="ld-follow-up {{ $followUp->completed_at ? 'opacity-75' : '' }}"><div class="d-flex justify-content-between gap-2"><strong class="small">{{ __('leads.'.$followUp->type) }}</strong>@if($followUp->completed_at)<span class="badge bg-success-subtle text-success">{{ __('leads.completed') }}</span>@endif</div><div class="small mt-1 {{ !$followUp->completed_at && $followUp->scheduled_at->isPast() ? 'text-danger' : 'ld-muted' }}">{{ $followUp->scheduled_at->format('d M Y H:i') }}</div>@if($followUp->notes)<p class="ld-note small mt-2 mb-2">{{ $followUp->notes }}</p>@endif
                    @if(!$followUp->completed_at && $access->allows(auth()->user(), 'edit'))<form method="POST" action="{{ route('tenant.leads.follow-ups.complete', [$lead, $followUp]) }}">@csrf @method('PATCH')<button class="btn btn-sm btn-outline-success mt-2" type="submit">{{ __('leads.mark_done') }}</button></form>@endif
                </div>@empty<p class="small ld-muted">{{ __('leads.no_follow_ups') }}</p>@endforelse
                @if($access->allows(auth()->user(), 'edit') && !in_array($lead->status, ['won','lost']))<details class="mt-3"><summary class="small fw-semibold">+ {{ __('leads.schedule') }}</summary><form method="POST" action="{{ route('tenant.leads.follow-ups.store', $lead) }}" class="mt-3">@csrf
                    <label for="follow_type" class="form-label">{{ __('leads.type') }}</label><select class="form-select mb-3" name="type" id="follow_type">@foreach(['call','whatsapp','follow_up'] as $type)<option value="{{ $type }}">{{ __('leads.'.$type) }}</option>@endforeach</select>
                    <label for="scheduled_at" class="form-label">{{ __('leads.when') }}</label><input class="form-control mb-3" type="datetime-local" id="scheduled_at" name="scheduled_at" required value="{{ old('scheduled_at', now()->addHour()->format('Y-m-d\TH:i')) }}">
                    <label for="follow_notes" class="form-label">{{ __('leads.notes') }}</label><textarea class="form-control mb-3" id="follow_notes" name="notes" maxlength="2000" rows="2"></textarea><p class="small ld-muted">{{ __('leads.reminder_hint') }}</p><button class="btn btn-primary btn-sm" type="submit">{{ __('leads.schedule') }}</button>
                </form></details>@endif
            </div>
            <div class="ld-card p-4 mb-4"><h2 class="h6 mb-3">{{ __('leads.conversion') }}</h2>
                @if($lead->sale)<a class="ld-link d-block mb-3" href="{{ route('tenant.sales.show', $lead->sale_id) }}"><i class="bi bi-receipt me-1"></i>{{ $lead->sale->sale_no }}</a>@endif
                @if($access->canConvert(auth()->user()) && $lead->status !== 'lost' && (!$lead->converted_at || $lead->sale?->sale_status === 'proforma'))
                    <form method="POST" action="{{ route('tenant.leads.convert', $lead) }}">@csrf
                        <label for="convert_target" class="form-label">{{ __('leads.convert_to') }}</label><select class="form-select mb-3" name="target" id="convert_target">@if(!$lead->converted_at)<option value="quotation">{{ __('leads.quotation') }}</option>@endif<option value="sale">{{ __('leads.sale') }}</option></select>
                        <div id="leadSalePayment"><label class="form-label" for="paid_amount">{{ __('leads.paid_amount') }}</label><input class="form-control mb-3" type="number" step="0.01" min="0" name="paid_amount" id="paid_amount" value="0"><label class="form-label" for="payment_method">{{ __('leads.payment_method') }}</label><select class="form-select mb-3" name="payment_method" id="payment_method">@foreach(['cash','bank','mobile_money'] as $method)<option value="{{ $method }}">{{ __('leads.'.$method) }}</option>@endforeach</select></div>
                        <p class="small ld-muted" id="leadConversionHint">{{ __('leads.conversion_hint') }}</p><button type="submit" class="btn btn-primary w-100" data-confirm="{{ __('leads.convert_confirm') }}" onclick="return confirm(this.dataset.confirm)">{{ __('leads.convert') }}</button>
                    </form>
                @else<p class="small ld-muted mb-0">{{ $lead->converted_at ? __('leads.document_linked') : __('leads.convert_permission') }}</p>@endif
            </div>
            @if($access->allows(auth()->user(), 'delete') && !$lead->converted_at)<form method="POST" action="{{ route('tenant.leads.destroy', $lead) }}" data-confirm="{{ __('leads.delete_confirm') }}" onsubmit="return confirm(this.dataset.confirm)">@csrf @method('DELETE')<button type="submit" class="btn btn-outline-danger btn-sm">{{ __('leads.delete') }}</button></form>@endif
        </div>
    </div>
</div>
@endsection
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const target = document.getElementById('convert_target');
    function updatePayment() { document.getElementById('leadSalePayment')?.classList.toggle('d-none', target?.value !== 'sale'); }
    target?.addEventListener('change', updatePayment); updatePayment();
});
</script>
@endpush
