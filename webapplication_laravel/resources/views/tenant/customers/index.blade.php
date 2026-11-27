@extends('layouts.business')

@section('title', __('messages.customers'))

@section('content')
<style>
    :root {
        --customer-primary: #1264f4;
        --customer-success: #08a66c;
        --customer-warning: #fd7e14;
        --customer-danger: #ef3340;
        --customer-text-dark: #101828;
        --customer-text-muted: #64748b;
        --customer-border-color: #e2e8f0;
    }

    .customer-card {
        background: #ffffff;
        border: 1px solid var(--customer-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: visible;
    }

    .customer-card .table-responsive {
        overflow: visible;
    }

    .customer-card .dropdown-menu {
        z-index: 1060;
    }

    @media (max-width: 767.98px) {
        .customer-card .table-responsive {
            overflow-x: auto;
        }
    }

    .badge-status-active {
        background-color: #dcfce7;
        color: #15803d;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .badge-status-inactive {
        background-color: #fee2e2;
        color: #ef3340;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }

    .customers-page .customers-header { display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; }
    .customers-page .customers-header h3 { font-size: 24px; letter-spacing: -.4px; }
    .customers-page .customers-count { display: inline-flex; align-items: center; gap: 6px; padding: 5px 10px; border-radius: 20px; background: #edf4ff; color: #1264f4; font-size: 13px; font-weight: 600; }
    .customers-page .customers-add-btn { display: inline-flex; align-items: center; justify-content: center; gap: 8px; padding: 8px 16px; min-height: 38px; border-radius: 8px; font-size: 13px; font-weight: 600; }
    .customers-page .customers-filters { padding: 14px 16px; }
    .customers-page .customers-filter-form { display: grid; grid-template-columns: minmax(180px, 1fr) minmax(160px, 240px) auto auto; align-items: center; gap: 10px; }
    .customers-page .customers-filter-form > div { min-width: 0; }
    .customers-page .customers-filter-form .form-control,
    .customers-page .customers-filter-form .form-select,
    .customers-page .customers-filter-form .input-group-text { min-height: 38px; font-size: 13px !important; }
    .customers-page .customers-filter-form .btn { min-height: 38px; white-space: nowrap; font-size: 13px !important; font-weight: 500 !important; }
    .customers-page .customer-card thead th { padding-top: 12px !important; padding-bottom: 12px !important; }
    .customers-page .customers-empty { padding: 32px 16px; }
    .customers-page .customers-empty-icon { display: grid; place-items: center; width: 48px; height: 48px; margin: 0 auto 12px; border-radius: 12px; background: #f1f5f9; color: #64748b; font-size: 23px; }
    .customers-page .customers-empty h5 { font-size: 16px; margin-bottom: 6px; }
    html[data-bs-theme="dark"] .customers-page .customer-card { background: #101b30; border-color: #2b3b55; }
    html[data-bs-theme="dark"] .customers-page .customers-filters { border-color: #2b3b55 !important; }
    html[data-bs-theme="dark"] .customers-page .customers-count { background: #172b4a; color: #93c5fd; }
    html[data-bs-theme="dark"] .customers-page .customers-empty-icon { background: #17253d; color: #a7b8ce; }
    @media (max-width: 991.98px) {
        .customers-page .customers-filter-form { grid-template-columns: minmax(0, 1fr) minmax(0, 1fr); }
        .customers-page .customers-search { grid-column: 1 / -1; }
        .customers-page .customers-branch { grid-column: 1 / -1; }
    }
    @media (max-width: 575.98px) {
        .customers-page .customers-header { align-items: flex-start; }
        .customers-page .customers-add-btn { padding-inline: 12px; }
        .customers-page .customers-filters { padding: 12px; }
    }

</style>

<div class="customers-page">
<div class="customers-header">
    <div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <h3 class="fw-bold mb-0">{{ __('messages.customers') }}</h3>
            <span class="customers-count" title="{{ __('messages.total_customers') }}">
                <i class="bi bi-people" aria-hidden="true"></i> {{ number_format($totalCustomers) }}
                <span class="visually-hidden">{{ __('messages.total_customers') }}</span>
            </span>
        </div>
        <p class="text-muted mb-0 small mt-1">{{ __('messages.manage_customers') }}</p>
    </div>
    <a href="{{ route('tenant.customers.create') }}" class="btn btn-primary customers-add-btn">
        <i class="bi bi-person-plus" aria-hidden="true"></i> {{ __('messages.add_customer') }}
    </a>
</div>

<div class="customer-card">
    <!-- Filter Header -->
    <div class="customers-filters border-bottom">
        <form action="{{ route('tenant.customers.index') }}" method="GET" class="customers-filter-form">
            <div class="customers-search">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0" placeholder="{{ __('messages.search') }} by name, email, phone..." value="{{ request('search') }}" style="font-size: 0.88rem;">
                </div>
            </div>
            <div class="customers-branch">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-building"></i></span>
                    <select name="branch_id" class="form-select border-start-0 text-muted" onchange="this.form.submit()" style="font-size: 0.88rem;">
                        <option value="">{{ __('messages.all_branches') }}</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="customers-filter-action">
                <button type="submit" class="btn btn-dark w-100 fw-bold px-3 py-2" style="font-size: 0.85rem; border-radius: 8px;">
                    <i class="bi bi-funnel"></i> {{ __('messages.filter') }}
                </button>
            </div>
            @if(request()->filled('search') || request()->filled('branch_id'))
            <div class="customers-filter-action">
                <a href="{{ route('tenant.customers.index') }}" class="btn btn-outline-secondary w-100 fw-semibold px-3 py-2 border-secondary-subtle text-dark" style="font-size: 0.85rem; border-radius: 8px;">
                    Clear Filter
                </a>
            </div>
            @endif
        </form>
    </div>

    <!-- Table -->
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3">{{ __('messages.customer_name') }}</th>
                    <th class="py-3">{{ __('messages.customer_phone') }}</th>
                    <th class="py-3">{{ __('messages.customer_address') }}</th>
                    <th class="py-3">{{ __('messages.branch') }}</th>
                    <th class="py-3">{{ __('messages.status') }}</th>
                    @if($canViewDueInvoice)
                    <th class="py-3 text-end">{{ __('customer_invoice.balance_due') }} ({{ business_setting('currency', 'TZS') }})</th>
                    @endif
                    <th class="text-end pe-4 py-3">{{ __('messages.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($customers as $customer)
                <tr>
                    <td class="ps-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-primary" style="width: 38px; height: 38px; background-color: #f0f6ff; font-size: 0.85rem;">
                                {{ strtoupper(substr($customer->name, 0, 2)) }}
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $customer->name }}</div>
                                <div class="text-muted small" style="font-size: 0.78rem;">{{ $customer->email ?? '-' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="small text-muted d-flex align-items-center gap-1.5">
                            <i class="bi bi-telephone"></i> {{ $customer->phone ?? '-' }}
                        </span>
                    </td>
                    <td>
                        <span class="small text-muted d-flex align-items-center gap-1.5" style="max-width: 250px; display: inline-block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <i class="bi bi-geo-alt"></i> {{ $customer->address ?? '-' }}
                        </span>
                    </td>
                    <td>
                        <span class="badge bg-light text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-semibold" style="font-size: 11px;">
                            <i class="bi bi-building me-1"></i> {{ $customer->branch->name ?? '-' }}
                        </span>
                    </td>
                    <td>
                        @if($customer->status == 'active')
                            <span class="badge-status-active">Active</span>
                        @else
                            <span class="badge-status-inactive">Inactive</span>
                        @endif
                    </td>
                    @if($canViewDueInvoice)
                    <td class="text-end text-nowrap">
                        <div class="fw-semibold {{ $customer->outstanding_due > 0 ? 'text-danger' : 'text-muted' }}">{{ number_format($customer->outstanding_due ?? 0, 2) }}</div>
                        @if($customer->outstanding_due > 0)
                            <a class="btn btn-sm btn-outline-secondary mt-2" href="{{ route('tenant.customers.due-sales', ['customer' => $customer->id, 'branch_id' => request('branch_id')]) }}">
                                <i class="bi bi-list-ul me-1" aria-hidden="true"></i>{{ __('customer_invoice.due_sales') }}
                            </a>
                            <a class="btn btn-sm btn-outline-primary mt-2" href="{{ route('tenant.customers.due-invoice', ['customer' => $customer->id, 'branch_id' => request('branch_id')]) }}">
                                <i class="bi bi-file-earmark-text me-1" aria-hidden="true"></i>{{ __('customer_invoice.title') }}
                                <span class="visually-hidden"> — {{ $customer->name }}</span>
                            </a>
                        @endif
                    </td>
                    @endif
                    <td class="text-end pe-4">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle border-secondary-subtle px-3 py-1 fw-bold text-dark bg-white" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem; border-radius: 6px;">
                                Actions
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                @if(auth()->user()->hasPermission('manage_customers') || auth()->user()->hasPermission('edit_customers'))
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.customers.message.create', $customer) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-chat-dots me-2 text-primary" aria-hidden="true"></i>{{ __('customer_messages.title') }}
                                    </a>
                                </li>
                                @endif
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.customers.edit', $customer->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-pencil me-2 text-primary"></i> {{ __('messages.edit') }}
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider my-1">
                                </li>
                                <li>
                                    <form action="{{ route('tenant.customers.destroy', $customer->id) }}" method="POST"
                                        onsubmit="return confirm('{{ __('messages.confirm_delete_customer') }}')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dropdown-item py-2 fw-semibold text-danger" style="font-size: 0.88rem;">
                                            <i class="bi bi-trash me-2"></i> {{ __('messages.delete') }}
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="{{ $canViewDueInvoice ? 7 : 6 }}" class="customers-empty text-center text-muted small">
                        <i class="bi bi-people customers-empty-icon"></i>
                        <h5 class="fw-semibold">{{ __('messages.no_customers_found') }}</h5>
                        <p class="text-muted small mb-0">{{ __('messages.record_customer_desc') }}</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($customers->hasPages())
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
        <div class="small text-muted">
            Showing {{ $customers->firstItem() }} to {{ $customers->lastItem() }} of {{ $customers->total() }} results
        </div>
        <div>
            {{ $customers->links() }}
        </div>
    </div>
    @endif
</div>
</div>
@endsection
