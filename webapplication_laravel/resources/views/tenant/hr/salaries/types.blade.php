@extends('layouts.business')

@section('title', __('hr.salary_types'))

@section('content')
@php
    $totalTypes = $types->count();
    $additionsCount = $types->where('kind', 'addition')->count();
    $deductionsCount = $types->where('kind', 'deduction')->count();
    $activeCount = $types->where('is_active', true)->count();
@endphp
<div class="container-fluid py-3 py-md-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
            <i class="bi bi-check-circle-fill me-1"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('hr.close_alert') }}"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 shadow-sm" role="alert">
            <ul class="mb-0 ps-3">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
        </div>
    @endif

    <!-- Header -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <a href="{{ route('tenant.hr.salaries.index') }}" class="small text-decoration-none">
                <i class="bi bi-arrow-left me-1"></i>{{ __('hr.salary_directory') }}
            </a>
            <h1 class="h3 fw-bold mt-2 mb-1">{{ __('hr.salary_types') }}</h1>
            <p class="text-body-secondary mb-0">{{ __('hr.salary_types_description') }}</p>
        </div>
    </div>

    <!-- Summary KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.salary_types') }}</div>
                    <div class="h4 fw-bold mb-0 mt-1">{{ $totalTypes }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.salary_type_addition') }}</div>
                    <div class="h4 fw-bold text-success mb-0 mt-1">{{ $additionsCount }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('hr.salary_type_deduction') }}</div>
                    <div class="h4 fw-bold text-danger mb-0 mt-1">{{ $deductionsCount }}</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card border shadow-sm rounded-3 h-100">
                <div class="card-body py-3">
                    <div class="small text-body-secondary">{{ __('messages.active_status') }}</div>
                    <div class="h4 fw-bold text-primary mb-0 mt-1">{{ $activeCount }}</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Create Salary Type Form -->
    <div class="card border shadow-sm rounded-4 mb-4">
        <div class="card-header bg-body py-3">
            <h2 class="h6 fw-bold mb-0"><i class="bi bi-plus-circle me-1 text-primary"></i>{{ __('hr.add_salary_type') }}</h2>
        </div>
        <div class="card-body">
            <form method="POST" action="{{ route('tenant.hr.salaries.types.store') }}" class="row g-3 align-items-end">
                @csrf
                <div class="col-12 col-md-4">
                    <label for="type-name" class="form-label small fw-semibold">{{ __('hr.salary_type_name') }}</label>
                    <input id="type-name" name="name" class="form-control" maxlength="100" value="{{ old('name') }}" placeholder="e.g. Meal Allowance, NHIF, NSSF" required>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <label for="type-kind" class="form-label small fw-semibold">{{ __('hr.salary_type_category') }}</label>
                    <select id="type-kind" name="kind" class="form-select" required>
                        <option value="addition" @selected(old('kind') === 'addition')>{{ __('hr.salary_type_addition') }}</option>
                        <option value="deduction" @selected(old('kind') === 'deduction')>{{ __('hr.salary_type_deduction') }}</option>
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-md-3">
                    <label for="type-branch" class="form-label small fw-semibold">{{ __('hr.salary_type_scope') }}</label>
                    <select id="type-branch" name="branch_id" class="form-select" @required(!$canCreateCompanyType)>
                        @if($canCreateCompanyType)
                            <option value="">{{ __('hr.company_wide') }}</option>
                        @endif
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) old('branch_id') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-md-2 d-grid">
                    <button class="btn btn-primary" type="submit">
                        <i class="bi bi-plus-lg me-1"></i>{{ __('hr.add_salary_type') }}
                    </button>
                </div>
                @if($canCreateCompanyType)
                    <div class="col-12 mt-1">
                        <div class="form-text">{{ __('hr.salary_type_scope_note') }}</div>
                    </div>
                @endif
            </form>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="card border shadow-sm rounded-3 mb-3">
        <div class="card-body py-2 px-3">
            <form method="GET" action="{{ route('tenant.hr.salaries.types.index') }}" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
                    <label class="form-label small mb-1 text-body-secondary">{{ __('hr.salary_type_name') }}</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" class="form-control form-control-sm" placeholder="{{ __('hr.salary_type_name') }}...">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1 text-body-secondary">{{ __('hr.salary_type_category') }}</label>
                    <select name="kind" class="form-select form-select-sm">
                        <option value="">{{ __('hr.all_statuses') }}</option>
                        <option value="addition" @selected(($filters['kind'] ?? '') === 'addition')>{{ __('hr.salary_type_addition') }}</option>
                        <option value="deduction" @selected(($filters['kind'] ?? '') === 'deduction')>{{ __('hr.salary_type_deduction') }}</option>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1 text-body-secondary">{{ __('hr.salary_type_scope') }}</label>
                    <select name="branch_id" class="form-select form-select-sm">
                        <option value="">{{ __('hr.all_branches') }}</option>
                        @if($canCreateCompanyType)
                            <option value="company" @selected(($filters['branch_id'] ?? '') === 'company')>{{ __('hr.company_wide') }}</option>
                        @endif
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((string) ($filters['branch_id'] ?? '') === (string) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small mb-1 text-body-secondary">{{ __('hr.salary_status') }}</label>
                    <select name="status" class="form-select form-select-sm">
                        <option value="">{{ __('hr.all_statuses') }}</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('messages.active_status') }}</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('messages.inactive_status') }}</option>
                    </select>
                </div>
                <div class="col-6 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-outline-primary btn-sm flex-grow-1">
                        <i class="bi bi-funnel me-1"></i>{{ __('hr.apply') }}
                    </button>
                    @if(!empty($filters['search']) || !empty($filters['kind']) || !empty($filters['branch_id']) || !empty($filters['status']))
                        <a href="{{ route('tenant.hr.salaries.types.index') }}" class="btn btn-outline-secondary btn-sm">
                            {{ __('hr.reset') }}
                        </a>
                    @endif
                </div>
            </form>
        </div>
    </div>

    <!-- Salary Types List -->
    <div class="card border shadow-sm rounded-4 overflow-hidden">
        <div class="card-header bg-body py-3 d-flex justify-content-between align-items-center">
            <h2 class="h6 fw-bold mb-0">{{ __('hr.salary_types') }}</h2>
            <span class="badge bg-secondary-subtle text-secondary">{{ $totalTypes }}</span>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="px-3">{{ __('hr.salary_type_name') }}</th>
                        <th>{{ __('hr.salary_type_category') }}</th>
                        <th>{{ __('hr.salary_type_scope') }}</th>
                        <th class="text-center">{{ __('hr.salary_type_used_in') }}</th>
                        <th>{{ __('hr.salary_status') }}</th>
                        <th class="text-end px-3">{{ __('messages.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($types as $type)
                        @php
                            $canEditType = $canCreateCompanyType || $type->branch_id !== null;
                        @endphp
                        <tr>
                            <td class="px-3 fw-semibold">{{ $type->name }}</td>
                            <td>
                                @if($type->kind === 'addition')
                                    <span class="badge bg-success-subtle text-success">
                                        <i class="bi bi-plus-circle me-1"></i>{{ __('hr.salary_type_addition') }}
                                    </span>
                                @else
                                    <span class="badge bg-danger-subtle text-danger">
                                        <i class="bi bi-dash-circle me-1"></i>{{ __('hr.salary_type_deduction') }}
                                    </span>
                                @endif
                            </td>
                            <td>
                                @if($type->branch)
                                    <span class="badge bg-light text-dark border">{{ $type->branch->name }}</span>
                                @else
                                    <span class="badge bg-primary-subtle text-primary">{{ __('hr.company_wide') }}</span>
                                @endif
                            </td>
                            <td class="text-center">
                                <span class="badge bg-secondary-subtle text-secondary">{{ (int) ($type->salary_items_count ?? 0) }}</span>
                            </td>
                            <td>
                                @if($type->is_active)
                                    <span class="badge bg-success-subtle text-success">{{ __('messages.active_status') }}</span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary">{{ __('messages.inactive_status') }}</span>
                                @endif
                            </td>
                            <td class="text-end px-3">
                                @if($canEditType)
                                    <div class="d-inline-flex gap-1 align-items-center">
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#editSalaryTypeModal-{{ $type->id }}">
                                            <i class="bi bi-pencil-square me-1"></i>{{ __('hr.edit_salary_type') }}
                                        </button>
                                        <form method="POST" action="{{ route('tenant.hr.salaries.types.destroy', $type) }}" class="d-inline" onsubmit="return confirm(@js(__('hr.salary_type_delete_confirm', ['name' => $type->name])));">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="{{ __('hr.delete_salary_type') }}">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </div>
                                @else
                                    <span class="text-body-secondary small">{{ __('hr.read_only') }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="text-center text-body-secondary py-5">{{ __('hr.no_salary_types') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Edit Modals -->
@foreach($types as $type)
    @if($canCreateCompanyType || $type->branch_id !== null)
        <div class="modal fade" id="editSalaryTypeModal-{{ $type->id }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content rounded-4 border-0 shadow">
                    <form method="POST" action="{{ route('tenant.hr.salaries.types.update', $type) }}">
                        @csrf
                        @method('PUT')
                        <div class="modal-header">
                            <h5 class="modal-title fw-bold">{{ __('hr.edit_salary_type') }} — {{ $type->name }}</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('hr.close_alert') }}"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">{{ __('hr.salary_type_name') }}</label>
                                <input type="text" name="name" class="form-control" maxlength="100" value="{{ $type->name }}" required>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">{{ __('hr.salary_type_category') }}</label>
                                <select name="kind" class="form-select" required>
                                    <option value="addition" @selected($type->kind === 'addition')>{{ __('hr.salary_type_addition') }}</option>
                                    <option value="deduction" @selected($type->kind === 'deduction')>{{ __('hr.salary_type_deduction') }}</option>
                                </select>
                            </div>
                            <div class="mb-3">
                                <label class="form-label small fw-semibold">{{ __('hr.salary_type_scope') }}</label>
                                <select name="branch_id" class="form-select" @required(!$canCreateCompanyType)>
                                    @if($canCreateCompanyType)
                                        <option value="" @selected($type->branch_id === null)>{{ __('hr.company_wide') }}</option>
                                    @endif
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}" @selected((int) $type->branch_id === (int) $branch->id)>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="mb-0">
                                <label class="form-label small fw-semibold">{{ __('hr.salary_status') }}</label>
                                <select name="is_active" class="form-select" required>
                                    <option value="1" @selected($type->is_active)>{{ __('messages.active_status') }}</option>
                                    <option value="0" @selected(!$type->is_active)>{{ __('messages.inactive_status') }}</option>
                                </select>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('hr.close_alert') }}</button>
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-save me-1"></i>{{ __('hr.save_salary_type') }}
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
@endforeach
@endsection
