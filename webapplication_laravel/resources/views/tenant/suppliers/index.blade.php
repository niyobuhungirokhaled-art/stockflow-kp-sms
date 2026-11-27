@extends('layouts.business')

@section('title', __('messages.suppliers'))

@section('content')
<style>
    :root {
        --supplier-primary: #1264f4;
        --supplier-success: #08a66c;
        --supplier-warning: #fd7e14;
        --supplier-danger: #ef3340;
        --supplier-text-dark: #101828;
        --supplier-text-muted: #64748b;
        --supplier-border-color: #e2e8f0;
    }

    .supplier-card {
        background: #ffffff;
        border: 1px solid var(--supplier-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: visible;
    }

    .supplier-card .table-responsive {
        overflow: visible;
    }

    .supplier-card .dropdown-menu {
        z-index: 1060;
    }

    @media (max-width: 767.98px) {
        .supplier-card .table-responsive {
            overflow-x: auto;
        }
    }

    .sf-stat-card {
        background: #ffffff;
        border: 1px solid var(--supplier-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px rgba(16, 24, 40, 0.02);
        display: flex;
        align-items: center;
        gap: 16px;
        padding: 20px;
    }

    .sf-icon-box {
        width: 44px;
        height: 44px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        font-size: 1.25rem;
    }

    .sf-icon-purple {
        color: #7447ea;
        background: #f1ecff;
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
</style>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.suppliers') ?? 'Suppliers' }}</h3>
            <p class="text-muted mb-0 small">{{ __('messages.manage_suppliers_desc') ?? 'Manage your business suppliers' }}</p>
        </div>

        <a href="{{ route('tenant.suppliers.create') }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
            <i class="bi bi-plus-lg"></i> {{ __('messages.new_supplier') }}
        </a>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success border-0 shadow-sm mb-4 py-3 px-4 rounded-3 d-flex align-items-center gap-2">
    <i class="bi bi-check-circle-fill fs-5"></i>
    <div>{{ session('success') }}</div>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger border-0 shadow-sm mb-4 py-3 px-4 rounded-3 d-flex align-items-center gap-2">
    <i class="bi bi-exclamation-octagon-fill fs-5"></i>
    <div>{{ session('error') }}</div>
</div>
@endif

<div class="row mb-4">
    <div class="col-md-3">
        <div class="sf-stat-card">
            <div class="sf-icon-box sf-icon-purple">
                <i class="bi bi-truck"></i>
            </div>
            <div>
                <small class="text-muted d-block small text-uppercase fw-semibold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.total_suppliers') }}</small>
                <h4 class="mb-0 fw-extrabold text-dark mt-1" style="letter-spacing: -0.5px;">{{ $suppliers->total() }}</h4>
            </div>
        </div>
    </div>
</div>

<div class="supplier-card">
    <!-- Table -->
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3">{{ __('messages.name') }}</th>
                    <th class="py-3">{{ __('messages.contact') ?? 'Contact' }}</th>
                    <th class="py-3">{{ __('messages.address') }}</th>
                    <th class="py-3">{{ __('messages.status') }}</th>
                    <th class="text-end pe-4 py-3">{{ __('messages.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($suppliers as $supplier)
                <tr>
                    <td class="ps-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-purple" style="width: 38px; height: 38px; background-color: #f1ecff; font-size: 0.85rem;">
                                {{ strtoupper(substr($supplier->name, 0, 2)) }}
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $supplier->name }}</div>
                                <div class="text-muted small" style="font-size: 0.78rem;">{{ $supplier->email ?? __('messages.no_email') }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="small text-muted d-flex align-items-center gap-1.5">
                            <i class="bi bi-telephone"></i> {{ $supplier->phone ?? '-' }}
                        </span>
                    </td>
                    <td>
                        <span class="small text-muted d-flex align-items-center gap-1.5" style="max-width: 250px; display: inline-block; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">
                            <i class="bi bi-geo-alt"></i> {{ $supplier->address ?? '-' }}
                        </span>
                    </td>
                    <td>
                        @if($supplier->status == 'active')
                            <span class="badge-status-active">{{ __('messages.supplier_active') }}</span>
                        @else
                            <span class="badge-status-inactive">{{ __('messages.inactive') }}</span>
                        @endif
                    </td>
                    <td class="text-end pe-4">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle border-secondary-subtle px-3 py-1 fw-bold text-dark bg-white" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem; border-radius: 6px;">
                                {{ __('messages.actions') }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.suppliers.products', $supplier->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-box me-2 text-info"></i> {{ __('messages.view_products') ?? 'View Products' }}
                                    </a>
                                </li>
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.suppliers.edit', $supplier->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-pencil me-2 text-primary"></i> {{ __('messages.edit') }}
                                    </a>
                                </li>
                                <li>
                                    <hr class="dropdown-divider my-1">
                                </li>
                                <li>
                                    <form action="{{ route('tenant.suppliers.destroy', $supplier->id) }}" method="POST"
                                        onsubmit="return confirm(@js(__('messages.confirm_delete_supplier')))">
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
                    <td colspan="5" class="text-center py-5 text-muted small">
                        <i class="bi bi-truck fs-1 opacity-25 d-block mb-3"></i>
                        <h5>{{ __('messages.no_suppliers_found') }}</h5>
                        <p class="text-muted small mb-0">{{ __('messages.suppliers_empty_desc') }}</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($suppliers->hasPages())
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
        <div class="small text-muted">
            {{ __('messages.supplier_results_summary', ['first' => $suppliers->firstItem(), 'last' => $suppliers->lastItem(), 'total' => $suppliers->total()]) }}
        </div>
        <div>
            {{ $suppliers->links() }}
        </div>
    </div>
    @endif
</div>
@endsection
