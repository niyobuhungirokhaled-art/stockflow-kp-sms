@extends('layouts.business')

@section('title', __('messages.service_categories'))

@section('content')
<style>
    .sr-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.04);
        overflow: hidden;
    }
    .sf-icon-box {
        width: 38px;
        height: 38px;
        border-radius: 10px;
        display: grid;
        place-items: center;
        font-size: 1rem;
        color: #1264f4;
        background: #f0f6ff;
        flex-shrink: 0;
    }
    .sr-badge-active {
        background: #dcfce7;
        color: #15803d;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }
    .sr-badge-inactive {
        background: #fee2e2;
        color: #ef3340;
        font-weight: 600;
        font-size: 0.72rem;
        padding: 4px 10px;
        border-radius: 6px;
    }
    html[data-bs-theme="dark"] .sr-card,
    html[data-bs-theme="dark"] .card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .table {
        color: #cbd5e1 !important;
        --bs-table-bg: transparent !important;
        --bs-table-hover-bg: #0f1a36 !important;
    }
    html[data-bs-theme="dark"] .table thead {
        background-color: #0e172e !important;
        color: #94a3b8 !important;
    }
</style>

<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.service_categories') }}</h3>
            <div class="d-flex align-items-center gap-1 text-muted small">
                <span class="badge bg-primary-soft text-primary px-2.5 py-1 fw-bold rounded-2" style="background: #edf4ff; color: #1264f4;">{{ __('messages.dashboard') }}</span>
                <i class="bi bi-chevron-right text-muted" style="font-size: 10px;"></i>
                <span>{{ __('messages.manage_service_categories') }}</span>
            </div>
        </div>

        <a href="{{ route('tenant.service-categories.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
            <i class="bi bi-plus-lg"></i>
            <span>{{ __('messages.add_service_category') }}</span>
        </a>
    </div>
</div>

<div class="sr-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead style="background-color: #f8fafc;">
                <tr>
                    <th class="ps-4 py-3 text-muted text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.name') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.services') }}</th>
                    <th class="py-3 text-muted text-uppercase small fw-bold text-center" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.status') }}</th>
                    <th class="pe-4 py-3 text-muted text-uppercase small fw-bold text-end" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($categories as $category)
                <tr>
                    <td class="ps-4 py-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="sf-icon-box">
                                <i class="bi bi-collection"></i>
                            </div>
                            <span class="fw-bold text-dark">{{ $category->name }}</span>
                        </div>
                    </td>
                    <td class="py-3 text-center fw-bold">{{ number_format($category->services_count) }}</td>
                    <td class="py-3 text-center">
                        <span class="{{ $category->status ? 'sr-badge-active' : 'sr-badge-inactive' }}">
                            {{ $category->status ? __('messages.active_status') : __('messages.inactive_status') }}
                        </span>
                    </td>
                    <td class="pe-4 py-3 text-end">
                        <div class="d-inline-flex align-items-center gap-1">
                            <a href="{{ route('tenant.service-categories.edit', $category->id) }}" class="btn btn-sm btn-light border text-primary" title="{{ __('messages.edit') }}">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            <form action="{{ route('tenant.service-categories.destroy', $category->id) }}" method="POST" class="d-inline" data-confirm="{{ __('messages.delete_service_category_with_services_confirm', ['count' => $category->services_count]) }}" onsubmit="return confirm(this.dataset.confirm)">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="{{ __('messages.delete') }}">
                                    <i class="bi bi-trash"></i>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="4" class="text-center py-5 text-muted">
                        <i class="bi bi-collection fs-2 d-block mb-2 opacity-50"></i>
                        {{ __('messages.no_service_categories') }}
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    @if($categories->hasPages())
    <div class="p-3 border-top">
        {{ $categories->links() }}
    </div>
    @endif
</div>
@endsection