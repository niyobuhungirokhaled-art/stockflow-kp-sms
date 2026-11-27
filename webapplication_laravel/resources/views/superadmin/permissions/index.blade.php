@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <h4 class="mb-0 text-white">System Permissions</h4>
            <div class="d-flex gap-2">
                <a href="{{ route('superadmin.roles-permissions.index') }}" class="btn btn-sm btn-warning text-dark fw-bold">
                    <i class="fas fa-user-shield me-1"></i> Role Default Presets
                </a>
                <button type="button" class="btn btn-sm btn-info" data-bs-toggle="modal" data-bs-target="#assignAllModal">
                    <i class="fas fa-check-double me-1"></i> Assign All to Plan
                </button>
                <button type="button" class="btn btn-sm btn-light d-none" id="bulk_assign_btn" data-bs-toggle="modal" data-bs-target="#bulkAssignModal">
                    <i class="fas fa-layer-group me-1"></i> Bulk Assign
                </button>
                <a href="{{ route('superadmin.permissions.create') }}" class="btn btn-sm btn-light">
                    <i class="fas fa-plus me-1"></i> Add Permission
                </a>
            </div>
        </div>
        <div class="card-body">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th width="40" class="text-center">
                                <div class="form-check mb-0">
                                    <input type="checkbox" class="form-check-input" id="select_all_permissions">
                                </div>
                            </th>
                            <th>Module</th>
                            <th>Label</th>
                            <th>Name</th>
                            <th>Description</th>
                            <th>Assigned Plans</th>
                            <th>Status</th>
                            <th width="220" class="text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($permissions as $permission)
                        <tr>
                            <td class="text-center">
                                <div class="form-check mb-0">
                                    <input type="checkbox" name="permission_ids[]" value="{{ $permission->id }}" class="form-check-input permission-checkbox">
                                </div>
                            </td>
                            <td><span class="badge bg-soft-primary text-primary" style="background-color: rgba(0, 128, 128, 0.1); color: #008080;">{{ $permission->module ?: 'General' }}</span></td>
                            <td class="fw-bold">{{ $permission->label }}</td>
                            <td><code>{{ $permission->name }}</code></td>
                            <td class="small text-muted">{{ Str::limit($permission->description, 50) }}</td>
                            <td>
                                @forelse($permission->plans as $plan)
                                <span class="badge bg-soft-info text-info mb-1" style="background-color: rgba(13, 202, 240, 0.1); border: 1px solid rgba(13, 202, 240, 0.2);">
                                    {{ $plan->name }}
                                </span>
                                @empty
                                <span class="text-muted small">None</span>
                                @endforelse
                            </td>
                            <td>
                                @if($permission->is_active)
                                <span class="badge bg-success">Active</span>
                                @else
                                <span class="badge bg-secondary">Inactive</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <div class="btn-group btn-group-sm">
                                    <a href="{{ route('superadmin.permissions.plans.edit', $permission) }}" class="btn btn-sm btn-info" title="Map Plans">
                                        <i class="fas fa-layer-group"></i>
                                    </a>
                                    <a href="{{ route('superadmin.permissions.edit', $permission) }}" class="btn btn-sm btn-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('superadmin.permissions.destroy', $permission) }}" method="POST" class="d-inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger" title="Delete" onclick="return confirm('Delete this permission?')">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="8" class="text-center py-4">No permissions found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <!-- Bulk Form Moved Outside -->
            <form id="bulk_form" action="{{ route('superadmin.permissions.bulk-assign') }}" method="POST">
                @csrf
                <input type="hidden" name="plan_id" id="bulk_plan_id">
                <input type="hidden" name="action" id="bulk_action_val">
                <input type="hidden" name="assign_all" id="bulk_assign_all" value="0">
                <div id="bulk_ids_container"></div>
            </form>
        </div>
    </div>
</div>

<!-- Bulk Assign Modal -->
<div class="modal fade" id="bulkAssignModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Bulk Assign Permissions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Target Plan</label>
                    <select class="form-select" id="target_plan_id">
                        <option value="">-- Select Plan --</option>
                        @foreach($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label">Action</label>
                    <select class="form-select" id="target_action">
                        <option value="attach">Add Selected Permissions</option>
                        <option value="detach">Remove Selected Permissions</option>
                    </select>
                </div>
                <p class="text-muted small">
                    Selected <span id="selected_count">0</span> permissions will be updated for the chosen plan.
                </p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirm_bulk_assign">Apply Bulk Action</button>
            </div>
        </div>
    </div>
</div>

<!-- Assign All Modal -->
<div class="modal fade" id="assignAllModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Assign All Permissions</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info">
                    <i class="fas fa-info-circle me-2"></i> This will apply <strong>ALL</strong> active permissions in the system to the selected plan.
                </div>
                <div class="mb-3">
                    <label class="form-label">Target Plan</label>
                    <select class="form-select" id="all_target_plan_id">
                        <option value="">-- Select Plan --</option>
                        @foreach($plans as $plan)
                        <option value="{{ $plan->id }}">{{ $plan->name }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirm_assign_all">Assign ALL Now</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const selectAll = document.getElementById('select_all_permissions');
        const checkboxes = document.querySelectorAll('.permission-checkbox');
        const bulkBtn = document.getElementById('bulk_assign_btn');
        const selectedCount = document.getElementById('selected_count');
        const confirmBtn = document.getElementById('confirm_bulk_assign');
        const bulkForm = document.getElementById('bulk_form');
        const bulkIdsContainer = document.getElementById('bulk_ids_container');

        const updateBulkUI = () => {
            const count = document.querySelectorAll('.permission-checkbox:checked').length;
            if (count > 0) {
                bulkBtn.classList.remove('d-none');
            } else {
                bulkBtn.classList.add('d-none');
            }
            selectedCount.textContent = count;
        };

        if (selectAll) {
            selectAll.addEventListener('change', function() {
                checkboxes.forEach(cb => cb.checked = this.checked);
                updateBulkUI();
            });
        }

        checkboxes.forEach(cb => {
            cb.addEventListener('change', function() {
                updateBulkUI();
                const allChecked = Array.from(checkboxes).every(c => c.checked);
                if (selectAll) selectAll.checked = allChecked;
            });
        });

        confirmBtn.addEventListener('click', function() {
            const planId = document.getElementById('target_plan_id').value;
            const action = document.getElementById('target_action').value;

            if (!planId) {
                alert('Please select a target plan.');
                return;
            }

            // Clear previous IDs
            bulkIdsContainer.innerHTML = '';

            // Add selected IDs as hidden inputs
            const selectedChecked = document.querySelectorAll('.permission-checkbox:checked');
            selectedChecked.forEach(cb => {
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'permission_ids[]';
                input.value = cb.value;
                bulkIdsContainer.appendChild(input);
            });

            document.getElementById('bulk_plan_id').value = planId;
            document.getElementById('bulk_action_val').value = action;
            document.getElementById('bulk_assign_all').value = '0';
            bulkForm.submit();
        });

        const confirmAssignAll = document.getElementById('confirm_assign_all');
        if (confirmAssignAll) {
            confirmAssignAll.addEventListener('click', function() {
                const planId = document.getElementById('all_target_plan_id').value;
                if (!planId) {
                    alert('Please select a target plan.');
                    return;
                }
                
                document.getElementById('bulk_plan_id').value = planId;
                document.getElementById('bulk_action_val').value = 'attach';
                document.getElementById('bulk_assign_all').value = '1';
                bulkIdsContainer.innerHTML = '';
                bulkForm.submit();
            });
        }
    });
</script>
@endpush
@endsection