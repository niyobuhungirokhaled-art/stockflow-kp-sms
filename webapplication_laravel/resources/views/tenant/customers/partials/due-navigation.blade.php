@php
    $customerRouteParams = ['customer' => $customer->id, 'branch_id' => $branch?->id];
@endphp
<div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-3">
    <div>
        <a class="small text-decoration-none" href="{{ route('tenant.customers.index', ['branch_id' => $branch?->id]) }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('customer_invoice.back') }}</a>
        <h3 class="fw-bold mt-2 mb-1">{{ $customer->name }}</h3>
        <div class="text-muted small">{{ $customer->phone }}@if($customer->phone && $customer->email) · @endif{{ $customer->email }}</div>
        <div class="text-muted small mt-1">{{ __('customer_invoice.scope') }}: {{ $branch?->name ?? __('customer_invoice.all_branches') }}</div>
    </div>
    @if($sales->isNotEmpty())
        <div class="d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary btn-sm" target="_blank" rel="noopener" href="{{ route('tenant.customers.due-invoice', array_merge($customerRouteParams, ['print' => 1])) }}"><i class="bi bi-printer me-1" aria-hidden="true"></i>{{ __('customer_invoice.print') }}</a>
            <a class="btn btn-primary btn-sm" href="{{ route('tenant.customers.due-invoice', array_merge($customerRouteParams, ['download' => 1])) }}"><i class="bi bi-download me-1" aria-hidden="true"></i>{{ __('customer_invoice.download') }}</a>
        </div>
    @endif
</div>
<nav class="nav nav-tabs mb-4" aria-label="{{ __('customer_invoice.due_sales') }}">
    <a class="nav-link {{ $activeTab === 'sales' ? 'active' : '' }}" @if($activeTab === 'sales') aria-current="page" @endif href="{{ route('tenant.customers.due-sales', $customerRouteParams) }}"><i class="bi bi-list-ul me-1" aria-hidden="true"></i>{{ __('customer_invoice.due_sales') }} <span class="badge bg-secondary ms-1">{{ $sales->count() }}</span></a>
    <a class="nav-link {{ $activeTab === 'invoice' ? 'active' : '' }}" @if($activeTab === 'invoice') aria-current="page" @endif href="{{ route('tenant.customers.due-invoice', $customerRouteParams) }}"><i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>{{ __('customer_invoice.preview') }}</a>
</nav>
