@extends('layouts.business')
@section('title', $receivable->debtor_name)
@include('tenant.accounting.journals.styles')
@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $details = collect([
        'receivables.registered_by' => $receivable->creator?->name,
        'receivables.affects_accounting' => __($receivable->affects_accounting ? 'receivables.create_accounting_yes' : 'receivables.create_accounting_no'),
        'accounting.entry_date' => $receivable->entry_date->format('Y-m-d'),
        'accounting.debtor_due' => $receivable->due_date?->format('Y-m-d'),
        'receivables.contract_number' => $receivable->contract_number,
        'receivables.debtor_address' => $receivable->debtor_address,
        'accounting.reference' => $receivable->reference,
        'accounting.debtor_note' => $receivable->note,
    ])->filter(fn ($value) => filled($value));
    $historicalDetails = collect([
        'historical_invoice_number' => $receivable->historical_invoice_number,
        'contract_date' => $receivable->contract_date?->format('Y-m-d'),
        'original_amount' => $receivable->original_amount,
        'historical_paid_amount' => $receivable->historical_paid_amount,
        'debt_description' => $receivable->debt_description,
        'installment_amount' => $receivable->installment_amount,
        'payment_frequency' => $receivable->payment_frequency,
        'payment_terms' => $receivable->payment_terms,
        'contact_name' => $receivable->contact_name,
        'contact_phone' => $receivable->contact_phone,
    ])->filter(fn ($value) => filled($value));
