@extends('layouts.superadmin')

@section('title', 'Smart Payment Management')

@section('content')
<div class="container-fluid">
    <!-- Stat Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card shadow-sm border-0 border-start border-warning border-5 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Pending Approval</h6>
                            <h3 class="fw-bold mb-0 text-warning">{{ $stats['pending_count'] }}</h3>
                        </div>
                        <div class="bg-soft-warning p-2 rounded">
                            <i class="fas fa-clock fs-4 text-warning"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 border-start border-success border-5 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Approved Today</h6>
                            <h3 class="fw-bold mb-0 text-success">{{ $stats['approved_today'] }}</h3>
                        </div>
                        <div class="bg-soft-success p-2 rounded">
                            <i class="fas fa-check-double fs-4 text-success"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 border-start border-primary border-5 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Revenue Today</h6>
                            <h3 class="fw-bold mb-0 text-primary">{{ number_format($stats['total_amount_today']) }}</h3>
                            <small class="text-muted">TSH</small>
                        </div>
                        <div class="bg-soft-primary p-2 rounded">
                            <i class="fas fa-money-bill-wave fs-4 text-primary"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card shadow-sm border-0 border-start border-danger border-5 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <h6 class="text-muted mb-1">Rejection Rate</h6>
                            <h3 class="fw-bold mb-0 text-danger">{{ number_format($stats['rejection_rate'], 1) }}%</h3>
                        </div>
                        <div class="bg-soft-danger p-2 rounded">
                            <i class="fas fa-chart-line fs-4 text-danger"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-md-12">
            <div class="card shadow-sm border-0">
                <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center border-bottom">
                    <h4 class="card-title mb-0 fw-bold">Recent Payment Requests</h4>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-danger d-none" id="bulkDeleteBtn">
                            <i class="fas fa-trash me-1"></i> Delete Selected
                        </button>
                        <a href="{{ route('superadmin.businesses.create') }}" class="btn btn-sm btn-outline-primary">
                            <i class="fas fa-plus-circle"></i> Register Business
                        </a>
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#manualPaymentModal">
                            <i class="fas fa-hand-holding-usd"></i> Record Manual Payment
                        </button>
                    </div>
                </div>

                <!-- Manual Payment Modal -->
                <div class="modal fade" id="manualPaymentModal" tabindex="-1" aria-hidden="true">
                    <div class="modal-dialog modal-lg">
                        <div class="modal-content border-0 shadow-lg">
                            <div class="modal-header bg-dark text-white">
                                <h5 class="modal-title">Record Manual Payment (Direct Upgrade)</h5>
                                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <form action="{{ route('superadmin.plan-payments.store-manual') }}" method="POST">
                                @csrf
                                <div class="modal-body p-4">
                                    <div class="row g-3">
                                        <div class="col-md-12">
                                            <label class="form-label fw-bold">Select Business</label>
                                            <select name="business_id" class="form-select select2-business" style="width: 100%" required>
                                                <option value="">Search Business...</option>
                                                @foreach($businesses as $business)
                                                <option value="{{ $business->id }}">{{ $business->name }} ({{ $business->email }})</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Select Plan</label>
                                            <select name="plan_id" class="form-select" id="manual_plan_select" required>
                                                <option value="">Select a plan</option>
                                                @foreach($plans as $plan)
                                                <option value="{{ $plan->id }}" data-price="{{ $plan->price }}">{{ $plan->name }} ({{ number_format($plan->price) }} TSH/mo)</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Duration (Months)</label>
                                            <select name="duration_months" class="form-select" id="manual_duration_select" required>
                                                @foreach([1, 3, 6, 12, 24, 36] as $m)
                                                <option value="{{ $m }}">{{ $m }} Months</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Total Amount Received (TSH)</label>
                                            <input type="number" name="amount" class="form-control" id="manual_amount_input" placeholder="0" required>
                                            <small class="text-info mt-1 d-block" id="calc_hint">Tip: 1 year+ gets 5% discount automatically in system calc, but you can override here.</small>
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-bold">Transaction Reference</label>
                                            <input type="text" name="reference" class="form-control" placeholder="e.g. CASH-ADMIN-{{ date('Ymd') }}" required>
                                        </div>
                                        <div class="col-md-12">
                                            <label class="form-label fw-bold">Internal Notes</label>
                                            <textarea name="notes" class="form-control" rows="2" placeholder="Describe the source of payment..."></textarea>
                                        </div>
                                    </div>
                                    <div class="alert alert-warning mt-4 mb-0 small">
                                        <i class="fas fa-exclamation-triangle me-1"></i>
                                        <strong>Note:</strong> Manual payments are auto-approved and will immediately update the business's subscription and plan.
                                    </div>
                                </div>
                                <div class="modal-footer bg-light">
                                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                                    <button type="submit" class="btn btn-dark px-4">Create Admin Receipt</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <div class="card-body p-0">
                    <form id="bulkDeleteForm" action="{{ route('superadmin.plan-payments.bulk-delete') }}" method="POST" style="display: none;">
                        @csrf
                        @method('DELETE')
                    </form>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle mb-0">
                            <thead class="bg-light">
                                <tr>
                                    <th width="40" class="ps-4">
                                        <input type="checkbox" class="form-check-input border-secondary" id="selectAll">
                                    </th>
                                    <th>Business & Tenant</th>
                                    <th>Target Plan</th>
                                    <th>Duration</th>
                                    <th>Amount & Reference</th>
                                    <th>Evidence</th>
                                    <th>Status</th>
                                    <th class="pe-4">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payments as $payment)
                                <tr>
                                    <td class="ps-4">
                                        <input type="checkbox" class="form-check-input border-secondary payment-checkbox" value="{{ $payment->id }}">
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="avatar-sm bg-soft-primary text-primary rounded-circle d-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                                {{ substr($payment->business->name, 0, 1) }}
                                            </div>
                                            <div>
                                                <div class="fw-bold text-dark">{{ $payment->business->name }}</div>
                                                <small class="text-muted">ID: SF-{{ $payment->business_id }} | {{ $payment->business->email }}</small>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="badge bg-soft-info text-info p-2 px-3 fw-semibold">
                                            {{ $payment->plan->name }}
                                        </span>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <i class="far fa-calendar-alt text-muted me-2"></i>
                                            <span>{{ $payment->duration_months }} Months</span>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-bold text-primary">{{ number_format($payment->amount) }} TSH</div>
                                        <span class="badge bg-light text-muted border">Ref: {{ $payment->reference }}</span>
                                    </td>
                                    <td>
                                        @if($payment->receipt_image)
                                        <a href="{{ Storage::url($payment->receipt_image) }}" target="_blank" class="btn btn-sm btn-soft-info" data-bs-toggle="tooltip" title="View Receipt">
                                            <i class="fas fa-receipt"></i> View
                                        </a>
                                        @else
                                        <span class="text-muted small italic">No Attachment</span>
                                        @endif
                                    </td>
                                    <td>
                                        <span class="badge rounded-pill fw-medium
                                            {{ $payment->status === 'pending' ? 'bg-warning text-dark' : ($payment->status === 'approved' ? 'bg-success text-white' : 'bg-danger text-white') }}">
                                            <i class="fas fa-circle me-1 small"></i> {{ ucfirst($payment->status) }}
                                        </span>
                                    </td>
                                    <td class="pe-4 text-end">
                                        @if($payment->status === 'pending')
                                        <div class="d-flex gap-2 justify-content-end">
                                            <!-- Smart Edit Button -->
                                            <button class="btn btn-sm btn-soft-primary" data-bs-toggle="modal" data-bs-target="#editModal{{ $payment->id }}" title="Edit Details">
                                                <i class="fas fa-edit"></i>
                                            </button>

                                            <!-- Approve Button -->
                                            <form action="{{ route('superadmin.plan-payments.approve', $payment->id) }}" method="POST" onsubmit="return confirm('Confirm approval? This will instantly upgrade the business plan.')">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success shadow-sm" title="Approve">
                                                    <i class="fas fa-check"></i>
                                                </button>
                                            </form>

                                            <!-- Reject Button -->
                                            <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#rejectModal{{ $payment->id }}" title="Reject">
                                                <i class="fas fa-times"></i>
                                            </button>
                                        </div>

                                        <!-- Edit Modal -->
                                        <div class="modal fade text-start" id="editModal{{ $payment->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content border-0 shadow-lg">
                                                    <div class="modal-header bg-primary text-white">
                                                        <h5 class="modal-title">Edit Payment Details: {{ $payment->business->name }}</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form action="{{ route('superadmin.plan-payments.update', $payment->id) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <div class="modal-body">
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Amount Paid (TSH)</label>
                                                                <input type="number" name="amount" class="form-control" value="{{ $payment->amount }}" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Duration (Months)</label>
                                                                <select name="duration_months" class="form-select">
                                                                    @foreach([1, 3, 6, 12, 24, 36] as $m)
                                                                    <option value="{{ $m }}" {{ $payment->duration_months == $m ? 'selected' : '' }}>{{ $m }} Months</option>
                                                                    @endforeach
                                                                </select>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Transaction Reference</label>
                                                                <input type="text" name="reference" class="form-control" value="{{ $payment->reference }}" required>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Admin Internal Notes</label>
                                                                <textarea name="notes" class="form-control" rows="2" placeholder="Private notes for team...">{{ $payment->notes }}</textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer bg-light">
                                                            <button type="button" class="btn btn-link text-muted" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-primary px-4">Save Changes</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Reject Modal -->
                                        <div class="modal fade text-start" id="rejectModal{{ $payment->id }}" tabindex="-1" aria-hidden="true">
                                            <div class="modal-dialog">
                                                <div class="modal-content border-0">
                                                    <div class="modal-header bg-danger text-white">
                                                        <h5 class="modal-title">Reject Payment Request</h5>
                                                        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
                                                    </div>
                                                    <form action="{{ route('superadmin.plan-payments.reject', $payment->id) }}" method="POST">
                                                        @csrf
                                                        <div class="modal-body">
                                                            <div class="text-center mb-4">
                                                                <i class="fas fa-exclamation-triangle text-danger fa-3x mb-3"></i>
                                                                <h6>Rejecting payment from <strong>{{ $payment->business->name }}</strong></h6>
                                                            </div>
                                                            <div class="mb-3">
                                                                <label class="form-label fw-bold">Rejection Reason</label>
                                                                <textarea name="notes" class="form-control" rows="3" placeholder="Explain why the payment was rejected (sent to customer)..." required></textarea>
                                                            </div>
                                                        </div>
                                                        <div class="modal-footer">
                                                            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                                                            <button type="submit" class="btn btn-danger px-4">Confirm Rejection</button>
                                                        </div>
                                                    </form>
                                                </div>
                                            </div>
                                        </div>
                                        @else
                                        <div class="text-muted small">
                                            <div class="fw-medium">{{ $payment->approver?->name ?? 'System' }}</div>
                                            <div>{{ $payment->approved_at ? $payment->approved_at->format('M d, H:i') : '' }}</div>
                                        </div>
                                        @endif
                                    </td>
                                </tr>
                                @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <div class="mb-3">
                                            <i class="fas fa-inbox fa-4x opacity-25"></i>
                                        </div>
                                        <h5 class="text-muted">No Payment Requests</h5>
                                        <p class="small">When tenants submit their payment receipts, they will appear here for verification.</p>
                                    </td>
                                </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="card-footer bg-white py-3">
                    {{ $payments->links() }}
                </div>
            </div>
        </div>
    </div>
