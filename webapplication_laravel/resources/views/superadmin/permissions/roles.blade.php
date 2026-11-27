@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <div>
                <h4 class="mb-0 text-white"><i class="fas fa-user-shield me-2"></i>Role Default Permission Matrix</h4>
                <p class="mb-0 text-white-50 small">Define default permission templates per role. When a tenant selects a role, these permissions auto-select automatically.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('superadmin.permissions.index') }}" class="btn btn-sm btn-light">
                    <i class="fas fa-list me-1"></i> Permissions List
                </a>
            </div>
        </div>
        <div class="card-body">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="fas fa-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            <form action="{{ route('superadmin.roles-permissions.update') }}" method="POST">
                @csrf

                <div class="table-responsive" style="max-height: 75vh; overflow-y: auto;">
                    <table class="table table-bordered table-hover align-middle">
                        <thead class="table-light sticky-top" style="z-index: 10;">
                            <tr>
                                <th style="min-width: 250px;">Module & Permission</th>
                                @foreach($roles as $roleKey => $roleName)
                                <th class="text-center" style="min-width: 140px;">
                                    <div class="fw-bold text-dark">{{ $roleName }}</div>
                                    <code class="small text-muted d-block">{{ $roleKey }}</code>
                                    <div class="mt-2">
                                        <button type="button" class="btn btn-xs btn-outline-primary py-0 px-2 select-all-role-btn" data-role="{{ $roleKey }}">Select All</button>
                                    </div>
                                </th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($permissions as $module => $items)
                            <tr class="table-secondary">
                                <td colspan="{{ count($roles) + 1 }}" class="fw-bold text-uppercase small text-dark py-2">
                                    <i class="fas fa-folder-open me-1 text-primary"></i> Module: {{ $module }}
                                </td>
                            </tr>
                            @foreach($items as $permission)
                            <tr>
                                <td>
                                    <span class="fw-semibold text-dark">{{ $permission->label }}</span>
                                    <code class="small text-muted d-block">{{ $permission->name }}</code>
                                </td>
                                @foreach($roles as $roleKey => $roleName)
                                @php
                                    $isAssigned = isset($roleDefaults[$roleKey]) && $roleDefaults[$roleKey]->contains('permission_id', $permission->id);
                                @endphp
                                <td class="text-center">
                                    <div class="form-check form-switch d-inline-block mb-0">
                                        <input class="form-check-input role-perm-checkbox role-{{ $roleKey }}" 
                                               type="checkbox" 
                                               name="matrix[{{ $roleKey }}][]" 
                                               value="{{ $permission->id }}"
                                               {{ $isAssigned ? 'checked' : '' }}>
                                    </div>
                                </td>
                                @endforeach
                            </tr>
                            @endforeach
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="text-end mt-4">
                    <button type="submit" class="btn btn-success rounded-pill px-5 shadow-sm">
                        <i class="fas fa-save me-1"></i> Save Default Role Permissions
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    document.querySelectorAll('.select-all-role-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const role = this.getAttribute('data-role');
            const checkboxes = document.querySelectorAll('.role-' + role);
            const allChecked = Array.from(checkboxes).every(cb => cb.checked);
            
            checkboxes.forEach(cb => {
                cb.checked = !allChecked;
            });

            this.textContent = allChecked ? 'Select All' : 'Deselect All';
        });
    });
});
</script>
@endsection
