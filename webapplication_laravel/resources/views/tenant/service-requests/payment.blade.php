@extends('layouts.business')

@section('title', 'Record Payment - Request #' . $service_request->request_number)

@section('content')
<div class="container-fluid px-4 py-5" style="background-color: #f8fafc; min-height: 100vh;">
    <!-- Header Section -->
    <div class="d-flex align-items-center justify-content-between mb-4">
        <div>
            <h1 class="fw-black text-slate-900 mb-1" style="font-weight: 800; letter-spacing: -1px; color: #0f172a;">Record Payment</h1>
            <div class="d-flex align-items-center text-slate-500">
                <span class="badge bg-success-soft text-success me-2" style="background-color: rgba(25, 135, 84, 0.1); color: #198754; border-radius: 6px; padding: 5px 10px;">
                    <i class="fas fa-money-bill-wave me-1"></i> Payment
                </span>
                <span class="text-muted small">
                    <i class="fas fa-chevron-right mx-2 small opacity-50"></i> Request #{{ $service_request->request_number }}
                </span>
            </div>
        </div>
        <a href="{{ route('tenant.service-requests.index') }}" class="btn btn-outline-secondary d-inline-flex align-items-center px-4 py-2 border-0 shadow-sm" style="background-color: white; border-radius: 12px; font-weight: 600; transition: all 0.3s ease;">
            <i class="fas fa-arrow-left me-2"></i> Back to Requests
        </a>
    </div>

    <!-- Alert Notifications -->
    @if($errors->any())
    <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> <strong>Please correct the following errors:</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <div class="row justify-content-center">
        <!-- Main Form Column -->
        <div class="col-lg-6 mb-4">
            <form action="{{ route('tenant.service-requests.payment', $service_request->id) }}" method="POST" id="paymentForm">
                @csrf
                
                <div class="card border-0 shadow-sm rounded-4 mb-4" style="border-radius: 20px;">
                    <div class="card-body p-5">
                        <div class="text-center mb-4">
                            <div class="d-inline-flex align-items-center justify-content-center bg-success text-white rounded-circle mb-3 shadow-sm" style="width: 72px; height: 72px; font-size: 32px;">
                                <i class="fas fa-wallet"></i>
                            </div>
                            <h4 class="fw-bold text-slate-900">Payment Details</h4>
                            <p class="text-muted">Enter the amount received from the customer.</p>
                        </div>

                        <div class="bg-light rounded-4 p-4 mb-4">
                            <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                                <span class="text-muted fw-semibold">Total Billed</span>
                                <span class="fw-bold fs-5 text-slate-900">{{ number_format($service_request->total_billed_amount, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                            </div>
                            <div class="d-flex justify-content-between mb-3 border-bottom pb-2">
                                <span class="text-muted fw-semibold">Already Paid</span>
                                <span class="fw-bold text-success">{{ number_format($service_request->paid_amount, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                            </div>
                            <div class="d-flex justify-content-between">
                                <span class="text-muted fw-bold">Amount Due</span>
                                <span class="fw-black text-danger fs-4">{{ number_format($service_request->due_amount, 2) }} {{ business_setting('currency', 'TZS') }}</span>
                            </div>
                        </div>

                        @if($service_request->due_amount > 0)
                        <div class="mb-4">
                            <label for="amount" class="form-label fw-bold text-slate-700">Payment Amount <span class="text-danger">*</span></label>
                            <div class="input-group input-group-lg shadow-sm rounded-3 overflow-hidden">
                                <span class="input-group-text bg-white border-end-0 text-slate-400 fw-bold">{{ business_setting('currency', 'TZS') }}</span>
                                <input type="number" step="0.01" max="{{ $service_request->due_amount }}" min="0.01" class="form-control border-start-0 border-end-0 fw-bold fs-4 text-center" id="amount" name="amount" value="{{ $service_request->due_amount }}" required>
                                <span class="input-group-text bg-white border-start-0"><i class="fas fa-money-bill-wave text-success"></i></span>
                            </div>
                            <div class="form-text text-muted small mt-2"><i class="fas fa-info-circle me-1"></i> Max amount you can enter is the Amount Due.</div>
                        </div>

                        <div class="mb-4">
                            <label for="method" class="form-label fw-bold text-slate-700">Njia ya Malipo (Payment Method) <span class="text-danger">*</span></label>
                            @include('tenant.service-requests.partials.payment-method', ['paymentMethodId' => 'method'])
                        </div>

                        @if(!empty($isEnterprise))
                        <div class="alert alert-info py-2 px-3 small border-0 rounded-3 mb-4 d-flex align-items-center gap-2">
                            <i class="bi bi-info-circle-fill text-primary"></i>
                            <div><strong>Accounting &amp; Finance:</strong> Malipo haya yatasajiliwa moja kwa moja kwenye General Ledger na akaunti iliyochaguliwa.</div>
                        </div>
                        @endif

                        <button type="submit" class="btn btn-success w-100 py-3 rounded-3 fw-bold fs-5 shadow-sm d-flex align-items-center justify-content-center gap-2 transition-all">
                            <i class="fas fa-check-circle"></i> Confirm Payment
                        </button>
                        @else
                        <div class="alert alert-success d-flex align-items-center border-0 shadow-sm rounded-3 mb-0">
                            <i class="fas fa-check-double fa-2x me-3"></i>
                            <div>
                                <h5 class="fw-bold mb-1">Fully Paid</h5>
                                <p class="mb-0 small">This service request has been fully paid.</p>
                            </div>
                        </div>
                        @endif
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
