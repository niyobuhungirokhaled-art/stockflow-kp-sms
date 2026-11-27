@extends('layouts.superadmin')
@section('title', 'StockFlowKP Team')
@section('content')
<div class="row"><div class="col-12"><div class="card shadow-sm">
    <div class="card-header"><h4>{{ $member->exists ? 'Edit team membership' : 'Add team member' }}</h4></div>
    <div class="card-body">
        @if($errors->any())<div class="alert alert-danger" role="alert"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
        <form method="POST" action="{{ $member->exists ? route('superadmin.stock-count-team.update', $member) : route('superadmin.stock-count-team.store') }}">
            @csrf
            @if($member->exists)
                @method('PUT')
                <p><strong>{{ $member->user->name }}</strong><br>{{ $member->user->email }}</p>
                <p class="text-muted">These changes apply to the counting membership only.</p>
            @else
                <div class="alert alert-info">If the email already has an account, its existing name, phone, password and business role will be preserved. New accounts start with the default password <strong>12345678</strong>.</div>
                @foreach(['name' => 'Full name', 'email' => 'Email', 'phone' => 'Phone'] as $field => $label)
                <div class="mb-3"><label class="form-label" for="{{ $field }}">{{ $label }}{{ $field !== 'phone' ? ' *' : '' }}</label><input class="form-control" id="{{ $field }}" name="{{ $field }}" type="{{ $field === 'email' ? 'email' : ($field === 'phone' ? 'tel' : 'text') }}" maxlength="{{ $field === 'phone' ? 30 : 255 }}" value="{{ old($field) }}" @required($field !== 'phone')></div>
                @endforeach
            @endif
            <div class="mb-3"><label class="form-label" for="employee_code">Employee code *</label><input class="form-control" id="employee_code" name="employee_code" maxlength="50" value="{{ old('employee_code', $member->employee_code) }}" required></div>
            <div class="mb-3"><label class="form-label" for="role">Counting role *</label><select id="role" name="role" class="form-select" required>@foreach(['counter', 'supervisor', 'admin'] as $role)<option value="{{ $role }}" @selected(old('role', $member->role ?? 'counter') === $role)>{{ ucfirst($role) }}</option>@endforeach</select><div class="form-text">Counting admin does not grant Super Admin or business permissions.</div></div>
            <div class="mb-4"><label class="form-label" for="status">Membership status *</label><select id="status" name="status" class="form-select" required>@foreach(['active', 'inactive'] as $status)<option value="{{ $status }}" @selected(old('status', $member->status ?? 'active') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="d-flex gap-2"><button class="btn btn-primary">Save member</button><a class="btn btn-outline-secondary" href="{{ route('superadmin.stock-count-team.index') }}">Cancel</a></div>
        </form>
    </div>
</div></div></div>
@endsection
