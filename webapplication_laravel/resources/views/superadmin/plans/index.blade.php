@extends('layouts.superadmin')

@section('content')
<div class="container-fluid py-4">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-teal text-white d-flex justify-content-between align-items-center" style="background-color: #008080;">
            <div>
                <h4 class="mb-0 text-white">SaaS Plans</h4>
                <p class="text-white-50 small mb-0">Manage your subscription tiers and feature sets.</p>
            </div>
            <a href="{{ route('superadmin.plans.create') }}" class="btn btn-sm btn-light">
                <i class="fas fa-plus me-1"></i> Create Plan
            </a>
        </div>
        <div class="card-body bg-light-soft p-4" style="background-color: #f8f9fa;">
            @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm" role="alert">
                <i class="fas fa-check-circle me-2"></i>
                {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
            @endif

            <div class="row">
                @forelse($plans as $plan)
                <div class="col-xl-4 col-md-6 mb-4">
                    <div class="card h-100 shadow-sm border-0 plan-card transition-all">
                        <div class="card-header py-3 text-center border-0" style="background: linear-gradient(135deg, #008080 0%, #00a8a8 100%);">
                            <h5 class="mb-0 text-white fw-bold">{{ $plan->name }}</h5>
                        </div>
                        <div class="card-body d-flex flex-column p-4">
                            <div class="text-center mb-4">
                                <h2 class="fw-bold mb-0 text-teal" style="color: #008080;">{{ number_format($plan->price) }} <small class="text-muted fs-6">TSH</small></h2>
                                <p class="text-muted text-uppercase small ls-1 fw-bold">per {{ $plan->billing_cycle }}</p>
                                <a href="{{ route('superadmin.businesses', ['plan_id' => $plan->id]) }}" class="badge rounded-pill bg-light text-dark border text-decoration-none" aria-label="View businesses on {{ $plan->name }}">
                                    <i class="fas fa-building me-1" aria-hidden="true"></i>
                                    {{ number_format($plan->businesses_count ?? 0) }} Businesses
                                </a>
                            </div>

                            <div class="mb-3 bg-white p-2 rounded border shadow-sm">
                                <div class="row text-center g-0">
                                    <div class="col-4 border-end">
                                        <span class="d-block fw-bold text-teal" style="color: #008080;">{{ $plan->max_dukas > 0 ? $plan->max_dukas : '∞' }}</span>
                                        <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Branches</span>
                                    </div>
                                    <div class="col-4 border-end">
                                        <span class="d-block fw-bold text-teal" style="color: #008080;">{{ $plan->max_staff > 0 ? $plan->max_staff : '∞' }}</span>
                                        <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Staff</span>
                                    </div>
                                    <div class="col-4">
                                        <span class="d-block fw-bold text-teal" style="color: #008080;">{{ $plan->max_rooms > 0 ? $plan->max_rooms : '∞' }}</span>
                                        <span class="text-muted" style="font-size: 10px; text-transform: uppercase;">Rooms</span>
                                    </div>
                                </div>
                            </div>

                            <div class="mb-4">
                                <h6 class="fw-bold small text-muted text-uppercase mb-3">Included Features</h6>
                                <ul class="list-unstyled mb-0">
                                    @forelse($plan->permissions as $permission)
                                    <li class="mb-2 d-flex align-items-start">
                                        <div class="bg-soft-success rounded-circle p-1 me-2 mt-1 d-flex align-items-center justify-content-center" style="width: 18px; height: 18px; background-color: rgba(40, 167, 69, 0.1);">
                                            <i class="fas fa-check text-success" style="font-size: 10px;"></i>
                                        </div>
                                        <span class="small">{{ $permission->label }}</span>
                                    </li>
                                    @empty
                                    <li class="mb-2 text-muted small italic">No features assigned</li>
                                    @endforelse
                                </ul>
                            </div>

                            <div class="mt-auto pt-3 border-top d-flex gap-2">
                                <a href="{{ route('superadmin.plans.permissions.edit', $plan) }}" class="btn btn-outline-info flex-grow-1 btn-sm">
                                    <i class="fas fa-shield-alt me-1"></i> Permissions
                                </a>
                                <a href="{{ route('superadmin.plans.edit', $plan->id) }}" class="btn btn-outline-warning flex-grow-1 btn-sm">
                                    <i class="fas fa-edit me-1"></i> Edit
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
                @empty
                <div class="col-12 text-center py-5">
                    <img src="https://cdn-icons-png.flaticon.com/512/7486/7486744.png" alt="No plans" style="width: 80px; opacity: 0.3;" class="mb-3">
                    <p class="text-muted">No subscription plans found. Start by creating one!</p>
                </div>
                @endforelse
            </div>
        </div>
    </div>
</div>

<style>
    .plan-card:hover {
        transform: translateY(-5px);
        box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .15) !important;
    }

    .ls-1 {
        letter-spacing: 1px;
    }

    .bg-light-soft {
        background-color: #fbfbfb;
    }

    .transition-all {
        transition: all 0.3s ease;
    }
</style>
@endsection
