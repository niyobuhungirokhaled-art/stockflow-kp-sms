@php
    $isDueSalesPage = request()->routeIs('tenant.sales.due');
    $showReturnedSales = !$isDueSalesPage && $salesListRoute === 'tenant.sales.index' && !$isProformaList && request('return_status') === 'returned';
    $showAllSales = !$isDueSalesPage && !$isProformaList && !$showReturnedSales;

    $dueTabCount = 0;
    if ($salesListRoute === 'tenant.sales.index') {
        if (isset($summaryRow)) {
            $dueTabCount = (int) ($summaryRow->invoices_count ?? 0);
        } elseif (auth()->check() && auth()->user()->business_id) {
            $tabUser = auth()->user();
            $tabBranchId = $tabUser->isSeller()
                ? $tabUser->branch_id
                : (request()->has('branch_id') ? request('branch_id') : session('branch_id'));

            $dueTabCount = \App\Models\Sale::query()
                ->where('business_id', $tabUser->business_id)
                ->withoutProforma()
                ->where(function ($q) {
                    $q->where('due_amount', '>', 0)
                        ->orWhereIn('payment_status', ['due', 'partial']);
                })
                ->where(function ($q) {
                    $q->whereNull('payment_status')
                        ->orWhere('payment_status', '!=', 'returned');
                })
                ->when($tabUser->isSeller(), fn ($q) => $q->where('created_by', $tabUser->id))
                ->when($tabBranchId, fn ($q) => $q->where('branch_id', $tabBranchId))
                ->when(!$tabBranchId && $tabUser->branch_id && !$tabUser->isBusinessOwner(), fn ($q) => $q->where('branch_id', $tabUser->branch_id))
                ->count();
        }
    }
@endphp
<style>
    @keyframes dueDotBlink {
        0%, 100% {
            opacity: 1;
            transform: scale(1);
            box-shadow: 0 0 0 0 rgba(239, 51, 64, 0.7);
        }
        50% {
            opacity: 0.35;
            transform: scale(0.85);
            box-shadow: 0 0 0 6px rgba(239, 51, 64, 0);
        }
    }
    .due-blink-dot {
        display: inline-block;
        width: 8px;
        height: 8px;
        border-radius: 50%;
        background-color: #ef3340;
        animation: dueDotBlink 1.15s ease-in-out infinite;
        flex-shrink: 0;
    }
    .btn-primary .due-blink-dot {
        background-color: #ffccd0;
    }
    .due-tab-count {
        font-size: 11px;
        font-weight: 700;
        padding: 2px 7px;
        border-radius: 999px;
        line-height: 1.2;
    }
</style>
<div class="sales-document-tabs d-flex flex-wrap gap-2 mb-4" aria-label="Document type">
    <a href="{{ route($salesListRoute, array_merge(request()->except(['page', 'export', 'payment_status', 'document_type', 'return_status', 'status', 'sort']), ['document_type' => 'sales'])) }}" class="btn {{ $showAllSales ? 'btn-primary' : 'btn-outline-primary' }} rounded-pill" @if($showAllSales) aria-current="page" @endif>{{ __('messages.sales_records') }}</a>
    @if($salesListRoute === 'tenant.sales.index')
    <a href="{{ route('tenant.sales.due', request()->only(['branch_id', 'date_range'])) }}" class="btn {{ $isDueSalesPage ? 'btn-primary' : 'btn-outline-primary' }} rounded-pill d-inline-flex align-items-center gap-2" @if($isDueSalesPage) aria-current="page" @endif>
        @if($dueTabCount > 0)
            <span class="due-blink-dot" aria-hidden="true"></span>
        @else
            <i class="bi bi-hourglass-split" aria-hidden="true"></i>
        @endif
        <span>{{ __('messages.outstanding_due') }}</span>
        @if($dueTabCount > 0)
            <span class="due-tab-count {{ $isDueSalesPage ? 'bg-white text-danger' : 'bg-danger text-white' }}">{{ $dueTabCount }}</span>
        @endif
    </a>
    @endif
    <a href="{{ route($salesListRoute, array_merge(request()->except(['page', 'export', 'payment_status', 'document_type', 'return_status', 'status', 'sort']), ['document_type' => 'proforma'])) }}" class="btn {{ $isProformaList ? 'btn-primary' : 'btn-outline-primary' }} rounded-pill" @if($isProformaList) aria-current="page" @endif>Proforma</a>
    @if($salesListRoute === 'tenant.sales.index')
    <a href="{{ route($salesListRoute, array_merge(request()->except(['page', 'export', 'payment_status', 'document_type', 'return_status', 'status', 'sort']), ['return_status' => 'returned'])) }}" class="btn {{ $showReturnedSales ? 'btn-primary' : 'btn-outline-primary' }} rounded-pill" @if($showReturnedSales) aria-current="page" @endif>
        <i class="bi bi-arrow-return-left me-1" aria-hidden="true"></i>{{ __('sales_returns.returned_sales') }}
    </a>
    @endif
</div>
