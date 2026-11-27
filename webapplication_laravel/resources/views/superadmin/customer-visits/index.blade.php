@extends('layouts.superadmin')

@section('title', 'Customer Visit Records')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header text-white d-flex flex-wrap gap-3 justify-content-between align-items-center" style="background-color: #008080;">
            <div>
                <h4 class="mb-0 text-white">Customer Visit Records</h4>
                <p class="text-white-50 small mb-0">Review every visit recorded against customer prospects.</p>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route('superadmin.customer-prospects.index') }}" class="btn btn-sm btn-outline-light">
                    <i class="fas fa-store me-1"></i> Shops
                </a>
                <a href="{{ route('superadmin.customer-visits.create') }}" class="btn btn-sm btn-light">
                    <i class="fas fa-plus me-1"></i> Add Visit
                </a>
            </div>
        </div>
        <div class="card-body">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            <form method="GET" class="row g-3 align-items-end mb-4">
                <div class="col-md-3">
                    <label class="form-label fw-bold">Shop</label>
                    <select name="prospect" class="form-select">
                        <option value="">All</option>
                        @foreach($prospects as $prospect)
                        <option value="{{ $prospect->id }}" @selected((string) request('prospect') === (string) $prospect->id)>{{ $prospect->shop_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Interest</label>
                    <select name="interest_level" class="form-select">
                        <option value="">All</option>
                        @foreach($options['interestLevels'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('interest_level') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Sentiment</label>
                    <select name="feedback_sentiment" class="form-select">
                        <option value="">All</option>
                        @foreach($options['sentiments'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('feedback_sentiment') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Outcome</label>
                    <select name="outcome" class="form-select">
                        <option value="">All</option>
                        @foreach($options['outcomes'] as $value => $label)
                        <option value="{{ $value }}" @selected(request('outcome') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button class="btn text-white" style="background-color: #008080;"><i class="fas fa-filter me-1"></i> Filter</button>
                    <a href="{{ route('superadmin.customer-visits.index') }}" class="btn btn-outline-secondary"><i class="fas fa-rotate-left me-1"></i> Reset</a>
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">From</label>
                    <input type="date" name="from" class="form-control" value="{{ request('from') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">To</label>
                    <input type="date" name="to" class="form-control" value="{{ request('to') }}">
                </div>
                <div class="col-md-2">
                    <label class="form-label fw-bold">Follow-up Due</label>
                    <input type="date" name="follow_up_due" class="form-control" value="{{ request('follow_up_due') }}">
                </div>
            </form>

            <div class="table-responsive rounded border shadow-none">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Date</th>
                            <th>Shop</th>
                            <th>Feedback</th>
                            <th>Sentiment</th>
                            <th>Interest</th>
                            <th>Outcome</th>
                            <th>Follow-up</th>
                            <th>Staff</th>
                            <th width="170" class="text-center">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($visits as $visit)
                        <tr>
                            <td class="ps-4">{{ $visit->visit_date->format('M d, Y') }}</td>
                            <td>
                                <a href="{{ route('superadmin.customer-prospects.show', $visit->prospect) }}" class="fw-bold text-decoration-none">{{ $visit->prospect->shop_name }}</a>
                                <div class="small text-muted">{{ $visit->prospect->customer_name }}</div>
                            </td>
                            <td>{{ Str::limit($visit->feedback, 60) ?: 'N/A' }}</td>
                            <td><span class="badge rounded-pill bg-{{ $visit->feedback_sentiment === 'positive' ? 'success' : ($visit->feedback_sentiment === 'negative' ? 'danger' : 'secondary') }}">{{ ucfirst($visit->feedback_sentiment) }}</span></td>
                            <td>{{ ucfirst($visit->interest_level) }}</td>
                            <td>{{ ucwords(str_replace('_', ' ', $visit->outcome)) }}</td>
                            <td>{{ $visit->follow_up_date?->format('M d, Y') ?? 'N/A' }}</td>
                            <td>{{ $visit->visitor->name ?? 'N/A' }}</td>
                            <td class="text-center">
                                <div class="d-flex gap-2 justify-content-center">
                                    <a href="{{ route('superadmin.customer-visits.show', $visit) }}" class="btn btn-sm btn-outline-primary"><i class="fas fa-eye"></i></a>
                                    <a href="{{ route('superadmin.customer-visits.edit', $visit) }}" class="btn btn-sm btn-outline-warning"><i class="fas fa-edit"></i></a>
                                    <form action="{{ route('superadmin.customer-visits.destroy', $visit) }}" method="POST" onsubmit="return confirm('Delete this visit?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="btn btn-sm btn-outline-danger"><i class="fas fa-trash"></i></button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr><td colspan="9" class="text-center py-5 text-muted">No visit records found.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="mt-4">{{ $visits->links() }}</div>
        </div>
    </div>
</div>
@endsection
