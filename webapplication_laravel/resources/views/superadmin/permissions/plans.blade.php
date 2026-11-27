@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <h4 class="mb-0 text-white">Map Plans to Permission</h4>
            <a href="{{ route('superadmin.permissions.index') }}" class="btn btn-sm btn-light">Back to List</a>
        </div>
        <div class="card-body">
            <p class="text-muted">
                Permission: <strong>{{ $permission->label }}</strong> (<code>{{ $permission->name }}</code>)
            </p>

            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            <form action="{{ route('superadmin.permissions.plans.update', $permission) }}" method="POST" id="plans_form">
                @csrf

                <div class="card mb-4 border shadow-none">
                    <div class="card-header bg-light d-flex justify-content-between align-items-center">
                        <strong>Available SaaS Plans</strong>
                        <div class="form-check mb-0">
                            <input type="checkbox" class="form-check-input" id="select_all_plans">
                            <label class="form-check-label small" for="select_all_plans">Select All Plans</label>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="row">
                            @foreach($plans as $plan)
                            <div class="col-md-4 mb-3">
                                <div class="border rounded p-3 h-100 plan-item {{ in_array($plan->id, $assignedPlanIds) ? 'border-primary' : '' }}" style="{{ in_array($plan->id, $assignedPlanIds) ? 'border-color: #008080 !important; background-color: rgba(0, 128, 128, 0.05);' : '' }}">
                                    <div class="form-check">
                                        <input
                                            type="checkbox"
                                            name="plans[]"
                                            value="{{ $plan->id }}"
                                            class="form-check-input plan-checkbox"
                                            id="plan_{{ $plan->id }}"
                                            {{ in_array($plan->id, $assignedPlanIds) ? 'checked' : '' }}>
                                        <label class="form-check-label fw-bold" for="plan_{{ $plan->id }}">
                                            {{ $plan->name }}
                                        </label>
                                    </div>
                                    <div class="small text-muted mt-1">
                                        Price: {{ number_format($plan->price) }} TSH / {{ $plan->billing_cycle }}
                                    </div>
                                </div>
                            </div>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="mt-4">
                    <button type="submit" class="btn btn-primary btn-lg px-5">
                        Save Mapping
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectAll = document.getElementById('select_all_plans');
        const planCheckboxes = document.querySelectorAll('.plan-checkbox');

        if (selectAll) {
            selectAll.addEventListener('change', function() {
                planCheckboxes.forEach(cb => {
                    cb.checked = this.checked;
                    updateItemStyle(cb);
                });
            });
        }

        planCheckboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                updateItemStyle(this);
                updateSelectAll();
            });
        });

        function updateItemStyle(checkbox) {
            const item = checkbox.closest('.plan-item');
            if (checkbox.checked) {
                item.classList.add('border-primary');
                item.style.borderColor = '#008080';
                item.style.backgroundColor = 'rgba(0, 128, 128, 0.05)';
            } else {
                item.classList.remove('border-primary');
                item.style.borderColor = '';
                item.style.backgroundColor = '';
            }
        }

        function updateSelectAll() {
            const allChecked = Array.from(planCheckboxes).every(c => c.checked);
            if (selectAll) selectAll.checked = allChecked;
        }

        // Initial sync
        updateSelectAll();
    });
</script>
@endpush
</div>
</div>
</div>
@endsection