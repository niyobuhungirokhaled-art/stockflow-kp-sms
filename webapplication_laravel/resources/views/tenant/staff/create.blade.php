@extends('layouts.business')

@section('title', __('messages.new_staff'))

@section('content')
<div class="row justify-content-center">
    <div class="col-lg-12">
        <div class="card shadow-sm border-0 rounded-4">
            <div class="card-header bg-transparent py-4 border-0">
                <div class="d-flex align-items-center">
                    <a href="{{ route('tenant.staff.index') }}" class="btn btn-icon btn-soft-primary rounded-pill me-3">
                        <i class="fas fa-arrow-left"></i>
                    </a>
                    <div>
                        <h4 class="card-title fw-bold text-dark mb-0">{{ __('messages.new_staff') }}</h4>
                        <p class="text-muted small mb-0">{{ __('messages.add_staff') }}</p>
                    </div>
                </div>
            </div>
            <div class="card-body px-4 pb-4">
                <form action="{{ route('tenant.staff.store') }}" method="POST">
                    @csrf

                    <div class="row">
                        <div class="col-12 mb-3">
                            <label class="form-label fw-bold text-dark">{{ __('messages.role') }} <span class="text-danger">*</span></label>
                             @php
                                 $biz = auth()->user()->business;
                                 $isHotelBiz = $biz && $biz->isHotel();
                             @endphp
                             <select name="role" class="form-select rounded-3 @error('role') is-invalid @enderror" required>
                                 @if($isHotelBiz)
                                 <option value="receptionist" {{ old('role', 'receptionist') == 'receptionist' ? 'selected' : '' }}>Receptionist / Reception</option>
                                 <option value="manager" {{ old('role') == 'manager' ? 'selected' : '' }}>Hotel / Lodge Manager</option>
                                 <option value="housekeeper" {{ old('role') == 'housekeeper' ? 'selected' : '' }}>Housekeeper / Housekeeping</option>
                                 <option value="maintenance" {{ old('role') == 'maintenance' ? 'selected' : '' }}>Maintenance Staff</option>
                                 <option value="store_keeper" {{ old('role') == 'store_keeper' ? 'selected' : '' }}>Store Keeper / Inventory Manager</option>
                                 <option value="seller" {{ old('role') == 'seller' ? 'selected' : '' }}>Seller / POS Cashier</option>
                                 <option value="accountant" {{ old('role') == 'accountant' ? 'selected' : '' }}>Accountant</option>
                                 <option value="bartender" {{ old('role') == 'bartender' ? 'selected' : '' }}>Bartender</option>
                                 <option value="barmade" {{ old('role') == 'barmade' ? 'selected' : '' }}>Bar Attendant / Waitress</option>
                                 <option value="waiter" {{ old('role') == 'waiter' ? 'selected' : '' }}>Waiter / Server</option>
                                 <option value="technician" {{ old('role') == 'technician' ? 'selected' : '' }}>Technician</option>
                                 <option value="dj" {{ old('role') == 'dj' ? 'selected' : '' }}>DJ / Entertainment</option>
                                 <option value="bouncer" {{ old('role') == 'bouncer' ? 'selected' : '' }}>Bouncer / Security</option>
                                 @else
                                 <option value="seller" {{ old('role', 'seller') == 'seller' ? 'selected' : '' }}>{{ __('messages.seller') }}</option>
                                 <option value="manager" {{ old('role') == 'manager' ? 'selected' : '' }}>{{ __('messages.manager') }}</option>
                                 <option value="store_keeper" {{ old('role') == 'store_keeper' ? 'selected' : '' }}>{{ __('messages.store_keeper') }}</option>
                                 <option value="accountant" {{ old('role') == 'accountant' ? 'selected' : '' }}>{{ __('messages.accountant') }}</option>
                                 <option value="technician" {{ old('role') == 'technician' ? 'selected' : '' }}>Technician</option>
                                 @if(auth()->user()->business->category && auth()->user()->business->category->name === 'Bars and Lounge')
                                 <option value="barmade" {{ old('role') == 'barmade' ? 'selected' : '' }}>{{ __('messages.barmade') }}</option>
                                 <option value="waiter" {{ old('role') == 'waiter' ? 'selected' : '' }}>{{ __('messages.waiter') }}</option>
                                 <option value="bartender" {{ old('role') == 'bartender' ? 'selected' : '' }}>{{ __('messages.bartender') }}</option>
                                 <option value="dj" {{ old('role') == 'dj' ? 'selected' : '' }}>{{ __('messages.dj') }}</option>
                                 <option value="bouncer" {{ old('role') == 'bouncer' ? 'selected' : '' }}>{{ __('messages.bouncer') }}</option>
                                 @endif
                                 @endif
                             </select>
                            @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        @include('tenant.staff.partials.job-title')

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-dark">{{ __('messages.name') }} <span class="text-danger">*</span></label>
                            <input type="text" name="name" class="form-control rounded-3 @error('name') is-invalid @enderror" value="{{ old('name') }}" required placeholder="e.g. John Doe">
                            @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-dark">{{ __('messages.email_address') }} <span class="text-danger">*</span></label>
                            <input type="email" name="email" class="form-control rounded-3 @error('email') is-invalid @enderror" value="{{ old('email') }}" required placeholder="e.g. john@example.com">
                            @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-dark">{{ __('messages.phone_number') }}</label>
                            <input type="text" name="phone" class="form-control rounded-3 @error('phone') is-invalid @enderror" value="{{ old('phone') }}" placeholder="e.g. +255 712 345 678">
                            @error('phone')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-dark">{{ __('messages.branch') }} <span class="text-danger">*</span></label>
                            <select name="branch_id" class="form-select rounded-3 @error('branch_id') is-invalid @enderror" required>
                                <option value="">{{ __('messages.select_branch') }}</option>
                                @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            @error('branch_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            @include('tenant.staff.partials.managed-branches')
                        </div>

                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-dark">{{ __('messages.status') }} <span class="text-danger">*</span></label>
                            <select name="status" class="form-select rounded-3 @error('status') is-invalid @enderror" required>
                                <option value="active" {{ old('status') == 'active' ? 'selected' : '' }}>{{ __('messages.active_status') }}</option>
                                <option value="inactive" {{ old('status') == 'inactive' ? 'selected' : '' }}>{{ __('messages.inactive_status') }}</option>
                            </select>
                            @error('status')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-dark">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password" class="form-control rounded-3 @error('password') is-invalid @enderror" required>
                            @error('password')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label fw-bold text-dark">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation" class="form-control rounded-3" required>
                        </div>
                    </div>

                    <div id="permissions-section-wrapper">
                        <hr class="my-4">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                            <h5 class="mb-0 text-dark fw-bold">Permissions</h5>
                            <div class="form-check form-switch m-0">
                                <input class="form-check-input" type="checkbox" id="showAllModulesSwitch">
                                <label class="form-check-label small fw-semibold text-muted" for="showAllModulesSwitch">
                                    Show all permission modules (Customize)
                                </label>
                            </div>
                        </div>

                        @php
                            $initialRole = old('role', $isHotelBiz ? 'receptionist' : 'seller');
                            $initialDefaults = isset($roleDefaults[$initialRole]) ? $roleDefaults[$initialRole] : [];
                        @endphp

                        @foreach($permissions as $module => $items)
                        <div class="mb-4 permission-module-block" data-module="{{ strtolower($module) }}" data-always-visible="{{ $module === __('hr.employee_loans') ? 'true' : 'false' }}">
                            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 border-bottom pb-2">
                                <h6 class="text-primary fw-bold text-uppercase small mb-0">{{ $module }}</h6>
                                <div class="d-flex align-items-center gap-3">
                                    <small class="text-muted module-permission-count" aria-live="polite"></small>
                                    <div class="form-check form-switch mb-0">
                                        <input class="form-check-input module-master-switch" type="checkbox" id="module-master-{{ $loop->index }}">
                                        <label class="form-check-label small fw-semibold" for="module-master-{{ $loop->index }}">{{ __('messages.module_allow_all') }}<span class="visually-hidden">: {{ $module }}</span></label>
                                    </div>
                                </div>
                            </div>
                            <div class="row">
                                @foreach($items as $permission)
                                @php
                                    $isChecked = false;
                                    if (is_array(old('permissions'))) {
                                        $isChecked = in_array($permission->id, old('permissions'));
                                    } else {
                                        $isChecked = in_array($permission->id, $initialDefaults);
                                    }
                                @endphp
                                <div class="col-md-3 mb-2">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" name="permissions[]"
                                            value="{{ $permission->id }}"
                                            id="permission_{{ $permission->id }}"
                                            {{ $isChecked ? 'checked' : '' }}>
                                        <label class="form-check-label small" for="permission_{{ $permission->id }}">
                                            {{ array_key_exists($permission->name, \App\Services\Tenant\Hr\EmployeeLoanAccess::PERMISSIONS) ? __('hr.'.['view_employee_loans' => 'loan_perm_view', 'manage_employee_loans' => 'loan_perm_request', 'disburse_employee_loans' => 'loan_perm_approve', 'record_employee_loan_repayments' => 'loan_perm_repay'][$permission->name]) : $permission->label }}
                                        </label>
                                    </div>
                                </div>
                                @endforeach
                            </div>
                        </div>
                        @endforeach
                    </div>

                    <div class="text-end mt-4">
                        <button type="submit" class="btn btn-primary rounded-pill px-5 shadow-sm">
                            <i class="fas fa-save me-1"></i> {{ __('messages.save') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const roleSelect = document.querySelector('select[name="role"]');
    const permissionsWrapper = document.getElementById('permissions-section-wrapper');
    const showAllSwitch = document.getElementById('showAllModulesSwitch');
    const roleDefaults = @json($roleDefaults ?? []);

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

    const permissionSelector = 'input[name="permissions[]"]:not(:disabled)';

    function syncModuleSwitch(block) {
        const master = block.querySelector('.module-master-switch');
        if (!master) return;
        const permissions = Array.from(block.querySelectorAll(permissionSelector));
        const selected = permissions.filter(permission => permission.checked).length;
        master.checked = permissions.length > 0 && selected === permissions.length;
        master.indeterminate = selected > 0 && selected < permissions.length;
        master.disabled = permissions.length === 0;
        const count = block.querySelector('.module-permission-count');
        if (count) count.textContent = selected + ' / ' + permissions.length;
    }

    if (permissionsWrapper) {
        permissionsWrapper.addEventListener('change', function (event) {
            const block = event.target.closest('.permission-module-block');
            if (!block) return;
            if (event.target.matches('.module-master-switch')) {
                block.querySelectorAll(permissionSelector).forEach(permission => {
                    permission.checked = event.target.checked;
                });
            }
            if (event.target.matches('.module-master-switch') || event.target.matches(permissionSelector)) {
                syncModuleSwitch(block);
            }
        });
    }

    function applyRoleDefaultsAndToggle(applyDefaults = false) {
        if (!roleSelect || !permissionsWrapper) return;

        const selectedRole = roleSelect.value;
        const allowedModules = roleModuleMap[selectedRole];
        const showAll = showAllSwitch && showAllSwitch.checked;

        if (applyDefaults && roleDefaults[selectedRole]) {
            const defaultIds = roleDefaults[selectedRole].map(String);
            permissionsWrapper.querySelectorAll(permissionSelector).forEach(cb => {
                cb.checked = defaultIds.includes(cb.value);
            });
        }

        permissionsWrapper.querySelectorAll('.permission-module-block').forEach(block => {
            syncModuleSwitch(block);
            const mod = block.getAttribute('data-module');
            const hasChecked = Array.from(block.querySelectorAll(permissionSelector)).some(cb => cb.checked);
            const isAllowed = block.dataset.alwaysVisible === 'true' || showAll || allowedModules === null || !allowedModules || allowedModules.some(m => mod.startsWith(m) || mod.includes(m)) || hasChecked;
            if (isAllowed) {
                block.style.display = 'block';
            } else {
                block.style.display = 'none';
            }
        });
    }

    if (roleSelect) {
        roleSelect.addEventListener('change', function () {
            applyRoleDefaultsAndToggle(true);
        });
        applyRoleDefaultsAndToggle(false);
    }

    if (showAllSwitch) {
        showAllSwitch.addEventListener('change', function () {
            applyRoleDefaultsAndToggle(false);
        });
    }
});
</script>
@endsection
