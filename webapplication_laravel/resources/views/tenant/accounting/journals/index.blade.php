@extends('layouts.business')
@section('title', __('accounting.journals'))
@include('tenant.accounting.journals.styles')

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
@endphp
<div class="coa-page">
    <header class="coa-header align-items-start flex-wrap gap-3">
        <div class="flex-grow-1" style="min-width: 280px; max-width: 580px;">
            <div class="coa-eyebrow">
                <span>{{ __('accounting.module') }}</span>
                <span class="coa-plan"><i class="bi bi-stars" aria-hidden="true"></i> Enterprise</span>
            </div>
            <h1 class="mb-1">{{ __('accounting.journals') }}</h1>
            <p class="text-muted small mb-0">{{ __('accounting.journals_intro') }}</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap ms-auto">
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewOpeningBalances(auth()->user()))
                <a class="coa-button" href="{{ route('tenant.accounting.opening-balances.index') }}" title="{{ __('accounting.opening_balances') }}">
                    <i class="bi bi-sliders2" aria-hidden="true"></i>
                    <span>{{ __('accounting.opening_balances') }}</span>
                </a>
            @endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewLedger(auth()->user()))
                <a class="coa-button" href="{{ route('tenant.accounting.ledger.index') }}" title="{{ __('accounting.general_ledger') }}">
                    <i class="bi bi-book" aria-hidden="true"></i>
                    <span>{{ __('accounting.general_ledger') }}</span>
                </a>
            @endif

            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))
                <div class="dropdown">
                    <button class="coa-button dropdown-toggle d-inline-flex align-items-center gap-1.5" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <i class="bi bi-download" aria-hidden="true"></i>
                        <span>Export</span>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end shadow border rounded-3 p-1">
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 py-2 rounded-2 small" href="{{ route('tenant.accounting.journals.export-pdf', request()->except('page')) }}">
                                <i class="bi bi-file-earmark-pdf text-danger fs-6"></i>
                                <div>
                                    <span class="fw-semibold d-block">{{ __('accounting.export_pdf') }}</span>
                                    <span class="text-muted" style="font-size: 0.75rem;">Printable PDF statement</span>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 py-2 rounded-2 small" href="{{ route('tenant.accounting.journals.export-excel', request()->except('page')) }}">
                                <i class="bi bi-file-earmark-excel text-success fs-6"></i>
                                <div>
                                    <span class="fw-semibold d-block">{{ __('accounting.export_excel') }}</span>
                                    <span class="text-muted" style="font-size: 0.75rem;">Spreadsheet / CSV export</span>
                                </div>
                            </a>
                        </li>
                        <li>
                            <a class="dropdown-item d-flex align-items-center gap-2 py-2 rounded-2 small" href="{{ route('tenant.accounting.journals.export-zip', request()->except('page')) }}" title="{{ __('accounting.journal_zip_help') }}">
                                <i class="bi bi-file-earmark-zip text-primary fs-6"></i>
                                <div>
                                    <span class="fw-semibold d-block">{{ __('accounting.export_zip') }}</span>
                                    <span class="text-muted" style="font-size: 0.75rem;">Full audit receipts bundle</span>
                                </div>
                            </a>
                        </li>
                    </ul>
                </div>
            @endif

            @if($canManage)
                <a class="coa-button coa-button-primary fw-bold" href="{{ route('tenant.accounting.journals.create') }}">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>{{ __('accounting.add_journal') }}</span>
                </a>
            @endif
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

    @if($canSync)
        <details class="coa-panel fy-section journal-sync">
            <summary class="coa-panel-heading">
                <div class="coa-section-title">
                    <span class="coa-section-icon"><i class="bi bi-arrow-repeat" aria-hidden="true"></i></span>
                    <div>
                        <h2>{{ __('accounting.sync_operations_title') }}</h2>
                        <p>{{ __('accounting.sync_operations_hint') }}</p>
                    </div>
                </div>
                <i class="bi bi-chevron-down" aria-hidden="true"></i>
            </summary>
            <form action="{{ route('tenant.accounting.journals.sync-operations') }}" method="POST" class="p-3 pt-0">
                @csrf
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-md-5">
                        <label class="form-label" for="sync-period-id">{{ __('accounting.period') }}</label>
                        <select id="sync-period-id" name="period_id" class="form-select">
                            <option value="">{{ __('accounting.open_periods') }}</option>
                            @foreach($openPeriods as $period)
                                <option value="{{ $period->id }}">
                                    {{ $period->fiscalYear?->name }} · P{{ $period->period_number }} ({{ $period->starts_on->format('d M Y') }} – {{ $period->ends_on->format('d M Y') }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="sync-branch-id">{{ __('accounting.branch') }}</label>
                        <select id="sync-branch-id" name="branch_id" class="form-select">
                            @if(auth()->user()->isBusinessOwner())<option value="">{{ __('accounting.all_branches') }}</option>@endif
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((int) request('branch_id') === (int) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md-3">
                        <button type="submit" class="coa-button coa-button-primary w-100">
                            <i class="bi bi-cloud-arrow-down" aria-hidden="true"></i>{{ __('accounting.sync_now') }}
                        </button>
                    </div>
                </div>
            </form>
        </details>
    @endif

    <section class="coa-panel">
        <form method="GET" action="{{ route('tenant.accounting.journals.index') }}" class="p-3 border-bottom" style="border-color: var(--coa-line) !important;">
            <div class="row g-2 align-items-end">
                <div class="col-12 col-xl-3 col-lg-3">
                    <label for="journal-search" class="form-label small mb-1">{{ __('accounting.reference') }} / {{ __('accounting.description') }}</label>
                    <input id="journal-search" aria-label="{{ __('accounting.journal_search') }}" type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="JE-0001…">
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label for="journal-type" class="form-label small mb-1">{{ __('accounting.entry_type') }}</label>
                    <select id="journal-type" name="entry_type" class="form-select">
                        <option value="">— All Types —</option>
                        @foreach(['sale', 'customer_payment', 'sale_return', 'sale_cancellation', 'opening_stock', 'employee_loan_disbursement', 'employee_loan_repayment'] as $type)
                            <option value="{{ $type }}" @selected(request('entry_type') === $type)>{{ __('accounting.type_'.$type) }}</option>
                        @endforeach
                        <option value="purchase_receipt" @selected(request('entry_type') === 'purchase_receipt')>{{ __('accounting.type_purchase_receipt') }}</option>
                        <option value="supplier_payment" @selected(request('entry_type') === 'supplier_payment')>{{ __('accounting.type_supplier_payment') }}</option>
                        <option value="cash_transfer" @selected(request('entry_type') === 'cash_transfer')>{{ __('accounting.type_cash_transfer') }}</option>
                        <option value="manual" @selected(request('entry_type') === 'manual')>{{ __('accounting.type_manual') }}</option>
                        <option value="opening_balance" @selected(request('entry_type') === 'opening_balance')>{{ __('accounting.type_opening_balance') }}</option>
                        <option value="adjusting" @selected(request('entry_type') === 'adjusting')>{{ __('accounting.type_adjusting') }}</option>
                        <option value="operational_sync" @selected(request('entry_type') === 'operational_sync')>{{ __('accounting.type_operational_sync') }}</option>
                        <option value="reversal" @selected(request('entry_type') === 'reversal')>{{ __('accounting.type_reversal') }}</option>
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label for="journal-period" class="form-label small mb-1">{{ __('accounting.period') }}</label>
                    <select id="journal-period" name="period_id" class="form-select">
                        <option value="">— All Periods —</option>
                        @foreach($allPeriods as $period)
                            <option value="{{ $period->id }}" @selected((int) request('period_id') === (int) $period->id)>
                                {{ $period->fiscalYear?->name }} · P{{ $period->period_number }} ({{ $period->starts_on->format('M Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label for="journal-branch" class="form-label small mb-1">{{ __('accounting.branch') }}</label>
                    <select id="journal-branch" name="branch_id" class="form-select">
                        @if(auth()->user()->isBusinessOwner() || $branches->count() > 1)<option value="">{{ auth()->user()->isBusinessOwner() ? __('accounting.all_branches') : __('accounting.assigned_branches') }}</option>@endif
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) request('branch_id') === (int) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-3 col-lg-2">
                    <label for="journal-status" class="form-label small mb-1">{{ __('accounting.status') }}</label>
                    <select id="journal-status" name="status" class="form-select">
                        <option value="">{{ __('accounting.journal_all_statuses') }}</option>
                        <option value="posted" @selected(request('status') === 'posted')>{{ __('accounting.posted') }}</option>
                        <option value="reversed" @selected(request('status') === 'reversed')>{{ __('accounting.reversed') }}</option>
                    </select>
                </div>
                <div class="col-12 col-lg-1 d-flex gap-1.5 align-items-end">
                    <button type="submit" class="coa-button coa-button-primary w-100 px-2 py-1.5 d-inline-flex align-items-center justify-content-center" title="{{ __('accounting.journal_filter') }}">
                        <i class="bi bi-funnel" aria-hidden="true"></i>
                    </button>
                    @if(request()->hasAny(['q', 'entry_type', 'period_id', 'branch_id', 'status']))
                        <a class="coa-button px-2 py-1.5 d-inline-flex align-items-center justify-content-center" href="{{ route('tenant.accounting.journals.index') }}" title="{{ __('accounting.journal_reset') }}">
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </a>
                    @endif
                </div>
            </div>
        </form>

        @if($entries->isEmpty())
            <div class="coa-empty">
                <div class="coa-empty-icon"><i class="bi bi-journal-bookmark" aria-hidden="true"></i></div>
                <h2>{{ __('accounting.no_journals') }}</h2>
                <p>{{ __('accounting.journal_empty_hint') }}</p>
                @if($canManage)
                    <a class="coa-button coa-button-primary" href="{{ route('tenant.accounting.journals.create') }}">
                        <i class="bi bi-plus-lg" aria-hidden="true"></i>{{ __('accounting.add_journal') }}
                    </a>
                @endif
            </div>
        @else
            <div class="journal-register-heading">
                <h2>{{ __('accounting.journal_register') }}</h2>
                <span>{{ __('accounting.journal_showing', ['first' => $entries->firstItem(), 'last' => $entries->lastItem(), 'total' => $entries->total()]) }}</span>
            </div>
            <div class="fy-table-scroll">
                <table class="journal-register journal-list">
                    <caption class="visually-hidden">{{ __('accounting.journal_register') }} · {{ $currency }}</caption>
                    <thead>
                        <tr>
                            <th scope="col" style="width: 36px;"></th>
                            <th scope="col">{{ __('accounting.entry_date') }}</th>
                            <th scope="col">{{ __('accounting.entry_number') }} / {{ __('accounting.description') }}</th>
                            <th scope="col">{{ __('accounting.entry_type') }} / {{ __('accounting.branch') }}</th>
                            <th scope="col" class="journal-amount">
                                {{ __('accounting.debit') }} <span>({{ $currency }})</span>
                                <i class="bi bi-info-circle text-muted ms-1" data-bs-toggle="tooltip" title="{{ __('accounting.journal_double_entry_tooltip') }}"></i>
                            </th>
                            <th scope="col" class="journal-amount">
                                {{ __('accounting.credit') }} <span>({{ $currency }})</span>
                            </th>
                            <th scope="col">{{ __('accounting.status') }}</th>
                            <th scope="col"><span class="visually-hidden">{{ __('accounting.actions') }}</span></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($entries as $entry)
                            <tr class="journal-list-row" data-journal-url="{{ route('tenant.accounting.journals.show', $entry) }}">
                                <td class="text-center px-1">
                                    @if($entry->lines->isNotEmpty())
                                        <button type="button" class="btn btn-sm btn-link text-muted p-0 js-toggle-journal-lines" data-target="#journal-lines-{{ $entry->id }}" title="{{ __('accounting.view_breakdown') }}" style="font-size: 0.85rem;">
                                            <i class="bi bi-chevron-down"></i>
                                        </button>
                                    @endif
                                </td>
                                <td class="journal-date">{{ $entry->entry_date->format('d M Y') }}</td>
                                <td>
                                    @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="journal-number" href="{{ route('tenant.accounting.journals.show', $entry) }}">{{ $entry->entry_number }}</a>@endif
                                    <div class="journal-list-description">{{ $entry->description }}</div>
                                    @if($entry->reference)
                                        <div class="journal-reference">{{ $entry->reference }}</div>
                                    @endif
                                </td>
                                <td>
                                    <span class="journal-type">{{ __('accounting.type_'.$entry->entry_type) }}</span>
                                    <div class="journal-memo">{{ $entry->branch?->name ?? __('accounting.all_branches') }}</div>
                                </td>
                                <td class="journal-amount journal-list-total">{{ number_format((float) $entry->total_debit, 2) }}</td>
                                <td class="journal-amount journal-list-total">{{ number_format((float) $entry->total_credit, 2) }}</td>
                                <td><span class="fy-status {{ $entry->status === 'posted' ? 'fy-status-open' : 'fy-status-closed' }}"><i class="bi {{ $entry->status === 'posted' ? 'bi-check2-circle' : 'bi-arrow-counterclockwise' }}" aria-hidden="true"></i>{{ __('accounting.'.$entry->status) }}</span></td>
                                <td>
                                    <div class="d-inline-flex align-items-center gap-1">
                                        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="journal-open" href="{{ route('tenant.accounting.journals.receipt', ['journalEntry' => $entry, 'download' => 1]) }}" aria-label="{{ __('accounting.download_receipt_pdf') }} {{ $entry->entry_number }}" title="{{ __('accounting.download_receipt_pdf') }}"><i class="bi bi-file-earmark-pdf" aria-hidden="true"></i></a>@endif
                                        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="journal-open" href="{{ route('tenant.accounting.journals.show', $entry) }}" aria-label="{{ __('accounting.view_journal') }} {{ $entry->entry_number }}" title="{{ __('accounting.view_journal') }}"><i class="bi bi-arrow-up-right" aria-hidden="true"></i></a>@endif
                                    </div>
                                </td>
                            </tr>
                            @if($entry->lines->isNotEmpty())
                                <tr id="journal-lines-{{ $entry->id }}" class="journal-lines-row d-none bg-light bg-opacity-50">
                                    <td colspan="8" class="p-3">
                                        <div class="p-2 rounded-3 border bg-white shadow-sm" style="font-size: 0.82rem;">
                                            <div class="d-flex justify-content-between align-items-center mb-2 px-2 pb-1 border-bottom">
                                                <span class="fw-bold text-muted small text-uppercase" style="letter-spacing: 0.05em;">
                                                    <i class="bi bi-list-columns me-1"></i> {{ __('accounting.view_breakdown') }} ({{ $entry->lines->count() }})
                                                </span>
                                                <span class="small text-muted">{{ $entry->description }}</span>
                                            </div>
                                            <table class="table table-sm table-borderless mb-0 align-middle">
                                                <thead>
                                                    <tr class="text-muted border-bottom" style="font-size: 0.74rem;">
                                                        <th class="ps-2">{{ __('accounting.account') }}</th>
                                                        <th>{{ __('accounting.branch') }}</th>
                                                        <th>{{ __('accounting.memo') }}</th>
                                                        <th class="text-end pe-3">{{ __('accounting.debit') }} ({{ $currency }})</th>
                                                        <th class="text-end pe-2">{{ __('accounting.credit') }} ({{ $currency }})</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach($entry->lines as $line)
                                                        <tr>
                                                            <td class="ps-2">
                                                                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewLedger(auth()->user()) && $line->account)
                                                                    <a href="{{ route('tenant.accounting.ledger.index', ['account_id' => $line->account->id, 'branch_id' => $entry->branch_id]) }}" class="fw-semibold text-primary text-decoration-none">
                                                                        {{ $line->account->code }} — {{ $line->account->name }}
                                                                        <i class="bi bi-box-arrow-up-right ms-1 text-muted" style="font-size: 0.7rem;"></i>
                                                                    </a>
                                                                @else
                                                                    <span class="fw-semibold">{{ $line->account?->code }} — {{ $line->account?->name }}</span>
                                                                @endif
                                                            </td>
                                                            <td class="text-muted">{{ $line->branch?->name ?? ($entry->branch?->name ?? '—') }}</td>
                                                            <td class="text-muted">{{ $line->description ?? $line->memo ?: '—' }}</td>
                                                            <td class="text-end pe-3 fw-semibold {{ (float) $line->debit > 0 ? 'text-primary' : 'text-muted' }}">
                                                                {{ (float) $line->debit > 0 ? number_format((float) $line->debit, 2) : '—' }}
                                                            </td>
                                                            <td class="text-end pe-2 fw-semibold {{ (float) $line->credit > 0 ? 'text-success' : 'text-muted' }}">
                                                                {{ (float) $line->credit > 0 ? number_format((float) $line->credit, 2) : '—' }}
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </section>

    @if($entries->hasPages())
        <div class="mt-3">{{ $entries->links() }}</div>
    @endif
</div>
@endsection


@push('scripts')
<script>
    document.querySelectorAll('[data-journal-url]').forEach(function (row) {
        row.addEventListener('click', function (event) {
            if (event.target.closest('a, button, input, select, textarea, .js-toggle-journal-lines') || window.getSelection().toString()) return;
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey || event.button !== 0) return;
            window.location.assign(row.dataset.journalUrl);
        });
    });

    document.querySelectorAll('.js-toggle-journal-lines').forEach(function (btn) {
        btn.addEventListener('click', function (event) {
            event.stopPropagation();
            event.preventDefault();
            const targetId = btn.dataset.target;
            const targetRow = document.querySelector(targetId);
            if (!targetRow) return;
            const isHidden = targetRow.classList.contains('d-none');
            targetRow.classList.toggle('d-none');
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isHidden ? 'bi bi-chevron-up' : 'bi bi-chevron-down';
            }
        });
    });

    if (typeof bootstrap !== 'undefined' && bootstrap.Tooltip) {
        document.querySelectorAll('[data-bs-toggle="tooltip"]').forEach(el => new bootstrap.Tooltip(el));
    }
</script>
@endpush
