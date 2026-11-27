@extends('layouts.business')

@section('title', 'Housekeeping & Room Cleaning')

@section('content')
    <style>
        :root {
            --hk-card-bg: #ffffff;
            --hk-card-border: #e2e8f0;
            --hk-card-text: #0f172a;
            --hk-card-subtext: #64748b;
            --hk-hover-bg: #f8fafc;
            --hk-th-bg: #f8fafc;
            --hk-input-bg: #ffffff;
            --hk-modal-bg: #ffffff;
            --hk-occupied-bg: rgba(239, 68, 68, 0.04);
            --hk-icon-box-bg: #f1f5f9;
            --hk-icon-box-border: #e2e8f0;
        }

        html[data-bs-theme="dark"] {
            --hk-card-bg: #0b1326;
            --hk-card-border: #182645;
            --hk-card-text: #ffffff;
            --hk-card-subtext: #94a3b8;
            --hk-hover-bg: #101a33;
            --hk-th-bg: #0b1326;
            --hk-input-bg: #0f1c38;
            --hk-modal-bg: #0b1326;
            --hk-occupied-bg: rgba(239, 68, 68, 0.1);
            --hk-icon-box-bg: #0f1c38;
            --hk-icon-box-border: #1a2e5c;
        }

        .hk-card {
            background-color: var(--hk-card-bg) !important;
            border: 1px solid var(--hk-card-border) !important;
            border-radius: 14px;
            transition: all 0.25s ease-in-out;
        }

        .hk-card:hover {
            border-color: var(--hk-card-border) !important;
        }

        .hk-metric-card {
            background-color: var(--hk-card-bg) !important;
            border: 1px solid var(--hk-card-border) !important;
            border-radius: 14px;
            padding: 20px;
            cursor: pointer;
            transition: transform 0.2s ease, border-color 0.2s ease;
        }

        .hk-metric-card:hover {
            transform: translateY(-2px);
            border-color: var(--hk-card-border) !important;
        }

        .metric-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            background: var(--hk-icon-box-bg);
            border: 1px solid var(--hk-icon-box-border);
        }

        .filter-pill {
            border-radius: 50rem;
            padding: 8px 18px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            border: 1px solid var(--hk-card-border);
            background-color: var(--hk-card-bg);
            color: var(--hk-card-subtext);
        }

        .filter-pill:hover {
            color: var(--hk-card-text);
            background-color: var(--hk-hover-bg);
            border-color: var(--hk-card-border);
        }

        .filter-pill.active {
            background-color: #1d6cf6 !important;
            border-color: #1d6cf6 !important;
            color: #ffffff !important;
        }

        .hk-table {
            color: var(--hk-card-text);
            margin-bottom: 0;
        }

        .hk-table thead th {
            background-color: var(--hk-th-bg) !important;
            color: var(--hk-card-subtext) !important;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.06em;
            text-transform: uppercase;
            padding: 16px 20px;
            border-bottom: 1px solid var(--hk-card-border) !important;
        }

        .hk-table tbody tr {
            background-color: var(--hk-card-bg) !important;
            border-bottom: 1px solid var(--hk-card-border) !important;
            transition: background-color 0.15s ease;
        }

        .hk-table tbody tr:hover {
            background-color: var(--hk-hover-bg) !important;
        }

        .hk-table tbody td {
            padding: 16px 20px;
            vertical-align: middle;
            border: none;
            color: var(--hk-card-text);
        }

        .room-thumb-img {
            width: 58px;
            height: 44px;
            border-radius: 8px;
            object-fit: cover;
            border: 1px solid var(--hk-card-border);
            background-color: var(--hk-icon-box-bg);
            flex-shrink: 0;
        }

        .staff-avatar-circle {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background-color: #3b82f6;
            color: #ffffff;
            font-weight: 700;
            font-size: 0.85rem;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .btn-mark-clean {
            border: 1px solid rgba(34, 197, 94, 0.4) !important;
            color: #16a34a !important;
            background: rgba(34, 197, 94, 0.1) !important;
            border-radius: 50rem;
            padding: 6px 16px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
            text-decoration: none;
        }

        html[data-bs-theme="dark"] .btn-mark-clean {
            color: #4ade80 !important;
            background: rgba(34, 197, 94, 0.15) !important;
        }

        .btn-mark-clean:hover {
            background: #16a34a !important;
            color: #ffffff !important;
            border-color: #16a34a !important;
        }

        .btn-start-clean {
            border: 1px solid rgba(59, 130, 246, 0.4) !important;
            color: #2563eb !important;
            background: rgba(59, 130, 246, 0.1) !important;
            border-radius: 50rem;
            padding: 6px 16px;
            font-size: 0.8rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s ease;
        }

        html[data-bs-theme="dark"] .btn-start-clean {
            color: #60a5fa !important;
            background: rgba(59, 130, 246, 0.15) !important;
        }

        .btn-start-clean:hover {
            background: #2563eb !important;
            color: #ffffff !important;
        }

        .badge-status-in-progress {
            background-color: #1d4ed8 !important;
            color: #ffffff !important;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 7px 14px;
            border-radius: 50rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .badge-status-completed {
            background-color: #15803d !important;
            color: #ffffff !important;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 7px 14px;
            border-radius: 50rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .badge-status-pending {
            background-color: #b45309 !important;
            color: #ffffff !important;
            font-size: 0.78rem;
            font-weight: 600;
            padding: 7px 14px;
            border-radius: 50rem;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .badge-priority-medium {
            background-color: #64748b !important;
            color: #ffffff !important;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 50rem;
        }

        .badge-priority-high {
            background-color: #b91c1c !important;
            color: #ffffff !important;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 50rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .badge-task-type {
            background-color: #1d6cf6 !important;
            color: #ffffff !important;
            font-size: 0.75rem;
            font-weight: 600;
            padding: 6px 14px;
            border-radius: 50rem;
            display: inline-flex;
            align-items: center;
            gap: 5px;
        }

        .staff-select-inline {
            background: transparent;
            border: none;
            color: var(--hk-card-text);
            font-weight: 600;
            font-size: 0.85rem;
            padding: 0;
            cursor: pointer;
            width: 100%;
        }

        .staff-select-inline:focus {
            outline: none;
            box-shadow: none;
        }

        .staff-select-inline option {
            background-color: var(--hk-card-bg);
            color: var(--hk-card-text);
        }

        .hk-modal-content {
            background-color: var(--hk-modal-bg) !important;
            color: var(--hk-card-text) !important;
            border: 1px solid var(--hk-card-border) !important;
        }

        .hk-input {
            background-color: var(--hk-input-bg) !important;
            border-color: var(--hk-card-border) !important;
            color: var(--hk-card-text) !important;
        }

        .hk-input:focus {
            border-color: #1d6cf6 !important;
            color: var(--hk-card-text) !important;
        }

        .hk-input option {
            background-color: var(--hk-card-bg);
            color: var(--hk-card-text);
        }
        /* Use the same restrained blue, green and neutral tones as the rest of the system. */
        .hk-table .badge-task-type, .hk-table .badge-status-in-progress {
            background: rgba(59, 130, 246, .14) !important;
            color: #2563eb !important;
        }
        .hk-table .badge-status-pending, .hk-table .badge-priority-medium {
            background: var(--hk-icon-box-bg) !important;
            color: var(--hk-card-subtext) !important;
        }
        .hk-table .badge-priority-high {
            background: rgba(239, 68, 68, .12) !important;
            color: #dc2626 !important;
        }
        .hk-table .badge-status-completed {
            background: rgba(34, 197, 94, .13) !important;
            color: #15803d !important;
        }
        .hk-table .staff-avatar-circle {
            background: var(--hk-icon-box-bg);
            color: var(--hk-card-subtext);
            border: 0;
        }
        html[data-bs-theme="dark"] .hk-table .badge-task-type,
        html[data-bs-theme="dark"] .hk-table .badge-status-in-progress { color: #93c5fd !important; }
        html[data-bs-theme="dark"] .hk-table .badge-priority-high { color: #fca5a5 !important; }
        html[data-bs-theme="dark"] .hk-table .badge-status-completed { color: #86efac !important; }
        .hk-table .hk-overdue {
            display: table !important;
            background: rgba(239, 68, 68, .12) !important;
            color: #dc2626 !important;
        }
        html[data-bs-theme="dark"] .hk-table .hk-overdue { color: #fca5a5 !important; }
        /* Keep the overview quiet and easy to scan. */
        .hk-card, .hk-metric-card {
            border: 0 !important;
            border-radius: 0 !important;
            box-shadow: none;
        }
        .hk-metric-card:hover { transform: none; background-color: var(--hk-hover-bg) !important; }
        .hk-metric-card .metric-icon-box { display: none; }
        .hk-metric-card .fs-2 { color: var(--hk-card-text) !important; font-size: 1.6rem !important; }
        .filter-pill { border-radius: 6px; padding: 7px 12px; font-weight: 500; }
        .filter-pill.active {
            background: var(--hk-hover-bg) !important;
            border-color: var(--hk-card-border) !important;
            color: var(--hk-card-text) !important;
            box-shadow: inset 0 -2px #3b82f6;
        }
        .hk-table thead th { letter-spacing: .03em; }
        .hk-overview-header .btn, .hk-filter-bar .btn, .hk-filter-bar .form-control {
            border-radius: 6px !important;
            box-shadow: none !important;
        }
    </style>

    <div class="container-fluid px-0 py-2">
        <!-- Header -->
        <div class="hk-overview-header d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div>
                <h3 class="fw-semibold mb-1">
                    {{ __('messages.housekeeping_page_title') }}
                </h3>
                <p class="text-muted small mb-0">
                    Manage room cleaning tasks and track room status.
                </p>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <form action="{{ route('tenant.housekeeping.clean-all') }}" method="POST" class="d-inline"
                    onsubmit="return confirm('Are you sure you want to mark ALL dirty rooms and pending housekeeping tasks as CLEAN & READY at once?');">
                    @csrf
                    <button type="submit"
                        class="btn btn-outline-secondary px-3 py-2 d-flex align-items-center gap-2">
                        <i class="bi bi-check2-all fs-5"></i> {{ __('messages.clean_all_at_once') }}
                    </button>
                </form>
                <button type="button"
                    class="btn px-3 py-2 border d-flex align-items-center gap-2 hk-input"
                    data-bs-toggle="modal" data-bs-target="#housekeepingConfigModal">
                    <i class="bi bi-gear"></i> {{ __('messages.housekeeping_config') }}
                </button>
                <button type="button"
                    class="btn btn-primary px-3 py-2 d-flex align-items-center gap-2"
                    data-bs-toggle="modal" data-bs-target="#createTaskModal">
                    <i class="bi bi-plus-lg fs-6"></i> {{ __('messages.new_cleaning_task') }}
                </button>
            </div>
        </div>

        <!-- Alerts -->
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4">
                <div class="d-flex align-items-center">
                    <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                    <span>{{ session('success') }}</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        <!-- 4 Minimalist Metrics Row -->
        <div class="row g-3 mb-4">
            <div class="col-md-3 col-6">
                <div class="hk-metric-card p-3" onclick="filterByStatus('')">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-uppercase fw-bold text-muted" style="font-size: 0.7rem; letter-spacing: 0.05em;">{{ __('messages.all_tasks') }}</div>
                            <div class="fs-2 fw-bold leading-tight mt-1">{{ $stats['total'] }}</div>
                        </div>
                        <div class="metric-icon-box ms-2" style="width: 42px; height: 42px;">
                            <i class="bi bi-list-task fs-4" style="color: #3b82f6;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="hk-metric-card p-3" onclick="filterByStatus('pending')">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-uppercase fw-bold text-muted" style="font-size: 0.7rem; letter-spacing: 0.05em;">Pending</div>
                            <div class="fs-2 fw-bold leading-tight mt-1 text-warning">{{ $stats['pending'] }}</div>
                        </div>
                        <div class="metric-icon-box ms-2" style="width: 42px; height: 42px;">
                            <i class="bi bi-hourglass-split fs-4" style="color: #f59e0b;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="hk-metric-card p-3" onclick="filterByStatus('in_progress')">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-uppercase fw-bold text-muted" style="font-size: 0.7rem; letter-spacing: 0.05em;">In Progress</div>
                            <div class="fs-2 fw-bold leading-tight mt-1 text-info">{{ $stats['in_progress'] }}</div>
                        </div>
                        <div class="metric-icon-box ms-2" style="width: 42px; height: 42px;">
                            <i class="bi bi-arrow-repeat fs-4" style="color: #06b6d4;"></i>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="hk-metric-card p-3" onclick="filterByStatus('completed')">
                    <div class="d-flex align-items-center justify-content-between">
                        <div>
                            <div class="small text-uppercase fw-bold text-muted" style="font-size: 0.7rem; letter-spacing: 0.05em;">Completed</div>
                            <div class="fs-2 fw-bold leading-tight mt-1 text-success">{{ $stats['completed_today'] }}</div>
                        </div>
                        <div class="metric-icon-box ms-2" style="width: 42px; height: 42px;">
                            <i class="bi bi-check-circle-fill fs-4" style="color: #22c55e;"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Filter Bar & Search -->
        <div class="hk-filter-bar d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <a href="{{ route('tenant.housekeeping.index') }}"
                    class="filter-pill {{ request('status') == '' ? 'active' : '' }}">
                    {{ __('messages.all_tasks') }} ({{ $stats['total'] }})
                </a>
                <a href="{{ route('tenant.housekeeping.index', ['status' => 'pending']) }}"
                    class="filter-pill {{ request('status') == 'pending' ? 'active' : '' }}">
                    <span class="rounded-circle d-inline-block" style="width: 8px; height: 8px; background-color: #f59e0b;"></span>
                    Pending ({{ $stats['pending'] }})
                </a>
                <a href="{{ route('tenant.housekeeping.index', ['status' => 'in_progress']) }}"
                    class="filter-pill {{ request('status') == 'in_progress' ? 'active' : '' }}">
                    <span class="rounded-circle d-inline-block" style="width: 8px; height: 8px; background-color: #06b6d4;"></span>
                    In Progress ({{ $stats['in_progress'] }})
                </a>
                <a href="{{ route('tenant.housekeeping.index', ['status' => 'awaiting_inspection']) }}"
                    class="filter-pill {{ request('status') == 'awaiting_inspection' ? 'active' : '' }}">
                    <i class="bi bi-shield-check" style="color: #8b5cf6;"></i>
                    Awaiting Inspection ({{ $stats['awaiting_inspection'] }})
                </a>
                <a href="{{ route('tenant.housekeeping.index', ['status' => 'completed']) }}"
                    class="filter-pill {{ request('status') == 'completed' ? 'active' : '' }}">
                    <i class="bi bi-check-circle-fill" style="color: #22c55e;"></i>
                    Completed ({{ $stats['completed_today'] }})
                </a>
            </div>
            <div class="d-flex align-items-center gap-2">
                <div class="position-relative" style="width: 260px;">
                    <i class="bi bi-search position-absolute top-50 start-0 translate-middle-y ms-3 text-muted"></i>
                    <input type="text" id="searchInput"
                        class="form-control form-control-sm rounded-pill ps-5 pe-3 py-2 hk-input"
                        placeholder="Quick search..." value="{{ request('search') }}" style="font-size: 0.85rem;">
                </div>
                <button type="button"
                    class="btn btn-sm rounded-pill px-3 py-2 border d-flex align-items-center gap-2 hk-input"
                    style="font-size: 0.85rem;" data-bs-toggle="modal" data-bs-target="#bulkAssignModal">
                    <i class="bi bi-funnel"></i> Filters
                </button>
            </div>
        </div>

        <!-- Tasks Table Card -->
        <div class="hk-card overflow-hidden">
            <form action="{{ route('tenant.housekeeping.clean-bulk') }}" method="POST" id="bulkCleanForm">
                @csrf
                <!-- Floating Sticky Batch Action Bar -->
                <div id="bulkCleanFloatingBar"
                    class="position-fixed bottom-0 start-50 translate-middle-x mb-4 shadow-lg rounded-pill p-3 px-4 bg-dark text-white border border-secondary"
                    style="display: none; z-index: 1050; min-width: 360px;">
                    <div class="d-flex align-items-center justify-content-between gap-3">
                        <div class="d-flex align-items-center gap-2">
                            <i class="bi bi-check-square-fill text-success fs-5"></i>
                            <span class="fw-bold"
                                id="selectedTaskCount">{{ __('messages.tasks_selected', ['count' => 0]) }}</span>
                        </div>
                        <div class="d-flex align-items-center gap-2">
                            <button type="submit" class="btn btn-success rounded-pill px-4 py-1.5 fw-bold shadow-sm">
                                <i class="bi bi-check2-all me-1"></i> {{ __('messages.mark_selected_clean') }}
                            </button>
                        </div>
                    </div>
                </div>

                <div class="table-responsive">
                    <table class="table align-middle hk-table">
                        <thead>
                            <tr>
                                <th style="width: 40px;"><input type="checkbox" id="selectAllTasksCheck"
                                        class="form-check-input" onclick="toggleAllTaskCheckboxes(this)"
                                        title="Select All Tasks"></th>
                                <th style="width: 50px;">#</th>
                                <th>ROOM INFO</th>
                                <th>TASK TYPE</th>
                                <th>PRIORITY</th>
                                <th>ASSIGNED STAFF</th>
                                <th>STATUS</th>
                                <th>CREATED TIME</th>
                                <th class="text-end">ACTIONS</th>
                            </tr>
                        </thead>
                        <tbody id="tasksTableBody">
                            @forelse($tasks as $task)
                                @php
                                    $activeCheckIn = $task->room ? $task->room->activeCheckIn : null;
                                    $guest = $activeCheckIn ? $activeCheckIn->guest : null;
                                    $reservation = $activeCheckIn ? $activeCheckIn->reservation : null;
                                    $isOccupied = !empty($activeCheckIn);
                                    $checkInDate = $activeCheckIn
                                        ? \Carbon\Carbon::parse($activeCheckIn->check_in_time)
                                        : null;
                                    $stayDays = $checkInDate ? max(1, (int) $checkInDate->diffInDays(now()) + 1) : 1;
                                @endphp
                                <tr class="task-row"
                                    data-search="{{ strtolower(($task->room->room_number ?? '') . ' ' . ($task->assignedStaff->name ?? '') . ' ' . $task->task_type) }}">
                                    <td>
                                        <input type="checkbox" name="task_ids[]" value="{{ $task->id }}"
                                            class="form-check-input task-row-check" onchange="updateTaskSelectionCount()">
                                    </td>
                                    <td class="fw-bold text-muted">
                                        {{ $loop->iteration + ($tasks->firstItem() ? $tasks->firstItem() - 1 : 0) }}
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-3">
                                            @if (!empty($task->room->image_url))
                                                <img src="{{ $task->room->image_url }}" class="room-thumb-img"
                                                    alt="Room Photo">
                                            @else
                                                <div
                                                    class="room-thumb-img d-flex align-items-center justify-content-center">
                                                    <i class="bi bi-house-door text-secondary fs-4"></i>
                                                </div>
                                            @endif
                                            <div>
                                                <div class="fw-bold fs-6">
                                                    Room {{ $task->room->room_number ?? 'N/A' }}
                                                </div>
                                                <div class="small text-uppercase fw-semibold text-muted"
                                                    style="font-size: 0.72rem; letter-spacing: 0.05em;">
                                                    {{ $task->room->roomType->name ?? 'STANDARD ROOM' }}
                                                </div>
                                                <div class="x-small mt-0.5 text-muted" style="font-size: 0.7rem;">
                                                    Status: <span class="fw-bold text-primary">{{ ucfirst($task->room->status ?? 'available') }}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge-task-type">
                                            <i class="bi bi-tag-fill me-1" style="font-size: 0.65rem;"></i>
                                            {{ ucfirst(str_replace('_', ' ', $task->task_type)) }}
                                        </span>
                                    </td>
                                    <td>
                                        @if ($task->priority === 'urgent' || $task->priority === 'high')
                                            <span class="badge-priority-high">
                                                <i class="bi bi-exclamation-triangle-fill"
                                                    style="font-size: 0.65rem;"></i>
                                                {{ ucfirst($task->priority) }}
                                            </span>
                                        @else
                                            <span class="badge-priority-medium">
                                                {{ ucfirst($task->priority) }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="staff-avatar-circle">
                                                {{ strtoupper(substr($task->assignedStaff->name ?? 'U', 0, 1)) }}
                                            </div>
                                            <div class="w-100">
                                                <form action="{{ route('tenant.housekeeping.assign-staff', $task->id) }}"
                                                    method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <select name="assigned_to" class="staff-select-inline"
                                                        onchange="this.form.submit()" title="Click to assign staff">
                                                        <option value="">Unassigned</option>
                                                        @foreach ($staffMembers as $staff)
                                                            <option value="{{ $staff->id }}"
                                                                {{ $task->assigned_to == $staff->id ? 'selected' : '' }}>
                                                                {{ $staff->name }}
                                                            </option>
                                                        @endforeach
                                                    </select>
                                                </form>
                                                <div class="x-small text-muted" style="font-size: 0.72rem;">
                                                    {{ ucfirst($task->assignedStaff->role ?? 'Housekeeper') }}
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        @if ($task->status === 'completed')
                                            <span class="badge-status-completed">
                                                <i class="bi bi-check-circle-fill" style="font-size: 0.7rem;"></i>
                                                Completed
                                            </span>
                                        @elseif($task->status === 'awaiting_inspection')
                                            <span class="badge rounded-pill px-3 py-1 text-white d-inline-flex align-items-center gap-1 fw-bold" style="background-color: #8b5cf6; font-size: 0.78rem;">
                                                <i class="bi bi-shield-check"></i> Awaiting Inspection
                                            </span>
                                        @elseif($task->status === 'in_progress')
                                            <span class="badge-status-in-progress">
                                                <i class="bi bi-arrow-repeat" style="font-size: 0.7rem;"></i>
                                                In Progress
                                            </span>
                                        @elseif($task->status === 'skipped')
                                            <span class="badge bg-secondary text-white rounded-pill px-3 py-1" style="font-size: 0.78rem;">
                                                <i class="bi bi-slash-circle me-1"></i> Skipped / DND
                                            </span>
                                        @else
                                            <span class="badge-status-pending">
                                                <i class="bi bi-hourglass-split" style="font-size: 0.7rem;"></i>
                                                Pending
                                            </span>
                                        @endif
                                        @if($task->isOverdue())
                                            <span class="badge hk-overdue rounded-pill px-2 py-0.5 mt-1" style="font-size: 0.65rem;">
                                                OVERDUE
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-1 small">
                                            <i class="bi bi-calendar3 text-secondary me-1" style="font-size: 0.8rem;"></i>
                                            {{ $task->task_date ? $task->task_date->format('M d, Y') : $task->created_at->format('M d, Y') }}
                                        </div>
                                        <div class="x-small mt-0.5 text-muted">
                                            <i class="bi bi-clock text-secondary me-1" style="font-size: 0.75rem;"></i>
                                            Scheduled: {{ $task->scheduled_for ? $task->scheduled_for->format('H:i') : $task->created_at->format('H:i') }}
                                        </div>
                                    </td>
                                    <td class="text-end">
                                        <div class="d-flex justify-content-end align-items-center gap-2">
                                            @if ($task->status === 'awaiting_inspection')
                                                <button type="button" class="btn btn-sm btn-success rounded-pill px-3 py-1 fw-bold d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#approveInspectionModal{{ $task->id }}">
                                                    <i class="bi bi-check-circle"></i> Pass / Approve
                                                </button>
                                                <button type="button" class="btn btn-sm btn-outline-danger rounded-pill px-3 py-1 fw-bold d-inline-flex align-items-center gap-1" data-bs-toggle="modal" data-bs-target="#rejectInspectionModal{{ $task->id }}">
                                                    <i class="bi bi-x-circle"></i> Fail
                                                </button>
                                            @elseif ($task->status === 'in_progress')
                                                <form action="{{ route('tenant.housekeeping.update-status', $task->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="completed">
                                                    <button type="submit" class="btn-mark-clean">
                                                        <i class="bi bi-check-lg"></i> Finish Clean
                                                    </button>
                                                </form>
                                            @elseif($task->status === 'pending' || $task->status === 'assigned')
                                                <form action="{{ route('tenant.housekeeping.update-status', $task->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="in_progress">
                                                    <button type="submit" class="btn-start-clean">
                                                        <i class="bi bi-play-fill"></i> Start
                                                    </button>
                                                </form>
                                            @else
                                                <form action="{{ route('tenant.housekeeping.update-status', $task->id) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="status" value="in_progress">
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary rounded-circle p-1 border-0" title="Re-open task" style="width: 32px; height: 32px;">
                                                        <i class="bi bi-arrow-counterclockwise"></i>
                                                    </button>
                                                </form>
                                            @endif

                                            <div class="dropdown d-inline">
                                                <button class="btn btn-link text-secondary p-0 border-0 ms-1" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <i class="bi bi-three-dots-vertical fs-5"></i>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end shadow-lg rounded-3 p-1 hk-modal-content">
                                                    @if (!in_array($task->status, ['completed', 'skipped', 'cancelled']))
                                                        <li>
                                                            <button type="button" class="dropdown-item text-warning rounded-2 small d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#skipTaskModal{{ $task->id }}">
                                                                <i class="bi bi-slash-circle"></i> Skip / Guest DND
                                                            </button>
                                                        </li>
                                                    @endif
                                                    <li><hr class="dropdown-divider"></li>
                                                    <li>
                                                        <form action="{{ route('tenant.housekeeping.destroy', $task->id) }}" method="POST" onsubmit="return confirm('Delete this task?');">
                                                            @csrf
                                                            @method('DELETE')
                                                            <button type="submit" class="dropdown-item text-danger rounded-2 small d-flex align-items-center gap-2">
                                                                <i class="bi bi-trash"></i> Delete Task
                                                            </button>
                                                        </form>
                                                    </li>
                                                </ul>
                                            </div>
                                        </div>
                                    </td>
                                </tr>

                                @if ($isOccupied && $activeCheckIn)
                                    <!-- Occupied Room Stay & Order Details Modal -->
                                    <div class="modal fade" id="occupiedDetailsModal{{ $task->id }}" tabindex="-1"
                                        aria-hidden="true">
                                        <div class="modal-dialog modal-dialog-centered modal-lg">
                                            <div class="modal-content rounded-4 border-0 shadow-lg hk-modal-content"
                                                style="overflow: hidden;">
                                                <div class="modal-header border-bottom-0 pb-3"
                                                    style="background: linear-gradient(135deg, rgba(239, 68, 68, 0.15), rgba(185, 28, 28, 0.05));">
                                                    <div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span
                                                                class="badge rounded-pill px-3 py-1 text-danger border border-danger border-opacity-50 d-inline-flex align-items-center gap-1 fw-bold"
                                                                style="background: rgba(220, 38, 38, 0.15); font-size: 0.78rem;">
                                                                <span class="spinner-grow spinner-grow-sm text-danger"
                                                                    style="width: 6px; height: 6px;"
                                                                    role="status"></span>
                                                                🔴 ROOM {{ $task->room->room_number ?? 'N/A' }} IS OCCUPIED
                                                            </span>
                                                            <span
                                                                class="badge bg-secondary rounded-pill px-2.5 py-1 text-white small"
                                                                style="font-size: 0.72rem;">
                                                                {{ $task->room->roomType->name ?? 'Standard Room' }}
                                                            </span>
                                                        </div>
                                                        <h4 class="fw-bold mb-0 mt-2 d-flex align-items-center gap-2">
                                                            <i class="bi bi-receipt-cutoff text-danger"></i>
                                                            Guest Stay & Order Details
                                                        </h4>
                                                        <small class="text-muted">Complete check-in, booking reservation,
                                                            guest profile, and room charges information.</small>
                                                    </div>
                                                    <button type="button" class="btn-close" data-bs-dismiss="modal"
                                                        aria-label="Close"></button>
                                                </div>
                                                <div class="modal-body p-4">
                                                    <div class="row g-3">
                                                        <!-- Guest Profile Card -->
                                                        <div class="col-md-6">
                                                            <div class="p-3 rounded-3 h-100 border hk-card"
                                                                style="background-color: var(--hk-hover-bg);">
                                                                <div
                                                                    class="fw-bold text-uppercase small text-primary mb-2 d-flex align-items-center gap-2">
                                                                    <i class="bi bi-person-circle fs-5"></i> Guest Profile
                                                                </div>
                                                                <div class="mb-2">
                                                                    <span class="text-muted small d-block">Full Name</span>
                                                                    <strong
                                                                        class="fs-6">{{ $guest->full_name ?? 'N/A' }}</strong>
                                                                </div>
                                                                <div class="row g-2 mb-2">
                                                                    <div class="col-6">
                                                                        <span class="text-muted small d-block">Phone
                                                                            Number</span>
                                                                        @if (!empty($guest->phone))
                                                                            <a href="tel:{{ $guest->phone }}"
                                                                                class="fw-semibold text-decoration-none text-info">
                                                                                <i
                                                                                    class="bi bi-telephone me-1"></i>{{ $guest->phone }}
                                                                            </a>
                                                                        @else
                                                                            <span class="text-muted">N/A</span>
                                                                        @endif
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <span class="text-muted small d-block">Email</span>
                                                                        <span
                                                                            class="fw-semibold text-truncate d-block">{{ $guest->email ?? 'N/A' }}</span>
                                                                    </div>
                                                                </div>
                                                                <div class="row g-2">
                                                                    <div class="col-6">
                                                                        <span
                                                                            class="text-muted small d-block">Nationality</span>
                                                                        <span
                                                                            class="fw-semibold">{{ $guest->nationality ?? 'N/A' }}</span>
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <span class="text-muted small d-block">ID /
                                                                            Passport</span>
                                                                        <span
                                                                            class="fw-semibold">{{ $guest->id_type ? ucfirst(str_replace('_', ' ', $guest->id_type)) . ': ' . $guest->id_number : 'N/A' }}</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Stay & Booking Details Card -->
                                                        <div class="col-md-6">
                                                            <div class="p-3 rounded-3 h-100 border hk-card"
                                                                style="background-color: var(--hk-hover-bg);">
                                                                <div
                                                                    class="fw-bold text-uppercase small text-success mb-2 d-flex align-items-center gap-2">
                                                                    <i class="bi bi-calendar2-check-fill fs-5"></i> Booking
                                                                    & Stay Info
                                                                </div>
                                                                <div class="row g-2 mb-2">
                                                                    <div class="col-6">
                                                                        <span class="text-muted small d-block">Booking
                                                                            Number</span>
                                                                        <span
                                                                            class="badge bg-primary-subtle text-primary border border-primary border-opacity-30 rounded-pill px-2.5 py-1 font-mono fw-bold">
                                                                            {{ $reservation->booking_number ?? 'Direct Check-In #' . $activeCheckIn->id }}
                                                                        </span>
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <span class="text-muted small d-block">Booking
                                                                            Source</span>
                                                                        <span class="fw-semibold text-uppercase"
                                                                            style="font-size: 0.82rem;">{{ $reservation->booking_source ?? 'Walk-In / Front Desk' }}</span>
                                                                    </div>
                                                                </div>
                                                                <div class="row g-2 mb-2">
                                                                    <div class="col-6">
                                                                        <span class="text-muted small d-block">Check-In
                                                                            Time</span>
                                                                        <span class="fw-semibold small"><i
                                                                                class="bi bi-clock me-1 text-muted"></i>{{ \Carbon\Carbon::parse($activeCheckIn->check_in_time)->format('M d, Y H:i') }}</span>
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <span class="text-muted small d-block">Check-Out
                                                                            Date</span>
                                                                        <span class="fw-semibold small"><i
                                                                                class="bi bi-calendar-event me-1 text-muted"></i>{{ $reservation && $reservation->check_out_date ? \Carbon\Carbon::parse($reservation->check_out_date)->format('M d, Y') : 'Open Stay' }}</span>
                                                                    </div>
                                                                </div>
                                                                <div class="row g-2">
                                                                    <div class="col-6">
                                                                        <span class="text-muted small d-block">Stay
                                                                            Elapsed</span>
                                                                        <span
                                                                            class="badge bg-warning text-dark rounded-pill px-2.5 py-1 fw-bold">Day
                                                                            {{ $stayDays }} of Stay</span>
                                                                    </div>
                                                                    <div class="col-6">
                                                                        <span
                                                                            class="text-muted small d-block">Occupants</span>
                                                                        <span
                                                                            class="fw-semibold small">{{ $activeCheckIn->adults }}
                                                                            Adult(s), {{ $activeCheckIn->children }}
                                                                            Child(ren)</span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Order Financial Breakdown Card -->
                                                        <div class="col-12">
                                                            <div class="p-3 rounded-3 border hk-card"
                                                                style="background-color: var(--hk-hover-bg);">
                                                                <div
                                                                    class="fw-bold text-uppercase small text-warning mb-2 d-flex align-items-center justify-content-between">
                                                                    <span><i class="bi bi-cash-stack fs-5 me-1"></i> Order
                                                                        Financial Summary</span>
                                                                    @if ($reservation)
                                                                        @php
                                                                            $pStatus = strtolower(
                                                                                $reservation->payment_status ??
                                                                                    'unpaid',
                                                                            );
                                                                        @endphp
                                                                        @if ($pStatus === 'paid')
                                                                            <span
                                                                                class="badge bg-success text-white px-3 py-1 rounded-pill">FULL
                                                                                PAYMENT RECEIVED</span>
                                                                        @elseif($pStatus === 'partial')
                                                                            <span
                                                                                class="badge bg-warning text-dark px-3 py-1 rounded-pill">PARTIAL
                                                                                PAYMENT</span>
                                                                        @else
                                                                            <span
                                                                                class="badge bg-danger text-white px-3 py-1 rounded-pill">UNPAID
                                                                                / OUTSTANDING</span>
                                                                        @endif
                                                                    @else
                                                                        <span
                                                                            class="badge bg-info text-white px-3 py-1 rounded-pill">CHECK-IN
                                                                            RATE RECORDED</span>
                                                                    @endif
                                                                </div>
                                                                <div class="row g-3 text-center">
                                                                    <div class="col-md-3 col-6 border-end">
                                                                        <span
                                                                            class="text-muted x-small d-block text-uppercase fw-bold">Nightly
                                                                            Room Rate</span>
                                                                        <span
                                                                            class="fs-6 fw-bold text-primary">{{ number_format($activeCheckIn->room_rate, 2) }}
                                                                            {{ business_setting('currency', 'TZS') }}</span>
                                                                    </div>
                                                                    <div class="col-md-3 col-6 border-end">
                                                                        <span
                                                                            class="text-muted x-small d-block text-uppercase fw-bold">Deposit
                                                                            Paid</span>
                                                                        <span
                                                                            class="fs-6 fw-bold text-success">{{ number_format($activeCheckIn->deposit_amount, 2) }}
                                                                            {{ business_setting('currency', 'TZS') }}</span>
                                                                    </div>
                                                                    <div class="col-md-3 col-6 border-end">
                                                                        <span
                                                                            class="text-muted x-small d-block text-uppercase fw-bold">Total
                                                                            Order Amount</span>
                                                                        <span
                                                                            class="fs-6 fw-bold text-body">{{ number_format($reservation->total_amount ?? $activeCheckIn->room_rate * $stayDays, 2) }}
                                                                            {{ business_setting('currency', 'TZS') }}</span>
                                                                    </div>
                                                                    <div class="col-md-3 col-6">
                                                                        <span
                                                                            class="text-muted x-small d-block text-uppercase fw-bold">Balance
                                                                            Due</span>
                                                                        @php
                                                                            $tot =
                                                                                $reservation->total_amount ??
                                                                                $activeCheckIn->room_rate * $stayDays;
                                                                            $pd =
                                                                                $reservation->paid_amount ??
                                                                                $activeCheckIn->deposit_amount;
                                                                            $bal = max(0, $tot - $pd);
                                                                        @endphp
                                                                        <span
                                                                            class="fs-6 fw-bold {{ $bal > 0 ? 'text-danger' : 'text-success' }}">
                                                                            {{ number_format($bal, 2) }}
                                                                            {{ business_setting('currency', 'TZS') }}
                                                                        </span>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        </div>

                                                        <!-- Special Requests & Notes -->
                                                        @if (!empty($activeCheckIn->notes) || !empty($reservation->special_requests))
                                                            <div class="col-12">
                                                                <div class="p-3 rounded-3 border hk-card"
                                                                    style="background-color: var(--hk-hover-bg);">
                                                                    <div
                                                                        class="fw-bold text-uppercase small text-secondary mb-1">
                                                                        <i
                                                                            class="bi bi-chat-left-text-fill me-1 text-info"></i>
                                                                        Special Requests & Check-In Notes
                                                                    </div>
                                                                    @if (!empty($reservation->special_requests))
                                                                        <div class="small text-body mb-1">
                                                                            <strong>Guest Requests:</strong>
                                                                            {{ $reservation->special_requests }}
                                                                        </div>
                                                                    @endif
                                                                    @if (!empty($activeCheckIn->notes))
                                                                        <div class="small text-muted">
                                                                            <strong>Staff Notes:</strong>
                                                                            {{ $activeCheckIn->notes }}
                                                                        </div>
                                                                    @endif
                                                                </div>
                                                            </div>
                                                        @endif

                                                        <!-- Room Service Orders & Requests -->
                                                        @php
                                                            $serviceReqs =
                                                                $task->room &&
                                                                \Illuminate\Support\Facades\Schema::hasColumn(
                                                                    'service_requests',
                                                                    'room_id',
                                                                )
                                                                    ? $task->room->serviceRequests
                                                                    : collect();
                                                        @endphp
                                                        @if ($serviceReqs->isNotEmpty())
                                                            <div class="col-12">
                                                                <div class="p-3 rounded-3 border hk-card"
                                                                    style="background-color: var(--hk-hover-bg);">
                                                                    <div
                                                                        class="fw-bold text-uppercase small text-info mb-2 d-flex align-items-center justify-content-between">
                                                                        <span><i class="bi bi-bell-fill me-1"></i> Active
                                                                            Room Service & Guest Orders
                                                                            ({{ $serviceReqs->count() }})</span>
                                                                    </div>
                                                                    <div class="table-responsive">
                                                                        <table
                                                                            class="table table-sm table-borderless align-middle mb-0 small">
                                                                            <thead>
                                                                                <tr class="text-muted border-bottom">
                                                                                    <th>SERVICE TYPE</th>
                                                                                    <th>REQUEST DETAILS</th>
                                                                                    <th>PRIORITY</th>
                                                                                    <th>STATUS</th>
                                                                                    <th class="text-end">TIME</th>
                                                                                </tr>
                                                                            </thead>
                                                                            <tbody>
                                                                                @foreach ($serviceReqs as $sReq)
                                                                                    <tr>
                                                                                        <td
                                                                                            class="fw-semibold text-primary">
                                                                                            <i
                                                                                                class="bi {{ $sReq->service_type_icon ?? 'bi-bell' }} me-1"></i>
                                                                                            {{ ucfirst(str_replace('_', ' ', $sReq->service_type)) }}
                                                                                        </td>
                                                                                        <td>{{ $sReq->request_details }}
                                                                                        </td>
                                                                                        <td>
                                                                                            <span
                                                                                                class="badge bg-secondary rounded-pill px-2 py-0.5"
                                                                                                style="font-size: 0.68rem;">
                                                                                                {{ ucfirst($sReq->priority) }}
                                                                                            </span>
                                                                                        </td>
                                                                                        <td>
                                                                                            <span
                                                                                                class="badge bg-info-subtle text-info border border-info rounded-pill px-2 py-0.5"
                                                                                                style="font-size: 0.68rem;">
                                                                                                {{ ucfirst($sReq->status) }}
                                                                                            </span>
                                                                                        </td>
                                                                                        <td class="text-end text-muted">
                                                                                            {{ $sReq->created_at->format('H:i') }}
                                                                                        </td>
                                                                                    </tr>
                                                                                @endforeach
                                                                            </tbody>
                                                                        </table>
                                                                    </div>
                                                                </div>
                                                            </div>
                                                        @endif
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top-0 pt-0">
                                                    <button type="button"
                                                        class="btn btn-outline-secondary rounded-pill px-4"
                                                        data-bs-dismiss="modal">Close</button>
                                                    @if ($activeCheckIn->reservation_id)
                                                        <a href="{{ route('tenant.reservations-hotel.index') }}"
                                                            class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold">
                                                            <i class="bi bi-box-arrow-up-right me-1"></i> View Hotel
                                                            Reservation
                                                        </a>
                                                    @else
                                                        <a href="{{ route('tenant.check-ins.index') }}"
                                                            class="btn btn-primary rounded-pill px-4 shadow-sm fw-bold">
                                                            <i class="bi bi-box-arrow-up-right me-1"></i> View Hotel
                                                            Check-Ins
                                                        </a>
                                                    @endif
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @endif

                                <!-- Approve Inspection Modal -->
                                <div class="modal fade" id="approveInspectionModal{{ $task->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content rounded-4 border-0 shadow hk-modal-content">
                                            <div class="modal-header border-bottom-0 pb-0">
                                                <h5 class="modal-title fw-bold text-success"><i class="bi bi-shield-check me-2"></i>Approve Room Inspection</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="{{ route('tenant.housekeeping.approve-inspection', $task->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <div class="modal-body p-4">
                                                    <p class="small text-muted mb-3">Room <strong>{{ $task->room->room_number ?? '' }}</strong> will be approved and marked as <strong>AVAILABLE & CLEAN</strong>.</p>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Supervisor Remarks (Optional)</label>
                                                        <textarea name="remarks" class="form-control rounded-3 hk-input" rows="3" placeholder="e.g. Quality check passed, clean linen verified..."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top-0 pt-0">
                                                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-success rounded-pill px-5 shadow-sm fw-bold">
                                                        <i class="bi bi-check-lg me-1"></i> Approve & Set Available
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Reject Inspection Modal -->
                                <div class="modal fade" id="rejectInspectionModal{{ $task->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content rounded-4 border-0 shadow hk-modal-content">
                                            <div class="modal-header border-bottom-0 pb-0">
                                                <h5 class="modal-title fw-bold text-danger"><i class="bi bi-exclamation-triangle me-2"></i>Reject Inspection (Requires Reclean)</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="{{ route('tenant.housekeeping.reject-inspection', $task->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <div class="modal-body p-4">
                                                    <p class="small text-muted mb-3">Specify issues found. Task for Room <strong>{{ $task->room->room_number ?? '' }}</strong> will return to <strong>In Progress</strong>.</p>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Rejection Reason / Reclean Remarks <span class="text-danger">*</span></label>
                                                        <textarea name="remarks" class="form-control rounded-3 hk-input" rows="3" required placeholder="e.g. Bathroom mirror needs re-cleaning, bedsheet needs replacement..."></textarea>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top-0 pt-0">
                                                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-danger rounded-pill px-5 shadow-sm fw-bold">
                                                        <i class="bi bi-x-circle me-1"></i> Reject & Request Reclean
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>

                                <!-- Skip / DND Modal -->
                                <div class="modal fade" id="skipTaskModal{{ $task->id }}" tabindex="-1" aria-hidden="true">
                                    <div class="modal-dialog modal-dialog-centered">
                                        <div class="modal-content rounded-4 border-0 shadow hk-modal-content">
                                            <div class="modal-header border-bottom-0 pb-0">
                                                <h5 class="modal-title fw-bold text-warning"><i class="bi bi-slash-circle me-2"></i>Skip Cleaning / Guest DND</h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <form action="{{ route('tenant.housekeeping.skip', $task->id) }}" method="POST">
                                                @csrf
                                                @method('PATCH')
                                                <div class="modal-body p-4">
                                                    <p class="small text-muted mb-3">Record reason for skipping cleaning for Room <strong>{{ $task->room->room_number ?? '' }}</strong> today.</p>
                                                    <div class="mb-3">
                                                        <label class="form-label fw-bold">Skip Reason <span class="text-danger">*</span></label>
                                                        <select name="reason" class="form-select rounded-3 hk-input" required>
                                                            <option value="Guest requested Do Not Disturb (DND)">Guest requested Do Not Disturb (DND)</option>
                                                            <option value="Guest requested cleaning later">Guest requested cleaning later</option>
                                                            <option value="Room occupied - Guest refused cleaning">Room occupied - Guest refused cleaning</option>
                                                            <option value="Maintenance / Technical issue">Maintenance / Technical issue</option>
                                                        </select>
                                                    </div>
                                                </div>
                                                <div class="modal-footer border-top-0 pt-0">
                                                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" data-bs-dismiss="modal">Cancel</button>
                                                    <button type="submit" class="btn btn-warning text-dark rounded-pill px-5 shadow-sm fw-bold">
                                                        <i class="bi bi-slash-circle me-1"></i> Skip Task
                                                    </button>
                                                </div>
                                            </form>
                                        </div>
                                    </div>
                                </div>
                            @empty
                                <tr>
                                    <td colspan="9" class="text-center py-5 text-muted">
                                        <i class="bi bi-inbox fs-1 d-block mb-2 text-secondary"></i>
                                        <div class="fw-bold fs-6">No housekeeping tasks found.</div>
                                        <small>Click "New Cleaning Task" to schedule room cleaning.</small>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </form>

            @if ($tasks->hasPages())
                <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center"
                    style="border-color: var(--hk-card-border) !important;">
                    <div class="small text-muted">
                        Showing {{ $tasks->firstItem() }} to {{ $tasks->lastItem() }} of {{ $tasks->total() }} tasks
                    </div>
                    <div>
                        {{ $tasks->links() }}
                    </div>
                </div>
            @else
                <div class="px-4 py-3 border-top d-flex justify-content-between align-items-center"
                    style="border-color: var(--hk-card-border) !important;">
                    <div class="small text-muted">
                        Showing 1 to {{ $tasks->count() }} of {{ $tasks->count() }} tasks
                    </div>
                </div>
            @endif
        </div>
    </div>
    <!-- Create Task Modal -->
    <div class="modal fade" id="createTaskModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4 border-0 shadow hk-modal-content">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-plus-circle text-primary me-2"></i>Create New Cleaning
                        Task</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('tenant.housekeeping.store') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Select Room <span class="text-danger">*</span></label>
                                <select name="room_id" id="createTaskRoomSelect" class="form-select rounded-3 hk-input" required onchange="handleTaskRoomSelect(this)">
                                    <option value="">-- Select Room --</option>
                                    @foreach ($rooms as $room)
                                        @php
                                            $isOcc = $room->status === 'occupied' || $room->hasActiveGuest();
                                        @endphp
                                        <option value="{{ $room->id }}" data-is-occupied="{{ $isOcc ? '1' : '0' }}">
                                            Room {{ $room->room_number }} ({{ $room->roomType->name ?? 'Standard' }}) — {{ strtoupper($room->status) }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">Assign Housekeeper</label>
                                <select name="assigned_to" class="form-select rounded-3 hk-input">
                                    <option value="">-- Unassigned --</option>
                                    @foreach ($staffMembers as $staff)
                                        <option value="{{ $staff->id }}">{{ $staff->name }}
                                            ({{ ucfirst($staff->role) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">{{ __('messages.task_type') }} <span
                                        class="text-danger">*</span></label>
                                <select name="task_type" id="createTaskTypeSelect" class="form-select rounded-3 hk-input" required>
                                    <option value="stayover">Stayover Cleaning (Active Guest)</option>
                                    <option value="checkout_cleaning">Checkout Turnover Cleaning</option>
                                    <option value="deep_clean">Deep Sanitize Clean</option>
                                    <option value="inspection">Ad-hoc Quality Inspection</option>
                                    <option value="turndown">Evening Turndown Service</option>
                                </select>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold">{{ __('messages.priority_level') }} <span
                                        class="text-danger">*</span></label>
                                <select name="priority" class="form-select rounded-3 hk-input" required>
                                    <option value="medium">{{ __('messages.medium_priority') }}</option>
                                    <option value="high">{{ __('messages.high_priority') }}</option>
                                    <option value="urgent">{{ __('messages.urgent_priority') }}</option>
                                    <option value="low">{{ __('messages.low_priority') }}</option>
                                </select>
                            </div>

                            <div class="col-12">
                                <label class="form-label fw-bold">Remarks / Special Instructions</label>
                                <textarea name="remarks" class="form-control rounded-3 hk-input" rows="3"
                                    placeholder="e.g. Change extra linens, inspect mini-bar..."></textarea>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4"
                            data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm fw-bold"
                            style="background-color: #1d6cf6; border-color: #1d6cf6;">
                            <i class="bi bi-save me-1"></i> {{ __('messages.save_task') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Bulk Assign Housekeeper Modal -->
    <div class="modal fade" id="bulkAssignModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-lg">
            <div class="modal-content rounded-4 border-0 shadow hk-modal-content">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-people-fill text-warning me-2"></i>Bulk Assign Rooms
                        to Housekeeper</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('tenant.housekeeping.bulk-assign') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <p class="small text-muted mb-3">{{ __('messages.bulk_assign_rooms_desc') }}</p>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold">{{ __('messages.select_housekeeper_staff') }} <span
                                        class="text-danger">*</span></label>
                                <select name="assigned_to" class="form-select rounded-3 hk-input" required>
                                    <option value="">{{ __('messages.choose_housekeeper') }}</option>
                                    @foreach ($staffMembers as $staff)
                                        <option value="{{ $staff->id }}">{{ $staff->name }}
                                            ({{ ucfirst($staff->role) }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold">Cleaning Task Type</label>
                                <select name="task_type" class="form-select rounded-3 hk-input">
                                    <option value="cleaning">Regular Room Cleaning</option>
                                    <option value="deep_clean">Deep Sanitize</option>
                                    <option value="inspection">Quality Inspection</option>
                                    <option value="turndown">Evening Turndown</option>
                                </select>
                                <input type="hidden" name="priority" value="medium">
                            </div>
                        </div>

                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <label class="form-label fw-bold mb-0">{{ __('messages.rooms_requiring_cleaning') }}
                                ({{ $roomsNeedingClean->count() }})</label>
                            <div class="form-check me-2">
                                <input class="form-check-input" type="checkbox" id="selectAllRoomsCheckbox"
                                    onchange="toggleSelectAllRooms(this)">
                                <label class="form-check-label small fw-bold text-primary" for="selectAllRoomsCheckbox"
                                    style="cursor: pointer;">
                                    Select All Rooms
                                </label>
                            </div>
                        </div>

                        <div class="p-3 rounded-3 border overflow-auto hk-input" style="max-height: 280px;">
                            <div class="row g-2">
                                @forelse($roomsNeedingClean as $r)
                                    @php
                                        $activeCheckIn = $r->activeCheckIn;
                                        $guestName =
                                            $activeCheckIn && $activeCheckIn->guest
                                                ? $activeCheckIn->guest->full_name
                                                : null;
                                    @endphp
                                    <div class="col-md-6">
                                        <div class="form-check p-2.5 rounded-3 border d-flex align-items-center hk-card">
                                            <input class="form-check-input room-select-checkbox ms-0 me-3" type="checkbox"
                                                name="room_ids[]" value="{{ $r->id }}"
                                                id="roomCheck{{ $r->id }}">
                                            <label class="form-check-label w-100" for="roomCheck{{ $r->id }}"
                                                style="cursor: pointer;">
                                                <div class="fw-bold small">Room {{ $r->room_number }}
                                                    ({{ $r->roomType->name ?? 'Standard' }})
                                                </div>
                                                <div class="x-small text-muted">
                                                    @if ($r->status === 'dirty')
                                                        <span class="badge bg-danger text-white me-1">DIRTY</span>
                                                    @elseif(!empty($activeCheckIn))
                                                        <span class="badge bg-warning text-dark me-1">OCCUPIED</span>
                                                    @else
                                                        <span
                                                            class="badge bg-secondary text-white me-1">{{ strtoupper($r->status) }}</span>
                                                    @endif
                                                    {{ $guestName ? "Guest: $guestName" : 'Vacant Room' }}
                                                </div>
                                            </label>
                                        </div>
                                    </div>
                                @empty
                                    <div class="col-12 text-center py-4 text-muted">
                                        {{ __('messages.no_rooms_requiring_cleaning') }}
                                    </div>
                                @endforelse
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-warning text-dark rounded-pill px-5 shadow-sm fw-bold"
                            style="background-color: #f59e0b; border-color: #f59e0b;">
                            <i class="bi bi-people-fill me-1"></i> {{ __('messages.bulk_assign_selected_rooms') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Housekeeping Configuration Modal -->
    <div class="modal fade" id="housekeepingConfigModal" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content rounded-4 border-0 shadow hk-modal-content">
                <div class="modal-header border-bottom-0 pb-0">
                    <h5 class="modal-title fw-bold"><i class="bi bi-sliders text-primary me-2"></i>Housekeeping
                        Configuration & Rules</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <form action="{{ route('tenant.housekeeping.config') }}" method="POST">
                    @csrf
                    <div class="modal-body p-4">
                        <p class="small text-muted mb-4">Configure operational cleaning time windows, estimated room
                            cleaning durations, and automated daily housekeeping rules.</p>

                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label fw-bold">Cleaning Start Time</label>
                                <input type="time" name="hk_start_time" class="form-control rounded-3 hk-input"
                                    value="{{ $settings->hk_start_time ?? '08:00' }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold">Cleaning End Time</label>
                                <input type="time" name="hk_end_time" class="form-control rounded-3 hk-input"
                                    value="{{ $settings->hk_end_time ?? '16:00' }}" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold">Stayover Window Start</label>
                                <input type="time" name="hk_stayover_start_time" class="form-control rounded-3 hk-input"
                                    value="{{ $settings->hk_stayover_start_time ?? '09:00' }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold">Stayover Window End</label>
                                <input type="time" name="hk_stayover_end_time" class="form-control rounded-3 hk-input"
                                    value="{{ $settings->hk_stayover_end_time ?? '14:00' }}">
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold">Est. Stayover Duration (Mins)</label>
                                <input type="number" name="hk_default_duration" class="form-control rounded-3 hk-input"
                                    value="{{ $settings->hk_default_duration ?? 30 }}" min="5" max="480" required>
                            </div>
                            <div class="col-6">
                                <label class="form-label fw-bold">Checkout Clean Duration (Mins)</label>
                                <input type="number" name="hk_checkout_cleaning_duration" class="form-control rounded-3 hk-input"
                                    value="{{ $settings->hk_checkout_cleaning_duration ?? 60 }}" min="5" max="480" required>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch p-3 rounded-3 border mb-2 hk-input">
                                    <input class="form-check-input ms-0 me-3" type="checkbox" name="hk_stayover_enabled"
                                        id="hkStayoverEnabled" value="1"
                                        {{ $settings->hk_stayover_enabled ?? true ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="hkStayoverEnabled">
                                        Enable Stayover Daily Cleaning
                                        <small class="d-block fw-normal text-muted">Generate daily stayover cleaning tasks for multi-night guest stays.</small>
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch p-3 rounded-3 border mb-2 hk-input">
                                    <input class="form-check-input ms-0 me-3" type="checkbox" name="hk_auto_daily_task"
                                        id="hkAutoDailyTask" value="1"
                                        {{ $settings->hk_auto_daily_task ?? true ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="hkAutoDailyTask">
                                        Auto-Schedule Daily Tasks (Scheduler)
                                        <small class="d-block fw-normal text-muted">Automatically trigger daily stayover task creation via hourly background scheduler.</small>
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch p-3 rounded-3 border mb-2 hk-input">
                                    <input class="form-check-input ms-0 me-3" type="checkbox"
                                        name="hk_auto_dirty_checkout" id="hkAutoDirtyCheckout" value="1"
                                        {{ $settings->hk_auto_dirty_checkout ?? true ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="hkAutoDirtyCheckout">
                                        Auto Mark Room 'Dirty' on Check-Out
                                        <small class="d-block fw-normal text-muted">Automatically flag room as dirty and generate checkout cleaning task upon guest checkout.</small>
                                    </label>
                                </div>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch p-3 rounded-3 border hk-input">
                                    <input class="form-check-input ms-0 me-3" type="checkbox"
                                        name="hk_inspection_required" id="hkInspectionRequired" value="1"
                                        {{ $settings->hk_inspection_required ?? false ? 'checked' : '' }}>
                                    <label class="form-check-label fw-bold" for="hkInspectionRequired">
                                        Require Supervisor Inspection
                                        <small class="d-block fw-normal text-muted">When enabled, finished checkout/deep cleaning tasks require supervisor inspection approval before marking room available.</small>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer border-top-0 pt-0">
                        <button type="button" class="btn btn-outline-secondary rounded-pill px-4"
                            data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm fw-bold"
                            style="background-color: #1d6cf6; border-color: #1d6cf6;">
                            <i class="bi bi-save me-1"></i> Save Configuration
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const searchInput = document.getElementById('searchInput');
            const taskRows = document.querySelectorAll('.task-row');

            if (searchInput) {
                searchInput.addEventListener('input', function() {
                    const query = this.value.toLowerCase().trim();
                    taskRows.forEach(row => {
                        const text = row.getAttribute('data-search') || '';
                        row.style.display = text.includes(query) ? '' : 'none';
                    });
                });
            }
        });

        function toggleSelectAllRooms(masterCheckbox) {
            const checkboxes = document.querySelectorAll('.room-select-checkbox');
            checkboxes.forEach(cb => cb.checked = masterCheckbox.checked);
        }

        function filterByStatus(status) {
            window.location.href = "{{ route('tenant.housekeeping.index') }}" + (status ? "?status=" + status : "");
        }

        function toggleAllTaskCheckboxes(master) {
            document.querySelectorAll('.task-row-check').forEach(cb => {
                cb.checked = master.checked;
            });
            updateTaskSelectionCount();
        }

        function updateTaskSelectionCount() {
            const checked = document.querySelectorAll('.task-row-check:checked');
            const count = checked.length;
            const bar = document.getElementById('bulkCleanFloatingBar');
            const label = document.getElementById('selectedTaskCount');
            if (bar && label) {
                if (count > 0) {
                    label.textContent = count + (count === 1 ? ' task selected' : ' tasks selected');
                    bar.style.display = 'block';
                } else {
                    bar.style.display = 'none';
                }
            }
        function handleTaskRoomSelect(selectEl) {
            const selectedOpt = selectEl.options[selectEl.selectedIndex];
            const isOccupied = selectedOpt ? selectedOpt.getAttribute('data-is-occupied') === '1' : false;
            const typeSelect = document.getElementById('createTaskTypeSelect');
            if (typeSelect) {
                if (isOccupied) {
                    typeSelect.value = 'stayover';
                } else if (typeSelect.value === 'stayover') {
                    typeSelect.value = 'checkout_cleaning';
                }
            }
        }
    </script>
@endsection
