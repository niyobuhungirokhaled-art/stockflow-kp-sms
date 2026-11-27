@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card mb-4 border-0 shadow-sm">
        <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <div>
                <h4 class="mb-0 text-white">Plan Permissions: {{ $plan->name }}</h4>
                <p class="text-white-50 small mb-0">Map system features to the {{ $plan->name }} subscription tier.</p>
            </div>
            <a href="{{ route('superadmin.plans') }}" class="btn btn-sm btn-light">
                <i class="fas fa-arrow-left me-1"></i> Back to Plans
            </a>
        </div>
        <div class="card-body">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            <div class="row align-items-center mb-4">
                <div class="col-md-6">
                    <div class="input-group border rounded">
                        <span class="input-group-text bg-white border-0"><i class="fas fa-search text-muted"></i></span>
                        <input type="text" id="permission_search" class="form-control border-0 px-2" placeholder="Search permissions by label, name or module...">
                        <button class="btn btn-outline-secondary border-0" type="button" id="clear_search">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
                <div class="col-md-6 text-md-end mt-3 mt-md-0">
                    <div class="btn-group">
                        <button type="button" class="btn btn-outline-teal btn-sm" id="select_all_global">Select All</button>
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="deselect_all_global">Deselect All</button>
                    </div>
                </div>
            </div>

            <form action="{{ route('superadmin.plans.permissions.update', $plan) }}" method="POST" id="permissions_form">
                @csrf

                <div class="table-responsive rounded border shadow-none mb-4">
                    <table class="table table-hover align-middle mb-0" id="permissions_table">
                        <thead class="table-light sticky-top">
                            <tr>
                                <th width="100" class="ps-4">
                                    <div class="form-check mb-0">
                                        <input type="checkbox" class="form-check-input" id="bulk_header_checkbox">
                                        <label class="form-check-label small fw-bold">Map</label>
                                    </div>
                                </th>
                                <th width="200">Module</th>
                                <th>Permission Label</th>
                                <th>Developer Key</th>
                                <th>Description</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($permissions as $module => $items)
                            <tr class="module-header-row bg-light" data-module="{{ $module ?: 'general' }}">
                                <td class="ps-4">
                                    <div class="form-check mb-0">
                                        <input type="checkbox" class="form-check-input select-module" data-module="{{ $module ?: 'general' }}" id="mod_{{ Str::slug($module ?: 'general') }}">
                                        <label class="form-check-label small fw-bold text-teal" for="mod_{{ Str::slug($module ?: 'general') }}">GROUP</label>
                                    </div>
                                </td>
                                <td colspan="4">
                                    <span class="badge bg-teal" style="background-color: #008080;">{{ $module ?: 'General' }}</span>
                                    <span class="small text-muted ms-2">{{ count($items) }} permissions</span>
                                </td>
                            </tr>
                            @foreach($items as $permission)
                            <tr class="permission-row" data-module="{{ $module ?: 'general' }}" data-search="{{ strtolower($permission->label . ' ' . $permission->name . ' ' . $module) }}">
                                <td class="ps-4">
                                    <div class="form-check mb-0">
                                        <input
                                            type="checkbox"
                                            name="permissions[]"
                                            value="{{ $permission->id }}"
                                            class="form-check-input permission-checkbox"
                                            data-module="{{ $module ?: 'general' }}"
                                            {{ in_array($permission->id, $assignedPermissionIds) ? 'checked' : '' }}>
                                    </div>
                                </td>
                                <td><span class="text-muted small">{{ $module ?: 'General' }}</span></td>
                                <td class="fw-bold">{{ $permission->label }}</td>
                                <td><code>{{ $permission->name }}</code></td>
                                <td class="small text-muted">{{ $permission->description ?: '-' }}</td>
                            </tr>
                            @endforeach
                            @endforeach
                            <tr id="no_results" class="d-none">
                                <td colspan="5" class="text-center py-5 text-muted">No permissions matching your search.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div class="sticky-bottom bg-white p-3 border-top d-flex justify-content-between align-items-center shadow-lg rounded-top mx-0">
                    <div>
                        <span class="badge bg-primary me-2 shadow-sm" id="checked_counter">0</span>
                        <span class="text-muted small">permissions selected for this plan.</span>
                    </div>
                    <div>
                        <a href="{{ route('superadmin.plans') }}" class="btn btn-light me-2">Cancel</a>
                        <button type="submit" class="btn btn-teal px-5 shadow-sm" style="background-color: #008080; border-color: #008080; color: white;">
                            <i class="fas fa-save me-2"></i> Save Changes
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<style>
    .sticky-top {
        top: 0;
        z-index: 10;
    }

    .sticky-bottom {
        position: sticky;
        bottom: 0;
        z-index: 100;
        margin-top: 2rem;
    }

    .bg-light {
        background-color: #f8f9fa !important;
    }

    .btn-outline-teal {
        color: #008080;
        border-color: #008080;
    }

    .btn-outline-teal:hover {
        background-color: #008080;
        color: white;
    }

    .text-teal {
        color: #008080;
    }

    .module-header-row td {
        border-bottom: 2px solid #dee2e6;
    }

    .permission-row:hover {
        background-color: rgba(0, 128, 128, 0.03);
    }

    .avatar-60 {
        width: 60px;
        height: 60px;
        display: flex;
        align-items: center;
        justify-content: center;
    }

    .bg-soft-primary {
        background-color: rgba(0, 123, 255, 0.1);
    }
