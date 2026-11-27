@extends('layouts.business')

@section('title', 'Subscription Expired')

@section('content')
<div class="container-fluid py-4">
    <div class="row justify-content-center align-items-center min-vh-75">
        <div class="col-12 col-md-10 col-lg-7 col-xl-6 text-center">
            <div class="card border-0 shadow-lg rounded-4 overflow-hidden">
                {{-- Decorative Header Accent --}}
                <div class="p-4 p-md-5 text-white" style="background: linear-gradient(135deg, #1e293b 0%, #0f172a 100%); position: relative;">
                    <div class="position-absolute top-0 end-0 p-3 opacity-10">
                        <i class="bi bi-shield-lock-fill display-1"></i>
                    </div>
                    <div class="mb-3 d-flex justify-content-center">
                        <span class="d-inline-flex align-items-center justify-content-center bg-danger bg-opacity-20 text-danger rounded-circle p-3 shadow-sm" style="width: 80px; height: 80px;">
                            <i class="bi bi-lock-fill display-5"></i>
                        </span>
                    </div>
                    <h2 class="fw-extrabold mb-2 text-white">Subscription Expired</h2>
                    <p class="text-white-50 mb-0 fs-6">
                        Access to <span class="fw-bold text-white">{{ auth()->user()->business->name ?? 'your account' }}</span> requires an active plan.
                    </p>
                </div>

                {{-- Card Body Content --}}
                <div class="card-body p-4 p-md-5">
                    <p class="text-secondary fs-6 mb-4">
                        Your free trial or subscription period has ended. To continue managing inventory, sales, and business operations seamlessly, please choose a plan to renew your access.
                    </p>

                    {{-- Primary Call to Action --}}
                    <div class="d-grid gap-3 mb-4">
                        <a href="{{ route('billing.plans') }}" class="btn btn-primary btn-lg rounded-3 py-3 fw-bold shadow-sm d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-credit-card-2-front-fill fs-5"></i> Choose a Plan & Upgrade Now
                        </a>
                    </div>

                    {{-- Contact & Support Details Card --}}
                    <div class="bg-light p-4 rounded-3 text-start mb-4 border border-light-subtle">
                        <h6 class="fw-bold mb-3 text-dark d-flex align-items-center gap-2">
                            <i class="bi bi-headset text-primary fs-5"></i> Need Assistance or Urgent Renewal?
                        </h6>
                        <div class="row g-3">
                            <div class="col-sm-6">
                                <div class="d-flex align-items-center gap-3 p-3 bg-white rounded-3 shadow-sm border">
                                    <div class="bg-primary bg-opacity-10 p-2 rounded-circle text-primary">
                                        <i class="bi bi-telephone-fill fs-5"></i>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block fw-semibold">Phone / WhatsApp</small>
                                        <a href="tel:0622080947" class="fw-bold text-dark text-decoration-none">0622080947</a>
                                    </div>
                                </div>
                            </div>
                            <div class="col-sm-6">
                                <div class="d-flex align-items-center gap-3 p-3 bg-white rounded-3 shadow-sm border">
                                    <div class="bg-primary bg-opacity-10 p-2 rounded-circle text-primary">
                                        <i class="bi bi-envelope-fill fs-5"></i>
                                    </div>
                                    <div>
                                        <small class="text-muted d-block fw-semibold">Support Email</small>
                                        <a href="mailto:info@stockflowkp.online" class="fw-bold text-dark text-decoration-none">info@stockflowkp.online</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    {{-- Secondary Action / Logout --}}
                    <div>
                        <a href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();" class="text-muted text-decoration-none small d-inline-flex align-items-center gap-1">
                            <i class="bi bi-box-arrow-right me-1"></i> Logout and contact administrator
                        </a>
                    </div>
                </div>
            </div>

            <p class="mt-4 text-muted small">
                &copy; {{ date('Y') }} StockFlow KP. All rights reserved.
            </p>
        </div>
    </div>
</div>
@endsection