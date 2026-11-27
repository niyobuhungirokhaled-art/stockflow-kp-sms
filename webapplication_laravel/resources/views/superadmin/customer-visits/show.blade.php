@extends('layouts.superadmin')

@section('title', 'Customer Visit Details')

@section('content')
<div class="card border-0 shadow-sm">
    <div class="card-header text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
        <div>
            <h4 class="mb-0 text-white">{{ $visit->prospect->shop_name }}</h4>
            <p class="text-white-50 small mb-0">Visit on {{ $visit->visit_date->format('M d, Y') }}</p>
        </div>
        <a href="{{ route('superadmin.customer-prospects.show', $visit->prospect) }}" class="btn btn-sm btn-light">
            <i class="fas fa-store me-1"></i> Shop Profile
        </a>
    </div>
    <div class="card-body p-4">
        <div class="row g-4">
            <div class="col-md-4">
                <div class="border rounded p-3 h-100">
                    <h6 class="fw-bold">Visit Summary</h6>
                    <p class="mb-1"><strong>Staff:</strong> {{ $visit->visitor->name ?? 'N/A' }}</p>
                    <p class="mb-1"><strong>Sentiment:</strong> {{ ucfirst($visit->feedback_sentiment) }}</p>
                    <p class="mb-1"><strong>Interest:</strong> {{ ucfirst($visit->interest_level) }}</p>
                    <p class="mb-1"><strong>Outcome:</strong> {{ ucwords(str_replace('_', ' ', $visit->outcome)) }}</p>
                    <p class="mb-0"><strong>Follow-up:</strong> {{ $visit->follow_up_date?->format('M d, Y') ?? 'N/A' }}</p>
                </div>
            </div>
            <div class="col-md-8">
                <div class="border rounded p-3 h-100">
                    <h6 class="fw-bold">Feedback</h6>
                    <p>{{ $visit->feedback ?: 'No feedback recorded.' }}</p>
                    <h6 class="fw-bold mt-4">Next Action</h6>
                    <p class="mb-0">{{ $visit->next_action ?: 'N/A' }}</p>
                </div>
            </div>
        </div>
        <div class="d-flex gap-2 mt-4">
            <a href="{{ route('superadmin.customer-visits.edit', $visit) }}" class="btn btn-outline-warning"><i class="fas fa-edit me-1"></i> Edit</a>
            <form action="{{ route('superadmin.customer-visits.destroy', $visit) }}" method="POST" onsubmit="return confirm('Delete this visit?')">
                @csrf
                @method('DELETE')
                <button class="btn btn-outline-danger"><i class="fas fa-trash me-1"></i> Delete</button>
            </form>
        </div>
    </div>
</div>
@endsection
