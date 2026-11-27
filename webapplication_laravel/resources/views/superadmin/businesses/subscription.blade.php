@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="row">
        <div class="col-md-12">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
                    <div>
                        <h4 class="mb-0 text-white">Manage Subscription: {{ $business->name }}</h4>
                        <p class="text-white-50 small mb-0">Adjust trial periods, plans, and subscription status.</p>
                    </div>
                    <a href="{{ route('superadmin.businesses') }}" class="btn btn-sm btn-light">
                        <i class="fas fa-arrow-left me-1"></i> Back
                    </a>
                </div>
                <div class="card-body p-4">
                    @php
                    $isExpired = optional($subscription)->isExpired() ?? false;
                    $status = $subscription->status ?? 'none';
                    $daysLeft = 0;
                    if ($status === 'trial' && $subscription->trial_ends_at) {
                    $daysLeft = now()->diffInDays($subscription->trial_ends_at, false);
                    } elseif ($status === 'active' && $subscription->end_date) {
                    $daysLeft = now()->diffInDays($subscription->end_date, false);
                    }
                    @endphp

                    @if($status === 'expired' || $isExpired)
                    <div class="alert alert-danger border-0 shadow-sm d-flex align-items-center mb-4">
                        <div class="bg-danger text-white rounded-circle p-2 me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                            <i class="fas fa-lock"></i>
                        </div>
                        <div>
                            <h6 class="alert-heading mb-1 text-danger fw-bold">Business Access Locked</h6>
                            <p class="mb-0 small text-dark">This business has an expired {{ $status === 'trial' ? 'trial' : 'subscription' }}. They are currently redirected to the billing page.</p>
                        </div>
                    </div>
                    @elseif($status === 'trial' && $daysLeft <= 3)
                        <div class="alert alert-warning border-0 shadow-sm d-flex align-items-center mb-4">
                        <div class="bg-warning text-dark rounded-circle p-2 me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                            <i class="fas fa-hourglass-half"></i>
                        </div>
                        <div>
                            <h6 class="alert-heading mb-1 text-dark fw-bold">Trial Expiring Soon</h6>
                            <p class="mb-0 small text-dark">Free trial ends in <strong>{{ $daysLeft }} {{ Str::plural('day', $daysLeft) }}</strong>. Business will be locked automatically after this.</p>
                        </div>
                </div>
                @elseif($status === 'active' && $daysLeft <= 7)
                    <div class="alert alert-info border-0 shadow-sm d-flex align-items-center mb-4">
                    <div class="bg-info text-white rounded-circle p-2 me-3 d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                        <i class="fas fa-calendar-alt"></i>
                    </div>
                    <div>
                        <h6 class="alert-heading mb-1 text-info fw-bold">Subscription Renewal Notice</h6>
                        <p class="mb-0 small text-dark">Active subscription has <strong>{{ $daysLeft }} {{ Str::plural('day', $daysLeft) }}</strong> remaining.</p>
                    </div>
            </div>
            @endif

            <form action="{{ route('superadmin.businesses.subscription.update', $business->id) }}" method="POST">
                @csrf
                @method('PUT')

                <div class="row mb-4">
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Current Plan</label>
                        <select name="plan_id" class="form-select border-soft">
                            @foreach($plans as $plan)
                            <option value="{{ $plan->id }}" {{ ($subscription->plan_id ?? $business->plan_id) == $plan->id ? 'selected' : '' }}>
                                {{ $plan->name }} ({{ number_format($plan->price) }} TSH)
                            </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Status</label>
                        <select name="status" id="subscription_status" class="form-select border-soft">
                            <option value="trial" {{ ($subscription->status ?? 'trial') == 'trial' ? 'selected' : '' }}>Free Trial</option>
                            <option value="active" {{ ($subscription->status ?? '') == 'active' ? 'selected' : '' }}>Active (Paid)</option>
                            <option value="expired" {{ ($subscription->status ?? '') == 'expired' ? 'selected' : '' }}>Expired</option>
                            <option value="cancelled" {{ ($subscription->status ?? '') == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-bold">Start Date</label>
                        <input type="date" name="start_date" id="start_date" class="form-control border-soft" value="{{ optional($subscription)->start_date ? $subscription->start_date->format('Y-m-d') : date('Y-m-d') }}">
                    </div>
                </div>

                <div class="row mb-4">
                    <div class="col-md-6" id="trial_date_group">
                        <label class="form-label fw-bold">Trial Ends At</label>
                        <input type="date" name="trial_ends_at" class="form-control border-soft" value="{{ optional($subscription)->trial_ends_at ? $subscription->trial_ends_at->format('Y-m-d') : '' }}">
                        <div class="form-text text-muted">Only applies if status is 'Free Trial'.</div>
                    </div>
                    <div class="col-md-6" id="end_date_group">
                        <label class="form-label fw-bold">Subscription Ends At</label>
                        <input type="date" name="end_date" class="form-control border-soft" value="{{ optional($subscription)->end_date ? $subscription->end_date->format('Y-m-d') : '' }}">
                        <div class="form-text text-muted">Subscription expiration date for 'Active' status.</div>
                    </div>
                </div>

                <div class="form-check form-switch mb-4">
                    <input class="form-check-input" type="checkbox" id="auto_calc_dates" checked>
                    <label class="form-check-label small text-muted" for="auto_calc_dates">
                        Automatically suggest dates based on status/start date
                    </label>
                </div>

                <hr class="my-4 opacity-10">

                <div class="d-flex justify-content-end">
                    <button type="submit" class="btn btn-teal px-4" style="background-color: #008080; color: white;">
                        <i class="fas fa-save me-1"></i> Update Subscription
                    </button>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm mt-4">
        <div class="card-header bg-light border-0 py-3">
            <h6 class="mb-0 fw-bold"><i class="fas fa-info-circle me-2 text-teal"></i>Subscription Logic Helper</h6>
        </div>
        <div class="card-body">
            <div class="small">
                <ul class="mb-0">
                    <li><strong>Free Trial</strong>: System is fully accessible until the 14-day period ends.</li>
                    <li><strong>Active</strong>: Business has paid. System is accessible until the 'End Date'.</li>
                    <li><strong>Expired</strong>: System is locked. Business must pay or be extended to regain access.</li>
                    <li><strong>Cancelled</strong>: Business has opted out. System is locked immediately.</li>
                </ul>
            </div>
        </div>
    </div>
</div>
</div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const statusSelect = document.getElementById('subscription_status');
        const startDateInput = document.getElementById('start_date');
        const trialDateInput = document.querySelector('input[name="trial_ends_at"]');
        const endDateInput = document.querySelector('input[name="end_date"]');
        const autoCalcToggle = document.getElementById('auto_calc_dates');

        function calculateEndDates() {
            if (!autoCalcToggle.checked) return;

            const startDateValue = startDateInput.value;
            if (!startDateValue) return;

            const startDate = new Date(startDateValue);
            const status = statusSelect.value;

            if (status === 'trial') {
                // Predict +14 days
                const trialEnd = new Date(startDate);
                trialEnd.setDate(startDate.getDate() + 14);
                trialDateInput.value = trialEnd.toISOString().split('T')[0];

                // Clear end_date for clarity
                endDateInput.value = '';
            } else if (status === 'active') {
                // Predict +30 days (1 month)
                const subEnd = new Date(startDate);
                subEnd.setDate(startDate.getDate() + 30);
                endDateInput.value = subEnd.toISOString().split('T')[0];

                // Clear trial date for clarity
                trialDateInput.value = '';
            }
        }

        statusSelect.addEventListener('change', calculateEndDates);
        startDateInput.addEventListener('change', calculateEndDates);

        // Initial calculation if editing and dates are empty
        if (!trialDateInput.value && !endDateInput.value) {
            calculateEndDates();
        }
    });
</script>
@endpush