</div>

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
<style>
    .bg-soft-primary {
        background-color: rgba(58, 87, 232, 0.1);
    }

    .bg-soft-warning {
        background-color: rgba(255, 177, 0, 0.1);
    }

    .bg-soft-success {
        background-color: rgba(26, 188, 156, 0.1);
    }

    .bg-soft-danger {
        background-color: rgba(235, 104, 100, 0.1);
    }

    .bg-soft-info {
        background-color: rgba(8, 177, 212, 0.1);
    }

    .btn-soft-primary {
        color: #3a57e8;
        background-color: rgba(58, 87, 232, 0.1);
        border: none;
    }

    .btn-soft-primary:hover {
        background-color: #3a57e8;
        color: white;
    }

    .btn-soft-info {
        color: #08b1d4;
        background-color: rgba(8, 177, 212, 0.1);
        border: none;
    }

    .btn-soft-info:hover {
        background-color: #08b1d4;
        color: white;
    }

    .avatar-sm {
        font-weight: bold;
        border: 1px solid rgba(0, 0, 0, 0.05);
    }

    .table thead th {
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.05em;
        font-weight: 700;
        color: #8a92a6;
    }

    .select2-container--default .select2-selection--single {
        height: 38px;
        border: 1px solid #ced4da;
        border-radius: 0.375rem;
    }

    .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px;
    }

    .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px;
    }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Init Tooltips
        var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'))
        var tooltipList = tooltipTriggerList.map(function(tooltipTriggerEl) {
            return new bootstrap.Tooltip(tooltipTriggerEl)
        });

        // Init Select2
        $('.select2-business').select2({
            dropdownParent: $('#manualPaymentModal')
        });

        const selectAll = document.getElementById('selectAll');
        const checkboxes = document.querySelectorAll('.payment-checkbox');
        const bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
        const bulkDeleteForm = document.getElementById('bulkDeleteForm');

        function toggleBulkDeleteBtn() {
            const checkedCount = document.querySelectorAll('.payment-checkbox:checked').length;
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
                const checkedCheckboxes = document.querySelectorAll('.payment-checkbox:checked');
                if (checkedCheckboxes.length === 0) return;

                if (confirm(`Are you sure you want to delete ${checkedCheckboxes.length} selected plan payments?`)) {
                    checkedCheckboxes.forEach(cb => {
                        const input = document.createElement('input');
                        input.type = 'hidden';
                        input.name = 'payment_ids[]';
                        input.value = cb.value;
                        bulkDeleteForm.appendChild(input);
                    });
                    bulkDeleteForm.submit();
                }
            });
        }

        // Auto Calculation for Manual Payment
        const planSelect = document.getElementById('manual_plan_select');
        const durationSelect = document.getElementById('manual_duration_select');
        const amountInput = document.getElementById('manual_amount_input');

        function updateManualAmount() {
            const selectedOption = planSelect.options[planSelect.selectedIndex];
            if (!selectedOption || !selectedOption.dataset.price) return;

            const monthlyPrice = parseFloat(selectedOption.dataset.price);
            const months = parseInt(durationSelect.value);
            const subtotal = monthlyPrice * months;

            let discount = 0;
            if (months >= 12) {
                discount = subtotal * 0.05;
            }

            const total = subtotal - discount;
            amountInput.value = Math.round(total);
        }

        planSelect.addEventListener('change', updateManualAmount);
        durationSelect.addEventListener('change', updateManualAmount);
    });
</script>
@endpush
@endsection