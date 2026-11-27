@extends('layouts.superadmin')
@section('title', 'StockFlowKP Team')
@section('content')
<div class="card shadow-sm">
    <div class="card-header d-flex flex-wrap justify-content-between gap-3 align-items-center">
        <div><h4>StockFlowKP Team</h4><p class="mb-0">Internal inventory counting team. Manage counting roles separately from business staff.</p></div>
        <a class="btn btn-primary" href="{{ route('superadmin.stock-count-team.create') }}">Add team member</a>
    </div>
    <div class="card-body">
        @foreach (['success' => 'success', 'error' => 'danger'] as $key => $color)
            @if(session($key))<div class="alert alert-{{ $color }}" role="alert">{{ session($key) }}</div>@endif
        @endforeach
        @if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
        <form method="GET" class="row g-3 mb-4">
            <div class="col-md-6"><label for="search" class="form-label">Search team</label><input id="search" name="search" class="form-control" value="{{ request('search') }}" placeholder="Name, email, phone or employee code"></div>
            <div class="col-md-3"><label for="status" class="form-label">Status</label><select id="status" name="status" class="form-select"><option value="">All statuses</option>@foreach(['active', 'inactive'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>@endforeach</select></div>
            <div class="col-md-3 d-flex align-items-end gap-2"><button class="btn btn-primary">Search</button><a class="btn btn-outline-secondary" href="{{ route('superadmin.stock-count-team.index') }}">Clear</a></div>
        </form>
        <div class="table-responsive"><table class="table align-middle">
            <thead><tr><th>Employee code</th><th>Member</th><th>Phone</th><th>Counting role</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>@forelse($members as $member)
                <tr><td>{{ $member->employee_code }}</td><td><strong>{{ $member->user->name }}</strong><br>{{ $member->user->email }}</td><td>{{ $member->user->phone ?: '—' }}</td><td>{{ ucfirst($member->role) }}</td><td><span class="badge bg-{{ $member->status === 'active' ? 'success' : 'secondary' }}">{{ ucfirst($member->status) }}</span></td>
                    <td><div class="d-flex flex-wrap gap-2"><a class="btn btn-sm btn-outline-primary" href="{{ route('superadmin.stock-count-team.edit', $member) }}">Edit</a>
                    <form method="POST" action="{{ route('superadmin.stock-count-team.reset-password', $member) }}" onsubmit="return confirm('Reset this member\'s password to 12345678?');">@csrf<button type="submit" class="btn btn-sm btn-outline-warning">Reset password to 12345678</button></form>
                    @if($member->status === 'active' && $member->user->status === 'active')<form method="POST" action="{{ route('superadmin.stock-count-team.invite', $member) }}">@csrf<button class="btn btn-sm btn-outline-secondary">Send password link</button></form>@endif</div></td></tr>
            @empty<tr><td colspan="6" class="text-center py-5">No team members found. Add your first member or adjust the search.</td></tr>@endforelse</tbody>
        </table></div>
        {{ $members->links() }}
    </div>
</div>
@endsection
