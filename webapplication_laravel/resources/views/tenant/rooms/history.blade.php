@extends('layouts.business')

@section('title', 'Room ' . $room->room_number . ' ' . __('messages.history_log'))

@section('content')
<style>
    :root {
        --room-primary: #1264f4;
        --room-card-bg: #ffffff;
        --room-border: #e2e8f0;
    }
    
    html[data-bs-theme="dark"] {
        --room-card-bg: #0b1329;
        --room-border: #1e293b;
    }

    .room-card-container {
        background-color: var(--room-card-bg) !important;
        border: 1px solid var(--room-border) !important;
        border-radius: 16px;
        transition: all 0.2s ease-in-out;
    }

    .metric-box-card {
        background-color: var(--room-card-bg) !important;
        border: 1px solid var(--room-border) !important;
        border-radius: 14px;
        padding: 18px 20px;
        transition: transform 0.2s ease, border-color 0.2s ease;
    }

    .status-pill {
        font-size: 0.76rem;
        font-weight: 700;
        padding: 6px 14px;
        border-radius: 50rem;
        display: inline-flex;
        align-items: center;
        gap: 6px;
    }
    
    .status-available {
        background-color: rgba(34, 197, 94, 0.12) !important;
        color: #22c55e !important;
        border: 1px solid rgba(34, 197, 94, 0.3) !important;
    }
    
    .status-occupied {
        background-color: rgba(239, 68, 68, 0.12) !important;
        color: #ef4444 !important;
        border: 1px solid rgba(239, 68, 68, 0.3) !important;
    }

    .status-cleaning {
        background-color: rgba(245, 158, 11, 0.12) !important;
        color: #f59e0b !important;
        border: 1px solid rgba(245, 158, 11, 0.3) !important;
    }

    .status-maintenance {
        background-color: rgba(100, 116, 139, 0.12) !important;
        color: #94a3b8 !important;
        border: 1px solid rgba(100, 116, 139, 0.3) !important;
    }

    .table-history thead th {
        font-size: 0.72rem;
        font-weight: 700;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        padding: 14px 18px;
        border-bottom: 1px solid var(--room-border) !important;
        color: #64748b;
    }

    .table-history tbody td {
        padding: 14px 18px;
        vertical-align: middle;
        border-bottom: 1px solid var(--room-border) !important;
    }

    .nav-pills .nav-link {
        border-radius: 50rem !important;
        padding: 8px 22px !important;
        font-weight: 700 !important;
        font-size: 0.85rem !important;
        color: #0284c7 !important;
        background-color: transparent !important;
        border: 1px solid transparent !important;
        transition: all 0.2s ease-in-out;
    }
    .nav-pills .nav-link.active#cleaning-tab-btn {
        background-color: #059669 !important;
        color: #ffffff !important;
        border-color: #059669 !important;
    }
    .nav-pills .nav-link.active#cleaning-tab-btn .badge {
        background-color: rgba(255, 255, 255, 0.25) !important;
        color: #ffffff !important;
    }
    .nav-pills .nav-link.active#maintenance-tab-btn {
        background-color: #0284c7 !important;
        color: #ffffff !important;
        border-color: #0284c7 !important;
    }
    .nav-pills .nav-link.active#maintenance-tab-btn .badge {
        background-color: rgba(255, 255, 255, 0.25) !important;
        color: #ffffff !important;
    }
    /* A quieter, more compact history view. */
    .room-card-container, .metric-box-card {
        border: 0 !important;
        border-radius: 10px;
        box-shadow: none;
    }
    .metric-box-card {
        padding: 20px;
        border-left: 0 !important;
    }
    .metric-box-card h6 { color: inherit !important; font-size: .85rem; }
    .metric-box-card .rounded-circle { border-radius: 8px !important; }
    .metric-box-card .fs-2, .metric-box-card .fs-5 { color: inherit !important; }
    .room-card-container .status-pill { border-radius: 6px; font-size: .8rem !important; }
    .table-history thead th { background: transparent; letter-spacing: .03em; }
    .table-history tbody tr:last-child td { border-bottom: 0 !important; }
    #roomHistoryTabs { gap: 1.5rem !important; padding-bottom: 0 !important; }
    #roomHistoryTabs .nav-link {
        border: 0 !important;
        border-bottom: 2px solid transparent !important;
        border-radius: 0 !important;
        color: #64748b !important;
        padding: 10px 2px 14px !important;
        background: transparent !important;
    }
    #roomHistoryTabs .nav-link.active {
        background: transparent !important;
        color: var(--bs-body-color) !important;
        border-bottom-color: #059669 !important;
    }
    #roomHistoryTabs .nav-link .badge {
        background: var(--bs-secondary-bg) !important;
        color: var(--bs-secondary-color) !important;
    }
    @media (max-width: 767px) {
        #roomHistoryTabs { gap: .5rem 1rem !important; }
        .table-history { min-width: 850px; }
    }
