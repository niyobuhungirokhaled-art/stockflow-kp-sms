@extends('layouts.business')

@section('title', __('accounting.payables_title'))

@push('styles')
<style>
    .coa-payables-shell {
        --ap-surface: #ffffff;
        --ap-surface-muted: #f8fafc;
        --ap-border: #e2e8f0;
        --ap-text: #0f172a;
        --ap-muted: #64748b;
        --ap-primary: #2563eb;
        color: var(--ap-text);
    }

    html[data-bs-theme="dark"] .coa-payables-shell {
        --ap-surface: #0f172a;
        --ap-surface-muted: #111c33;
        --ap-border: #1e293b;
        --ap-text: #f1f5f9;
        --ap-muted: #94a3b8;
        --ap-primary: #3b82f6;
    }

    .ap-card {
        background: var(--ap-surface);
        border: 1px solid var(--ap-border);
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
    }

    .ap-kpi-card {
        background: var(--ap-surface);
        border: 1px solid var(--ap-border);
        border-radius: 12px;
        padding: 1rem 1.15rem;
        height: 100%;
    }

    .ap-code-pill {
        font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
        font-size: 0.75rem;
        font-weight: 700;
        padding: 0.2rem 0.5rem;
        border-radius: 6px;
        background: rgba(37, 99, 235, 0.1);
        color: var(--ap-primary);
    }

    .ap-table th {
        font-size: 0.72rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
        color: var(--ap-muted);
        background: var(--ap-surface-muted);
        border-bottom: 1px solid var(--ap-border);
        padding: 0.8rem 1rem;
    }

    .ap-table td {
        padding: 0.9rem 1rem;
        border-bottom: 1px solid var(--ap-border);
        vertical-align: middle;
        color: var(--ap-text);
        font-size: 0.875rem;
    }

    .ap-filter-pill {
        border-radius: 999px;
        font-size: 0.8rem;
        font-weight: 600;
        padding: 0.35rem 0.9rem;
        border: 1px solid var(--ap-border);
        color: var(--ap-muted);
        background: var(--ap-surface);
        text-decoration: none;
        transition: all 0.15s ease;
    }

    .ap-filter-pill.active,
    .ap-filter-pill:hover {
        background: var(--ap-primary);
        border-color: var(--ap-primary);
        color: #ffffff;
    }
</style>
@endpush

@section('content')
@php
    $purchaseAcc = $mappedAccounts['product_purchases'] ?? null;
    $apAcc = $mappedAccounts['accounts_payable'] ?? null;
    $cashAcc = $mappedAccounts['payment_cash'] ?? null;
    $bankAcc = $mappedAccounts['payment_bank'] ?? null;
    $mobileAcc = $mappedAccounts['payment_mobile'] ?? null;
    $inventoryAcc = $mappedAccounts['inventory_asset'] ?? null;
    $expenseAcc = $mappedAccounts['operating_expenses'] ?? null;

    $postingAccounts = $postingAccounts ?? collect();

    $priorityMapMeta = collect([
        ['key' => 'accounts_payable', 'label' => 'Accounts Payable', 'acc' => $apAcc],
        ['key' => 'operating_expenses', 'label' => 'Operating Expenses', 'acc' => $expenseAcc],
        ['key' => 'payment_cash', 'label' => 'Cash Payment', 'acc' => $cashAcc],
        ['key' => 'payment_bank', 'label' => 'Bank / Cheque Payment', 'acc' => $bankAcc],
        ['key' => 'payment_mobile', 'label' => 'Mobile Money Payment', 'acc' => $mobileAcc],
        ['key' => 'product_purchases', 'label' => 'Inventory', 'acc' => $purchaseAcc],
        ['key' => 'inventory_asset', 'label' => 'Inventory Asset', 'acc' => $inventoryAcc],
    ])->filter(fn ($row) => $row['acc'] !== null)
      ->unique(fn ($row) => $row['acc']->id)
      ->values();

    $priorityIds = $priorityMapMeta->pluck('acc.id')->map(fn ($id) => (int) $id)->all();
    $otherPostingAccounts = $postingAccounts->reject(fn ($acc) => in_array((int) $acc->id, $priorityIds, true))->values();
@endphp

