@extends('layouts.business')

@section('title', __('messages.guest_checkouts'))

@section('content')
<style>
    :root {
        --co-primary: #1264f4;
        --co-border-color: #e2e8f0;
    }
    .co-card {
        background: #ffffff;
        border: 1px solid var(--co-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    .co-card, .page-header-card { border-radius: 0 !important; }
</style>

<div class="card page-header-card border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.guest_checkouts') }}</h3>
            <p class="text-muted mb-0 small">{{ __('messages.manage_guest_checkouts_desc') }}</p>
        </div>
        <a href="{{ route('tenant.check-outs.create') }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
            <i class="bi bi-box-arrow-left"></i> {{ __('messages.process_checkout') }}
        </a>
    </div>
</div>

<div class="co-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3" style="width: 60px;">#</th>
                    <th class="py-3">{{ __('messages.room') }}</th>
                    <th class="py-3">{{ __('messages.guest_name') }}</th>
                    <th class="py-3">{{ __('messages.departure_time') }}</th>
                    <th class="py-3">{{ __('messages.checked_out_by') }}</th>
                    <th class="py-3">{{ __('messages.total_invoice') }}</th>
                    <th class="py-3">{{ __('messages.paid_amount') }}</th>
                    <th class="py-3">{{ __('messages.balance_due') }}</th>
                    <th class="text-end pe-4 py-3">{{ __('messages.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($checkOuts as $checkOut)
                <tr>
                    <td class="ps-4 fw-bold text-secondary" style="font-size: 0.85rem;">
                        {{ ($checkOuts->currentPage() - 1) * $checkOuts->perPage() + $loop->iteration }}
                    </td>
                    <td>
                        <span class="badge bg-light text-primary border border-primary-subtle fw-bold px-2.5 py-1.5" style="font-size: 11px;">{{ __('messages.room') }} {{ $checkOut->checkIn->room->room_number ?? 'N/A' }}</span>
                    </td>
                    <td>
                        <div class="fw-bold text-dark">{{ $checkOut->checkIn->guest->full_name ?? __('messages.unknown_guest') }}</div>
                    </td>
                    <td>
                        <div class="small text-dark"><i class="bi bi-clock me-1 text-muted"></i> {{ $checkOut->check_out_time }}</div>
                    </td>
                    <td>
                        <span class="small text-dark fw-semibold"><i class="bi bi-person-circle me-1 text-primary"></i> {{ $checkOut->checkedOutBy->name ?? __('messages.system') }}</span>
                    </td>
                    <td>
                        <span class="fw-bold text-dark">{{ number_format($checkOut->total_amount, 2) }}</span>
                    </td>
                    <td>
                        <span class="fw-bold text-success">{{ number_format($checkOut->paid_amount, 2) }}</span>
                    </td>
                    <td>
                        @if($checkOut->balance > 0)
                            <span class="fw-bold text-danger">{{ number_format($checkOut->balance, 2) }}</span>
                        @else
                            <span class="badge bg-success-soft">{{ __('messages.settled') }}</span>
                        @endif
                    </td>
                    <td class="text-end pe-4">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle border-secondary-subtle px-3 py-1 fw-bold text-dark bg-white" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem; border-radius: 6px;">
                                {{ __('messages.actions') }}
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                <li>
                                    <form action="{{ route('tenant.check-outs.destroy', $checkOut->id) }}" method="POST" onsubmit="return confirm('{{ __('messages.confirm_delete_checkout') }}')">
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
                <tr id="databaseEmptyRow">
                    <td colspan="9" class="text-center py-5 text-muted small">
                        <i class="bi bi-box-arrow-left fs-1 opacity-25 d-block mb-3"></i>
                        <h5>{{ __('messages.no_checkouts_found') }}</h5>
                        <p class="text-muted small mb-0">{{ __('messages.no_checkouts_desc') }}</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($checkOuts->hasPages())
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
        <div class="small text-muted">
            {{ __('messages.showing') }} {{ $checkOuts->firstItem() }} {{ __('messages.to') }} {{ $checkOuts->lastItem() }} {{ __('messages.of') }} {{ $checkOuts->total() }} {{ __('messages.results') }}
        </div>
        <div>
            {{ $checkOuts->links() }}
        </div>
    </div>
    @endif
</div>
@endsection
