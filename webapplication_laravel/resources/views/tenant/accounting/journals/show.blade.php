@extends('layouts.business')
@section('title', $entry->entry_number.' · '.__('accounting.journals'))
@include('tenant.accounting.journals.styles')

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
@endphp
<div class="coa-page">
    <header class="coa-header">
        <div>
            <div class="coa-eyebrow">
                <span>{{ __('accounting.module') }}</span>
                <span class="coa-plan"><i class="bi bi-stars" aria-hidden="true"></i> Enterprise</span>
            </div>
            <h1>{{ $entry->entry_number }}</h1>
            <p>{{ $entry->description }}</p>
        </div>
        <div class="fy-actions">
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button coa-button-primary" href="{{ route('tenant.accounting.journals.receipt', $entry) }}" target="_blank" rel="noopener">
                <i class="bi bi-printer" aria-hidden="true"></i>{{ __('accounting.print_receipt') }}
            </a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.journals.receipt', ['journalEntry' => $entry->id, 'download' => 1]) }}">
                <i class="bi bi-file-earmark-pdf" aria-hidden="true"></i>{{ __('accounting.download_receipt_pdf') }}
            </a>@endif
            @if($canReverse)
                <button type="button" class="coa-button coa-button-danger" onclick="document.getElementById('reverse-journal-dialog').showModal()">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>{{ __('accounting.reverse_entry') }}
                </button>
            @endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.journals.index') }}">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>{{ __('accounting.back_journals') }}
            </a>@endif
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success mb-3">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger mb-3">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="coa-panel journal-detail-meta" aria-label="{{ __('accounting.view_journal') }}">
        <dl>
            <div><dt>{{ __('accounting.entry_date') }}</dt><dd>{{ $entry->entry_date->format('d M Y') }}</dd></div>
            <div><dt>{{ __('accounting.reference') }}</dt><dd>{{ $entry->reference ?: '—' }}</dd></div>
            <div><dt>{{ __('accounting.entry_type') }}</dt><dd>{{ __('accounting.type_'.$entry->entry_type) }}</dd></div>
            <div><dt>{{ __('accounting.branch') }}</dt><dd>{{ $entry->branch?->name ?? __('accounting.all_branches') }}</dd></div>
            <div><dt>{{ __('accounting.period') }}</dt><dd>@if($entry->period){{ $entry->period->fiscalYear?->name }} · P{{ $entry->period->period_number }}@else — @endif</dd></div>
            <div><dt>{{ __('accounting.status') }}</dt><dd><span class="fy-status {{ $entry->status === 'posted' ? 'fy-status-open' : 'fy-status-closed' }}">{{ __('accounting.'.$entry->status) }}</span>
                @if($entry->reversedEntry)
                    @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="journal-number" href="{{ route('tenant.accounting.journals.show', $entry->reversedEntry) }}">{{ __('accounting.reversed_by_entry', ['number' => $entry->reversedEntry->entry_number]) }}</a>@endif
                @endif
            </dd></div>
            @if(!empty($sourcePurchase))
                <div><dt>{{ __('accounting.payables_col_supplier') }}</dt><dd>{{ $sourcePurchase->supplier?->name ?? '—' }}</dd></div>
                <div><dt>{{ __('accounting.reference') }}</dt><dd><a class="journal-number" href="{{ route('tenant.purchases.show', $sourcePurchase->id) }}">{{ $sourcePurchase->purchase_no }}</a>@if(!empty($sourcePayment)) · {{ strtoupper(str_replace('_', ' ', (string) $sourcePayment->method)) }}@endif</dd></div>
            @endif
        </dl>
    </section>

    <section class="coa-panel">
        <div class="journal-register-heading"><h2>{{ __('accounting.journal_particulars') }}</h2><span>{{ $currency }}</span></div>
        <div class="fy-table-scroll">
            <table class="fy-table journal-detail-lines">
                <thead>
                    <tr>
                        <th>#</th>
                        <th>{{ __('accounting.code') }}</th>
                        <th>{{ __('accounting.name') }}</th>
                        <th>{{ __('accounting.line_description') }}</th>
                        <th class="text-end">{{ __('accounting.debit') }} ({{ $currency }})</th>
                        <th class="text-end">{{ __('accounting.credit') }} ({{ $currency }})</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($entry->lines as $line)
                        <tr>
                            <td>{{ $line->line_number }}</td>
                            <td class="coa-account-code">{{ $line->account?->code }}</td>
                            <td class="{{ (float) $line->credit > 0 ? 'journal-credit-cell' : '' }}">
                                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewLedger(auth()->user()))<a href="{{ route('tenant.accounting.ledger.index', ['account_id' => $line->account_id]) }}">
                                    {{ $line->account?->name }}
                                </a>@endif
                            </td>
                            <td>{{ $line->description ?: $entry->description }}</td>
                            <td class="text-end fw-semibold">{{ (float) $line->debit > 0 ? number_format((float) $line->debit, 2) : '—' }}</td>
                            <td class="text-end fw-semibold">{{ (float) $line->credit > 0 ? number_format((float) $line->credit, 2) : '—' }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="4" class="text-end">{{ __('messages.total') }}</th>
                        <th class="text-end">{{ number_format((float) $entry->total_debit, 2) }}</th>
                        <th class="text-end">{{ number_format((float) $entry->total_credit, 2) }}</th>
                    </tr>
                </tfoot>
            </table>
        </div>
    </section>

    @if($canReverse)
        <dialog id="reverse-journal-dialog" class="fy-dialog">
            <h2>{{ __('accounting.reverse_entry') }} ({{ $entry->entry_number }})</h2>
            <p>{{ __('accounting.reverse_hint') }}</p>
            <form action="{{ route('tenant.accounting.journals.reverse', $entry) }}" method="POST">
                @csrf
                <div class="mb-3">
                    <label class="form-label" for="reversal_date">{{ __('accounting.entry_date') }}</label>
                    <input type="date" id="reversal_date" name="reversal_date" value="{{ $entry->entry_date->toDateString() }}" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="reversal_reason">{{ __('accounting.reason') }} *</label>
                    <textarea id="reversal_reason" name="reason" rows="3" class="form-control" required placeholder="{{ __('accounting.action_reason_hint') }}"></textarea>
                </div>
                <div class="fy-actions">
                    <button type="button" class="coa-button" onclick="document.getElementById('reverse-journal-dialog').close()">{{ __('accounting.cancel') }}</button>
                    <button type="submit" class="coa-button coa-button-danger">{{ __('accounting.reverse_entry') }}</button>
                </div>
            </form>
        </dialog>
    @endif
</div>
@endsection

