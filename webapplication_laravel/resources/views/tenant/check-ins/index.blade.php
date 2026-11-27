@extends('layouts.business')

@section('title', 'Guest Check-ins')

@section('content')
<style>
    :root {
        --ci-primary: #1264f4;
        --ci-border-color: #e2e8f0;
    }
    .ci-card {
        background: #ffffff;
        border: 1px solid var(--ci-border-color);
        border-radius: 0;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    .check-in-header { border-radius: 0 !important; }
</style>

<div class="card check-in-header border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">Guest Check-ins</h3>
            <p class="text-muted mb-0 small">Check in guests to their assigned rooms and manage live stays.</p>
        </div>
        <a href="{{ route('tenant.check-ins.create') }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
            <i class="bi bi-box-arrow-in-right"></i> Check-in Guest
        </a>
    </div>
</div>

<div class="ci-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3" style="width: 60px;">#</th>
                    <th class="py-3">Room</th>
                    <th class="py-3">Guest Name</th>
                    <th class="py-3">Check-in Time</th>
                    <th class="py-3">Checked In By</th>
                    <th class="py-3">Room Rate</th>
                    <th class="py-3">Deposit</th>
                    <th class="py-3">Status</th>
                    <th class="text-end pe-4 py-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($checkIns as $checkIn)
                <tr>
                    <td class="ps-4 fw-bold text-secondary" style="font-size: 0.85rem;">
                        {{ ($checkIns->currentPage() - 1) * $checkIns->perPage() + $loop->iteration }}
                    </td>
                    <td>
                        <span class="badge bg-light text-primary border border-primary-subtle fw-bold px-2.5 py-1.5" style="font-size: 11px;">Room {{ $checkIn->room->room_number ?? 'N/A' }}</span>
                    </td>
                    <td>
                        <div class="fw-bold text-dark">{{ $checkIn->guest->full_name ?? 'Unknown Guest' }}</div>
                        <div class="text-muted small" style="font-size: 0.78rem;">{{ $checkIn->adults }} Adults, {{ $checkIn->children }} Children</div>
                    </td>
                    <td>
                        <div class="small text-dark"><i class="bi bi-clock me-1 text-muted"></i> {{ $checkIn->check_in_time }}</div>
                    </td>
                    <td>
                        <span class="small text-dark fw-semibold"><i class="bi bi-person-circle me-1 text-primary"></i> {{ $checkIn->checkedInBy->name ?? 'System' }}</span>
                    </td>
                    <td>
                        <span class="fw-bold text-dark">{{ number_format($checkIn->room_rate, 2) }}</span>
                    </td>
                    <td>
                        <span class="text-muted">{{ number_format($checkIn->deposit_amount, 2) }}</span>
                    </td>
                    <td>
                        @if($checkIn->status == 'checked_in')
                            <span class="badge bg-success-soft">Active Stay</span>
                        @else
                            <span class="badge bg-secondary-soft">Checked Out</span>
                        @endif
                    </td>
                    <td class="text-end pe-4">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle border-secondary-subtle px-3 py-1 fw-bold text-dark bg-white" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem; border-radius: 6px;">
                                Actions
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                @if($checkIn->folio)
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold text-primary" href="{{ route('tenant.guest-folios.show', $checkIn->folio->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-receipt me-2"></i> View Guest Folio
                                    </a>
                                </li>
                                @endif
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.check-ins.edit', $checkIn->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-pencil me-2 text-primary"></i> Edit
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <form action="{{ route('tenant.check-ins.destroy', $checkIn->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this check-in?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="dropdown-item py-2 fw-semibold text-danger" style="font-size: 0.88rem;">
                                            <i class="bi bi-trash me-2"></i> Delete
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
                        <i class="bi bi-box-arrow-in-right fs-1 opacity-25 d-block mb-3"></i>
                        <h5>No Check-ins Found</h5>
                        <p class="text-muted small mb-0">Record a guest check-in to start their stay billing log.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($checkIns->hasPages())
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
        <div class="small text-muted">
            Showing {{ $checkIns->firstItem() }} to {{ $checkIns->lastItem() }} of {{ $checkIns->total() }} results
        </div>
        <div>
            {{ $checkIns->links() }}
        </div>
    </div>
    @endif
</div>
@endsection
