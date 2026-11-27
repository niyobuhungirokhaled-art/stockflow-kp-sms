@extends('layouts.business')

@section('title', 'Reservations Management')

@section('content')
<div class="container-fluid mt-5 pt-3">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-0">Reservations Management</h3>
            <p class="text-muted small">Manage all table bookings and event reservations.</p>
        </div>
        <div>
            <a href="{{ route('tenant.reservations.create') }}" class="btn btn-primary rounded-pill px-4 fw-bold shadow-sm">
                <i class="ri-calendar-event-line me-1"></i> New Reservation
            </a>
        </div>
    </div>

    <div class="row mb-4 g-3">
        <div class="col-md-3">
            <div class="card bg-info text-white shadow-sm border-0 glass-card">
                <div class="card-body">
                    <h6 class="card-title fw-semibold"><i class="ri-time-line me-1"></i> Pending</h6>
                    <h3 class="mb-0 fw-bold">{{ $reservations->where('status', 'pending')->count() }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white shadow-sm border-0 glass-card">
                <div class="card-body">
                    <h6 class="card-title fw-semibold"><i class="ri-checkbox-circle-line me-1"></i> Confirmed</h6>
                    <h3 class="mb-0 fw-bold">{{ $reservations->where('status', 'confirmed')->count() }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm border-0 glass-card rounded-4">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover table-borderless mb-0 align-middle">
                    <thead class="table-light border-bottom">
                        <tr>
                            <th class="ps-4">ID</th>
                            <th>Customer Info</th>
                            <th>Table</th>
                            <th>Event / Date</th>
                            <th>Time Slot</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($reservations as $res)
                        <tr class="border-bottom">
                            <td class="ps-4 fw-semibold text-secondary">#RES-{{ sprintf('%04d', $res->id) }}</td>
                            
                            <td>
                                <strong class="text-dark">{{ $res->customer ? $res->customer->name : 'Walk-in Guest' }}</strong><br>
                                <small class="text-muted"><i class="ri-phone-line me-1"></i>{{ $res->customer ? $res->customer->phone : 'N/A' }}</small>
                            </td>
                            
                            <td>
                                <span class="badge bg-secondary rounded-pill px-3 fs-6">{{ $res->table->table_number ?? 'N/A' }}</span>
                                @if($res->table)
                                    <small class="d-block text-muted mt-1"><i class="ri-group-line me-1"></i>{{ $res->table->capacity }} seats</small>
                                @endif
                            </td>

                            <td>
                                @if($res->event_id && $res->event)
                                    <span class="badge bg-primary rounded-pill px-3">{{ $res->event->title }}</span>
                                @else
                                    <span class="badge bg-light text-dark border rounded-pill px-3">Regular Booking</span>
                                @endif
                                <br>
                                <small class="text-muted d-block mt-1"><i class="ri-calendar-line me-1"></i>{{ \Carbon\Carbon::parse($res->reserved_from)->format('d M Y') }}</small>
                            </td>

                            <td>
                                <small class="fw-semibold text-dark">
                                    <i class="ri-time-line me-1 text-primary"></i>
                                    {{ \Carbon\Carbon::parse($res->reserved_from)->format('H:i') }} - 
                                    {{ \Carbon\Carbon::parse($res->reserved_until)->format('H:i') }}
                                </small>
                            </td>

                            <td>
                                @if($res->is_paid)
                                    <span class="badge bg-soft-success text-success rounded-pill px-3">Paid</span>
                                @else
                                    <span class="badge bg-soft-danger text-danger rounded-pill px-3">Unpaid</span>
                                @endif
                            </td>

                            <td>
                                @php
                                    $statusClass = match($res->status) {
                                        'pending' => 'bg-soft-warning text-warning',
                                        'confirmed' => 'bg-soft-info text-info',
                                        'checked_in' => 'bg-soft-success text-success',
                                        'no_show' => 'bg-dark text-white',
                                        'cancelled' => 'bg-soft-danger text-danger',
                                        default => 'bg-light text-dark'
                                    };
                                @endphp
                                <span class="badge {{ $statusClass }} rounded-pill px-3 text-uppercase" style="letter-spacing: 0.5px;">{{ $res->status }}</span>
                            </td>

                            <td class="text-end pe-4">
                                <div class="dropdown">
                                    <button class="btn btn-sm btn-light rounded-pill px-3 dropdown-toggle shadow-none" type="button" data-bs-toggle="dropdown">
                                        Action
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-4">
                                        @if($res->status == 'pending')
                                            <li>
                                                <form action="{{ route('tenant.reservations.update-status', $res->id) }}" method="POST">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="confirmed">
                                                    <button type="submit" class="dropdown-item text-info fw-semibold py-2"><i class="ri-checkbox-circle-line me-2"></i> Confirm</button>
                                                </form>
                                            </li>
                                        @endif
                                        
                                        @if(in_array($res->status, ['pending', 'confirmed']))
                                            <li>
                                                <form action="{{ route('tenant.reservations.update-status', $res->id) }}" method="POST">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="checked_in">
                                                    <button type="submit" class="dropdown-item text-success fw-semibold py-2"><i class="ri-door-open-line me-2"></i> Check-in</button>
                                                </form>
                                            </li>
                                            <li>
                                                <form action="{{ route('tenant.reservations.update-status', $res->id) }}" method="POST">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="no_show">
                                                    <button type="submit" class="dropdown-item text-dark fw-semibold py-2"><i class="ri-user-unfollow-line me-2"></i> Mark No-Show</button>
                                                </form>
                                            </li>
                                            <li><hr class="dropdown-divider"></li>
                                            <li>
                                                <form action="{{ route('tenant.reservations.update-status', $res->id) }}" method="POST">
                                                    @csrf @method('PATCH')
                                                    <input type="hidden" name="status" value="cancelled">
                                                    <button type="submit" class="dropdown-item text-danger fw-semibold py-2"><i class="ri-close-circle-line me-2"></i> Cancel Booking</button>
                                                </form>
                                            </li>
                                        @endif
                                        <li>
                                            <form action="{{ route('tenant.reservations.destroy', $res->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to permanently delete this reservation?');">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger fw-semibold py-2"><i class="ri-delete-bin-line me-2"></i> Delete</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-5 text-muted">
                                <i class="ri-calendar-event-line fs-1 d-block mb-3 opacity-25"></i>
                                No reservations found.
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            
            <div class="px-4 py-3 border-top bg-light">
                {{ $reservations->links('pagination::bootstrap-5') }}
            </div>
        </div>
    </div>
</div>
@endsection
