@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <div>
                <h4 class="mb-0 text-white">Business Management</h4>
                <p class="text-white-50 small mb-0">Monitor and manage all businesses registered on the platform.</p>
            </div>
            <div class="d-flex gap-2">
                <button type="button" class="btn btn-sm btn-danger d-none" id="bulkDeleteBtn">
                    <i class="fas fa-trash me-1"></i> Delete Selected
                </button>
                <button type="button" class="btn btn-sm btn-outline-light" data-bs-toggle="modal" data-bs-target="#broadcastModal">
                    <i class="fas fa-bullhorn me-1"></i> Broadcast Update
                </button>
                <a href="{{ route('superadmin.businesses.create') }}" class="btn btn-sm btn-light">
                    <i class="fas fa-plus me-1"></i> Add New Business
                </a>
            </div>
        </div>
        <div class="card-body">
            @if($selectedPlan)
            <div class="alert alert-info d-flex justify-content-between align-items-center">
                <span>Plan: <strong>{{ $selectedPlan->name }}</strong> &mdash; {{ number_format($businesses->total()) }} Businesses</span>
                <div class="d-flex gap-2">
                    <a href="{{ route('superadmin.plans') }}" class="btn btn-sm btn-outline-secondary">Back to Plans</a>
                    <a href="{{ route('superadmin.businesses') }}" class="btn btn-sm btn-outline-secondary">View All Businesses</a>
                </div>
            </div>
            @endif
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-exclamation-circle me-2"></i>
                {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            <nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Subscription groups">
                @foreach(['live' => 'Live subscriptions', 'expired' => 'Expired / inactive', 'testing' => 'Testing accounts', 'all' => 'All businesses'] as $group => $label)
                    <a href="{{ route('superadmin.businesses', array_merge(request()->except('page'), ['subscription_group' => $group])) }}" class="btn btn-sm {{ $subscriptionGroup === $group ? 'btn-primary' : 'btn-outline-secondary' }}" @if($subscriptionGroup === $group) aria-current="page" @endif>{{ $label }}</a>
                @endforeach
            </nav>

            <div class="row align-items-center mb-4">
                <div class="col-md-6">
                    <form action="{{ route('superadmin.businesses') }}" method="GET">
                        <input type="hidden" name="subscription_group" value="{{ $subscriptionGroup }}">
                        @if($selectedPlan)
                        <input type="hidden" name="plan_id" value="{{ $selectedPlan->id }}">
                        @endif
                        <div class="input-group border rounded shadow-sm">
                            <span class="input-group-text bg-white border-0"><i class="fas fa-search text-muted"></i></span>
                            <input type="text" name="search" class="form-control border-0 px-2" placeholder="Search by name, code or email..." value="{{ $search }}">
                            @if($search)
                            <a href="{{ route('superadmin.businesses', array_merge($selectedPlan ? ['plan_id' => $selectedPlan->id] : [], ['subscription_group' => $subscriptionGroup])) }}" class="btn btn-outline-secondary border-0 d-flex align-items-center">
                                <i class="fas fa-times"></i>
                            </a>
                            @endif
                            <button class="btn btn-teal border-0 text-white" type="submit" style="background-color: #008080;">Search</button>
                        </div>
                    </form>
                </div>
            </div>

            <form id="bulkDeleteForm" action="{{ route('superadmin.businesses.bulk-delete') }}" method="POST" style="display: none;">
                @csrf
                @method('DELETE')
            </form>

            <div class="table-responsive rounded border shadow-none">
                <table class="table table-hover align-middle mb-0" id="businesses_table">
                    <thead class="table-light">
                        <tr>
                            <th width="40" class="ps-4">
                                <input type="checkbox" class="form-check-input border-secondary" id="selectAll">
                            </th>
                            <th width="50">#</th>
                            <th>Business Info</th>
                            <th>Plan & Subscription</th>
                            <th class="text-center">Usage Analytics</th>
                            <th width="120" class="text-center">Status</th>
                            <th width="260" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($businesses as $business)
                        <tr class="business-row">
                            <td class="ps-4">
                                <input type="checkbox" class="form-check-input border-secondary business-checkbox" value="{{ $business->id }}">
                            </td>
                            <td class="text-muted small">{{ ($businesses->currentPage()-1) * $businesses->perPage() + $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center">
                                    <div class="avatar avatar-40 bg-soft-teal rounded me-3 d-flex align-items-center justify-content-center text-teal fw-bold" style="background-color: rgba(0, 128, 128, 0.1); width: 40px; height: 40px; color: #008080;">
                                        {{ strtoupper(substr($business->name, 0, 2)) }}
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold">{{ $business->name }}</h6>
                                        @if($business->is_testing_account)<span class="badge bg-warning text-dark">Testing account</span>@endif
                                        <div class="small text-muted">{{ $business->email }}</div>
                                        <div class="small text-muted" title="Business Phone">
                                            <i class="fas fa-building me-1" style="font-size: 0.7rem; color: #008080;"></i>
                                            {{ $business->phone ?? 'N/A' }}
                                        </div>
                                        <div class="small text-muted" title="Owner Phone">
                                            <i class="fas fa-user-tie me-1" style="font-size: 0.7rem; color: #008080;"></i>
                                            {{ $business->owner->phone ?? 'N/A' }}
                                        </div>
                                        <div class="badge bg-light text-muted border small mt-1">Code: {{ $business->code }}</div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                @if($business->activeSubscription)
                                <div>
                                    <span class="badge bg-soft-info text-info mb-1" style="background-color: rgba(13, 202, 240, 0.1); color: #0bb2d4; border: 1px solid rgba(13, 202, 240, 0.2);">
                                        {{ $business->activeSubscription->plan->name ?? 'No Plan' }}
                                    </span>
                                    @php
                                    $color = match($business->activeSubscription->isExpired() ? 'expired' : $business->activeSubscription->status) {
                                    'trial' => 'primary',
                                    'active' => 'success',
                                    'expired' => 'danger',
                                    'cancelled' => 'secondary',
                                    default => 'info'
                                    };
                                    @endphp
                                    <span class="badge bg-{{ $color }} ms-1" style="font-size: 0.7rem;">
                                        {{ $business->activeSubscription->isExpired() ? 'Expired' : ucfirst($business->activeSubscription->status) }}
                                    </span>
                                </div>
                                <div class="small text-muted">
                                    @if($business->activeSubscription->status === 'trial')
                                    <i class="fas fa-hourglass-half me-1"></i>
                                    Trial Ends: {{ optional($business->activeSubscription->trial_ends_at)->format('d M Y') ?? 'N/A' }}
                                    @else
                                    <i class="far fa-calendar-alt me-1"></i>
                                    Ends: {{ optional($business->activeSubscription->end_date)->format('d M Y') ?? 'Never' }}
                                    @endif
                                </div>
                                @else
                                <span class="text-muted small">No Subscription</span>
                                @endif

                                @if($business->activeSubscription && $business->activeSubscription->status === 'trial' && $business->isTrialExpired() && $business->products_count < 4)
                                    <div class="mt-2">
                                    <span class="badge bg-danger text-white border-0 shadow-sm" style="font-size: 0.65rem; animation: pulse 2s infinite;">
                                        <i class="fas fa-exclamation-triangle me-1"></i> LIMITED TRIAL / EXPIRED
                                    </span>
            </div>
            <style>
                @keyframes pulse {
                    0% {
                        opacity: 1;
                    }

                    50% {
                        opacity: 0.6;
                    }

                    100% {
                        opacity: 1;
                    }
                }
            </style>
            @endif
            </td>
            <td class="text-center">
                <div class="usage-stats d-flex justify-content-center gap-2">
                    <a href="{{ route('superadmin.businesses.branches', $business->id) }}" class="text-decoration-none" data-bs-toggle="tooltip" title="View Branches ({{ $business->branches_count }})">
                        <div class="usage-item px-2 py-1 rounded border bg-light">
                            <div class="fw-bold" style="color: #008080;"><i class="fas fa-code-branch me-1"></i>{{ number_format($business->branches_count) }}</div>
                            <small class="text-muted" style="font-size: 0.65rem;">BRANCH</small>
                        </div>
                    </a>
                    <a href="{{ route('superadmin.businesses.products', $business->id) }}" class="text-decoration-none" data-bs-toggle="tooltip" title="View Products & Stock ({{ $business->products_count }} Products)">
                        <div class="usage-item px-2 py-1 rounded border bg-light">
                            <div class="fw-bold text-dark"><i class="fas fa-box-open me-1"></i>{{ number_format($business->products_count) }}</div>
                            <small class="text-muted" style="font-size: 0.65rem;">PRD</small>
                        </div>
                    </a>
                    <a href="{{ route('superadmin.businesses.products', $business->id) }}" class="text-decoration-none" data-bs-toggle="tooltip" title="View Sales History ({{ $business->sales_count }} Sales)">
                        <div class="usage-item px-2 py-1 rounded border bg-light">
                            <div class="fw-bold text-primary"><i class="fas fa-shopping-cart me-1"></i>{{ number_format($business->sales_count) }}</div>
                            <small class="text-muted" style="font-size: 0.65rem;">SALES</small>
                        </div>
                    </a>
                    <div class="usage-item px-2 py-1 rounded border bg-light" data-bs-toggle="tooltip" title="Total Staff Members">
                        <div class="fw-bold text-info"><i class="fas fa-users me-1"></i>{{ number_format($business->users_count) }}</div>
                        <small class="text-muted" style="font-size: 0.65rem;">STAFF</small>
                    </div>
                </div>
                <div class="mt-1">
                    @if($business->last_activity_at)
                    <small class="text-muted" style="font-size: 0.7rem;">
                        <i class="fas fa-history me-1"></i>
                        Active: {{ $business->last_activity_at->diffForHumans() }}
                    </small>
                    @else
                    <small class="text-muted" style="font-size: 0.7rem;">No Recent Activity</small>
                    @endif
                </div>
            </td>
            <td class="text-center">
                <div class="form-check form-switch d-inline-block p-0 m-0">
                    <input
                        class="form-check-input status-toggle ms-0"
                        type="checkbox"
                        role="switch"
                        data-id="{{ $business->id }}"
                        {{ $business->status === 'active' ? 'checked' : '' }}>
                </div>
                <div class="mt-1">
                    <span class="badge status-badge rounded-pill bg-{{ $business->status === 'active' ? 'success' : 'secondary' }}" id="badge_{{ $business->id }}">
                        {{ ucfirst($business->status) }}
                    </span>
                </div>
            </td>
            <td class="text-center ps-3">
                <div class="d-flex gap-1 justify-content-center flex-wrap">
                    <form method="POST" action="{{ route('superadmin.businesses.testing-account', $business->id) }}">
                        @csrf
                        <input type="hidden" name="is_testing_account" value="{{ $business->is_testing_account ? '0' : '1' }}">
                        <button type="submit" class="btn btn-sm {{ $business->is_testing_account ? 'btn-outline-secondary' : 'btn-outline-warning' }}">
                            <i class="fas fa-flask me-1" aria-hidden="true"></i>{{ $business->is_testing_account ? 'Remove from testing' : 'Mark as testing' }}
                        </button>
                    </form>
                    <a href="{{ route('superadmin.sms.index', array_filter(['business_id' => $business->id, 'user_id' => $business->owner?->id])) }}" class="btn btn-sm btn-outline-primary" title="Send SMS to a specific user in this business">
                        <i class="fas fa-comment-sms me-1" aria-hidden="true"></i> SMS
                    </a>
                    <a href="{{ route('superadmin.businesses.branches', $business->id) }}" class="btn btn-sm btn-outline-info" title="View Branches ({{ $business->branches_count }})">
                        <i class="fas fa-code-branch"></i> <span class="d-none d-xxl-inline ms-1">Branches</span>
                    </a>
                    <a href="{{ route('superadmin.businesses.products', $business->id) }}" class="btn btn-sm btn-outline-success" title="View Products & Sales">
                        <i class="fas fa-boxes"></i> <span class="d-none d-xxl-inline ms-1">Products & Sales</span>
                    </a>
                    <a href="{{ route('superadmin.businesses.subscription.edit', $business->id) }}" class="btn btn-sm btn-outline-secondary" title="Manage Subscription">
                        <i class="fas fa-calendar-check"></i>
                    </a>
                    <a href="{{ route('superadmin.businesses.payments', $business->id) }}" class="btn btn-sm btn-outline-primary" title="Payment History">
                        <i class="fas fa-receipt"></i>
                    </a>
                    <a href="{{ route('superadmin.businesses.edit', $business->id) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                        <i class="fas fa-edit"></i>
                    </a>
                    <form action="{{ route('superadmin.businesses.delete', $business->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Archive this business?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                            <i class="fas fa-trash"></i>
                        </button>
                    </form>
                </div>
            </td>
            </tr>
            @empty
            <tr>
                <td colspan="7" class="text-center py-5 text-muted">No businesses found.</td>
            </tr>
            @endforelse
            </tbody>
            </table>
        </div>

        <div class="mt-4">
            {{ $businesses->appends(['search' => $search])->links() }}
        </div>
    </div>
</div>
</div>

<!-- Broadcast Modal -->
<div class="modal fade" id="broadcastModal" tabindex="-1" aria-labelledby="broadcastModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-teal text-white" style="background-color: #008080;">
                <h5 class="modal-title text-white" id="broadcastModalLabel">
                    <i class="fas fa-bullhorn me-2"></i> Global System Broadcast
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form action="{{ route('superadmin.businesses.broadcast-notification') }}" method="POST">
                @csrf
                <div class="modal-body p-4">
                    <div class="alert alert-info border-0 small mb-4">
                        <i class="fas fa-info-circle me-1"></i> This message will be sent to <strong>all active businesses</strong>. Use this for major system updates or announcements.
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Email Subject / Title</label>
                        <input type="text" name="title" class="form-control border-light shadow-sm bg-light" placeholder="e.g. Revolutionary POS Speed Update" required>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-bold">Your Message</label>
                        <textarea name="message" class="form-control border-light shadow-sm bg-light" rows="6" placeholder="Write your full update message here... Support contact details are automatically included." required></textarea>
                        <div class="form-text text-muted small">Supports line breaks. Professional footer and support links are included.</div>
                    </div>
                </div>
                <div class="modal-footer border-0 p-4 pt-0">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-teal text-white px-4" style="background-color: #008080;">
                        <i class="fas fa-paper-plane me-1"></i> Send Broadcast
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const statusToggles = document.querySelectorAll('.status-toggle');
        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.business-checkbox');
        const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
        const bulkDeleteForm = document.getElementById('bulkDeleteForm');

        function toggleBulkDeleteBtn() {
            const checkedCount = document.querySelectorAll('.business-checkbox:checked').length;
            if (checkedCount > 0) {
                bulkDeleteBtn.classList.remove('d-none');
            } else {
                bulkDeleteBtn.classList.add('d-none');
            }
        }

        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                toggleBulkDeleteBtn();
            });
        }

        checkboxes.forEach(cb => {
            cb.addEventListener('change', toggleBulkDeleteBtn);
        });

        if (bulkDeleteBtn) {
            bulkDeleteBtn.addEventListener('click', function() {
                const checkedCheckboxes = document.querySelectorAll('.business-checkbox:checked');
                if (checkedCheckboxes.length === 0) return;

                if (confirm(`Are you sure you want to delete ${checkedCheckboxes.length} selected businesses?`)) {
                    checkedCheckboxes.forEach(cb => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'business_ids[]';
                        input.value = cb.value;
                        bulkDeleteForm.appendChild(input);
                    });
                    bulkDeleteForm.submit();
                }
            });
        }

        // AJAX Status Toggle
        statusToggles.forEach(toggle => {
            toggle.addEventListener('change', function() {
                const id = this.getAttribute('data-id');
                const badge = document.getElementById(`badge_${id}`);

                fetch(`/superadmin/businesses/${id}/toggle-status`, {
                        method: 'POST',
                        headers: {
                            'X-CSRF-TOKEN': '{{ csrf_token() }}',
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        }
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            badge.textContent = data.status.charAt(0).toUpperCase() + data.status.slice(1);
                            const color = data.status === 'active' ? 'success' : (data.status === 'suspended' ? 'warning' : 'secondary');
                            badge.className = `badge status-badge rounded-pill bg-${color}`;
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        this.checked = !this.checked; // Revert switch on error
                        alert('Error updating status.');
                    });
            });
        });
    });
</script>
@endpush
@endsection
