@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <div>
                <h4 class="mb-0 text-white">Payment History: {{ $business->name }}</h4>
                <p class="text-white-50 small mb-0">Financial records and subscription payments for this business.</p>
            </div>
            <a href="{{ route('superadmin.businesses') }}" class="btn btn-sm btn-light">
                <i class="fas fa-arrow-left me-1"></i> Back to Businesses
            </a>
        </div>
        <div class="card-body">
            <div class="row mb-4">
                <div class="col-md-4">
                    <div class="p-3 border rounded bg-light">
                        <div class="small text-muted text-uppercase mb-1 fw-bold">Current Plan</div>
                        <h5 class="mb-0 text-teal">{{ $business->plan->name ?? 'None' }}</h5>
                    </div>
                </div>
                <div class="col-md-4 mt-3 mt-md-0">
                    <div class="p-3 border rounded bg-light">
                        <div class="small text-muted text-uppercase mb-1 fw-bold">Total Paid</div>
                        <h5 class="mb-0 text-success">{{ number_format($payments->sum('amount')) }} TSH</h5>
                    </div>
                </div>
                <div class="col-md-4 mt-3 mt-md-0">
                    <div class="p-3 border rounded bg-light">
                        <div class="small text-muted text-uppercase mb-1 fw-bold">Last Payment</div>
                        <h5 class="mb-0">
                            @if($payments->first())
                            {{ $payments->first()->paid_at->format('d M Y') }}
                            @else
                            -
                            @endif
                        </h5>
                    </div>
                </div>
            </div>

            <div class="table-responsive rounded border shadow-none">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th width="150">Date</th>
                            <th>Reference</th>
                            <th>Method</th>
                            <th class="text-end">Amount</th>
                            <th>Received By</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_at->format('d M Y') }}</td>
                            <td><code>{{ $payment->reference ?: '-' }}</code></td>
                            <td>
                                <span class="badge bg-light text-dark border">
                                    {{ ucfirst($payment->method) }}
                                </span>
                            </td>
                            <td class="text-end fw-bold text-teal">{{ number_format($payment->amount) }} TSH</td>
                            <td>{{ $payment->receiver->name ?? 'System' }}</td>
                            <td>
                                <span class="badge bg-success">Confirmed</span>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="6" class="text-center py-5 text-muted">No payment records found for this business.</td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection