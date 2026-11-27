@extends('layouts.superadmin')

@section('title', 'Income & Expenses')

@section('content')
<div class="container-fluid py-4">
    <div class="row g-3 mb-4">
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Income</p>
                    <h3 class="mb-0 text-success">{{ number_format($incomeTotal, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-1">Total Expenses</p>
                    <h3 class="mb-0 text-danger">{{ number_format($expenseTotal, 2) }}</h3>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <p class="text-muted mb-1">Balance</p>
                    <h3 class="mb-0 {{ $balance >= 0 ? 'text-primary' : 'text-danger' }}">{{ number_format($balance, 2) }}</h3>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header text-white d-flex flex-wrap gap-3 justify-content-between align-items-center" style="background-color: #008080;">
            <div>
                <h4 class="mb-0 text-white">Income & Expenses</h4>
                <p class="text-white-50 small mb-0">Track platform income, expenses, payment status, and branch attribution.</p>
            </div>
            <a href="{{ route('superadmin.finance.create') }}" class="btn btn-sm btn-light">
                <i class="fas fa-plus me-1"></i> Add Transaction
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

            <form method="GET" class="row g-3 align-items-end mb-4">
                <div class="col-md-2">
                    <label class="form-label fw-bold">Type</label>
                    <select name="type" class="form-select">
                        <option value="">All</option>
                        <option value="income" @selected(request('type') === 'income')>Income</option>
                        <option value="expense" @selected(request('type') === 'expense')>Expense</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Status</label>
                    <select name="status" class="form-select">
                        <option value="">All</option>
                        <option value="paid" @selected(request('status') === 'paid')>Paid</option>
                        <option value="pending" @selected(request('status') === 'pending')>Pending</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">From</label>
                    <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">To</label>
                    <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                </div>
                <div class="col-md-4 d-flex gap-2">
                    <button type="submit" class="btn text-white" style="background-color: #008080;">
                        <i class="fas fa-filter me-1"></i> Filter
                    </button>
                    <a href="{{ route('superadmin.finance.index') }}" class="btn btn-outline-secondary">
                        <i class="fas fa-rotate-left me-1"></i> Reset
                    </a>
                </div>
            </form>

            <div class="table-responsive rounded border shadow-none">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Type</th>
                            <th>Category</th>
                            <th>Branch</th>
                            <th>Payment</th>
                            <th>Status</th>
                            <th class="text-end">Amount</th>
                            <th width="160" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transactions as $transaction)
                        <tr>
                            <td class="ps-4">{{ $transaction->transaction_date->format('M d, Y') }}</td>
                            <td>
                                <span class="badge rounded-pill bg-{{ $transaction->type === 'income' ? 'success' : 'danger' }}">
                                    {{ ucfirst($transaction->type) }}
                                </span>
                            </td>
                            <td>
                                <h6 class="mb-0">{{ $transaction->category }}</h6>
                                @if($transaction->description)
                                <small class="text-muted">{{ Str::limit($transaction->description, 60) }}</small>
                                @endif
                            </td>
                            <td>{{ $branchNames[$transaction->branch_id] ?? 'N/A' }}</td>
                            <td>{{ $transaction->payment_method ?: 'N/A' }}</td>
                            <td>
                                <span class="badge rounded-pill bg-{{ $transaction->status === 'paid' ? 'primary' : 'warning' }}">
                                    {{ ucfirst($transaction->status) }}
                                </span>
                            </td>
                            <td class="text-end fw-bold">{{ number_format($transaction->amount, 2) }}</td>
                            <td class="text-center">
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="{{ route('superadmin.finance.edit', $transaction) }}" class="btn btn-sm btn-outline-warning" title="Edit">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                    <form action="{{ route('superadmin.finance.destroy', $transaction) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this transaction?')">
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
                            <td colspan="8" class="text-center py-5 text-muted">No finance transactions found.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="mt-4">
                {{ $transactions->links() }}
            </div>
        </div>
    </div>
</div>
@endsection