</style>

<div class="container-fluid px-4 py-4" style="max-width: 100%;">

    <!-- Navigation / Breadcrumb Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb mb-1 small fw-semibold">
                    <li class="breadcrumb-item"><a href="{{ route('tenant.rooms.index') }}" class="text-decoration-none text-primary"><i class="bi bi-door-open me-1"></i> {{ __('messages.rooms_list') }}</a></li>
                    <li class="breadcrumb-item active" aria-current="page">Room {{ $room->room_number }} {{ __('messages.history_log') }}</li>
                </ol>
            </nav>
            <h3 class="fw-semibold mb-0">
                Room {{ $room->room_number }} <span class="text-body-secondary">/</span> {{ __('messages.cleaning_and_maintenance_history') }}
            </h3>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="{{ route('tenant.rooms.index') }}" class="btn btn-sm btn-outline-secondary rounded-2 px-3 py-2 d-flex align-items-center gap-2">
                <i class="bi bi-arrow-left"></i> {{ __('messages.back_to_rooms_list') }}
            </a>
            <a href="{{ route('tenant.housekeeping.index') }}" class="btn btn-sm btn-outline-secondary rounded-2 px-3 py-2 d-flex align-items-center gap-2">
                <i class="bi bi-broom"></i> {{ __('messages.housekeeping') }}
            </a>
            <a href="{{ route('tenant.maintenance.index') }}" class="btn btn-sm btn-outline-secondary rounded-2 px-3 py-2 d-flex align-items-center gap-2">
                <i class="bi bi-tools"></i> {{ __('messages.maintenance') }}
            </a>
        </div>
    </div>

    <!-- Room Summary Hero Card -->
    <div class="room-card-container mb-4 p-4">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-4">
            <div class="d-flex align-items-center gap-3">
                <div class="rounded-3 d-flex align-items-center justify-content-center fw-extrabold text-white flex-shrink-0" style="width: 72px; height: 58px; background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); border: 1px solid rgba(255, 255, 255, 0.2); font-size: 1.3rem;">
                    {{ $room->room_number }}
                </div>
                <div>
                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                        <h4 class="fw-bold mb-0">Room {{ $room->room_number }}</h4>
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1 fw-bold" style="font-size: 0.78rem;">
                            {{ $room->roomType->name ?? 'Standard Room' }}
                        </span>
                        <span class="badge bg-secondary-subtle text-body border rounded-pill px-3 py-1 fw-semibold" style="font-size: 0.78rem;">
                            <i class="bi bi-layers me-1 text-muted"></i> {{ $room->floorRelation->name ?? $room->floor ?? 'Ground Floor' }}
                        </span>
                    </div>
                    <p class="text-muted small mb-0">
                        {{ $room->name ?: 'Standard Room Unit' }}
                        @if($room->price_override)
                            • {{ __('messages.price_override') }}: <strong class="text-success">{{ number_format($room->price_override, 2) }} TZS</strong>
                        @else
                            • {{ __('messages.base_rate') }}: <strong class="text-dark">{{ number_format($room->roomType->base_price ?? 0, 2) }} TZS</strong>
                        @endif
                    </p>
                </div>
            </div>

            <div>
                <div class="text-uppercase small fw-bold text-muted mb-1" style="font-size: 0.7rem; letter-spacing: 0.05em;">{{ __('messages.current_room_status') }}</div>
                @if($room->status == 'available')
                    <span class="status-pill status-available fs-6 px-4 py-2">
                        <span class="rounded-circle bg-success" style="width: 8px; height: 8px;"></span>
                        {{ __('messages.available_ready') }}
                    </span>
                @elseif($room->status == 'occupied')
                    <span class="status-pill status-occupied fs-6 px-4 py-2">
                        <span class="spinner-grow spinner-grow-sm text-danger" style="width: 8px; height: 8px;" role="status"></span>
                        {{ __('messages.occupied_stay') }}
                    </span>
                @elseif($room->status == 'cleaning' || $room->status == 'dirty')
                    <span class="status-pill status-cleaning fs-6 px-4 py-2">
                        <i class="bi bi-broom"></i>
                        {{ __('messages.dirty_cleaning') }}
                    </span>
                @else
                    <span class="status-pill status-maintenance fs-6 px-4 py-2">
                        <i class="bi bi-wrench"></i>
                        {{ __('messages.under_maintenance') }}
                    </span>
                @endif
            </div>
        </div>
    </div>

    @php
        $lastCleanTask = $room->latestCompletedHousekeepingTask ?? $room->latestHousekeepingTask;
        $lastMaintReq = $room->latestCompletedMaintenanceRequest ?? $room->latestMaintenanceRequest;
    @endphp

    <!-- Smart Metrics Row -->
    <div class="row g-3 mb-4">
        <!-- Last Cleaning Summary -->
        <div class="col-md-6 col-xl-3">
            <div class="metric-box-card h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(34, 197, 94, 0.15);">
                            <i class="bi bi-broom fs-6 text-success"></i>
                        </div>
                        <h6 class="fw-bold mb-0 text-success small">{{ __('messages.last_cleaning') }}</h6>
                    </div>
                    @if($lastCleanTask)
                        <span class="badge {{ $lastCleanTask->status === 'completed' ? 'bg-success' : ($lastCleanTask->status === 'in_progress' ? 'bg-info text-dark' : 'bg-secondary text-white') }} rounded-pill px-2 fw-bold" style="font-size: 0.65rem;">
                            {{ strtoupper(str_replace('_', ' ', $lastCleanTask->status)) }}
                        </span>
                    @endif
                </div>
                @if($lastCleanTask)
                    <div class="mt-2 text-dark small">
                        <div class="fw-bold">{{ ($lastCleanTask->completion_time ?? $lastCleanTask->created_at)->format('d M Y, h:i A') }}</div>
                        <div class="x-small text-success fw-semibold mb-2"><i class="bi bi-clock-history me-1"></i>{{ ($lastCleanTask->completion_time ?? $lastCleanTask->created_at)->diffForHumans() }}</div>
                        <div class="d-flex flex-column gap-1 x-small text-muted border-top pt-2">
                            <div>{{ __('messages.housekeeper') }}: <strong class="text-dark">{{ $lastCleanTask->assignedStaff->name ?? 'System Staff' }}</strong></div>
                            <div>{{ __('messages.task_type') }}: <strong class="text-dark">{{ ucfirst(str_replace('_', ' ', $lastCleanTask->task_type)) }}</strong></div>
                        </div>
                    </div>
                @else
                    <div class="text-muted small py-3">{{ __('messages.no_cleaning_recorded') }}</div>
                @endif
            </div>
        </div>

        <!-- Last Maintenance Summary -->
        <div class="col-md-6 col-xl-3">
            <div class="metric-box-card h-100">
                <div class="d-flex align-items-center justify-content-between mb-2">
                    <div class="d-flex align-items-center gap-2">
                        <div class="rounded-circle d-flex align-items-center justify-content-center" style="width: 32px; height: 32px; background: rgba(14, 165, 233, 0.15);">
                            <i class="bi bi-tools fs-6 text-info"></i>
                        </div>
                        <h6 class="fw-bold mb-0 text-info small">{{ __('messages.last_repair') }}</h6>
                    </div>
                    @if($lastMaintReq)
                        <span class="badge bg-info text-dark rounded-pill px-2 py-0.5 fw-bold" style="font-size: 0.65rem;">
                            {{ strtoupper($lastMaintReq->status) }}
                        </span>
                    @endif
                </div>
                @if($lastMaintReq)
                    @php
                        $act = (float) ($lastMaintReq->actual_cost ?? 0);
                        $est = (float) ($lastMaintReq->estimated_cost ?? 0);
                        $maintDisplayCost = ($act > 0) ? $act : $est;
                    @endphp
                    <div class="mt-2 text-dark small">
                        <div class="fw-bold">{{ ($lastMaintReq->completed_at ?? $lastMaintReq->created_at)->format('d M Y, h:i A') }}</div>
                        <div class="x-small text-info fw-semibold mb-2"><i class="bi bi-clock-history me-1"></i>{{ ($lastMaintReq->completed_at ?? $lastMaintReq->created_at)->diffForHumans() }}</div>
                        <div class="d-flex flex-column gap-1 x-small text-muted border-top pt-2">
                            <div>{{ __('messages.category') }}: <strong class="text-dark">{{ ucfirst($lastMaintReq->category ?? 'General') }}</strong></div>
                            <div>{{ __('messages.cost') }}:
                                <strong class="text-success ms-1">{{ number_format($maintDisplayCost, 2) }} TZS</strong>
                                @if($act > 0)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-1.5 py-0.5 ms-0.5" style="font-size: 0.6rem;">{{ __('messages.actual') }}</span>
                                @elseif($est > 0)
                                    <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-1.5 py-0.5 ms-0.5" style="font-size: 0.6rem;">{{ __('messages.estimated') }}</span>
                                @endif
                            </div>
                        </div>
                    </div>
                @else
                    <div class="text-muted small py-3">{{ __('messages.no_maintenance_recorded') }}</div>
                @endif
            </div>
        </div>

        <!-- Total Cleaning Tasks Count -->
        <div class="col-md-4 col-xl-2">
            <div class="metric-box-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="text-uppercase small fw-bold text-muted mb-1" style="font-size: 0.68rem; letter-spacing: 0.05em;">{{ __('messages.cleanings') }}</div>
                    <div class="fs-2 fw-bold text-success leading-tight">{{ $room->housekeepingTasks->count() }}</div>
                </div>
                <div class="x-small text-muted mt-2 fw-semibold">{{ __('messages.total_cleaning_logs') }}</div>
            </div>
        </div>

        <!-- Total Maintenance Requests Count -->
        <div class="col-md-4 col-xl-2">
            <div class="metric-box-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="text-uppercase small fw-bold text-muted mb-1" style="font-size: 0.68rem; letter-spacing: 0.05em;">{{ __('messages.repairs') }}</div>
                    <div class="fs-2 fw-bold text-info leading-tight">{{ $room->maintenanceRequests->count() }}</div>
                </div>
                <div class="x-small text-muted mt-2 fw-semibold">{{ __('messages.total_repair_tasks') }}</div>
            </div>
        </div>

        <!-- Total Maintenance Cost -->
        <div class="col-md-4 col-xl-2">
            @php
                $totCost = $room->maintenanceRequests->sum(function($m) {
                    $a = (float) $m->actual_cost;
                    $e = (float) $m->estimated_cost;
                    return $a > 0 ? $a : $e;
                });
            @endphp
            <div class="metric-box-card h-100 d-flex flex-column justify-content-between">
                <div>
                    <div class="text-uppercase small fw-bold text-muted mb-1" style="font-size: 0.68rem; letter-spacing: 0.05em;">{{ __('messages.total_repair_cost') }}</div>
                    <div class="fs-5 fw-bold text-success leading-tight">{{ number_format($totCost, 2) }}</div>
                    <div class="x-small text-muted fw-bold">TZS</div>
                </div>
                <div class="x-small text-muted mt-2 fw-semibold">{{ __('messages.sum_of_repair_expenses') }}</div>
            </div>
        </div>
    </div>

    <!-- History Tabbed Content Card -->
    <div class="room-card-container overflow-hidden p-4">
        <ul class="nav nav-pills gap-2 mb-4 border-bottom pb-3" id="roomHistoryTabs" role="tablist">
            <li class="nav-item" role="presentation">
                <button class="nav-link active rounded-pill px-4 py-2.5 fw-bold" id="cleaning-tab-btn" data-bs-toggle="pill" data-bs-target="#cleaning-tab-pane" type="button" role="tab">
                    <i class="bi bi-broom me-2 text-success"></i> {{ __('messages.housekeeping_and_cleaning_logs_history') }}
                    <span class="badge rounded-pill bg-success text-white ms-2">{{ $room->housekeepingTasks->count() }}</span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link rounded-pill px-4 py-2.5 fw-bold" id="maintenance-tab-btn" data-bs-toggle="pill" data-bs-target="#maintenance-tab-pane" type="button" role="tab">
                    <i class="bi bi-tools me-2 text-info"></i> {{ __('messages.maintenance_and_repairs_history') }}
                    <span class="badge rounded-pill bg-info text-dark ms-2">{{ $room->maintenanceRequests->count() }}</span>
                </button>
            </li>
        </ul>

        <div class="tab-content" id="roomHistoryTabContent">
            <!-- TAB 1: Cleaning History -->
            <div class="tab-pane fade show active" id="cleaning-tab-pane" role="tabpanel">
                <div class="table-responsive">
                    <table class="table align-middle table-history mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>{{ __('messages.task_type') }}</th>
                                <th>{{ __('messages.priority') }}</th>
                                <th>{{ __('messages.housekeeper_staff') }}</th>
                                <th>{{ __('messages.status') }}</th>
                                <th>{{ __('messages.start_and_completion_time') }}</th>
                                <th>{{ __('messages.remarks_and_evidence') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($room->housekeepingTasks->sortByDesc('created_at') as $task)
                            <tr>
                                <td class="fw-bold text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1.5 fw-bold" style="font-size: 0.75rem;">
                                        <i class="bi bi-broom me-1"></i> {{ ucfirst(str_replace('_', ' ', $task->task_type)) }}
                                    </span>
                                </td>
                                <td>
                                    @php
                                        $pColor = match($task->priority) {
                                            'urgent' => 'bg-danger text-white',
                                            'high' => 'bg-warning text-dark',
                                            'medium' => 'bg-info text-dark',
                                            default => 'bg-secondary text-white',
                                        };
                                    @endphp
                                    <span class="badge rounded-pill px-3 py-1 fw-bold {{ $pColor }}" style="font-size: 0.72rem;">
                                        {{ strtoupper($task->priority) }}
                                    </span>
                                </td>
                                <td>
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle d-flex align-items-center justify-content-center text-white fw-bold" style="width: 32px; height: 32px; background-color: #059669; font-size: 0.8rem;">
                                            {{ strtoupper(substr($task->assignedStaff->name ?? 'S', 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-bold small">{{ $task->assignedStaff->name ?? 'System Staff / Unassigned' }}</div>
                                            <div class="x-small text-muted">{{ ucfirst($task->assignedStaff->role ?? 'Housekeeper') }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    @if($task->status === 'completed')
                                        <span class="badge bg-success rounded-pill px-3 py-1 fw-bold" style="font-size: 0.75rem;">
                                            <i class="bi bi-check-circle me-1"></i> COMPLETED
                                        </span>
                                    @elseif($task->status === 'in_progress')
                                        <span class="badge bg-info text-dark rounded-pill px-3 py-1 fw-bold" style="font-size: 0.75rem;">
                                            <i class="bi bi-play-circle me-1"></i> IN PROGRESS
                                        </span>
                                    @else
                                        <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-bold" style="font-size: 0.75rem;">
                                            <i class="bi bi-clock me-1"></i> PENDING
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold small">{{ ($task->completion_time ?? $task->created_at)->format('d M Y, h:i A') }}</div>
                                    <div class="x-small text-success fw-semibold">{{ ($task->completion_time ?? $task->created_at)->diffForHumans() }}</div>
                                </td>
                                <td>
                                    <div class="small text-wrap" style="max-width: 300px;">
                                        {{ $task->remarks ?: 'Task logged successfully.' }}
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="7" class="text-center py-5 text-muted">
                                    <i class="bi bi-clipboard-x fs-1 d-block mb-2 opacity-50"></i>
                                    <h6 class="fw-bold">{{ __('messages.no_housekeeping_tasks_found') }}</h6>
                                    <p class="small mb-0">{{ __('messages.no_cleaning_recorded') }}</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- TAB 2: Maintenance History -->
            <div class="tab-pane fade" id="maintenance-tab-pane" role="tabpanel">
                <div class="table-responsive">
                    <table class="table align-middle table-history mb-0">
                        <thead>
                            <tr>
                                <th style="width: 50px;">#</th>
                                <th>{{ __('messages.category_and_problem') }}</th>
                                <th>{{ __('messages.reported_by') }}</th>
                                <th>{{ __('messages.technician') }}</th>
                                <th>{{ __('messages.priority') }}</th>
                                <th>{{ __('messages.status') }}</th>
                                <th>{{ __('messages.maintenance_cost') }}</th>
                                <th>{{ __('messages.date_and_time') }}</th>
                                <th>{{ __('messages.resolution_notes') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($room->maintenanceRequests->sortByDesc('created_at') as $maint)
                            <tr>
                                <td class="fw-bold text-muted">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="fw-bold text-dark fs-6">{{ ucfirst($maint->category ?? 'General Repair') }}</div>
                                    <div class="x-small text-muted text-wrap" style="max-width: 250px;">{{ $maint->problem_description }}</div>
                                </td>
                                <td class="small">{{ $maint->reporter->name ?? 'System Staff' }}</td>
                                <td class="small fw-semibold">{{ $maint->assignedStaff->name ?? 'Unassigned' }}</td>
                                <td>
                                    <span class="badge bg-secondary rounded-pill px-2.5 py-1" style="font-size: 0.72rem;">{{ strtoupper($maint->priority ?? 'medium') }}</span>
                                </td>
                                <td>
                                    @if($maint->status === 'completed' || $maint->status === 'resolved')
                                        <span class="badge bg-success rounded-pill px-3 py-1 fw-bold" style="font-size: 0.75rem;">
                                            <i class="bi bi-check-circle me-1"></i> {{ strtoupper($maint->status) }}
                                        </span>
                                    @elseif($maint->status === 'in_progress')
                                        <span class="badge bg-info text-dark rounded-pill px-3 py-1 fw-bold" style="font-size: 0.75rem;">
                                            <i class="bi bi-play-circle me-1"></i> IN PROGRESS
                                        </span>
                                    @else
                                        <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-bold" style="font-size: 0.75rem;">
                                            <i class="bi bi-clock me-1"></i> {{ strtoupper($maint->status ?? 'pending') }}
                                        </span>
                                    @endif
                                </td>
                                <td>
                                    @php
                                        $actCost = (float) ($maint->actual_cost ?? 0);
                                        $estCost = (float) ($maint->estimated_cost ?? 0);
                                        $displayCost = ($actCost > 0) ? $actCost : $estCost;
                                    @endphp
                                    <div class="fw-bold text-success small">{{ number_format($displayCost, 2) }} TZS</div>
                                    @if($actCost > 0)
                                        <div class="x-small text-success fw-semibold" style="font-size: 0.7rem;"><i class="bi bi-check2-all me-0.5"></i> {{ __('messages.actual') }}</div>
                                        @if($estCost > 0 && $estCost != $actCost)
                                            <div class="x-small text-muted" style="font-size: 0.68rem;">Est: {{ number_format($estCost, 2) }} TZS</div>
                                        @endif
                                    @elseif($estCost > 0)
                                        <div class="x-small text-warning fw-semibold" style="font-size: 0.7rem;"><i class="bi bi-clock me-0.5"></i> {{ __('messages.estimated') }}</div>
                                    @else
                                        <div class="x-small text-muted" style="font-size: 0.7rem;">0.00 TZS</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-bold small">{{ ($maint->completed_at ?? $maint->created_at)->format('d M Y, h:i A') }}</div>
                                    <div class="x-small text-info fw-semibold">{{ ($maint->completed_at ?? $maint->created_at)->diffForHumans() }}</div>
                                </td>
                                <td class="small text-muted text-wrap" style="max-width: 260px;">{{ $maint->resolution_notes ?: '-' }}</td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="9" class="text-center py-5 text-muted">
                                    <i class="bi bi-tools fs-1 d-block mb-2 opacity-50"></i>
                                    <h6 class="fw-bold">{{ __('messages.no_maintenance_history_found') }}</h6>
                                    <p class="small mb-0">{{ __('messages.no_maintenance_recorded') }}</p>
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