</style>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('permission_search');
        const clearSearch = document.getElementById('clear_search');
        const rows = document.querySelectorAll('.permission-row');
        const headerRows = document.querySelectorAll('.module-header-row');
        const noResults = document.getElementById('no_results');
        const checkboxes = document.querySelectorAll('.permission-checkbox');
        const moduleSelects = document.querySelectorAll('.select-module');
        const globalSelect = document.getElementById('select_all_global');
        const globalDeselect = document.getElementById('deselect_all_global');
        const headerCheckbox = document.getElementById('bulk_header_checkbox');
        const counter = document.getElementById('checked_counter');

        // Search Filter
        searchInput.addEventListener('input', function() {
            const query = this.value.toLowerCase();
            let hasAny = false;

            // Hide/Show rows
            rows.forEach(row => {
                const text = row.getAttribute('data-search');
                if (text.includes(query)) {
                    row.classList.remove('d-none');
                    hasAny = true;
                } else {
                    row.classList.add('d-none');
                }
            });

            // Hide/Show module headers based on visible rows
            headerRows.forEach(header => {
                const module = header.getAttribute('data-module');
                const visibleInModule = document.querySelector(`.permission-row[data-module="${module}"]:not(.d-none)`);
                if (visibleInModule) {
                    header.classList.remove('d-none');
                } else {
                    header.classList.add('d-none');
                }
            });

            noResults.classList.toggle('d-none', hasAny);
        });

        clearSearch.addEventListener('click', () => {
            searchInput.value = '';
            searchInput.dispatchEvent(new Event('input'));
        });

        // Bulk Selection
        globalSelect.addEventListener('click', () => {
            checkboxes.forEach(cb => cb.checked = true);
            updateStates();
        });

        globalDeselect.addEventListener('click', () => {
            checkboxes.forEach(cb => cb.checked = false);
            updateStates();
        });

        headerCheckbox.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateStates();
        });

        moduleSelects.forEach(ms => {
            ms.addEventListener('change', function() {
                const module = this.getAttribute('data-module');
                const moduleCheckboxes = document.querySelectorAll(`.permission-checkbox[data-module="${module}"]`);
                moduleCheckboxes.forEach(cb => cb.checked = this.checked);
                updateStates();
            });
        });

        checkboxes.forEach(cb => {
            cb.addEventListener('change', updateStates);
        });

        function updateStates() {
            // Update counter
            const checkedCount = document.querySelectorAll('.permission-checkbox:checked').length;
            counter.textContent = checkedCount;

            // Update module selects
            moduleSelects.forEach(ms => {
                const module = ms.getAttribute('data-module');
                const moduleCheckboxes = document.querySelectorAll(`.permission-checkbox[data-module="${module}"]`);
                const allChecked = Array.from(moduleCheckboxes).every(c => c.checked);
                const someChecked = Array.from(moduleCheckboxes).some(c => c.checked);

                ms.checked = allChecked;
                ms.indeterminate = someChecked && !allChecked;
            });

            // Update header checkbox
            const allCheckedGlobal = Array.from(checkboxes).every(c => c.checked);
            const someCheckedGlobal = Array.from(checkboxes).some(c => c.checked);
            headerCheckbox.checked = allCheckedGlobal;
            headerCheckbox.indeterminate = someCheckedGlobal && !allCheckedGlobal;
        }

        // Initial state
        updateStates();
    });
</script>
@endpush
@endsection