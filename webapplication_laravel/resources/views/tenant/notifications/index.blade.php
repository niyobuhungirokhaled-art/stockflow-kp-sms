@extends('layouts.business')

@section('title', 'Notification Center & Alerts')

@section('content')
<style>
    /* Theme Adaptation for Notification Hub */
    .notif-card {
        background-color: var(--bs-card-bg, #ffffff);
        border: 1px solid var(--bs-border-color, rgba(0, 0, 0, 0.1)) !important;
        color: var(--bs-body-color, #1e293b);
        transition: all 0.2s ease-in-out;
    }

    .notif-heading {
        color: var(--bs-heading-color, #0f172a);
    }

    .notif-subtext {
        color: var(--bs-secondary-color, #64748b);
    }

    .notif-filter-card {
        background-color: var(--bs-card-bg, #ffffff);
        border: 1px solid var(--bs-border-color, rgba(0, 0, 0, 0.1)) !important;
    }

    .notif-quote-box {
        background-color: #f1f5f9;
        border: 1px solid #cbd5e1;
        color: #0f172a;
    }

    /* Custom Icon Circles for Light & Dark Modes */
    .icon-circle-primary {
        background-color: #eff6ff !important;
        color: #2563eb !important;
        border: 1px solid rgba(37, 99, 235, 0.25) !important;
    }
    .icon-circle-warning {
        background-color: #fffbe0 !important;
        color: #d97706 !important;
        border: 1px solid rgba(217, 119, 6, 0.25) !important;
    }
    .icon-circle-danger {
        background-color: #fef2f2 !important;
        color: #dc2626 !important;
        border: 1px solid rgba(220, 38, 38, 0.25) !important;
    }
    .icon-circle-info {
        background-color: #f0f9ff !important;
        color: #0284c7 !important;
        border: 1px solid rgba(2, 132, 199, 0.25) !important;
    }

    /* Stat Cards Light Mode Gradients */
    .stat-card-unread {
        background: linear-gradient(135deg, #ffffff 0%, #eff6ff 100%);
        border: 1px solid rgba(37, 99, 235, 0.2) !important;
    }
    .stat-card-pending {
        background: linear-gradient(135deg, #ffffff 0%, #f0f9ff 100%);
        border: 1px solid rgba(2, 132, 199, 0.2) !important;
    }
    .stat-card-urgent {
        background: linear-gradient(135deg, #ffffff 0%, #fef2f2 100%);
        border: 1px solid rgba(220, 38, 38, 0.2) !important;
    }
    .stat-card-res {
        background: linear-gradient(135deg, #ffffff 0%, #fffbe0 100%);
        border: 1px solid rgba(217, 119, 6, 0.2) !important;
    }

    .stat-number {
        color: var(--bs-heading-color, #0f172a);
    }

    /* Dark Mode Overrides */
    html[data-bs-theme="dark"] .notif-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #cbd5e1 !important;
    }

    html[data-bs-theme="dark"] .notif-heading {
        color: #ffffff !important;
    }

    html[data-bs-theme="dark"] .notif-subtext {
        color: #94a3b8 !important;
    }

    html[data-bs-theme="dark"] .notif-filter-card {
        background-color: rgba(15, 23, 42, 0.95) !important;
        border-color: #1e293b !important;
    }

    html[data-bs-theme="dark"] .notif-quote-box {
        background-color: rgba(30, 41, 59, 0.7) !important;
        border-color: rgba(255, 255, 255, 0.08) !important;
        color: #fbbf24 !important;
    }

    html[data-bs-theme="dark"] .icon-circle-primary {
        background-color: rgba(59, 130, 246, 0.2) !important;
        color: #60a5fa !important;
        border-color: rgba(96, 165, 250, 0.3) !important;
    }
    html[data-bs-theme="dark"] .icon-circle-warning {
        background-color: rgba(245, 158, 11, 0.2) !important;
        color: #fbbf24 !important;
        border-color: rgba(251, 191, 36, 0.3) !important;
    }
    html[data-bs-theme="dark"] .icon-circle-danger {
        background-color: rgba(239, 68, 68, 0.2) !important;
        color: #f87171 !important;
        border-color: rgba(248, 113, 113, 0.3) !important;
    }
    html[data-bs-theme="dark"] .icon-circle-info {
        background-color: rgba(56, 189, 248, 0.2) !important;
        color: #38bdf8 !important;
        border-color: rgba(56, 189, 248, 0.3) !important;
    }

    html[data-bs-theme="dark"] .stat-card-unread {
        background: linear-gradient(135deg, #0f172a 0%, #1e1b4b 100%) !important;
        border-color: rgba(99, 102, 241, 0.3) !important;
    }
    html[data-bs-theme="dark"] .stat-card-pending {
        background: linear-gradient(135deg, #0f172a 0%, #0c4a6e 100%) !important;
        border-color: rgba(56, 189, 248, 0.3) !important;
    }
    html[data-bs-theme="dark"] .stat-card-urgent {
        background: linear-gradient(135deg, #0f172a 0%, #450a0a 100%) !important;
        border-color: rgba(239, 68, 68, 0.3) !important;
    }
    html[data-bs-theme="dark"] .stat-card-res {
        background: linear-gradient(135deg, #0f172a 0%, #312e81 100%) !important;
        border-color: rgba(167, 139, 250, 0.3) !important;
    }

    html[data-bs-theme="dark"] .stat-number {
        color: #ffffff !important;
    }
</style>

<div class="container-fluid p-0">

    <!-- Page Header & Action Bar -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <h3 class="fw-extrabold notif-heading mb-1 d-flex align-items-center gap-2">
                <i class="bi bi-bell-fill text-warning fs-3"></i> Notification Center & Alerts
            </h3>
            <p class="notif-subtext small mb-0">Real-time room service requests, hotel reservations, and system alerts.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <form method="POST" action="{{ route('tenant.notifications.mark-all-read') }}">
                @csrf
                <button type="submit" class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-bold d-inline-flex align-items-center gap-1">
                    <i class="bi bi-check2-all"></i> Mark All as Read
                </button>
            </form>
            <button type="button" class="btn btn-sm btn-info rounded-pill px-3 fw-bold text-dark d-inline-flex align-items-center gap-1" onclick="playTestChime()">
                <i class="bi bi-volume-up-fill"></i> Test Chime Sound
            </button>
        </div>
    </div>

    <!-- Overview Stat Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3 shadow-sm h-100 position-relative overflow-hidden stat-card-unread">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-primary small font-micro fw-bold text-uppercase">Total Unread</span>
                    <div class="rounded-circle p-2 icon-circle-primary d-flex align-items-center justify-content-center" style="width:38px;height:38px">
                        <i class="bi bi-bell-fill fs-5"></i>
                    </div>
                </div>
                <h2 class="fw-extrabold stat-number mb-0" id="stat-total-unread">{{ $totalUnreadCount }}</h2>
                <small class="notif-subtext font-micro mt-1 d-block">Unread database alerts</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3 shadow-sm h-100 position-relative overflow-hidden stat-card-pending">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-info small font-micro fw-bold text-uppercase">Room Service Pending</span>
                    <div class="rounded-circle p-2 icon-circle-info d-flex align-items-center justify-content-center" style="width:38px;height:38px">
                        <i class="bi bi-concierge-bell fs-5"></i>
                    </div>
                </div>
                <h2 class="fw-extrabold text-info mb-0" id="stat-pending-rsr">{{ $pendingRoomServiceCount }}</h2>
                <small class="notif-subtext font-micro mt-1 d-block">Pending QR guest requests</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3 shadow-sm h-100 position-relative overflow-hidden stat-card-urgent">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-danger small font-micro fw-bold text-uppercase">Urgent / High Priority</span>
                    <div class="rounded-circle p-2 icon-circle-danger d-flex align-items-center justify-content-center" style="width:38px;height:38px">
                        <i class="bi bi-exclamation-diamond-fill fs-5"></i>
                    </div>
                </div>
                <h2 class="fw-extrabold text-danger mb-0" id="stat-urgent-rsr">{{ $urgentRoomServiceCount }}</h2>
                <small class="notif-subtext font-micro mt-1 d-block">Requires immediate action</small>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border-0 rounded-4 p-3 shadow-sm h-100 position-relative overflow-hidden stat-card-res">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <span class="text-warning small font-micro fw-bold text-uppercase">Pending Reservations</span>
                    <div class="rounded-circle p-2 icon-circle-warning d-flex align-items-center justify-content-center" style="width:38px;height:38px">
                        <i class="bi bi-calendar-check fs-5"></i>
                    </div>
                </div>
                <h2 class="fw-extrabold text-warning mb-0" id="stat-pending-res">{{ $pendingReservationCount }}</h2>
                <small class="notif-subtext font-micro mt-1 d-block">Awaiting review & confirmation</small>
            </div>
        </div>
    </div>

    <!-- Filter Tabs & Quick Search Bar -->
    <div class="card border-0 rounded-4 p-3 shadow-sm mb-4 notif-filter-card">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-3">
            <ul class="nav nav-pills gap-2" id="notifTab" role="tablist">
                <li class="nav-item">
                    <button class="nav-link active rounded-pill px-3 py-1.5 font-micro fw-bold" id="all-tab" data-bs-toggle="tab" data-bs-target="#all-notifs" type="button">
                        <i class="bi bi-layers me-1"></i> All Alerts
                    </button>
                </li>

                <li class="nav-item">
                    <button class="nav-link rounded-pill px-3 py-1.5 font-micro fw-bold" id="reservations-tab" data-bs-toggle="tab" data-bs-target="#reservation-notifs" type="button">
                        <i class="bi bi-calendar-event me-1"></i> Hotel Reservations
                        @if($pendingReservationCount > 0)
                            <span class="badge bg-warning text-dark rounded-pill ms-1">{{ $pendingReservationCount }}</span>
                        @endif
                    </button>
                </li>
            </ul>

            <div class="input-group search-input" style="max-width: 320px;">
                <span class="input-group-text bg-transparent border-secondary border-opacity-20 text-secondary"><i class="bi bi-search"></i></span>
                <input type="text" id="notifSearchInput" class="form-control bg-transparent border-secondary border-opacity-20 notif-heading" placeholder="Search room, guest name, title..." onkeyup="filterNotifications()">
            </div>
        </div>
    </div>

    <!-- Tab Contents -->
    <div class="tab-content" id="notifTabContent">

        <!-- TAB 1: ALL NOTIFICATIONS -->
        <div class="tab-pane fade show active" id="all-notifs" role="tabpanel">
            <div class="d-flex flex-column gap-3">
                @forelse($notifications as $notification)
                    @php
                        $data = $notification->data ?? [];
                        $isUnread = is_null($notification->read_at);
                    @endphp
                    <div class="card border-0 rounded-4 p-3 shadow-sm notif-item notif-card position-relative overflow-hidden {{ $isUnread ? 'border-start border-primary border-4' : '' }}"
                         data-search="{{ strtolower($data['title'] ?? '') }} {{ strtolower($data['message'] ?? '') }}">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div class="d-flex align-items-center gap-3">
                                <div class="rounded-circle p-2 icon-circle-primary d-flex align-items-center justify-content-center" style="width:42px;height:42px">
                                    <i class="bi bi-bell-fill fs-5"></i>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-2 mb-1">
                                        <h6 class="fw-bold notif-heading mb-0">{{ $data['title'] ?? 'System Notification' }}</h6>
                                        @if($isUnread)
                                            <span class="badge bg-primary font-micro">NEW</span>
                                        @endif
                                    </div>
                                    <p class="notif-subtext small mb-1">{{ $data['message'] ?? ($data['body'] ?? 'No message details.') }}</p>
                                    <small class="notif-subtext font-micro">{{ $notification->created_at->diffForHumans() }}</small>
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                @if(isset($data['url']) && !empty($data['url']))
                                    <a href="{{ $data['url'] }}" class="btn btn-sm btn-outline-primary rounded-pill px-3 font-micro fw-bold">
                                        View Details &rarr;
                                    </a>
                                @endif
                                @if($isUnread)
                                    <form method="POST" action="{{ route('tenant.notifications.mark-read', $notification->id) }}">
                                        @csrf
                                        <button type="submit" class="btn btn-sm btn-light rounded-pill px-3 font-micro fw-bold text-muted">
                                            Mark Read
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="card border-0 rounded-4 p-5 text-center notif-card">
                        <i class="bi bi-bell-slash notif-subtext fs-1 mb-2"></i>
                        <h5 class="notif-heading fw-bold">No Active Notifications</h5>
                        <p class="notif-subtext small mb-0">You're all caught up! New system alerts will appear here.</p>
                    </div>
                @endforelse

                @if($notifications->hasPages())
                    <div class="mt-3">
                        {{ $notifications->links() }}
                    </div>
                @endif
            </div>
        </div>



        <!-- TAB 3: HOTEL RESERVATIONS ONLY -->
        <div class="tab-pane fade" id="reservation-notifs" role="tabpanel">
            <div class="d-flex flex-column gap-3">
                @forelse($hotelReservations as $res)
                    <div class="card border-0 rounded-4 p-3 shadow-sm notif-item notif-card position-relative overflow-hidden"
                         data-search="booking {{ strtolower($res->booking_number) }} {{ strtolower($res->guest->full_name ?? '') }}">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-3">
                            <div>
                                <div class="d-flex align-items-center gap-2 mb-1">
                                    <span class="badge bg-warning text-dark font-micro text-uppercase">RESERVATION</span>
                                    <strong class="notif-heading">#{{ $res->booking_number }}</strong>
                                </div>
                                <h5 class="fw-bold notif-heading mb-1">Guest: {{ $res->guest->full_name ?? 'Guest' }}</h5>
                                <p class="notif-subtext small mb-1">
                                    Check-in: <strong class="notif-heading">{{ \Carbon\Carbon::parse($res->check_in_date)->format('Y-m-d') }}</strong> |
                                    Check-out: <strong class="notif-heading">{{ \Carbon\Carbon::parse($res->check_out_date)->format('Y-m-d') }}</strong> |
                                    Total: <strong class="text-emerald">TZS {{ number_format($res->total_amount, 0) }}</strong>
                                </p>
                            </div>
                            <div>
                                <a href="{{ route('tenant.reservations-hotel.index') }}" class="btn btn-sm btn-info rounded-pill px-4 font-micro fw-bold text-dark">
                                    Review Reservation &rarr;
                                </a>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="p-4 text-center notif-subtext">No pending hotel reservations.</div>
                @endforelse
            </div>
        </div>

    </div>
</div>

<script>
    function filterNotifications() {
        const query = document.getElementById('notifSearchInput').value.toLowerCase();
        const items = document.querySelectorAll('.notif-item');
        items.forEach(item => {
            const searchData = item.getAttribute('data-search') || '';
            if (searchData.includes(query)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    }

    function playTestChime() {
        try {
            const ctx = new (window.AudioContext || window.webkitAudioContext)();
            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(659.25, ctx.currentTime);
            osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.25);
            gain.gain.setValueAtTime(0.3, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.45);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.45);
        } catch (e) {
            alert('Audio playback is disabled or restricted by browser settings.');
        }
    }
</script>
@endsection

