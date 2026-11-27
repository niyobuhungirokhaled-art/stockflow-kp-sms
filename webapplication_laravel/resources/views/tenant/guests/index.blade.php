@extends('layouts.business')

@section('title', 'Guests')

@section('content')
<style>
    :root {
        --guest-primary: #1264f4;
        --guest-border-color: #e2e8f0;
    }
    .guest-card {
        background: #ffffff;
        border: 1px solid var(--guest-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    .sf-stat-card {
        background: #ffffff;
        border: 1px solid var(--guest-border-color);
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
    .sf-icon-primary {
        color: var(--guest-primary);
        background: #f0f6ff;
    }
    .guest-card, .page-header-card { border-radius: 0 !important; }
</style>

<div class="card page-header-card border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">Hotel Guests</h3>
            <p class="text-muted mb-0 small">Manage and track guest profiles across hotel operations.</p>
        </div>
        <a href="{{ route('tenant.guests.create') }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
            <i class="bi bi-person-plus"></i> Add New Guest
        </a>
    </div>
</div>

<div class="guest-card">
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3">Guest Details</th>
                    <th class="py-3">Phone</th>
                    <th class="py-3">ID Details</th>
                    <th class="py-3">Nationality</th>
                    <th class="py-3">Gender</th>
                    <th class="text-end pe-4 py-3">Action</th>
                </tr>
            </thead>
            <tbody>
                @forelse($guests as $guest)
                <tr>
                    <td class="ps-4">
                        <div class="d-flex align-items-center gap-3">
                            <div class="rounded-circle d-flex align-items-center justify-content-center fw-bold text-primary" style="width: 38px; height: 38px; background-color: #f0f6ff; font-size: 0.85rem;">
                                {{ strtoupper(substr($guest->full_name, 0, 2)) }}
                            </div>
                            <div>
                                <div class="fw-bold text-dark" style="font-size: 0.9rem;">{{ $guest->full_name }}</div>
                                <div class="text-muted small" style="font-size: 0.78rem;">{{ $guest->email ?? 'No email' }}</div>
                            </div>
                        </div>
                    </td>
                    <td>
                        <span class="small text-muted"><i class="bi bi-telephone me-1"></i> {{ $guest->phone }}</span>
                    </td>
                    <td>
                        <span class="small text-muted">{{ $guest->id_type ?? 'N/A' }}: {{ $guest->id_number ?? 'N/A' }}</span>
                    </td>
                    <td>
                        <span class="small text-muted">{{ $guest->nationality ?? 'N/A' }}</span>
                    </td>
                    <td>
                        <span class="small text-muted">{{ ucfirst($guest->gender) ?? 'N/A' }}</span>
                    </td>
                    <td class="text-end pe-4">
                        <div class="dropdown">
                            <button class="btn btn-sm btn-outline-secondary dropdown-toggle border-secondary-subtle px-3 py-1 fw-bold text-dark bg-white" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem; border-radius: 6px;">
                                Actions
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                <li>
                                    <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.guests.edit', $guest->id) }}" style="font-size: 0.88rem;">
                                        <i class="bi bi-pencil me-2 text-primary"></i> Edit
                                    </a>
                                </li>
                                <li><hr class="dropdown-divider my-1"></li>
                                <li>
                                    <form action="{{ route('tenant.guests.destroy', $guest->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this guest profile?')">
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
                <tr>
                    <td colspan="6" class="text-center py-5 text-muted small">
                        <i class="bi bi-people fs-1 opacity-25 d-block mb-3"></i>
                        <h5>No Guests Found</h5>
                        <p class="text-muted small mb-0">Record your hotel guests to start managing check-ins and bookings.</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($guests->hasPages())
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
        <div class="small text-muted">
            Showing {{ $guests->firstItem() }} to {{ $guests->lastItem() }} of {{ $guests->total() }} results
        </div>
        <div>
            {{ $guests->links() }}
        </div>
    </div>
    @endif
</div>
@endsection
