@extends('layouts.superadmin')

@section('title', $prospect->shop_name)

@section('content')
<div class="container-fluid py-4">
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <div class="row g-4">
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
                    <h4 class="mb-0 text-white">{{ $prospect->shop_name }}</h4>
                    <span class="badge bg-light text-dark">{{ ucwords(str_replace('_', ' ', $prospect->status)) }}</span>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-5">Customer</dt><dd class="col-sm-7">{{ $prospect->customer_name }}</dd>
                        <dt class="col-sm-5">Owner</dt><dd class="col-sm-7">{{ $prospect->owner_name ?: 'N/A' }} <span class="text-muted small">({{ ucfirst($prospect->owner_role) }})</span></dd>
                        <dt class="col-sm-5">Phone</dt><dd class="col-sm-7">{{ $prospect->owner_phone ?: 'N/A' }}</dd>
                        <dt class="col-sm-5">Email</dt><dd class="col-sm-7">{{ $prospect->owner_email ?: 'N/A' }}</dd>
                        <dt class="col-sm-5">Area</dt><dd class="col-sm-7">{{ $prospect->area_address ?: 'N/A' }}</dd>
                        <dt class="col-sm-5">Business</dt><dd class="col-sm-7">{{ $prospect->business_type ?: 'N/A' }}</dd>
                        <dt class="col-sm-5">Products</dt><dd class="col-sm-7">{{ $prospect->products_services ?: 'N/A' }}</dd>
                        <dt class="col-sm-5">Created By</dt><dd class="col-sm-7">{{ $prospect->creator->name ?? 'N/A' }}</dd>
                    </dl>
                    <div class="d-flex gap-2 mt-4">
                        <a href="{{ route('superadmin.customer-prospects.index') }}" class="btn btn-outline-secondary"><i class="fas fa-arrow-left me-1"></i> Back</a>
                        <a href="{{ route('superadmin.customer-prospects.edit', $prospect) }}" class="btn btn-outline-warning"><i class="fas fa-edit me-1"></i> Edit</a>
                    </div>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="fw-bold mb-3">Feedback Counts</h6>
                    <div class="d-flex justify-content-between">
                        <span class="text-success">Positive</span><strong>{{ $sentimentCounts->get('positive', 0) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-muted">Neutral</span><strong>{{ $sentimentCounts->get('neutral', 0) }}</strong>
                    </div>
                    <div class="d-flex justify-content-between">
                        <span class="text-danger">Negative</span><strong>{{ $sentimentCounts->get('negative', 0) }}</strong>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8">
            <div class="card border-0 shadow-sm mb-4">
                <div class="card-header text-white" style="background-color: #008080;">
                    <h5 class="mb-0 text-white">Record New Visit</h5>
                </div>
                <div class="card-body">
                    <form action="{{ route('superadmin.customer-prospects.visits.store', $prospect) }}" method="POST">
                        @csrf
                        @include('superadmin.customer-prospects.partials.visit-form', [
                            'visit' => null,
                            'hideProspect' => true,
                            'visitOptions' => $visitOptions,
                        ])
                        <div class="text-end mt-4">
                            <button class="btn text-white" style="background-color: #008080;"><i class="fas fa-save me-1"></i> Save Visit</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="mb-0">Visit Timeline</h5>
                    <span class="badge bg-primary">{{ $visits->count() }} visits</span>
                </div>
                <div class="card-body">
                    @forelse($visits as $visit)
                    <div class="border-start ps-4 pb-4 position-relative">
                        <span class="position-absolute top-0 start-0 translate-middle p-2 bg-{{ $visit->feedback_sentiment === 'positive' ? 'success' : ($visit->feedback_sentiment === 'negative' ? 'danger' : 'secondary') }} rounded-circle"></span>
                        <div class="d-flex justify-content-between gap-3">
                            <div>
                                <h6 class="fw-bold mb-1">{{ $visit->visit_date->format('M d, Y') }} · {{ ucwords(str_replace('_', ' ', $visit->outcome)) }}</h6>
                                <p class="mb-2">{{ $visit->feedback ?: 'No feedback recorded.' }}</p>
                                <div class="d-flex flex-wrap gap-2">
                                    <span class="badge bg-light text-dark border">Interest: {{ ucfirst($visit->interest_level) }}</span>
                                    <span class="badge bg-light text-dark border">Sentiment: {{ ucfirst($visit->feedback_sentiment) }}</span>
                                    <span class="badge bg-light text-dark border">Staff: {{ $visit->visitor->name ?? 'N/A' }}</span>
                                    @if($visit->follow_up_date)
                                    <span class="badge bg-warning text-dark">Follow-up: {{ $visit->follow_up_date->format('M d, Y') }}</span>
                                    @endif
                                </div>
                                @if($visit->next_action)
                                <div class="small text-muted mt-2"><i class="fas fa-tasks me-1"></i>{{ $visit->next_action }}</div>
                                @endif
                            </div>
                            <div class="d-flex gap-2">
                                <a href="{{ route('superadmin.customer-visits.show', $visit) }}" class="btn btn-sm btn-outline-primary" title="View"><i class="fas fa-eye"></i></a>
                                <a href="{{ route('superadmin.customer-visits.edit', $visit) }}" class="btn btn-sm btn-outline-warning" title="Edit"><i class="fas fa-edit"></i></a>
                                <form action="{{ route('superadmin.customer-visits.destroy', $visit) }}" method="POST" onsubmit="return confirm('Delete this visit record?')">
                                    @csrf
                                    @method('DELETE')
                                    <button class="btn btn-sm btn-outline-danger" title="Delete"><i class="fas fa-trash"></i></button>
                                </form>
                            </div>
                        </div>
                    </div>
                    @empty
                    <div class="text-center py-5 text-muted">No visits recorded for this shop yet.</div>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
