@extends('layouts.business')

@section('title', __('messages.room_reservations'))

@section('content')
<style>
    :root {
        --res-primary: #1264f4;
        --res-border-color: #e2e8f0;
    }
    .res-card {
        background: #ffffff;
        border: 1px solid var(--res-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
    .res-card, .res-filter-card, .reservations-header { border-radius: 0 !important; }
    .res-filter-card {
        background: #ffffff;
        border: 1px solid #f0f2f5 !important;
    }
    html[data-bs-theme="dark"] .res-filter-card {
        background: #0e172e !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .res-filter-card input,
    html[data-bs-theme="dark"] .res-filter-card select,
    html[data-bs-theme="dark"] .res-filter-card span {
        background-color: #0e172e !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
</style>

@php
    $user = auth()->user();
    $isOwner = $user->isBusinessOwner();
    $canCreateRes = $isOwner || $user->hasPermission('create_reservations') || $user->hasPermission('manage_reservations');
    $canEditRes = $isOwner || $user->hasPermission('edit_reservations');
    $canDeleteRes = $isOwner || $user->hasPermission('delete_reservations');
@endphp

{{-- Alert Banners --}}
@if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
        <div class="d-flex align-items-center">
            <i class="bi bi-check-circle-fill fs-5 me-2"></i>
            <span>{!! session('success') !!}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
        <div class="d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
            <span>{!! session('error') !!}</span>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

@if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
        <div class="d-flex align-items-center">
            <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
            <ul class="mb-0 small fw-bold list-unstyled">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
@endif

<div class="card reservations-header border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.hotel_reservations') }}</h3>
            <p class="text-muted mb-0 small">{{ __('messages.hotel_reservations_desc') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
        @include('tenant.guests.partials.quick-add-button')
        @if($canCreateRes)
        <a data-quick-guest-reservation-link href="{{ route('tenant.reservations-hotel.create') }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
            <i class="bi bi-calendar-plus"></i> {{ __('messages.new_reservation') }}
        </a>
        @endif
        </div>
    </div>
</div>

<div id="reservationVerificationFeedback" class="alert d-none" role="status" aria-live="polite"></div>

<!-- Filters Card -->
<div class="card border-0 shadow-sm mb-4 rounded-4 res-filter-card">
    <div class="card-body p-3">
        <form action="{{ route('tenant.reservations-hotel.index') }}" method="GET" id="filterForm" class="row g-3 align-items-center">
            <!-- Search Keyword -->
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted"><i class="bi bi-search"></i></span>
                    <input type="text" name="search" class="form-control border-start-0 ps-0 form-control-sm" placeholder="{{ __('messages.search_booking_or_guest') }}" value="{{ request('search') }}" style="height: 38px;">
                </div>
            </div>

            <!-- Status Filter -->
            <div class="col-md-2">
                <select name="status" class="form-select form-select-sm" onchange="this.form.submit()" style="height: 38px; cursor: pointer;">
                    <option value="">{{ __('messages.all_statuses') }}</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('messages.pending') }}</option>
                    <option value="confirmed" {{ request('status') == 'confirmed' ? 'selected' : '' }}>{{ __('messages.confirmed') }}</option>
                    <option value="checked_in" {{ request('status') == 'checked_in' ? 'selected' : '' }}>{{ __('messages.checked_in') }}</option>
                    <option value="checked_out" {{ request('status') == 'checked_out' ? 'selected' : '' }}>{{ __('messages.checked_out') }}</option>
                    <option value="cancelled" {{ request('status') == 'cancelled' ? 'selected' : '' }}>{{ __('messages.cancelled') }}</option>
                </select>
            </div>

            <!-- Start Date -->
            <div class="col-md-2">
                <input type="date" name="start_date" class="form-control form-control-sm" placeholder="{{ __('messages.check_in_from') }}" value="{{ request('start_date') }}" onchange="this.form.submit()" title="{{ __('messages.check_in_from') }}" style="height: 38px;">
            </div>

            <!-- End Date -->
            <div class="col-md-2">
                <input type="date" name="end_date" class="form-control form-control-sm" placeholder="{{ __('messages.check_out_to') }}" value="{{ request('end_date') }}" onchange="this.form.submit()" title="{{ __('messages.check_out_to') }}" style="height: 38px;">
            </div>

            <!-- Actions -->
            <div class="col-md-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary w-100 fw-bold btn-sm d-flex align-items-center justify-content-center gap-1" style="background-color: #1264f4; border-color: #1264f4; height: 38px; border-radius: 8px;">
                    <i class="bi bi-funnel"></i> {{ __('messages.filter') }}
                </button>
                <a href="{{ route('tenant.reservations-hotel.index') }}" class="btn btn-outline-secondary w-100 fw-bold btn-sm d-flex align-items-center justify-content-center" style="height: 38px; border-radius: 8px; border-color: #cbd5e1; color: #475467;">
                    {{ __('messages.reset') }}
                </a>
            </div>
        </form>
    </div>
</div>

<div class="res-card">
    <div class="table-responsive" style="min-height: 240px;">
        <table class="table align-middle mb-0">
            <thead class="bg-light text-muted small text-uppercase" style="font-size: 11px; letter-spacing: 0.5px;">
                <tr>
                    <th class="ps-4 py-3" style="width: 70px;">#</th>
                    <th class="py-3" style="width: 140px;">{{ __('messages.booking_no') }}</th>
                    <th class="py-3">{{ __('messages.guest_name') }}</th>
                    <th class="py-3" style="width: 220px;">{{ __('messages.stay_dates') }}</th>
                    <th class="py-3" style="width: 120px;">{{ __('messages.source') }}</th>
                    <th class="py-3" style="width: 140px;">{{ __('messages.created_by') }}</th>
                    <th class="py-3" style="width: 160px;">{{ __('messages.billing') }}</th>
                    <th class="py-3" style="width: 130px;">{{ __('messages.status') }}</th>
                    <th class="text-end pe-4 py-3" style="width: 160px;">{{ __('messages.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($reservations as $key => $reservation)
                <tr data-reservation-row>
                    <td class="ps-4 text-muted small fw-bold" style="font-size: 12.5px;">
                        {{ sprintf('%02d', ($reservations->currentPage() - 1) * $reservations->perPage() + $loop->iteration) }}
                    </td>
                    <td>
                        <span class="badge bg-light text-primary border border-primary-subtle fw-bold px-2.5 py-1.5">{{ $reservation->booking_number }}</span>
                    </td>
                    <td>
                        <div class="fw-bold text-dark">{{ $reservation->guest->full_name ?? __('messages.unknown_guest') }}</div>
                        <div class="text-muted small" style="font-size: 0.78rem;">{{ __('messages.adults_count', ['count' => $reservation->adults]) }}, {{ __('messages.children_count', ['count' => $reservation->children]) }}</div>
                        @if($reservation->rooms->isNotEmpty())
                            <div class="mt-1">
                                @foreach($reservation->rooms as $room)
                                    <span class="badge bg-light text-dark border border-secondary-subtle small px-2 py-0.5" style="font-size: 0.72rem; border-radius: 4px;">
                                        <i class="bi bi-door-open me-0.5 text-muted"></i> {{ __('messages.room_number_label', ['number' => $room->room_number]) }}
                                    </span>
                                @endforeach
                            </div>
                        @else
                            <div class="mt-1">
                                <span class="badge bg-light text-warning border border-warning-subtle small px-2 py-0.5" style="font-size: 0.72rem; border-radius: 4px;">
                                    <i class="bi bi-exclamation-triangle me-0.5 text-warning"></i> {{ __('messages.no_room_assigned') }}
                                </span>
                            </div>
                        @endif
                    </td>
                    <td>
                        <div class="small text-dark"><i class="bi bi-calendar2-check me-1 text-muted"></i> {{ \Carbon\Carbon::parse($reservation->check_in_date)->format('Y-m-d') }} {{ __('messages.to') }} {{ \Carbon\Carbon::parse($reservation->check_out_date)->format('Y-m-d') }}</div>
                    </td>
                    <td>
                        <span class="small text-muted">{{ $reservation->booking_source ?? __('messages.direct') }}</span>
                    </td>
                    <td>
                        <span class="small text-dark fw-semibold"><i class="bi bi-person-circle me-1 text-primary"></i> {{ $reservation->creator->name ?? __('messages.system') }}</span>
                    </td>
                    <td>
                        <div class="fw-bold text-success">{{ number_format($reservation->total_amount, 2) }}</div>
                        <div class="text-muted small" style="font-size: 0.78rem;">{{ __('messages.paid') }}: <span data-reservation-paid>{{ number_format($reservation->paid_amount, 2) }}</span></div>
                    </td>
                    <td data-reservation-status>
                        @if($reservation->status == 'confirmed')
                            <span class="badge bg-success-soft">{{ __('messages.confirmed') }}</span>
                        @elseif($reservation->status == 'waiting_verification')
                            <span class="badge bg-info text-dark font-micro fw-bold px-2 py-1"><i class="bi bi-hourglass-split me-1"></i> Waiting Verification</span>
                        @elseif($reservation->status == 'pending')
                            <span class="badge bg-warning-soft">{{ __('messages.pending') }}</span>
                        @elseif($reservation->status == 'checked_in')
                            <span class="badge bg-primary-soft">{{ __('messages.checked_in') }}</span>
                            
                            {{-- Notification: Inaangalia kama check_out_date ni leo au imepita --}}
                            @if(\Carbon\Carbon::parse($reservation->check_out_date)->startOfDay()->lte(now()->startOfDay()))
                                <div class="mt-1">
                                    <span class="badge bg-danger text-white border border-danger-subtle small px-2 py-0.5 shadow-sm" style="font-size: 0.72rem; border-radius: 4px;">
                                        <i class="bi bi-bell-fill me-1"></i> {{ __('messages.needs_check_out') }}
                                    </span>
                                </div>
                            @endif
                            
                        @elseif($reservation->status == 'checked_out')
                            <span class="badge bg-success text-white">{{ __('messages.checked_out') }}</span>
                        @else
                            <span class="badge bg-secondary-soft">{{ ucfirst($reservation->status) }}</span>
                        @endif
                    </td>
                    <td class="text-end pe-4">
                        <div class="d-flex align-items-center justify-content-end gap-2">
                            <!-- Verify Reservation Button -->
                            @if(in_array($reservation->status, ['pending', 'waiting_verification']))
                                <form action="{{ route('tenant.reservations-hotel.verify', $reservation->id) }}" method="POST" class="d-inline" data-verify-reservation data-confirm="{{ __('hotel_reservations.confirm', ['booking' => $reservation->booking_number]) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-success d-flex align-items-center gap-1 py-1 px-2.5 fw-bold text-white shadow-sm" style="font-size: 0.75rem; border-radius: 6px;" title="{{ __('hotel_reservations.verify') }}">
                                        <i class="bi bi-shield-check"></i> {{ __('hotel_reservations.verify') }}
                                    </button>
                                </form>
                            @endif

                            <!-- View Payment Proof Button -->
                            @if($reservation->payment_proof_url)
                                <button type="button" 
                                    class="btn btn-sm btn-outline-info d-flex align-items-center gap-1 py-1 px-2 fw-bold" 
                                    style="font-size: 0.75rem; border-radius: 6px;" 
                                    data-url="{{ $reservation->payment_proof_url }}"
                                    data-booking="{{ $reservation->booking_number }}"
                                    data-guest="{{ $reservation->guest->full_name ?? 'Guest' }}"
                                    data-ref="{{ $reservation->transaction_reference ?? 'N/A' }}"
                                    data-amount="TZS {{ number_format($reservation->total_amount, 0) }}"
                                    onclick="previewPaymentProof(this.getAttribute('data-url'), this.getAttribute('data-booking'), this.getAttribute('data-guest'), this.getAttribute('data-ref'), this.getAttribute('data-amount'))">
                                    <i class="bi bi-image"></i> Proof
                                </button>
                            @endif

                            <!-- Quick Payment Button -->
                            @if($reservation->payment_status !== 'paid')
                                <form action="{{ route('tenant.reservations-hotel.mark-as-paid', $reservation->id) }}" method="POST" class="d-inline" data-reservation-payment>
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-success d-flex align-items-center gap-1 py-1 px-2.5 fw-bold" style="font-size: 0.75rem; border-radius: 6px;" title="{{ __('messages.mark_as_paid') }}">
                                        <i class="bi bi-cash-coin"></i> {{ __('messages.paid') }}
                                    </button>
                                </form>
                            @endif

                            <!-- Quick Check-in/out buttons -->
                            @if(in_array($reservation->status, ['pending', 'waiting_verification', 'confirmed']))
                                @if($reservation->rooms->isNotEmpty())
                                    <form action="{{ route('tenant.reservations-hotel.quick-check-in', $reservation->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-primary d-flex align-items-center gap-1 py-1 px-2.5 fw-bold" style="font-size: 0.75rem; border-radius: 6px; background-color: #1264f4; border-color: #1264f4;" title="{{ __('messages.quick_check_in') }}">
                                            <i class="bi bi-box-arrow-in-right"></i> {{ __('messages.check_in_btn') }}
                                        </button>
                                    </form>
                                @else
                                    <button class="btn btn-sm btn-secondary d-flex align-items-center gap-1 py-1 px-2.5 fw-bold text-white opacity-50" style="font-size: 0.75rem; border-radius: 6px;" disabled title="{{ __('messages.assign_room_for_checkin') }}">
                                        <i class="bi bi-box-arrow-in-right"></i> {{ __('messages.check_in_btn') }}
                                    </button>
                                @endif
                            @elseif($reservation->status === 'checked_in')
                                @php
                                    $isDueForCheckout = \Carbon\Carbon::parse($reservation->check_out_date)->startOfDay()->lte(now()->startOfDay());
                                @endphp
                                <form action="{{ route('tenant.reservations-hotel.quick-check-out', $reservation->id) }}" method="POST" class="d-inline">
                                    @csrf
                                    <button type="submit" class="btn btn-sm {{ $isDueForCheckout ? 'btn-danger' : 'btn-warning' }} d-flex align-items-center gap-1 py-1 px-2.5 fw-bold text-white" style="font-size: 0.75rem; border-radius: 6px;" title="{{ __('messages.quick_check_out') }}">
                                        <i class="bi bi-box-arrow-left"></i> {{ __('messages.check_out_btn') }}
                                    </button>
                                </form>
                            @endif

                            @if($canEditRes || $canDeleteRes)
                            <div class="dropdown">
                                <button class="btn btn-sm btn-outline-secondary dropdown-toggle border-secondary-subtle px-3 py-1 fw-bold text-dark bg-white" type="button" data-bs-toggle="dropdown" aria-expanded="false" style="font-size: 0.8rem; border-radius: 6px;">
                                    {{ __('messages.actions') }}
                                </button>
                                <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0">
                                    @if($canEditRes)
                                    <li>
                                        <a class="dropdown-item py-2 fw-semibold" href="{{ route('tenant.reservations-hotel.edit', $reservation->id) }}" style="font-size: 0.88rem;">
                                            <i class="bi bi-pencil me-2 text-primary"></i> {{ __('messages.edit') }}
                                        </a>
                                    </li>
                                    @endif
                                    @if($canEditRes && $canDeleteRes)
                                    <li><hr class="dropdown-divider my-1"></li>
                                    @endif
                                    @if($canDeleteRes)
                                    <li>
                                        <form action="{{ route('tenant.reservations-hotel.destroy', $reservation->id) }}" method="POST" onsubmit="return confirm('{{ __('messages.confirm_cancel_reservation') }}')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item py-2 fw-semibold text-danger" style="font-size: 0.88rem;">
                                                <i class="bi bi-trash me-2"></i> {{ __('messages.cancel') }}
                                            </button>
                                        </form>
                                    </li>
                                    @endif
                                </ul>
                            </div>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="9" class="text-center py-5 text-muted small">
                        <i class="bi bi-calendar-event fs-1 opacity-25 d-block mb-3"></i>
                        <h5>{{ __('messages.no_reservations_found') }}</h5>
                        <p class="text-muted small mb-0">{{ __('messages.no_reservations_desc') }}</p>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    @if($reservations->hasPages())
    <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center">
        <div class="small text-muted">
            {{ __('messages.showing') }} {{ $reservations->firstItem() }} {{ __('messages.to') }} {{ $reservations->lastItem() }} {{ __('messages.of') }} {{ $reservations->total() }} {{ __('messages.results') }}
        </div>
        <div>
            {{ $reservations->links() }}
        </div>
    </div>
    @endif
</div>

<!-- Payment Proof Preview Lightbox Modal -->
<div class="modal fade" id="modalViewPaymentProof" tabindex="-1" aria-labelledby="modalViewPaymentProofLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content bg-dark text-white border border-secondary border-opacity-30 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-secondary border-opacity-20 bg-black bg-opacity-40 p-3">
                <h5 class="modal-title fs-6 fw-bold text-white d-flex align-items-center gap-2" id="modalViewPaymentProofLabel">
                    <i class="bi bi-shield-check text-success fs-5"></i>
                    <span>Guest Payment Proof Screenshot</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 text-center bg-black bg-opacity-20">
                <div class="row g-3 mb-3 text-start small border-bottom border-secondary border-opacity-20 pb-3">
                    <div class="col-md-3">
                        <span class="text-secondary font-micro d-block">Booking Reference:</span>
                        <strong id="modalPaymentProofBookingRef" class="text-warning font-mono">BK-00000000</strong>
                    </div>
                    <div class="col-md-3">
                        <span class="text-secondary font-micro d-block">Guest Name:</span>
                        <strong id="modalPaymentProofGuest" class="text-white">Guest</strong>
                    </div>
                    <div class="col-md-3">
                        <span class="text-secondary font-micro d-block">Transaction Code:</span>
                        <strong id="modalPaymentProofTransCode" class="text-info font-mono">N/A</strong>
                    </div>
                    <div class="col-md-3">
                        <span class="text-secondary font-micro d-block">Total Amount:</span>
                        <strong id="modalPaymentProofAmount" class="text-emerald font-mono">TZS 0</strong>
                    </div>
                </div>

                <!-- Proof Image Frame -->
                <div class="position-relative d-inline-block rounded-3 overflow-hidden border border-secondary border-opacity-30 shadow" style="max-height: 550px; max-width: 100%;">
                    <img id="modalPaymentProofImg" src="" alt="Payment Proof Screenshot" class="img-fluid rounded" style="max-height: 520px; object-fit: contain; background-color: #050b14;" />
                </div>
            </div>
            <div class="modal-footer border-secondary border-opacity-20 bg-black bg-opacity-40 p-3 d-flex justify-content-between">
                <span class="text-secondary font-micro">Verify the amount & transaction code against your merchant account.</span>
                <div class="d-flex gap-2">
                    <a id="modalPaymentProofDownload" href="#" target="_blank" class="btn btn-sm btn-outline-light rounded-pill px-3 font-micro">
                        <i class="bi bi-download"></i> Open Full Image
                    </a>
                    <button type="button" class="btn btn-sm btn-secondary rounded-pill px-4 font-micro" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    function previewPaymentProof(url, bookingNum, guestName, refCode, amount) {
        console.log('🔍 [PREVIEW PROOF CLICKED]', { url, bookingNum, guestName, refCode, amount });
        if (!url || url === '' || url === 'null') {
            alert('No payment proof image available for this reservation.');
            return;
        }

        const imgEl = document.getElementById('modalPaymentProofImg');
        const refEl = document.getElementById('modalPaymentProofBookingRef');
        const guestEl = document.getElementById('modalPaymentProofGuest');
        const transEl = document.getElementById('modalPaymentProofTransCode');
        const amountEl = document.getElementById('modalPaymentProofAmount');
        const linkEl = document.getElementById('modalPaymentProofDownload');

        if (imgEl) imgEl.src = url;
        if (refEl) refEl.innerText = bookingNum || 'N/A';
        if (guestEl) guestEl.innerText = guestName || 'Guest';
        if (transEl) transEl.innerText = refCode || 'N/A';
        if (amountEl) amountEl.innerText = amount || '';
        if (linkEl) linkEl.href = url;

        const modalEl = document.getElementById('modalViewPaymentProof');
        if (!modalEl) {
            window.open(url, '_blank');
            return;
        }

        try {
            if (window.bootstrap && window.bootstrap.Modal) {
                const bsModal = window.bootstrap.Modal.getOrCreateInstance(modalEl);
                bsModal.show();
            } else if (typeof bootstrap !== 'undefined' && bootstrap.Modal) {
                const bsModal = bootstrap.Modal.getOrCreateInstance(modalEl);
                bsModal.show();
            } else if (typeof $ !== 'undefined' && $.fn && $.fn.modal) {
                $(modalEl).modal('show');
            } else {
                window.open(url, '_blank');
            }
        } catch (err) {
            console.error('Error opening modal, opening in new tab:', err);
            window.open(url, '_blank');
        }
    }
    window.previewPaymentProof = previewPaymentProof;
</script>
@include('tenant.reservations-hotel.partials.verify-script')
@include('tenant.guests.partials.quick-add-modal')
@endsection
