@extends('layouts.business')

@section('title', __('messages.maintenance'))

@section('content')
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" />
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />

<style>
    .mt-card {
        border-radius: 0 !important;
        transition: all 0.25s cubic-bezier(0.4, 0, 0.2, 1);
    }
    .mt-card:hover {
        transform: translateY(-2px);
    }
    .metric-card-clickable {
        cursor: pointer;
    }
    .mt-table thead th {
        padding: 14px 18px;
        font-size: 11px;
        font-weight: 700;
        letter-spacing: .06em;
        text-transform: uppercase;
        border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        opacity: 0.85;
    }
    .mt-table tbody td {
        padding: 16px 18px;
        vertical-align: middle;
    }
    .select2-container--bootstrap-5 .select2-selection {
        min-height: 44px;
        border-radius: 10px;
        padding-top: 6px;
    }
    [data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-selection {
        background-color: #1e293b !important;
        border-color: #334155 !important;
        color: #f8fafc !important;
    }
    [data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-dropdown {
        background-color: #1e293b !important;
        border-color: #334155 !important;
        color: #f8fafc !important;
    }
    [data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-results__option {
        color: #f8fafc !important;
    }
    [data-bs-theme="dark"] .select2-container--bootstrap-5 .select2-results__option--highlighted {
        background-color: #ef4444 !important;
        color: #ffffff !important;
    }
</style>

<div class="container-fluid px-0 py-2">
    <!-- Header -->
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="fw-semibold mb-1">{{ __('messages.maintenance_management_title') }}</h3>
            <p class="text-muted small mb-0">{{ __('messages.maintenance_management_desc') }}</p>
        </div>
        <button type="button" class="btn btn-sm btn-primary rounded-2 px-3 py-2 d-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#createMaintenanceModal">
            <i class="bi bi-plus-lg"></i> {{ __('messages.report_maintenance_problem') }}
        </button>
    </div>

    <!-- Alerts -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4">
            <div class="d-flex align-items-center">
                <i class="bi bi-check-circle-fill me-2 fs-5"></i>
                <span>{{ session('success') }}</span>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- Metrics Row -->
    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card border-0 shadow-sm mt-card metric-card-clickable p-3" onclick="filterByStatus('')">
                <div class="d-flex align-items-center">
                    <div class="rounded-3 p-3 bg-secondary bg-opacity-10 text-secondary me-3 fs-4">
                        <i class="bi bi-wrench"></i>
                    </div>
                    <div>
                        <div class="text-muted small text-uppercase fw-bold">{{ __('messages.total_issues') }}</div>
                        <div class="fs-3 fw-bold">{{ $stats['total'] }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm mt-card metric-card-clickable p-3" onclick="filterByStatus('pending')">
                <div class="d-flex align-items-center">
                    <div class="rounded-3 p-3 bg-danger bg-opacity-10 text-danger me-3 fs-4">
                        <i class="bi bi-exclamation-octagon-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small text-uppercase fw-bold">{{ __('messages.pending_repair') }}</div>
                        <div class="fs-3 fw-bold">{{ $stats['pending'] }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm mt-card metric-card-clickable p-3" onclick="filterByStatus('in_progress')">
                <div class="d-flex align-items-center">
                    <div class="rounded-3 p-3 bg-info bg-opacity-10 text-info me-3 fs-4">
                        <i class="bi bi-gear-wide-connected animate-spin"></i>
                    </div>
                    <div>
                        <div class="text-muted small text-uppercase fw-bold">{{ __('messages.in_repair') }}</div>
                        <div class="fs-3 fw-bold">{{ $stats['in_progress'] }}</div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card border-0 shadow-sm mt-card metric-card-clickable p-3" onclick="filterByStatus('resolved')">
                <div class="d-flex align-items-center">
                    <div class="rounded-3 p-3 bg-success bg-opacity-10 text-success me-3 fs-4">
                        <i class="bi bi-check-circle-fill"></i>
                    </div>
                    <div>
                        <div class="text-muted small text-uppercase fw-bold">{{ __('messages.fixed_and_resolved') }}</div>
                        <div class="fs-3 fw-bold">{{ $stats['resolved'] }}</div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Filter & Search Bar -->
    <div class="card border-0 shadow-sm mt-card mb-4 p-3">
        <form method="GET" action="{{ route('tenant.maintenance.index') }}" id="filterForm" class="row g-3 align-items-center">
            <div class="col-md-4">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-end-0"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" id="searchInput" class="form-control border-start-0 ps-0" placeholder="{{ __('messages.search_maintenance_placeholder') }}" value="{{ request('search') }}">
                </div>
            </div>
            <div class="col-md-3">
                <select name="status" id="statusFilter" class="form-select select2-filter" onchange="this.form.submit()">
                    <option value="">-- {{ __('messages.all_statuses') }} --</option>
                    <option value="pending" {{ request('status') == 'pending' ? 'selected' : '' }}>{{ __('messages.pending') }}</option>
                    <option value="in_progress" {{ request('status') == 'in_progress' ? 'selected' : '' }}>{{ __('messages.in_progress') }}</option>
                    <option value="resolved" {{ request('status') == 'resolved' ? 'selected' : '' }}>{{ __('messages.resolved') }}</option>
                </select>
            </div>
            <div class="col-md-3">
                <select name="category" id="categoryFilter" class="form-select select2-filter" onchange="this.form.submit()">
                    <option value="">-- {{ __('messages.all_categories') }} --</option>
                    <option value="plumbing" {{ request('category') == 'plumbing' ? 'selected' : '' }}>{{ __('messages.plumbing') }}</option>
                    <option value="electrical" {{ request('category') == 'electrical' ? 'selected' : '' }}>{{ __('messages.electrical') }}</option>
                    <option value="ac" {{ request('category') == 'ac' ? 'selected' : '' }}>{{ __('messages.hvac_ac') }}</option>
                    <option value="furniture" {{ request('category') == 'furniture' ? 'selected' : '' }}>{{ __('messages.furniture') }}</option>
                    <option value="general" {{ request('category') == 'general' ? 'selected' : '' }}>{{ __('messages.general_repair') }}</option>
                </select>
            </div>
            <div class="col-md-2 text-end">
                <a href="{{ route('tenant.maintenance.index') }}" class="btn btn-outline-secondary w-100 rounded-pill">
                    <i class="bi bi-x-circle me-1"></i> {{ __('messages.reset') }}
                </a>
            </div>
        </form>
    </div>

    <!-- Maintenance Table Card -->
    <div class="card border-0 shadow-sm mt-card overflow-hidden">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mt-table mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4" style="width: 60px;">#</th>
                            <th>{{ __('messages.location_room') }}</th>
                            <th>{{ __('messages.category') }}</th>
                            <th>{{ __('messages.priority') }}</th>
                            <th>{{ __('messages.problem_details') }}</th>
                            <th>{{ __('messages.assigned_tech') }}</th>
                            <th>{{ __('messages.cost') }}</th>
                            <th>{{ __('messages.status') }}</th>
                            <th class="text-end pe-4">{{ __('messages.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody id="maintenanceTableBody">
                        @forelse($requests as $item)
                        <tr class="mt-row" data-search="{{ strtolower(($item->room->room_number ?? $item->area ?? '') . ' ' . ($item->assignedStaff->name ?? '') . ' ' . $item->category . ' ' . $item->problem_description) }}">
                            <td class="ps-4 text-muted small fw-bold" style="font-size: 12.5px;">
                                {{ sprintf('%02d', ($requests->currentPage() - 1) * $requests->perPage() + $loop->iteration) }}
                            </td>
                            <td>
                                @if($item->room)
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-3 p-2 bg-danger bg-opacity-10 text-danger fw-bold px-3">
                                            {{ __('messages.room_number_label', ['number' => $item->room->room_number]) }}
                                        </div>
                                        <div class="small fw-semibold">{{ $item->room->roomType->name ?? 'Standard' }}</div>
                                    </div>
                                @else
                                    <div class="fw-bold"><i class="bi bi-building me-1 text-muted"></i>{{ $item->area ?: __('messages.public_area_facility') }}</div>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-secondary bg-opacity-10 text-body text-uppercase px-3 py-2 rounded-pill">
                                    {{ __('messages.' . $item->category, [], $item->category) }}
                                </span>
                            </td>
                            <td>
                                @if($item->priority === 'emergency' || $item->priority === 'high')
                                    <span class="badge bg-danger text-white px-3 py-1 rounded-pill"><i class="bi bi-exclamation-triangle-fill me-1"></i>{{ strtoupper($item->priority) }}</span>
                                @else
                                    <span class="badge bg-secondary text-white px-3 py-1 rounded-pill">{{ strtoupper($item->priority) }}</span>
                                @endif
                            </td>
                            <td>
                                <div class="small fw-semibold text-truncate" style="max-width: 250px;" title="{{ $item->problem_description }}">
                                    {{ $item->problem_description }}
                                </div>
                            </td>
                            <td>
                                @if($item->assignedStaff)
                                    <div class="d-flex align-items-center gap-2">
                                        <div class="rounded-circle bg-danger bg-opacity-10 text-danger p-1 px-2 fw-bold small">
                                            {{ strtoupper(substr($item->assignedStaff->name, 0, 1)) }}
                                        </div>
                                        <div>
                                            <div class="fw-semibold small">{{ $item->assignedStaff->name }}</div>
                                            <div class="text-muted x-small">{{ ucfirst($item->assignedStaff->role) }}</div>
                                        </div>
                                    </div>
                                @else
                                    <span class="text-muted small italic"><i class="bi bi-dash-circle me-1"></i>{{ __('messages.unassigned') }}</span>
                                @endif
                            </td>
                            <td>
                                @php
                                    $actual = (float) $item->actual_cost;
                                    $estimated = (float) $item->estimated_cost;
                                    $displayCost = ($actual > 0) ? $actual : $estimated;
                                @endphp
                                <span class="fw-bold text-dark fs-6">{{ number_format($displayCost, 2) }}</span>
                                @if($actual > 0)
                                    <div class="small text-success fw-semibold" style="font-size: 0.72rem;"><i class="bi bi-check2-all me-0.5"></i>{{ __('messages.actual') }}</div>
                                @elseif($estimated > 0)
                                    <div class="small text-muted" style="font-size: 0.72rem;"><i class="bi bi-clock me-0.5"></i>{{ __('messages.estimated') }}</div>
                                @endif
                            </td>
                            <td>
                                @if($item->status === 'resolved')
                                    <span class="badge bg-success px-3 py-2 rounded-pill"><i class="bi bi-check-circle-fill me-1"></i>{{ __('messages.resolved') }}</span>
                                @elseif($item->status === 'in_progress')
                                    <span class="badge bg-info px-3 py-2 rounded-pill"><i class="bi bi-gear-wide-connected me-1"></i>{{ __('messages.in_repair') }}</span>
                                @else
                                    <span class="badge bg-danger px-3 py-2 rounded-pill"><i class="bi bi-hourglass-split me-1"></i>{{ __('messages.pending_repair') }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <div class="d-flex justify-content-end gap-2">
                                    <!-- Edit Link to Dedicated Edit Page -->
                                    <a href="{{ route('tenant.maintenance.edit', $item->id) }}" class="btn btn-sm btn-outline-secondary rounded-circle p-2" title="{{ __('messages.edit') }}">
                                        <i class="bi bi-pencil"></i>
                                    </a>

                                    @if($item->status !== 'resolved')
                                    <form action="{{ route('tenant.maintenance.update-status', $item->id) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        @if($item->status === 'pending')
                                            <input type="hidden" name="status" value="in_progress">
                                            <button type="submit" class="btn btn-sm btn-outline-info rounded-pill px-3 fw-bold" title="{{ __('messages.repair') }}">
                                                <i class="bi bi-play-fill me-1"></i> {{ __('messages.repair') }}
                                            </button>
                                        @else
                                            <input type="hidden" name="status" value="resolved">
                                            <button type="submit" class="btn btn-sm btn-success rounded-pill px-3 fw-bold shadow-sm" title="{{ __('messages.resolved') }}">
                                                <i class="bi bi-check-lg me-1"></i> {{ __('messages.resolved') }}
                                            </button>
                                        @endif
                                    </form>
                                    @endif

                                    <form action="{{ route('tenant.maintenance.destroy', $item->id) }}" method="POST" class="d-inline" onsubmit="return confirm('{{ __('messages.delete') }}?');">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger rounded-circle p-2" title="{{ __('messages.delete') }}">
                                            <i class="bi bi-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="9" class="text-center py-5 text-muted">
                                <i class="bi bi-tools fs-1 d-block mb-2 text-muted"></i>
                                <div class="fw-bold">{{ __('messages.no_maintenance_found') }}</div>
                                <small>{{ __('messages.no_maintenance_desc') }}</small>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($requests->hasPages())
        <div class="card-footer border-0 py-3">
            {{ $requests->links() }}
        </div>
        @endif
    </div>
</div>

<!-- Modal Create Maintenance with Select2 Auto-Write Selection -->
<div class="modal fade" id="createMaintenanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom-0 pb-0">
                <h5 class="modal-title fw-bold"><i class="bi bi-wrench me-2 text-danger"></i> {{ __('messages.report_maintenance_problem') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <form action="{{ route('tenant.maintenance.store') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">{{ __('messages.select_room_optional') }}</label>
                            <select name="room_id" id="modalMtRoomSelect" class="form-select select2-modal">
                                <option value="">-- {{ __('messages.public_area_facility') }} --</option>
                                @foreach($rooms as $room)
                                    @php
                                        $activeCheckIn = $room->activeCheckIn;
                                        $guestName = $activeCheckIn && $activeCheckIn->guest ? $activeCheckIn->guest->full_name : null;
                                        $isOccupied = !empty($activeCheckIn);
                                    @endphp
                                    <option value="{{ $room->id }}">
                                        {{ __('messages.room_number_label', ['number' => $room->room_number]) }} ({{ $room->roomType->name ?? 'Standard' }}) — 
                                        @if($isOccupied)
                                            🔴 {{ __('messages.occupied_checked_in') }} ({{ __('messages.guest') }}: {{ $guestName ?: 'Guest Registered' }})
                                        @else
                                            🟢 {{ __('messages.vacant_empty') }}
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">{{ __('messages.location_area_name') }}</label>
                            <input type="text" name="area" class="form-control rounded-3" placeholder="{{ __('messages.location_area_placeholder') }}">
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">{{ __('messages.breakdown_category') }} <span class="text-danger">*</span></label>
                            <select name="category" id="modalMtCategorySelect" class="form-select select2-modal" required>
                                <option value="plumbing">{{ __('messages.plumbing') }}</option>
                                <option value="electrical">{{ __('messages.electrical') }}</option>
                                <option value="ac">{{ __('messages.hvac_ac') }}</option>
                                <option value="furniture">{{ __('messages.furniture') }}</option>
                                <option value="general">{{ __('messages.general_repair') }}</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">{{ __('messages.priority_level') }} <span class="text-danger">*</span></label>
                            <select name="priority" id="modalMtPrioritySelect" class="form-select select2-modal" required>
                                <option value="medium">{{ __('messages.medium_priority') }}</option>
                                <option value="high">{{ __('messages.high_priority') }}</option>
                                <option value="emergency">{{ __('messages.emergency_priority') }}</option>
                                <option value="low">{{ __('messages.low_priority') }}</option>
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">{{ __('messages.assign_technician') }}</label>
                            <select name="assigned_to" id="modalMtStaffSelect" class="form-select select2-modal">
                                <option value="">-- {{ __('messages.unassigned_available_techs') }} --</option>
                                @foreach($staffMembers as $staff)
                                    <option value="{{ $staff->id }}">{{ $staff->name }} — {{ ucfirst($staff->role) }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label fw-bold">{{ __('messages.estimated_cost') }}</label>
                            <input type="number" step="0.01" name="estimated_cost" class="form-control rounded-3" placeholder="0.00">
                        </div>

                        <div class="col-12">
                            <label class="form-label fw-bold">{{ __('messages.problem_description') }} <span class="text-danger">*</span></label>
                            <textarea name="problem_description" class="form-control rounded-3" rows="3" required placeholder="{{ __('messages.describe_breakdown_placeholder') }}"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top-0 pt-0">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-5 shadow-sm fw-bold">
                        <i class="bi bi-save me-1"></i> {{ __('messages.submit_report') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function () {
    // Initialize Select2 on filters with search auto-type
    if (typeof jQuery !== 'undefined' && jQuery.fn.select2) {
        $('.select2-filter').select2({
            theme: 'bootstrap-5',
            width: '100%',
            allowClear: true
        });

        // Initialize Select2 inside Modal with search auto-type
        $('#createMaintenanceModal').on('shown.bs.modal', function () {
            $('.select2-modal').select2({
                theme: 'bootstrap-5',
                dropdownParent: $('#createMaintenanceModal'),
                width: '100%',
                allowClear: true
            });
        });
    }

    // Instant client-side search filtering
    const searchInput = document.getElementById('searchInput');
    const mtRows = document.querySelectorAll('.mt-row');

    if (searchInput) {
        searchInput.addEventListener('input', function () {
            const query = this.value.toLowerCase().trim();
            mtRows.forEach(row => {
                const text = row.getAttribute('data-search') || '';
                row.style.display = text.includes(query) ? '' : 'none';
            });
        });
    }
});

function filterByStatus(status) {
    const statusFilter = document.getElementById('statusFilter');
    if (statusFilter) {
        $(statusFilter).val(status).trigger('change');
        document.getElementById('filterForm').submit();
    }
}
</script>
@endsection