<div class="container-fluid py-3 coa-payables-shell">
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 mb-2 fw-semibold" style="font-size: 0.73rem;">
                <i class="bi bi-bank2 me-1"></i> {{ __('accounting.payables_eyebrow') }}
            </span>
            <h1 class="h4 fw-bold mb-1">{{ __('accounting.payables_title') }}</h1>
            <p class="text-muted small mb-0" style="max-width: 760px;">
                {{ __('accounting.payables_subtitle') }}
            </p>
        </div>

        <div class="d-flex flex-wrap gap-2">
            @if($canManage)
                <button type="button" class="btn btn-primary btn-sm fw-semibold" data-bs-toggle="modal" data-bs-target="#newPaymentVoucherModal">
                    <i class="bi bi-receipt-cutoff me-1"></i> {{ __('accounting.new_payment_voucher_btn') }}
                </button>
            @endif
        </div>
    </div>

    @if(session('status'))
        <div class="alert alert-success border-0 shadow-sm d-flex flex-wrap align-items-center gap-2 mb-3">
            <i class="bi bi-check-circle-fill"></i>
            <span>{{ session('status') }}</span>
            @if(session('journal_entry_id') && app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))
                <div class="ms-auto d-flex flex-wrap align-items-center gap-2">
                    @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="btn btn-sm btn-outline-success fw-semibold" href="{{ route('tenant.accounting.journals.receipt', ['journalEntry' => session('journal_entry_id'), 'download' => 1]) }}">
                        <i class="bi bi-file-earmark-pdf me-1" aria-hidden="true"></i>{{ __('accounting.download_receipt_pdf') }}
                    </a>@endif
                    @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="alert-link text-nowrap small" href="{{ route('tenant.accounting.journals.show', session('journal_entry_id')) }}">
                        <i class="bi bi-journal-check me-1" aria-hidden="true"></i>{{ session('journal_entry_number') }}
                    </a>@endif
                </div>
            @endif
        </div>
    @endif

    @if(session('error'))
        <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center gap-2 mb-3">
            <i class="bi bi-exclamation-triangle-fill"></i>
            <span>{{ session('error') }}</span>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm mb-3">
            <ul class="mb-0 small">
                @foreach($errors->all() as $err)
                    <li>{{ $err }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-sm-6 col-xl-3">
            <div class="ap-kpi-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">{{ __('accounting.payables_kpi_total_purchases') }}</span>
                    @if($purchaseAcc)
                        <span class="ap-code-pill">{{ $purchaseAcc->code }}</span>
                    @endif
                </div>
                <div class="h4 fw-bold mb-0">{{ number_format($summary['total_purchases'], 2) }} <small class="fs-6 fw-normal text-muted">{{ $currency }}</small></div>
                <div class="text-muted small mt-1">{{ $purchaseAcc?->name ?? 'Product Purchases' }}</div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="ap-kpi-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">{{ __('accounting.payables_kpi_pending_drafts') }}</span>
                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle">{{ $summary['draft_count'] }}</span>
                </div>
                <div class="h4 fw-bold text-warning mb-0">{{ number_format($summary['draft_count']) }}</div>
                <div class="text-muted small mt-1">{{ __('accounting.payables_kpi_pending_drafts_hint') }}</div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="ap-kpi-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">{{ __('accounting.payables_kpi_unpaid_balance') }}</span>
                    @if($apAcc)
                        <span class="ap-code-pill">{{ $apAcc->code }}</span>
                    @endif
                </div>
                <div class="h4 fw-bold text-danger mb-0">{{ number_format($summary['total_due'], 2) }} <small class="fs-6 fw-normal text-muted">{{ $currency }}</small></div>
                <div class="text-muted small mt-1">{{ $apAcc?->name ?? 'Accounts Payable' }} ({{ $summary['unpaid_count'] }} bills)</div>
            </div>
        </div>

        <div class="col-sm-6 col-xl-3">
            <div class="ap-kpi-card">
                <div class="d-flex justify-content-between align-items-center mb-1">
                    <span class="text-muted small fw-semibold text-uppercase" style="font-size: 0.7rem;">{{ __('accounting.payables_kpi_paid_by_finance') }}</span>
                    <span class="badge bg-success-subtle text-success border border-success-subtle">{{ $summary['paid_count'] }}</span>
                </div>
                <div class="h4 fw-bold text-success mb-0">{{ number_format($summary['total_paid'], 2) }} <small class="fs-6 fw-normal text-muted">{{ $currency }}</small></div>
                <div class="text-muted small mt-1">
                    Cash ({{ $cashAcc?->code ?? '1110' }}) · Bank ({{ $bankAcc?->code ?? '1121' }}) · Mobile ({{ $mobileAcc?->code ?? '1131' }})
                </div>
            </div>
        </div>
    </div>

    <!-- Filters & Table -->
    <div class="ap-card overflow-hidden">
        <div class="p-3 border-bottom d-flex flex-wrap align-items-center justify-content-between gap-3">
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewPayables(auth()->user()))<a href="{{ route('tenant.accounting.payables.index', array_filter(['branch_id' => $selectedBranchId, 'filter' => 'all'])) }}"
                   class="ap-filter-pill {{ $filter === 'all' ? 'active' : '' }}">
                    {{ __('accounting.payables_filter_all') }}
                </a>@endif
                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewPayables(auth()->user()))<a href="{{ route('tenant.accounting.payables.index', array_filter(['branch_id' => $selectedBranchId, 'filter' => 'unpaid'])) }}"
                   class="ap-filter-pill {{ $filter === 'unpaid' ? 'active' : '' }}">
                    {{ __('accounting.payables_filter_unpaid') }} ({{ $summary['unpaid_count'] }})
                </a>@endif
                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewPayables(auth()->user()))<a href="{{ route('tenant.accounting.payables.index', array_filter(['branch_id' => $selectedBranchId, 'filter' => 'draft'])) }}"
                   class="ap-filter-pill {{ $filter === 'draft' ? 'active' : '' }}">
                    {{ __('accounting.payables_filter_draft') }} ({{ $summary['draft_count'] }})
                </a>@endif
                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewPayables(auth()->user()))<a href="{{ route('tenant.accounting.payables.index', array_filter(['branch_id' => $selectedBranchId, 'filter' => 'paid'])) }}"
                   class="ap-filter-pill {{ $filter === 'paid' ? 'active' : '' }}">
                    {{ __('accounting.payables_filter_paid') }} ({{ $summary['paid_count'] }})
                </a>@endif
            </div>

            @if($branches->count() > 1)
                <form method="GET" action="{{ route('tenant.accounting.payables.index') }}" class="d-flex align-items-center gap-2">
                    <input type="hidden" name="filter" value="{{ $filter }}">
                    <select name="branch_id" class="form-select form-select-sm" onchange="this.form.submit()">
                        @if(auth()->user()->isBusinessOwner() || auth()->user()->canAccessMultipleBranches() || $branches->count() > 1)<option value="" @selected(empty($selectedBranchId))>{{ __('accounting.all_branches') }}</option>@endif
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected($selectedBranchId === (int) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        <div class="table-responsive">
            <table class="table ap-table mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">{{ __('accounting.payables_col_purchase') }}</th>
                        <th>{{ __('accounting.payables_col_supplier') }}</th>
                        <th>{{ __('accounting.payables_col_items') }}</th>
                        <th class="text-center">{{ __('accounting.payables_col_stage') }}</th>
                        <th class="text-end">{{ __('accounting.payables_col_total') }}</th>
                        <th class="text-end">{{ __('accounting.payables_col_paid') }}</th>
                        <th class="text-end">{{ __('accounting.payables_col_due') }}</th>
                        <th class="text-end pe-4">{{ __('accounting.payables_col_actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($purchases as $purchase)
                        @php
                            $pTotal = round((float) $purchase->total, 2);
                            $pPaid = round((float) $purchase->paid_amount, 2);
                            $pDue = max(0, round($pTotal - $pPaid, 2));
                            $isDraft = $purchase->store_status === 'draft';
                        @endphp
                        <tr class="{{ $selectedPurchaseId === (int) $purchase->id ? 'table-primary' : '' }}">
                            <td class="ps-4">
                                <a href="{{ route('tenant.purchases.show', $purchase->id) }}" class="fw-bold text-primary text-decoration-none">
                                    {{ $purchase->purchase_no }}
                                </a>
                                @if(($purchase->correction_review['status'] ?? null) === 'corrected')
                                    <div class="mt-1">
                                        <span class="badge bg-success-subtle text-success border border-success-subtle"><i class="bi bi-check2-circle me-1"></i>{{ __('accounting.purchase_corrected_title') }}</span>
                                        <small class="d-block text-muted mt-1">{{ __('accounting.purchase_corrected_by', ['name' => $purchase->correction_review['corrected_by_name']]) }}</small>
                                    </div>
                                @elseif(($purchase->correction_review['status'] ?? null) === 'returned')
                                    <div class="mt-1"><span class="badge bg-warning-subtle text-warning border border-warning-subtle">{{ __('accounting.purchase_returned_title') }}</span></div>
                                @endif

                                <div class="text-muted small">
                                    {{ $purchase->purchase_date?->format('d M Y') }} · {{ $purchase->branch?->name ?? '-' }}
                                </div>
                            </td>
                            <td>
                                <div class="fw-semibold">{{ $purchase->supplier?->name ?? 'Walk-in / General Supplier' }}</div>
                                @if($purchase->supplier?->phone)
                                    <div class="text-muted small">{{ $purchase->supplier->phone }}</div>
                                @endif
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    @foreach($purchase->items->take(2) as $item)
                                        <span class="badge bg-light text-secondary border px-2 py-1" style="font-size: 0.72rem;">
                                            {{ \Illuminate\Support\Str::limit($item->product?->name ?? 'Item', 18) }} ({{ format_quantity($item->quantity) }})
                                        </span>
                                    @endforeach
                                    @if($purchase->items->count() > 2)
                                        <span class="text-muted small">+{{ $purchase->items->count() - 2 }}</span>
                                    @endif
                                </div>
                            </td>
                            <td class="text-center">
                                @if($isDraft)
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                                        <i class="bi bi-file-earmark-text me-1"></i> Draft Proposal
                                    </span>
                                @else
                                    <span class="badge bg-info-subtle text-info border border-info-subtle px-2.5 py-1 rounded-pill" style="font-size: 0.72rem;">
                                        <i class="bi bi-box-seam me-1"></i> Received in Stock
                                    </span>
                                @endif
                            </td>
                            <td class="text-end fw-bold">
                                {{ number_format($pTotal, 2) }}
                            </td>
                            <td class="text-end">
                                <div class="fw-semibold text-success">{{ number_format($pPaid, 2) }}</div>
                                @if($purchase->payments->isNotEmpty())
                                    <div class="d-flex justify-content-end flex-wrap gap-1 mt-1">
                                        @foreach($purchase->payments->pluck('method')->unique() as $m)
                                            <span class="badge bg-primary-subtle text-primary text-uppercase" style="font-size: 0.65rem;">
                                                {{ str_replace('_', ' ', $m) }}
                                            </span>
                                        @endforeach
                                    </div>
                                    @if(auth()->user()->isBusinessOwner())
                                        @foreach($purchase->payments as $fundingPayment)
                                            @if((float) $fundingPayment->amount > 0 && !$fundingPayment->reversal)
                                            <div class="small mt-1">
                                                @if($fundingPayment->funding_scope)
                                                    {{ __('accounting.funding_'.$fundingPayment->funding_scope) }}
                                                @elseif(in_array($fundingPayment->id, $fundingReviewPaymentIds, true))
                                                    <a href="{{ route('tenant.accounting.payables.funding', [$purchase, $fundingPayment]) }}">{{ __('accounting.funding_review') }} #{{ $fundingPayment->id }}</a>
                                                @endif
                                            </div>
                                            @endif
                                        @endforeach
                                    @endif
                                @endif
                            </td>
                            <td class="text-end">
                                @if($pDue > 0.005)
                                    <span class="fw-bold text-danger">{{ number_format($pDue, 2) }}</span>
                                @else
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-2 py-1">Paid</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-inline-flex align-items-center gap-1.5">
                                    @if($canManage && $isDraft && $purchase->creator)
                                        <button type="button" class="btn btn-sm btn-outline-warning d-inline-flex align-items-center gap-2 text-nowrap rounded-3 px-3 py-2"
                                                data-bs-toggle="modal" data-bs-target="#purchaseCorrectionModal"
                                                data-return-url="{{ route('tenant.accounting.payables.return-for-correction', $purchase) }}"
                                                data-purchase-no="{{ $purchase->purchase_no }}"
                                                data-supplier="{{ $purchase->supplier?->name ?? '-' }}"
                                                data-creator="{{ $purchase->creator->name }}">
                                            <i class="bi bi-arrow-return-left" aria-hidden="true"></i>{{ __('accounting.purchase_correction_return') }}
                                        </button>
                                    @endif
                                    @if($canManage && $isDraft && app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReceivePurchaseStock(auth()->user()))
                                        <form method="POST" action="{{ route('tenant.accounting.payables.activate', $purchase->id) }}" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-success fw-semibold" title="{{ __('accounting.payables_btn_receive_stock') }}">
                                                <i class="bi bi-check2-circle me-1"></i> {{ __('accounting.payables_btn_receive_stock') }}
                                            </button>
                                        </form>
                                    @endif

                                    @if($canManage && $pDue > 0.005 && (!$isDraft || app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canReceivePurchaseStock(auth()->user())))
                                        <button type="button"
                                                class="btn btn-sm btn-primary fw-semibold open-finance-pay-modal"
                                                data-bs-toggle="modal"
                                                data-bs-target="#financePayModal"
                                                data-purchase-id="{{ $purchase->id }}"
                                                data-branch-id="{{ $purchase->branch_id }}"
                                                data-purchase-no="{{ $purchase->purchase_no }}"
                                                data-supplier="{{ $purchase->supplier?->name ?? 'General Supplier' }}"
                                                data-total="{{ number_format($pTotal, 2, '.', '') }}"
                                                data-paid="{{ number_format($pPaid, 2, '.', '') }}"
                                                data-due="{{ number_format($pDue, 2, '.', '') }}"
                                                data-is-draft="{{ $isDraft ? '1' : '0' }}"
                                                data-pay-url="{{ route('tenant.accounting.payables.pay', $purchase->id) }}">
                                            <i class="bi bi-wallet2 me-1"></i>
                                            {{ $isDraft ? __('accounting.payables_btn_approve_and_pay') : __('accounting.payables_btn_pay_supplier') }}
                                        </button>
                                    @endif

                                    @if(!$isDraft || $purchase->payments->isNotEmpty())
                                        @if($canManage && !$purchase->has_sold_items && $purchase->payments->contains(fn ($payment) => (float) $payment->amount > 0 && !$payment->reversal))
                                        <button class="btn btn-sm btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#reversePurchasePayments-{{ $purchase->id }}">{{ __('accounting.purchase_reverse_payment') }}</button>
                                        @endif
                                        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewPayables(auth()->user()))<a href="{{ route('tenant.accounting.payables.voucher', ['purchase' => $purchase->id, 'download' => 1]) }}" class="btn btn-sm btn-outline-danger" title="{{ __('accounting.download_receipt_pdf') }}">
                                            <i class="bi bi-file-earmark-pdf"></i>
                                        </a>@endif
                                    @endif

                                    <a href="{{ route('tenant.purchases.show', $purchase->id) }}" class="btn btn-sm btn-outline-secondary" title="View Purchase">
                                        <i class="bi bi-eye"></i>
                                    </a>

                                    @if($canManage || auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('manage_purchases'))
                                        <form method="POST"
                                              action="{{ route('tenant.accounting.payables.destroy', $purchase->id) }}"
                                              class="d-inline"
                                              onsubmit="return confirm('Are you sure you want to delete purchase {{ $purchase->purchase_no }}? This will remove the purchase, reverse its stock, and clean up its accounting entries.');">
                                            @csrf
                                            @method('DELETE')
                                            @if($selectedBranchId)
                                                <input type="hidden" name="branch_id" value="{{ $selectedBranchId }}">
                                            @endif
                                            @if($filter !== 'all')
                                                <input type="hidden" name="filter" value="{{ $filter }}">
                                            @endif
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete Purchase">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                {{ __('accounting.payables_empty') }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($canManage)@include('tenant.accounting.payables.reverse-payments')@endif
        @if($purchases->hasPages())
            <div class="p-3 border-top">
                {{ $purchases->links() }}
            </div>
        @endif
    </div>
</div>

@if($canManage)
    @include('tenant.accounting.payables.return-for-correction')
@endif

<!-- Finance Supplier Payment Modal -->
@if($canManage)
<div class="modal fade" id="financePayModal" tabindex="-1" aria-labelledby="financePayModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form id="financePayForm" method="POST" action="" class="modal-content border-0 shadow-lg rounded-4">
            @csrf
            <div class="modal-header border-bottom">
                <div>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-2.5 py-1 mb-1" style="font-size: 0.7rem;">
                        <i class="bi bi-bank2 me-1"></i> Finance Supplier Payment
                    </span>
                    <h5 class="modal-title fw-bold mb-0" id="financePayModalLabel">
                        <span id="modalPurchaseNo">PUR-00001</span> · <span id="modalSupplierName" class="text-muted fw-semibold">Supplier</span>
                    </h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div id="modalDraftNotice" class="alert alert-warning border-0 small py-2 px-3 mb-3 d-none">
                    <i class="bi bi-info-circle-fill me-1"></i>
                    {{ __('accounting.payables_modal_draft_notice') }}
                </div>

                <div class="p-3 rounded-3 bg-light border mb-3">
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">{{ __('accounting.payables_col_total') }} ({{ $purchaseAcc?->code ?? '5115' }}):</span>
                        <strong id="modalTotalDisplay">0.00 {{ $currency }}</strong>
                    </div>
                    <div class="d-flex justify-content-between small mb-1">
                        <span class="text-muted">{{ __('accounting.payables_col_paid') }}:</span>
                        <strong class="text-success" id="modalPaidDisplay">0.00 {{ $currency }}</strong>
                    </div>
                    <hr class="my-2">
                    <div class="d-flex justify-content-between align-items-center">
                        <span class="fw-bold small">{{ __('accounting.payables_col_due') }} ({{ $apAcc?->code ?? '2110' }}):</span>
                        <span class="fw-bold text-danger fs-5" id="modalDueDisplay">0.00 {{ $currency }}</span>
                    </div>
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <label for="modalAmountInput" class="form-label fw-semibold small mb-0">{{ __('accounting.payables_field_amount') }} <span class="text-danger">*</span></label>
                        <div class="d-flex gap-1">
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2" style="font-size: 0.72rem;" id="btnPayFull">100% Full</button>
                            <button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.72rem;" id="btnPayHalf">50% Half</button>
                        </div>
                    </div>
                    <div class="input-group">
                        <span class="input-group-text fw-bold">{{ $currency }}</span>
                        <input type="number" step="0.01" min="0.01" name="amount" id="modalAmountInput" class="form-control fw-bold text-end fs-5" required>
                    </div>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-sm-7">
                        <label for="modalFundingAccount" class="form-label fw-semibold small">{{ __('accounting.funding_account') }} *</label>
                        <select name="credit_account_id" id="modalFundingAccount" class="form-select" required aria-describedby="modalAccountHint">
                            <option value="">{{ __('accounting.funding_choose') }}</option>
                            @foreach($fundingAccounts as $account)
                                <option value="{{ $account->id }}" data-branches="{{ implode(',', $account->allowed_branch_ids) }}">{{ $account->code }} · {{ $account->funding_display_name }} · {{ __('accounting.cash_bank_type_'.$account->payment_channel) }} · {{ __('accounting.cash_bank_book_balance') }}: {{ number_format($account->book_balance, 2) }} {{ $currency }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-sm-5">
                        <label for="modalPaidAtInput" class="form-label fw-semibold small mb-1">{{ __('accounting.payables_field_date') }} *</label>
                        <input type="date" name="paid_at" id="modalPaidAtInput" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                    <div id="modalAccountHint" class="col-12 small text-muted">{{ __('accounting.sharing_payment_hint') }} {{ __('accounting.supplier_payment_balance_hint', ['date' => $fundingBalanceDate, 'scope' => $fundingBalanceScope]) }}</div>
                    <div id="modalNoAccounts" class="col-12 d-none">
                        <div class="alert alert-warning small mb-0">{{ __('accounting.sharing_no_accounts') }}
                            @if(auth()->user()->isBusinessOwner())@if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canManageCashBank(auth()->user()))<a href="{{ route('tenant.accounting.cash-bank.index') }}">{{ __('accounting.cash_bank') }}</a>@endif@endif
                        </div>
                    </div>
                </div>

                <div class="mb-3">
                    <label for="modalRefInput" class="form-label fw-semibold small mb-1">{{ __('accounting.payables_field_reference') }}</label>
                    <input type="text" name="reference" id="modalRefInput" class="form-control" placeholder="e.g. Bank Transfer Ref / M-Pesa Receipt No">
                </div>

                <div class="mb-0">
                    <label for="modalNoteInput" class="form-label fw-semibold small mb-1">{{ __('accounting.payables_field_note') }}</label>
                    <textarea name="note" id="modalNoteInput" class="form-control" rows="2" placeholder="Approved and paid by Finance..."></textarea>
                </div>
            </div>

            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('accounting.cancel') }}</button>
                <button type="submit" class="btn btn-primary fw-bold px-4">
                    <i class="bi bi-check2-circle me-1"></i> {{ __('accounting.payables_submit_payment') }}
                </button>
            </div>
        </form>
    </div>
</div>

<!-- Direct / General Payment Voucher Modal -->
<div class="modal fade" id="newPaymentVoucherModal" tabindex="-1" aria-labelledby="newPaymentVoucherModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <form method="POST" action="{{ route('tenant.accounting.payables.voucher.store') }}" class="modal-content border-0 shadow-lg" style="border-radius: 16px;">
            @csrf
            <div class="modal-header border-bottom">
                <div>
                    <h5 class="modal-title fw-bold mb-0" id="newPaymentVoucherModalLabel">
                        <i class="bi bi-receipt-cutoff text-primary me-1"></i> {{ __('accounting.new_payment_voucher_btn') }}
                    </h5>
                    <small class="text-muted">{{ __('accounting.new_payment_voucher_subtitle') }}</small>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3 mb-3">
                    <div class="col-md-5">
                        <label for="pvPayeeInput" class="form-label fw-semibold small mb-1">{{ __('accounting.payment_voucher_payee') }} <span class="text-danger">*</span></label>
                        <input type="text" name="payee" id="pvPayeeInput" class="form-control" required maxlength="150" placeholder="{{ __('accounting.payment_voucher_payee_placeholder') }}">
                    </div>
                    <div class="col-md-4">
                        <label for="pvAmountInput" class="form-label fw-semibold small mb-1">{{ __('accounting.payables_field_amount') }} ({{ $currency }}) <span class="text-danger">*</span></label>
                        <input type="number" step="0.01" min="0.01" name="amount" id="pvAmountInput" class="form-control fw-bold" required placeholder="0.00">
                    </div>
                    <div class="col-md-3">
                        <label for="pvDateInput" class="form-label fw-semibold small mb-1">{{ __('accounting.payables_field_date') }} <span class="text-danger">*</span></label>
                        <input type="date" name="paid_at" id="pvDateInput" class="form-control" value="{{ now()->toDateString() }}" required>
                    </div>
                </div>

                <div class="p-3 rounded-3 mb-3 border" style="background: rgba(37, 99, 235, 0.03); border-color: rgba(37, 99, 235, 0.18) !important;">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="small fw-bold text-primary">
                            <i class="bi bi-Sliders me-1"></i> {{ __('accounting.payables_journal_accounts_heading') }}
                        </span>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle" style="font-size: 0.68rem;">
                            <i class="bi bi-star-fill me-1"></i> {{ __('accounting.payables_priority_mapped_badge') }}
                        </span>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="pvDebitSelect" class="form-label fw-semibold small mb-1">
                                <span class="badge bg-success-subtle text-success me-1">DR</span> {{ __('accounting.payables_field_debit_account') }} <span class="text-danger">*</span>
                            </label>
                            <select name="debit_account_id" id="pvDebitSelect" class="form-select form-select-sm" required>
                                @if($priorityMapMeta->isNotEmpty())
                                    <optgroup label="★ {{ __('accounting.payables_priority_mapped_group') }}">
                                        @foreach($priorityMapMeta as $pm)
                                            <option value="{{ $pm['acc']->id }}" @selected($expenseAcc && (int) $pm['acc']->id === (int) $expenseAcc->id)>
                                                ★ {{ $pm['acc']->code }} — {{ $pm['acc']->name }} ({{ $pm['label'] }})
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if($otherPostingAccounts->isNotEmpty())
                                    <optgroup label="{{ __('accounting.payables_other_accounts_group') }}">
                                        @foreach($otherPostingAccounts as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </div>
                        <div class="col-md-6">
                            <label for="pvCreditSelect" class="form-label fw-semibold small mb-1">
                                <span class="badge bg-danger-subtle text-danger me-1">CR</span> {{ __('accounting.payables_field_credit_account') }} <span class="text-danger">*</span>
                            </label>
                            <select name="credit_account_id" id="pvCreditSelect" class="form-select form-select-sm" required>
                                @if($priorityMapMeta->isNotEmpty())
                                    <optgroup label="★ {{ __('accounting.payables_priority_mapped_group') }}">
                                        @foreach($priorityMapMeta as $pm)
                                            <option value="{{ $pm['acc']->id }}" @selected($cashAcc && (int) $pm['acc']->id === (int) $cashAcc->id)>
                                                ★ {{ $pm['acc']->code }} — {{ $pm['acc']->name }} ({{ $pm['label'] }})
                                            </option>
                                        @endforeach
                                    </optgroup>
                                @endif
                                @if($otherPostingAccounts->isNotEmpty())
                                    <optgroup label="{{ __('accounting.payables_other_accounts_group') }}">
                                        @foreach($otherPostingAccounts as $acc)
                                            <option value="{{ $acc->id }}">{{ $acc->code }} — {{ $acc->name }}</option>
                                        @endforeach
                                    </optgroup>
                                @endif
                            </select>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label for="pvBranchSelect" class="form-label fw-semibold small mb-1">{{ __('accounting.branch') }}</label>
                        <select name="branch_id" id="pvBranchSelect" class="form-select">
                            @if(auth()->user()->isBusinessOwner() || auth()->user()->canAccessMultipleBranches() || $branches->count() > 1)<option value="" @selected(empty($selectedBranchId))>{{ __('accounting.all_branches') }}</option>@endif
                            @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" @selected((int) ($selectedBranchId ?: auth()->user()->branch_id) === (int) $branch->id)>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label for="pvRefInput" class="form-label fw-semibold small mb-1">{{ __('accounting.payables_field_reference') }}</label>
                        <input type="text" name="reference" id="pvRefInput" class="form-control" maxlength="120" placeholder="PV-{{ now()->format('Ymd') }}-01">
                    </div>
                    <div class="col-md-4">
                        <label for="pvDescInput" class="form-label fw-semibold small mb-1">{{ __('accounting.payment_voucher_particulars') }} <span class="text-danger">*</span></label>
                        <input type="text" name="description" id="pvDescInput" class="form-control" required maxlength="500" placeholder="{{ __('accounting.payment_voucher_particulars_placeholder') }}">
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">{{ __('accounting.cancel') }}</button>
                <button type="submit" class="btn btn-primary fw-bold px-4">
                    <i class="bi bi-check2-circle me-1"></i> {{ __('accounting.payment_voucher_submit') }}
                </button>
            </div>
        </form>
    </div>
</div>
@endif
@endsection

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const modalEl = document.getElementById('financePayModal');
    if (!modalEl) return;

    const form = document.getElementById('financePayForm');
    const purchaseNoEl = document.getElementById('modalPurchaseNo');
    const supplierEl = document.getElementById('modalSupplierName');
    const totalEl = document.getElementById('modalTotalDisplay');
    const paidEl = document.getElementById('modalPaidDisplay');
    const dueEl = document.getElementById('modalDueDisplay');
    const amountInput = document.getElementById('modalAmountInput');
    const draftNotice = document.getElementById('modalDraftNotice');
    const currency = @json($currency);

    const fundingAccount = document.getElementById('modalFundingAccount');
    let purchaseBranchId = '';
    function updateFundingAccounts() {
        let availableCount = 0;
        Array.from(fundingAccount.options).forEach(option => {
            if (!option.value) return;
            const available = (option.dataset.branches || '').split(',').includes(purchaseBranchId);
            option.hidden = option.disabled = !available;
            if (available) availableCount++;
        });
        if (fundingAccount.selectedOptions[0]?.disabled) fundingAccount.value = '';
        document.getElementById('modalNoAccounts').classList.toggle('d-none', availableCount > 0);
        form.querySelector('button[type="submit"]').disabled = availableCount === 0;
    }
    let currentMaxDue = 0;

    function populateModal(btn) {
        const payUrl = btn.dataset.payUrl;
        const purchaseNo = btn.dataset.purchaseNo;
        const supplier = btn.dataset.supplier;
        const total = parseFloat(btn.dataset.total || '0');
        const paid = parseFloat(btn.dataset.paid || '0');
        const due = parseFloat(btn.dataset.due || '0');
        const isDraft = btn.dataset.isDraft === '1';

        purchaseBranchId = btn.dataset.branchId;
        fundingAccount.value = '';
        updateFundingAccounts();
        currentMaxDue = due;
        form.action = payUrl;
        purchaseNoEl.textContent = purchaseNo;
        supplierEl.textContent = supplier;
        totalEl.textContent = total.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;
        paidEl.textContent = paid.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;
        dueEl.textContent = due.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 }) + ' ' + currency;

        amountInput.max = due.toFixed(2);
        amountInput.value = due.toFixed(2);

        if (isDraft) {
            draftNotice.classList.remove('d-none');
        } else {
            draftNotice.classList.add('d-none');
        }
    }

    document.querySelectorAll('.open-finance-pay-modal').forEach(btn => {
        btn.addEventListener('click', () => populateModal(btn));
    });

    document.getElementById('btnPayFull')?.addEventListener('click', () => {
        amountInput.value = currentMaxDue.toFixed(2);
    });

    document.getElementById('btnPayHalf')?.addEventListener('click', () => {
        amountInput.value = Math.max(0.01, (currentMaxDue / 2)).toFixed(2);
    });

    @if($selectedPurchaseId)
        const targetBtn = document.querySelector('.open-finance-pay-modal[data-purchase-id="{{ $selectedPurchaseId }}"]');
        if (targetBtn && window.bootstrap) {
            populateModal(targetBtn);
            bootstrap.Modal.getOrCreateInstance(modalEl).show();
        }
    @endif
});
</script>
@endpush

