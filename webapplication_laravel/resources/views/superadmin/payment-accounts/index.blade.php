@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <div>
                <h4 class="mb-0 text-white">Payment Accounts</h4>
                <p class="text-white-50 small mb-0">Manage accounts where users can send subscription payments.</p>
            </div>
            <a href="{{ route('superadmin.payment-accounts.create') }}" class="btn btn-sm btn-light">
                <i class="fas fa-plus me-1"></i> Add Account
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

            <div class="table-responsive rounded border shadow-none">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="50" class="ps-4">#</th>
                            <th>Account Name</th>
                            <th>Account Number</th>
                            <th class="text-center">Status</th>
                            <th width="200" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($accounts as $account)
                        <tr>
                            <td class="ps-4 text-muted small">{{ $loop->iteration }}</td>
                            <td>
                                <h6 class="mb-0 fw-bold">{{ $account->account_name }}</h6>
                            </td>
                            <td>
                                <code class="text-primary fw-bold">{{ $account->account_number }}</code>
                            </td>
                            <td class="text-center">
                                <span class="badge rounded-pill bg-{{ $account->is_active ? 'success' : 'secondary' }}">
                                    {{ $account->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td class="text-center">
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="{{ route('superadmin.payment-accounts.edit', $account) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('superadmin.payment-accounts.destroy', $account) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this account?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="text-center py-5 text-muted">No payment accounts found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection