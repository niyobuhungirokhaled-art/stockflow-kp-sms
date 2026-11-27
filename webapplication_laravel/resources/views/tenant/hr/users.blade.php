@extends('layouts.business')

@section('title', __('hr.module') . ' · ' . __('hr.users'))

@section('content')
<div class="container-fluid py-3 py-md-4">
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('hr.close_alert') }}"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('hr.close_alert') }}"></button>
        </div>
    @endif
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2 mb-2">
                <span class="text-primary"><i class="bi bi-people-fill me-1"></i>{{ __('hr.module') }}</span>
                <span class="badge bg-primary-subtle text-primary">{{ __('hr.enterprise_only') }}</span>
            </div>
            <h1 class="h3 fw-bold mb-1">{{ __('hr.users') }}</h1>
            <p class="text-body-secondary mb-0">{{ __('hr.description') }}</p>
        </div>
        <div class="d-flex flex-wrap gap-2">
            @if($canViewSalaries)
                <a href="{{ route('tenant.hr.salaries.index') }}" class="btn btn-outline-primary">
                    <i class="bi bi-cash-stack me-1"></i>{{ __('hr.salaries') }}
                </a>
            @endif
            <a href="{{ route('tenant.staff.create') }}" class="btn btn-primary">
                <i class="bi bi-person-plus me-1"></i>{{ __('messages.add_staff') }}
            </a>
            <a href="{{ route('tenant.staff.index') }}" class="btn btn-outline-primary">
                <i class="bi bi-person-gear me-1"></i>{{ __('messages.users_and_roles') }}
            </a>
        </div>
    </div>

    <div class="row g-3 mb-4">
        @foreach(['all' => 'all_users', 'active' => 'active_users', 'inactive' => 'inactive_users'] as $key => $label)
            <div class="col-12 col-sm-4">
                <div class="card border shadow-sm rounded-4 h-100"><div class="card-body">
                    <div class="small text-body-secondary mb-1">{{ __('hr.'.$label) }}</div>
                    <div class="h3 fw-bold mb-0">{{ number_format($totals[$key]) }}</div>
                </div></div>
            </div>
        @endforeach
    </div>

    <div class="card border shadow-sm rounded-4 overflow-hidden">
        <div class="card-body border-bottom">
            <form method="GET" action="{{ route('tenant.hr.users.index') }}" class="row g-3 align-items-end">
                <div class="col-12 col-lg-5">
                    <label for="hr-search" class="form-label small">{{ __('hr.search') }}</label>
                    <input id="hr-search" type="search" name="search" maxlength="150" class="form-control"
                           value="{{ $filters['search'] ?? '' }}" placeholder="{{ __('hr.search') }}">
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="hr-role" class="form-label small">{{ __('messages.role') }}</label>
                    <select id="hr-role" name="role" class="form-select">
                        <option value="">{{ __('hr.all_roles') }}</option>
                        @foreach($roles as $role)
                            <option value="{{ $role }}" @selected(($filters['role'] ?? '') === $role)>{{ \Illuminate\Support\Facades\Lang::has('messages.'.$role) ? __('messages.'.$role) : \Illuminate\Support\Str::headline($role) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-sm-6 col-lg-2">
                    <label for="hr-status" class="form-label small">{{ __('messages.status') }}</label>
                    <select id="hr-status" name="status" class="form-select">
                        <option value="">{{ __('hr.all_statuses') }}</option>
                        <option value="active" @selected(($filters['status'] ?? '') === 'active')>{{ __('messages.active_status') }}</option>
                        <option value="inactive" @selected(($filters['status'] ?? '') === 'inactive')>{{ __('messages.inactive_status') }}</option>
                    </select>
                </div>
                <div class="col-12 col-lg-3 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-primary">{{ __('hr.apply') }}</button>
                    <a href="{{ route('tenant.hr.users.index') }}" class="btn btn-outline-secondary">{{ __('hr.reset') }}</a>
                </div>
            </form>
            @if($errors->any())
                <div class="alert alert-danger mt-3 mb-0" role="alert">{{ $errors->first() }}</div>
            @endif
        </div>
        <div class="px-3 py-2 small text-body-secondary">{{ __('hr.results', ['count' => $users->total()]) }}</div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light"><tr>
                    <th class="px-3">{{ __('messages.staff_details') }}</th>
                    <th>{{ __('messages.role') }}</th>
                    <th>{{ __('messages.branch') }}</th>
                    <th>{{ __('messages.status') }}</th>
                    <th class="text-end px-3">{{ __('messages.actions') }}</th>
                </tr></thead>
                <tbody>
                    @forelse($users as $member)
                        <tr>
                            <td class="px-3">
                                <a class="fw-semibold text-break text-decoration-none" href="{{ route('tenant.hr.users.show', $member) }}">{{ $member->name }}</a>
                                <div class="small text-body-secondary text-break">{{ $member->email }}</div>
                                @if($member->phone)<div class="small text-body-secondary">{{ $member->phone }}</div>@endif
                            </td>
                            <td>{{ $member->display_role }}</td>
                            <td>{{ $member->branch?->name ?? __('hr.no_branch') }}</td>
                            <td><span class="badge {{ $member->status === 'active' ? 'bg-success-subtle text-success' : 'bg-secondary-subtle text-secondary' }}">
                                {{ $member->status === 'active' ? __('messages.active_status') : __('messages.inactive_status') }}
                            </span></td>
                            <td class="text-end px-3">
                                <a href="{{ route('tenant.hr.users.show', $member) }}" class="btn btn-sm btn-outline-primary mb-1">{{ __('hr.view_profile') }}</a>
                                @if($member->isStaff())
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <a href="{{ route('tenant.staff.edit', $member) }}"
                                           class="btn btn-sm btn-outline-primary"
                                           title="{{ __('hr.edit_user') }}"
                                           aria-label="{{ __('hr.edit_user') }}: {{ $member->name }}">
                                            <i class="bi bi-pencil-square me-sm-1"></i><span class="d-none d-sm-inline">{{ __('messages.edit') }}</span>
                                        </a>
                                        @if($member->id !== auth()->id())
                                            <form action="{{ route('tenant.staff.destroy', $member) }}" method="POST" class="m-0"
                                                  data-confirm="{{ __('hr.delete_confirm', ['name' => $member->name]) }}"
                                                  onsubmit="return confirm(this.dataset.confirm)">
                                                @csrf
                                                @method('DELETE')
                                                <input type="hidden" name="return_to" value="hr_users">
                                                <button type="submit"
                                                        class="btn btn-sm btn-outline-danger"
                                                        title="{{ __('hr.delete_user') }}"
                                                        aria-label="{{ __('hr.delete_user') }}: {{ $member->name }}">
                                                    <i class="bi bi-trash me-sm-1"></i><span class="d-none d-sm-inline">{{ __('messages.delete') }}</span>
                                                </button>
                                            </form>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center py-5">
                            <i class="bi bi-people fs-1 text-body-secondary"></i>
                            <p class="fw-semibold mt-2 mb-1">{{ __('hr.empty') }}</p>
                            <p class="text-body-secondary mb-0">{{ __('hr.empty_hint') }}</p>
                        </td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($users->hasPages())<div class="card-body border-top">{{ $users->links() }}</div>@endif
    </div>
</div>
@endsection
