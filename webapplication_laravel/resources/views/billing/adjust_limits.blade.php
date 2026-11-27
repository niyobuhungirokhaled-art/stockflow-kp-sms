@extends('layouts.business')

@section('title', 'Downgrade Adjustment')

@section('content')
<div class="container py-5">
    <div class="row justify-content-center">
        <div class="col-lg-8">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="card-header bg-primary text-white p-4 text-center">
                    <h3 class="fw-bold mb-1">Downgrade Adjustment</h3>
                    <p class="mb-0 opacity-75">Adjust your resources to fit the <strong>{{ $plan->name }}</strong> plan</p>
                </div>

                <form action="{{ route('billing.upgrade', $plan->id) }}" method="POST">
                    @csrf
                    <input type="hidden" name="confirmed_adjustment" value="1">
                    <input type="hidden" name="duration_months" value="{{ $request->months }}">
                    <input type="hidden" name="reference" value="{{ $request->reference }}">

                    <div class="card-body p-4">
                        {{-- Subscription Info --}}
                        <div class="alert alert-soft-info d-flex align-items-center mb-4 p-3 rounded-3 border-0">
                            <i class="fas fa-clock fs-4 me-3"></i>
                            <div>
                                <h6 class="mb-0 fw-bold">Current Subscription Status</h6>
                                <p class="small mb-0">Your current plan is active for <strong>{{ $daysRemaining }}</strong> more days. Downsizing will take effect upon approval.</p>
                            </div>
                        </div>

                        {{-- Branch Section --}}
                        @php
                        $excessBranches = $branches->count() - $plan->max_dukas;
                        @endphp
                        @if($excessBranches > 0)
                        <div class="mb-5">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold text-primary mb-0">
                                    <i class="fas fa-store me-2"></i>Select Branches to Inactivate
                                </h5>
                                <span class="badge bg-soft-danger text-danger rounded-pill px-3 py-2">
                                    Need to inactivate {{ $excessBranches }}
                                </span>
                            </div>
                            <p class="text-muted small mb-3">Please select the branches you wish to inactivate. You can re-activate them later by upgrading your plan.</p>

                            <div class="list-group list-group-flush border rounded-3 overflow-hidden">
                                @foreach($branches as $branch)
                                <label class="list-group-item list-group-item-action p-3 d-flex align-items-center">
                                    <input class="form-check-input me-3 branch-checkbox" type="checkbox" name="inactivate_branches[]" value="{{ $branch->id }}" data-limit="{{ $excessBranches }}">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 fw-bold">{{ $branch->name }}</h6>
                                        <small class="text-muted">{{ $branch->address ?? 'No Address' }}</small>
                                    </div>
                                    @if($branch->is_main)
                                    <span class="badge bg-soft-primary text-primary ms-2">MAIN</span>
                                    @endif
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        {{-- Staff Section --}}
                        @php
                        $excessStaff = $staff->count() - $plan->max_staff;
                        @endphp
                        @if($excessStaff > 0)
                        <div class="mb-4">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold text-primary mb-0">
                                    <i class="fas fa-users me-2"></i>Select Staff to Inactivate
                                </h5>
                                <span class="badge bg-soft-danger text-danger rounded-pill px-3 py-2">
                                    Need to inactivate {{ $excessStaff }}
                                </span>
                            </div>
                            <p class="text-muted small mb-3">Please select the staff accounts you wish to deactivate.</p>

                            <div class="list-group list-group-flush border rounded-3 overflow-hidden" style="max-height: 400px; overflow-y: auto;">
                                @foreach($staff as $user)
                                <label class="list-group-item list-group-item-action p-3 d-flex align-items-center">
                                    <input class="form-check-input me-3 staff-checkbox" type="checkbox" name="inactivate_staff[]" value="{{ $user->id }}" data-limit="{{ $excessStaff }}">
                                    <div class="flex-grow-1">
                                        <h6 class="mb-0 fw-bold">{{ $user->name }}</h6>
                                        <small class="text-muted">{{ $user->role }} - {{ $user->email }}</small>
                                    </div>
                                    <span class="badge bg-light text-muted ms-2">{{ $user->branch->name ?? 'No Branch' }}</span>
                                </label>
                                @endforeach
                            </div>
                        </div>
                        @endif

                        <div class="alert alert-warning border-0 small">
                            <i class="fas fa-info-circle me-2"></i>
                            <strong>Note:</strong> Selected resources will be inactivated automatically once the SuperAdmin approves your plan change.
                        </div>
                    </div>

                    <div class="card-footer bg-light p-4 d-flex justify-content-between">
                        <a href="{{ route('billing.plans') }}" class="btn btn-link text-muted fw-bold text-decoration-none">
                            <i class="fas fa-arrow-left me-2"></i>Back to Plans
                        </a>
                        <button type="submit" class="btn btn-primary px-5 rounded-pill shadow-sm" id="submitBtn" disabled>
                            Complete Downgrade Submission
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const branchCheckboxes = document.querySelectorAll('.branch-checkbox');
        const staffCheckboxes = document.querySelectorAll('.staff-checkbox');
        const submitBtn = document.getElementById('submitBtn');

        function checkValidation() {
            let branchesValid = true;
            let staffValid = true;

            const neededBranches = {
                {
                    $excessBranches > 0 ? $excessBranches : 0
                }
            };
            if (neededBranches > 0) {
                const selectedBranches = document.querySelectorAll('.branch-checkbox:checked').length;
                branchesValid = selectedBranches >= neededBranches;
            }

            const neededStaff = {
                {
                    $excessStaff > 0 ? $excessStaff : 0
                }
            };
            if (neededStaff > 0) {
                const selectedStaff = document.querySelectorAll('.staff-checkbox:checked').length;
                staffValid = selectedStaff >= neededStaff;
            }

            submitBtn.disabled = !(branchesValid && staffValid);
        }

        branchCheckboxes.forEach(cb => cb.addEventListener('change', checkValidation));
        staffCheckboxes.forEach(cb => cb.addEventListener('change', checkValidation));

        // Initial check
        checkValidation();
    });
</script>
@endpush
@endsection