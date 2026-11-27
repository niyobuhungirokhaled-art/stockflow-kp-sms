@extends('layouts.business')

@section('title', __('messages.edit_staff'))

@section('content')
    <div class="container-fluid py-4">
        <div class="row justify-content-center">
            <div class="col-12">

                <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                    <!-- Header -->
                    <div class="card-header border-0 bg-white py-4 px-4 px-md-5">
                        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3">
                            <div class="d-flex align-items-center">
                                <a href="{{ route('tenant.staff.index') }}"
                                    class="btn btn-light rounded-circle shadow-sm me-3 d-flex align-items-center justify-content-center"
                                    style="width: 46px; height: 46px;">
                                    <i class="fas fa-arrow-left text-primary"></i>
                                </a>

                                <div>
                                    <h3 class="mb-1 fw-bold text-dark">{{ __('messages.edit_staff') }}</h3>
                                    <p class="text-muted mb-0">
                                        {{ __('messages.update') }} <span
                                            class="fw-semibold text-dark">{{ $staff->name }}</span>
                                    </p>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap align-items-center gap-2">
                                @if($canManageStaffSalary ?? false)
                                    <a href="{{ $currentSalary
                                        ? route('tenant.hr.salaries.edit', $currentSalary)
                                        : route('tenant.hr.salaries.create', ['employee_id' => $staff->id]) }}"
                                       class="btn btn-outline-primary">
                                        <i class="bi bi-cash-coin me-1"></i>{{ $currentSalary ? __('hr.change_salary') : __('hr.set_salary') }}
                                    </a>
                                @elseif(($canViewStaffSalary ?? false) && $currentSalary)
                                    <a href="{{ route('tenant.hr.salaries.show', $currentSalary) }}" class="btn btn-outline-primary">
                                        <i class="bi bi-cash-stack me-1"></i>{{ __('hr.salary_details') }}
                                    </a>
                                @endif
                                <span class="badge rounded-pill px-3 py-2 {{ $staff->status === 'active' ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">
                                    <i class="fas {{ $staff->status === 'active' ? 'fa-check-circle' : 'fa-times-circle' }} me-1"></i>
                                    {{ $staff->status === 'active' ? __('messages.active_status') : __('messages.inactive_status') }}
                                </span>
                            </div>
                        </div>
                    </div>

                    <form action="{{ route('tenant.staff.update', $staff->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="card-body p-4 p-md-5 bg-light bg-opacity-25">

                            <!-- Basic Information -->
                            <div class="card border-0 shadow-sm rounded-4 mb-4">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center mb-4">
                                        <div class="icon-shape bg-primary bg-opacity-10 text-primary rounded-3 me-3 d-flex align-items-center justify-content-center"
                                            style="width: 46px; height: 46px;">
                                            <i class="fas fa-user-edit"></i>
                                        </div>
                                        <div>
                                            <h5 class="mb-1 fw-bold text-dark">Staff Information</h5>
                                            <p class="text-muted small mb-0">Update personal and work details</p>
                                        </div>
                                    </div>

                                    <div class="row g-4">
                                        <div class="col-12">
                                            <label class="form-label fw-semibold text-dark">
                                                {{ __('messages.role') }} <span class="text-danger">*</span>
                                            </label>
                                            @php
                                                $biz = auth()->user()->business;
                                                $isHotelBiz = $biz && $biz->isHotel();
                                            @endphp
                                            <select name="role"
                                                class="form-select form-select-lg rounded-3 @error('role') is-invalid @enderror"
                                                required>
                                                @if($isHotelBiz)
                                                <option value="receptionist" {{ old('role', $staff->role) == 'receptionist' ? 'selected' : '' }}>Receptionist / Reception</option>
                                                <option value="manager" {{ old('role', $staff->role) == 'manager' ? 'selected' : '' }}>Hotel / Lodge Manager</option>
                                                <option value="housekeeper" {{ old('role', $staff->role) == 'housekeeper' ? 'selected' : '' }}>Housekeeper / Housekeeping</option>
                                                <option value="maintenance" {{ old('role', $staff->role) == 'maintenance' ? 'selected' : '' }}>Maintenance Staff</option>
                                                <option value="store_keeper" {{ old('role', $staff->role) == 'store_keeper' ? 'selected' : '' }}>Store Keeper / Inventory Manager</option>
                                                <option value="seller" {{ old('role', $staff->role) == 'seller' ? 'selected' : '' }}>Seller / POS Cashier</option>
                                                <option value="accountant" {{ old('role', $staff->role) == 'accountant' ? 'selected' : '' }}>Accountant</option>
                                                <option value="bartender" {{ old('role', $staff->role) == 'bartender' ? 'selected' : '' }}>Bartender</option>
                                                <option value="barmade" {{ old('role', $staff->role) == 'barmade' ? 'selected' : '' }}>Bar Attendant / Waitress</option>
                                                <option value="waiter" {{ old('role', $staff->role) == 'waiter' ? 'selected' : '' }}>Waiter / Server</option>
                                                <option value="technician" {{ old('role', $staff->role) == 'technician' ? 'selected' : '' }}>Technician</option>
                                                <option value="dj" {{ old('role', $staff->role) == 'dj' ? 'selected' : '' }}>DJ / Entertainment</option>
                                                <option value="bouncer" {{ old('role', $staff->role) == 'bouncer' ? 'selected' : '' }}>Bouncer / Security</option>
                                                @else
                                                <option value="seller"
                                                    {{ old('role', $staff->role) == 'seller' ? 'selected' : '' }}>
                                                    {{ __('messages.seller') }}
                                                </option>
                                                <option value="manager"
                                                    {{ old('role', $staff->role) == 'manager' ? 'selected' : '' }}>
                                                    {{ __('messages.manager') }}
                                                </option>
                                                <option value="store_keeper"
                                                    {{ old('role', $staff->role) == 'store_keeper' ? 'selected' : '' }}>
                                                    {{ __('messages.store_keeper') }}
                                                </option>
                                                <option value="accountant"
                                                    {{ old('role', $staff->role) == 'accountant' ? 'selected' : '' }}>
                                                    {{ __('messages.accountant') }}
                                                </option>
                                                <option value="technician"
                                                    {{ old('role', $staff->role) == 'technician' ? 'selected' : '' }}>
                                                    Technician
                                                </option>
                                                @if(auth()->user()->business->category && auth()->user()->business->category->name === 'Bars and Lounge')
                                                <option value="barmade" {{ old('role', $staff->role) == 'barmade' ? 'selected' : '' }}>{{ __('messages.barmade') }}</option>
                                                <option value="waiter" {{ old('role', $staff->role) == 'waiter' ? 'selected' : '' }}>{{ __('messages.waiter') }}</option>
                                                <option value="bartender" {{ old('role', $staff->role) == 'bartender' ? 'selected' : '' }}>{{ __('messages.bartender') }}</option>
                                                <option value="dj" {{ old('role', $staff->role) == 'dj' ? 'selected' : '' }}>{{ __('messages.dj') }}</option>
                                                <option value="bouncer" {{ old('role', $staff->role) == 'bouncer' ? 'selected' : '' }}>{{ __('messages.bouncer') }}</option>
                                                @endif
                                                @endif
                                            </select>
                                            @error('role')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                        @include('tenant.staff.partials.job-title')

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold text-dark">
                                                {{ __('messages.name') }} <span class="text-danger">*</span>
                                            </label>
                                            <input type="text" name="name"
                                                class="form-control form-control-lg rounded-3 @error('name') is-invalid @enderror"
                                                value="{{ old('name', $staff->name) }}" placeholder="Enter full name"
                                                required>
                                            @error('name')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold text-dark">
                                                {{ __('messages.email_address') }} <span class="text-danger">*</span>
                                            </label>
                                            <input type="email" name="email"
                                                class="form-control form-control-lg rounded-3 @error('email') is-invalid @enderror"
                                                value="{{ old('email', $staff->email) }}" placeholder="Enter email address"
                                                required>
                                            @error('email')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold text-dark">
                                                {{ __('messages.phone_number') }}
                                            </label>
                                            <input type="text" name="phone"
                                                class="form-control form-control-lg rounded-3 @error('phone') is-invalid @enderror"
                                                value="{{ old('phone', $staff->phone) }}" placeholder="Enter phone number">
                                            @error('phone')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold text-dark">
                                                {{ __('messages.branch') }} <span class="text-danger">*</span>
                                            </label>
                                            <select name="branch_id"
                                                class="form-select form-select-lg rounded-3 @error('branch_id') is-invalid @enderror"
                                                required>
                                                <option value="">{{ __('messages.select_branch') }}</option>
                                                @foreach ($branches as $branch)
                                                    <option value="{{ $branch->id }}"
                                                        {{ old('branch_id', $staff->getRawOriginal('branch_id')) == $branch->id ? 'selected' : '' }}>
                                                        {{ $branch->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                            @error('branch_id')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                            @include('tenant.staff.partials.managed-branches')
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold text-dark">
                                                {{ __('messages.status') }} <span class="text-danger">*</span>
                                            </label>
                                            <select name="status"
                                                class="form-select form-select-lg rounded-3 @error('status') is-invalid @enderror"
                                                required>
                                                <option value="active"
                                                    {{ old('status', $staff->status) == 'active' ? 'selected' : '' }}>
                                                    {{ __('messages.active_status') }}
                                                </option>
                                                <option value="inactive"
                                                    {{ old('status', $staff->status) == 'inactive' ? 'selected' : '' }}>
                                                    {{ __('messages.inactive_status') }}
                                                </option>
                                            </select>
                                            @error('status')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Security -->
                            <div class="card border-0 shadow-sm rounded-4 mb-4">
                                <div class="card-body p-4">
                                    <div class="d-flex align-items-center mb-4">
                                        <div class="icon-shape bg-warning bg-opacity-10 text-warning rounded-3 me-3 d-flex align-items-center justify-content-center"
                                            style="width: 46px; height: 46px;">
                                            <i class="fas fa-lock"></i>
                                        </div>
                                        <div>
                                            <h5 class="mb-1 fw-bold text-dark">Security</h5>
                                            <p class="text-muted small mb-0">Leave blank if you do not want to change
                                                password</p>
                                        </div>
                                    </div>

                                    <div class="row g-4">
                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold text-dark">Password</label>
                                            <input type="password" name="password" autocomplete="new-password"
                                                class="form-control form-control-lg rounded-3 @error('password') is-invalid @enderror"
                                                placeholder="New password">
                                            @error('password')
                                                <div class="invalid-feedback">{{ $message }}</div>
                                            @enderror
                                        </div>

                                        <div class="col-md-6">
                                            <label class="form-label fw-semibold text-dark">Confirm Password</label>
                                            <input type="password" name="password_confirmation" autocomplete="new-password"
                                                class="form-control form-control-lg rounded-3"
                                                placeholder="Confirm new password">
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Permissions -->
                            <div id="permissions-section-wrapper">
                                <div class="card border-0 shadow-sm rounded-4">
                                    <div class="card-body p-4">
                                        <div
                                            class="d-flex flex-column flex-md-row justify-content-between align-items-md-center mb-4 gap-3">
                                            <div class="d-flex align-items-center">
                                                <div class="icon-shape bg-success bg-opacity-10 text-success rounded-3 me-3 d-flex align-items-center justify-content-center"
                                                    style="width: 46px; height: 46px;">
                                                    <i class="fas fa-user-shield"></i>
                                                </div>
                                                <div>
                                                    <h5 class="mb-1 fw-bold text-dark">Permissions</h5>
                                                    <p class="text-muted small mb-0">Assign access rights for this staff member
                                                    </p>
                                                </div>
                                            </div>

                                            <div class="d-flex align-items-center gap-2">
                                                <div class="form-check form-switch me-2 mb-0">
                                                    <input class="form-check-input" type="checkbox" id="showAllModulesSwitch">
                                                    <label class="form-check-label small fw-semibold text-muted" for="showAllModulesSwitch">
                                                        Show all modules
                                                    </label>
                                                </div>
                                                <button type="button"
                                                    class="btn btn-outline-primary rounded-pill px-3 btn-sm"
                                                    onclick="toggleAllPermissions(true)">
                                                    Select All
                                                </button>
                                                <button type="button"
                                                    class="btn btn-outline-secondary rounded-pill px-3 btn-sm"
                                                    onclick="toggleAllPermissions(false)">
                                                    Clear All
                                                </button>
                                            </div>
                                        </div>

                                        @foreach ($permissions as $module => $items)
                                            <div class="permission-module permission-module-block border rounded-4 p-3 p-md-4 mb-4 bg-white" data-module="{{ strtolower($module) }}" data-always-visible="{{ $module === __('hr.employee_loans') ? 'true' : 'false' }}">
                                                <div
                                                    class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                                                    <h6 class="mb-0 fw-bold text-uppercase text-primary">
                                                        <i class="fas fa-folder-open me-2"></i>{{ $module }}
                                                    </h6>
                                                    <div class="d-flex align-items-center gap-3">
                                                        <small class="text-muted module-permission-count" aria-live="polite"></small>
                                                        <div class="form-check form-switch mb-0">
                                                            <input class="form-check-input module-master-switch" type="checkbox" id="module-master-edit-{{ $loop->index }}">
                                                            <label class="form-check-label small fw-semibold" for="module-master-edit-{{ $loop->index }}">{{ __('messages.module_allow_all') }}<span class="visually-hidden">: {{ $module }}</span></label>
                                                        </div>
                                                    </div>
                                                </div>

                                                <div class="row g-3 module-group-{{ \Str::slug($module, '_') }}">
                                                    @foreach ($items as $permission)
                                                        <div class="col-md-6 col-xl-3">
                                                            <div
                                                                class="border rounded-4 px-3 py-3 h-100 permission-item bg-light bg-opacity-50">
                                                                <div class="form-check form-switch m-0">
                                                                    <input class="form-check-input permission-checkbox"
                                                                        type="checkbox" name="permissions[]"
                                                                        value="{{ $permission->id }}"
                                                                        id="permission_{{ $permission->id }}"
                                                                        {{ (is_array(old('permissions')) ? in_array($permission->id, old('permissions')) : $staff->permissions->contains($permission->id)) ? 'checked' : '' }}>

                                                                    <label class="form-check-label ms-2 w-100"
                                                                        for="permission_{{ $permission->id }}">
                                                                        <span class="fw-semibold text-dark d-block">
                                                                            {{ array_key_exists($permission->name, \App\Services\Tenant\Hr\EmployeeLoanAccess::PERMISSIONS) ? __('hr.'.['view_employee_loans' => 'loan_perm_view', 'manage_employee_loans' => 'loan_perm_request', 'disburse_employee_loans' => 'loan_perm_approve', 'record_employee_loan_repayments' => 'loan_perm_repay'][$permission->name]) : $permission->label }}
                                                                        </span>
                                                                    </label>
                                                                </div>
                                                            </div>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>

                            <!-- Actions -->
                            <div
                                class="d-flex flex-column flex-md-row justify-content-between align-items-center mt-4 gap-3">
                                <a href="{{ route('tenant.staff.index') }}"
                                    class="btn btn-light border rounded-pill px-4">
                                    <i class="fas fa-times me-2"></i>Cancel
                                </a>

                                <button type="submit" class="btn btn-primary rounded-pill px-5 py-2 shadow-sm">
                                    <i class="fas fa-save me-2"></i>{{ __('messages.update') }}
                                </button>
                            </div>
                        </div>
                    </form>
                </div>

            </div>
        </div>
    </div>

    <style>
        .form-control,
        .form-select {
            border: 1px solid #e5e7eb;
            box-shadow: none !important;
            transition: all 0.2s ease-in-out;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: #3b82f6;
            box-shadow: 0 0 0 0.2rem rgba(59, 130, 246, 0.12) !important;
        }

        .permission-item {
            transition: all 0.2s ease;
        }

        .permission-item:hover {
            transform: translateY(-2px);
            box-shadow: 0 0.5rem 1rem rgba(0, 0, 0, .06);
            background: #fff !important;
        }

        html[data-bs-theme="dark"] .permission-item:hover {
            background: #1e293b !important;
        }

        html[data-bs-theme="dark"] .permission-module {
            background: #0e172e !important;
            border-color: #1e293b !important;
        }

        html[data-bs-theme="dark"] .permission-item {
            background: rgba(30, 41, 59, 0.5) !important;
            border-color: #1e293b !important;
        }

        .card {
            transition: all 0.2s ease;
        }
    </style>

    <script>
        function syncModulePermissionSwitch(block) {
            const master = block.querySelector('.module-master-switch');
            if (!master) return;
            const permissions = Array.from(block.querySelectorAll('.permission-checkbox:not(:disabled)'));
            const selected = permissions.filter(permission => permission.checked).length;
            master.checked = permissions.length > 0 && selected === permissions.length;
            master.indeterminate = selected > 0 && selected < permissions.length;
            master.disabled = permissions.length === 0;
            const count = block.querySelector('.module-permission-count');
            if (count) count.textContent = selected + ' / ' + permissions.length;
        }

        function toggleAllPermissions(state) {
            document.querySelectorAll('.permission-checkbox').forEach(function(checkbox) {
                checkbox.checked = state;
            });
            document.querySelectorAll('.permission-module-block').forEach(syncModulePermissionSwitch);
        }

        document.addEventListener('DOMContentLoaded', function () {
            const roleSelect = document.querySelector('select[name="role"]');
            const permissionsWrapper = document.getElementById('permissions-section-wrapper');
            const showAllSwitch = document.getElementById('showAllModulesSwitch');
            const roleDefaults = @json($roleDefaults ?? []);

            if (permissionsWrapper) {
                permissionsWrapper.addEventListener('change', function (event) {
                    const block = event.target.closest('.permission-module-block');
                    if (!block) return;
                    if (event.target.matches('.module-master-switch')) {
                        block.querySelectorAll('.permission-checkbox:not(:disabled)').forEach(permission => {
                            permission.checked = event.target.checked;
                        });
                    }
                    if (event.target.matches('.module-master-switch') || event.target.matches('.permission-checkbox')) {
                        syncModulePermissionSwitch(block);
                    }
                });
            }

            const roleModuleMap = {
                'receptionist': ['hotel', 'dashboard', 'reports', 'sales', 'crm'],
                'housekeeper': ['hotel', 'dashboard'],
                'maintenance': ['hotel', 'dashboard'],
                'technician': ['hotel', 'dashboard', 'services'],
                'seller': ['hotel', 'sales', 'purchases', 'products', 'inventory', 'crm', 'dashboard', 'reports'],
                'bartender': ['hotel', 'sales', 'products', 'inventory', 'dashboard'],
                'barmade': ['hotel', 'sales', 'products', 'inventory', 'dashboard'],
                'waiter': ['hotel', 'sales', 'products', 'dashboard'],
                'store_keeper': ['hotel', 'products', 'inventory', 'purchases', 'crm', 'dashboard', 'reports'],
                'accountant': ['hotel', 'finance', 'accounting', 'hr', 'reports', 'sales', 'purchases', 'dashboard'],
                'dj': ['dashboard'],
                'bouncer': ['dashboard'],
                'manager': null
            };

            function togglePermissionsVisibility(applyDefaults = false) {
                if (!roleSelect || !permissionsWrapper) return;

                const selectedRole = roleSelect.value;
                const allowedModules = roleModuleMap[selectedRole];
                const showAll = showAllSwitch && showAllSwitch.checked;

                if (applyDefaults && roleDefaults[selectedRole]) {
                    const defaultIds = roleDefaults[selectedRole].map(String);
                    permissionsWrapper.querySelectorAll('.permission-checkbox').forEach(cb => {
                        cb.checked = defaultIds.includes(cb.value);
                    });
                }

                permissionsWrapper.querySelectorAll('.permission-module-block').forEach(block => {
                    syncModulePermissionSwitch(block);
                    const mod = block.getAttribute('data-module');
                    const hasChecked = Array.from(block.querySelectorAll('.permission-checkbox')).some(cb => cb.checked);
                    const isAllowed = block.dataset.alwaysVisible === 'true' || showAll || allowedModules === null || !allowedModules || allowedModules.some(m => mod.startsWith(m) || mod.includes(m)) || hasChecked;
                    if (isAllowed) {
                        block.style.display = 'block';
                    } else {
                        block.style.display = 'none';
                    }
                });
            }

            if (roleSelect) {
                roleSelect.addEventListener('change', function() {
                    togglePermissionsVisibility(true);
                });
                togglePermissionsVisibility(false);
            }

            if (showAllSwitch) {
                showAllSwitch.addEventListener('change', function() {
                    togglePermissionsVisibility(false);
                });
            }
        });
    </script>
@endsection