@endphp
<div class="coa-page">
    <header class="coa-header"><div><div class="coa-eyebrow">{{ __('accounting.debtors_title') }} #{{ $receivable->id }}</div><h1>{{ $receivable->debtor_name }}</h1><p>{{ collect([$receivable->phone, $receivable->branch?->name])->filter(fn ($value) => filled($value))->implode(' · ') }}</p></div><div class="d-flex gap-2 flex-wrap"><a class="coa-button" href="{{ route('tenant.accounting.receivables.pdf', $receivable) }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>{{ __('receivables.pdf_report') }}</a><a class="coa-button" href="{{ route('tenant.accounting.receivables.index') }}">{{ __('accounting.debtors_title') }}</a></div></header>
    @if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
    @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
    <div class="row g-3 mb-4">
        @foreach(['debtor_amount' => $receivable->amount, 'debtor_paid' => $receivable->payments->sum('amount'), 'debtor_outstanding' => $receivable->outstanding] as $label => $value)
            <div class="col-md-4"><div class="coa-panel p-3"><div>{{ __('accounting.'.$label) }}</div><strong>{{ $currency }} {{ number_format((float) $value, 2) }}</strong></div></div>
        @endforeach
    </div>
    <div class="coa-panel p-3 mb-4"><dl class="row mb-0">
        @foreach($details as $label => $value)
            <dt class="col-sm-3">{{ __($label) }}</dt><dd class="col-sm-9" style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ $value }}</dd>
        @endforeach
    </dl></div>
    @if($historicalDetails->isNotEmpty() || filled($receivable->attachments))
    <section class="coa-panel p-3 mb-4"><h2 class="h5">{{ __('receivables.historical_details') }}</h2><p class="small text-muted">{{ __('receivables.history_hint') }}</p><dl class="row mb-0">
        @foreach($historicalDetails as $field => $value)
            <dt class="col-sm-3">{{ __('receivables.'.$field) }}</dt>
            <dd class="col-sm-9" style="white-space: pre-wrap; overflow-wrap: anywhere;">{{ in_array($field, ['original_amount', 'historical_paid_amount', 'installment_amount'], true) ? $currency.' '.number_format((float) $value, 2) : $value }}</dd>
        @endforeach
        @if(filled($receivable->attachments))
            <dt class="col-sm-3">{{ __('receivables.attachments') }}</dt><dd class="col-sm-9">
                @foreach($receivable->attachments as $index => $attachment)
                    <div><a href="{{ route('tenant.accounting.receivables.attachment', [$receivable, $index]) }}">{{ $attachment['name'] }}</a></div>
                @endforeach
            </dd>
        @endif
    </dl></section>
    @endif
    @if(filled($receivable->payment_schedule))
    <section class="coa-panel p-3 mb-4">
        <h2 class="h5">{{ __('receivables.schedule_title') }}</h2>
        <p class="small text-muted">{{ __('receivables.schedule_progress_hint') }}</p>
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>{{ __('receivables.stage_label') }}</th><th>{{ __('accounting.debtor_due') }}</th><th class="text-end">{{ __('accounting.debtor_amount') }}</th><th class="text-end">{{ __('accounting.debtor_paid') }}</th><th class="text-end">{{ __('accounting.debtor_outstanding') }}</th><th>{{ __('accounting.debtor_payment_status') }}</th><th></th></tr></thead>
            <tbody>
                @php
                    $nextStageAvailable = true;
                @endphp
                @foreach($receivable->installment_progress as $index => $stage)
                    <tr>
                        <td>{{ $stage['label'] ?? __('receivables.stage_label').' '.($index + 1) }}</td>
                        <td>{{ $stage['due_date'] }}</td>
                        <td class="text-end">{{ $currency }} {{ number_format((float) $stage['amount'], 2) }}</td>
                        <td class="text-end">{{ number_format((float) $stage['paid'], 2) }}</td>
                        <td class="text-end fw-semibold">{{ number_format((float) $stage['remaining'], 2) }}</td>
                        <td><span @class(['badge', 'text-bg-success' => (float) $stage['remaining'] <= 0, 'text-bg-warning' => (float) $stage['remaining'] > 0 && (float) $stage['paid'] > 0, 'text-bg-danger' => (float) $stage['paid'] <= 0])>{{ __((float) $stage['remaining'] <= 0 ? 'accounting.debtor_status_paid' : ((float) $stage['paid'] > 0 ? 'accounting.debtor_status_partial' : 'accounting.debtor_status_unpaid')) }}</span></td>
                        <td>
                            @if((float) $stage['remaining'] > 0 && $nextStageAvailable)
                                @if($canManage && $receivable->affects_accounting)<button type="button" class="btn btn-sm btn-outline-primary text-nowrap" data-stage-payment="{{ $stage['remaining'] }}">{{ __('receivables.receive_payment') }}</button>@endif
                                @php
                                    $nextStageAvailable = false;
                                @endphp
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table></div>
    </section>
    @endif
    @if((float) $receivable->outstanding <= 0)<div class="alert alert-success">{{ __('accounting.debtor_settled') }}</div>@endif
    @if($canManage)
    <div class="d-flex justify-content-end mb-4">
        <button type="button" class="coa-button coa-button-primary" data-bs-toggle="modal" data-bs-target="#receivablePaymentModal"><i class="bi bi-plus-circle" aria-hidden="true"></i>{{ __('accounting.debtor_receive') }}</button>
    </div>
    <div class="modal fade" id="receivablePaymentModal" tabindex="-1" aria-labelledby="receivablePaymentModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form id="receivable-payment-form" class="modal-content" data-reopen="{{ $errors->any() && old('token') ? '1' : '0' }}" method="POST" action="{{ route('tenant.accounting.receivables.pay', $receivable) }}" data-entry-date="{{ $receivable->entry_date->toDateString() }}" data-today="{{ now()->toDateString() }}" data-outstanding="{{ $receivable->outstanding }}">
            @csrf
            <input type="hidden" name="token" value="{{ old('token', (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="receivablePaymentModalLabel">{{ __('accounting.debtor_receive') }} — {{ $receivable->debtor_name }}</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('accounting.cancel') }}"></button>
            </div>
            <div class="modal-body">
            @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
            <div class="row g-3">
                <div class="col-12">
                    <label for="receipt-affects-accounting" class="form-label">{{ __('receivables.affects_accounting') }} *</label>
                    <select id="receipt-affects-accounting" name="affects_accounting" class="form-select" aria-describedby="receipt-mode-hint" required>
                        <option value="1" @disabled(! $receivable->affects_accounting) @selected((string) old('affects_accounting', $receivable->affects_accounting && (float) $receivable->outstanding > 0 ? '1' : '0') === '1')>{{ __('receivables.affects_accounting_yes') }}</option>
                        <option value="0" @selected((string) old('affects_accounting', $receivable->affects_accounting && (float) $receivable->outstanding > 0 ? '1' : '0') === '0')>{{ __('receivables.affects_accounting_no') }}</option>
                    </select>
                    <div id="receipt-mode-hint" class="form-text" aria-live="polite"><span data-accounting-fields>{{ __('receivables.accounting_payment_hint') }}</span><span data-history-fields hidden>{{ __('receivables.history_payments_hint') }}</span></div>
                </div>
                <div class="col-md-4"><label for="receipt-amount" class="form-label">{{ __('accounting.debtor_payment_amount') }} ({{ $currency }}) *</label><input id="receipt-amount" type="number" name="amount" min="0.01" max="{{ $receivable->outstanding }}" step="0.01" value="{{ old('amount') }}" class="form-control" required></div>
                <div class="col-md-4"><label for="receipt-date" class="form-label">{{ __('accounting.debtor_paid_on') }} *</label><input id="receipt-date" type="date" name="paid_on" min="{{ $receivable->entry_date->toDateString() }}" max="{{ now()->toDateString() }}" value="{{ old('paid_on', now()->toDateString()) }}" class="form-control" required></div>
                <div class="col-md-4" data-accounting-fields><label for="receipt-account" class="form-label">{{ __('accounting.debtor_receiving_account') }} *</label><select id="receipt-account" name="receiving_account_id" class="form-select" required><option value="">{{ __('accounting.debtor_receiving_account') }}</option>@foreach($receivingAccounts as $account)<option value="{{ $account->id }}" @selected((int) old('receiving_account_id') === (int) $account->id)>{{ $account->code }} — {{ $account->funding_display_name }}</option>@endforeach</select>@if($receivingAccounts->isEmpty())<p class="form-text">{{ __('accounting.debtor_no_accounts') }}</p>@endif</div>
                <div class="col-md-6" data-history-fields hidden><label for="receipt-original-collector" class="form-label">{{ __('receivables.original_received_by') }} ({{ __('receivables.optional') }})</label><input id="receipt-original-collector" name="received_by" value="{{ old('received_by') }}" maxlength="150" class="form-control" disabled></div>
                <div class="col-md-6" data-history-fields hidden><label for="receipt-original-method" class="form-label">{{ __('receivables.historical_payment_method') }} ({{ __('receivables.optional') }})</label><input id="receipt-original-method" name="payment_method" value="{{ old('payment_method') }}" maxlength="120" class="form-control" disabled></div>
                <div class="col-12"><label for="receipt-reference" class="form-label">{{ __('accounting.reference') }} ({{ __('receivables.optional') }})</label><input id="receipt-reference" name="reference" value="{{ old('reference') }}" maxlength="120" class="form-control"></div>
                <div class="col-12" data-history-fields hidden><label for="receipt-history-note" class="form-label">{{ __('accounting.debtor_note') }} ({{ __('receivables.optional') }})</label><textarea id="receipt-history-note" name="note" maxlength="600" rows="2" class="form-control" disabled>{{ old('note') }}</textarea></div>
            </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="coa-button" data-bs-dismiss="modal">{{ __('accounting.cancel') }}</button>
                <button class="coa-button coa-button-primary" type="submit"><span data-accounting-fields>{{ __('accounting.debtor_receive') }}</span><span data-history-fields hidden>{{ __('receivables.add_history_payment') }}</span></button>
            </div>
        </form>
    </div>
    </div>
    @endif
    <section class="coa-panel p-3"><h2 class="h5">{{ __('accounting.debtor_history') }}</h2><div class="table-responsive"><table class="table"><thead><tr><th>{{ __('accounting.debtor_paid_on') }}</th><th>{{ __('accounting.debtor_receiving_account') }}</th><th>{{ __('accounting.reference') }}</th><th>{{ __('receivables.registered_by') }}</th><th>{{ __('receivables.recorded_at') }}</th><th class="text-end">{{ __('accounting.debtor_payment_amount') }} ({{ $currency }})</th></tr></thead><tbody>
        @forelse($receivable->payments as $payment)<tr><td>{{ $payment->paid_on->format('Y-m-d') }}</td><td>{{ $payment->receivingAccount?->name }}</td><td>{{ $payment->reference ?? '—' }}</td><td>{{ $payment->creator?->name ?? '—' }}</td><td class="text-nowrap">{{ $payment->created_at?->format('Y-m-d H:i') }}</td><td class="text-end">{{ number_format((float) $payment->amount, 2) }}</td></tr>@empty<tr><td colspan="6" class="text-center text-muted">{{ __('accounting.debtor_no_payments') }}</td></tr>@endforelse
    </tbody></table></div></section>
    @if($receivable->historicalPayments->isNotEmpty())
    <section class="coa-panel p-3 mt-4">
        <h2 class="h5">{{ __('receivables.history_payments_title') }}</h2>
        <p class="text-muted small">{{ __('receivables.history_payments_hint') }}</p>
        @if($receivable->historicalPayments->isNotEmpty())
            <p>{{ __('receivables.history_itemized_total') }}: <strong>{{ $currency }} {{ number_format((float) $receivable->historicalPayments->sum('amount'), 2) }}</strong></p>
            <div class="table-responsive"><table class="table align-middle">
                <thead><tr><th>{{ __('accounting.debtor_paid_on') }}</th><th>{{ __('receivables.payment_details') }}</th><th>{{ __('receivables.registered_by') }}</th><th>{{ __('receivables.recorded_at') }}</th><th class="text-end">{{ __('accounting.debtor_payment_amount') }} ({{ $currency }})</th></tr></thead>
                <tbody>
                    @foreach($receivable->historicalPayments as $payment)
                        <tr>
                            <td class="text-nowrap">{{ $payment->paid_on->format('Y-m-d') }}<span class="badge text-bg-secondary d-block mt-1">{{ __('receivables.historical_payment') }}</span></td>
                            <td>
                                @foreach(['received_by' => 'receivables.original_received_by', 'payment_method' => 'receivables.historical_payment_method', 'reference' => 'accounting.reference', 'note' => 'accounting.debtor_note'] as $field => $label)
                                    @if(filled($payment->{$field}))<div style="white-space: pre-wrap; overflow-wrap: anywhere;"><strong>{{ __($label) }}:</strong> {{ $payment->{$field} }}</div>@endif
                                @endforeach
                            </td>
                            <td>{{ $payment->creator?->name ?? '—' }}</td>
                            <td class="text-nowrap">{{ $payment->created_at?->format('Y-m-d H:i') }}</td>
                            <td class="text-end">{{ number_format((float) $payment->amount, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table></div>
        @endif
    </section>
    @endif
</div>
@endsection

@push('scripts')
<script src="{{ asset('js/receivable-payment-mode.js') }}" defer></script>
@endpush
