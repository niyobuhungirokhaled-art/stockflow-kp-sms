@extends('layouts.business')

@section('title', 'Branches')

@section('content')
<style>
    :root {
        --sf-primary: #1264f4;
        --sf-primary-soft: #edf4ff;
        --sf-success: #08a66c;
        --sf-success-soft: #e8faf5;
        --sf-warning: #fd7e14;
        --sf-warning-soft: #fff8eb;
        --sf-danger: #ef3340;
        --sf-danger-soft: #fdefef;
        --sf-text: #101828;
        --sf-muted: #667085;
        --sf-border-color: #e2e8f0;
    }

    .bg-primary-soft { background-color: var(--sf-primary-soft) !important; color: var(--sf-primary) !important; }
    .bg-success-soft { background-color: var(--sf-success-soft) !important; color: var(--sf-success) !important; }
    .bg-warning-soft { background-color: var(--sf-warning-soft) !important; color: var(--sf-warning) !important; }
    .bg-danger-soft { background-color: var(--sf-danger-soft) !important; color: var(--sf-danger) !important; }
    .bg-info-soft { background-color: #e0f2fe !important; color: #0284c7 !important; }

    .btn-icon {
        width: 36px;
        height: 36px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        border: none;
        transition: all 0.2s ease;
    }
    .btn-icon:hover {
        transform: translateY(-2px);
        opacity: 0.9;
    }
    .br-card {
        background: #ffffff;
        border: 1px solid var(--sf-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        overflow: hidden;
    }
</style>

<!-- Header Card -->
<div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
    <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
        <div>
            <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px; font-weight: 800; color: var(--sf-text);">{{ __('messages.branches') }}</h3>
            <div class="d-flex align-items-center gap-1 text-muted small">
                <span class="badge bg-primary-soft px-2.5 py-1 fw-bold rounded-2">{{ __('messages.dashboard') }}</span>
                <i class="bi bi-chevron-right text-muted" style="font-size: 10px;"></i>
                <span>{{ __('messages.manage_branches') }}</span>
            </div>
        </div>

        <div>
            @php
            $business = auth()->user()->business;
            $plan = $business->plan;
            $canAdd = $plan ? $business->branches->count() < $plan->max_dukas : true;
            @endphp

            @if($canAdd)
            <a href="{{ route('tenant.branches.create') }}" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2.5 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: var(--sf-primary); border-color: var(--sf-primary);">
                <i class="bi bi-plus-lg"></i> {{ __('messages.add_new_branch') }}
            </a>
            @else
            <div class="d-inline-block text-end">
                <span class="badge bg-warning-soft text-warning px-3 py-2 rounded-2 mb-1 fw-bold">
                    <i class="bi bi-lock-fill me-1"></i> PLAN LIMIT REACHED
                </span>
                <div class="small text-muted" style="font-size: 11px;">Upgrade to add more than {{ $plan->max_dukas }} branches.</div>
            </div>
            @endif
        </div>
    </div>
</div>

@if(session('success'))
<div class="alert alert-success border-0 shadow-sm mb-4 py-3 px-4 rounded-3 d-flex align-items-center gap-2">
    <i class="bi bi-check-circle-fill fs-5 text-success"></i>
    <div class="fw-medium">{{ session('success') }}</div>
</div>
@endif

@if(session('error'))
<div class="alert alert-danger border-0 shadow-sm mb-4 py-3 px-4 rounded-3 d-flex align-items-center gap-2">
    <i class="bi bi-exclamation-triangle-fill fs-5 text-danger"></i>
    <div class="fw-medium">{{ session('error') }}</div>
</div>
@endif

@if($limitExceeded)
<div class="alert bg-danger-soft border-0 shadow-sm rounded-3 mb-4 p-4">
    <div class="d-flex align-items-start gap-3">
        <div class="avatar-box bg-danger text-white rounded-circle d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; min-width: 44px; font-size: 1.25rem;">
            <i class="bi bi-exclamation-triangle-fill text-danger"></i>
        </div>
        <div>
            <h5 class="fw-bold mb-1 text-dark">Subscription Limit Exceeded!</h5>
            <p class="mb-0 text-muted small">Your current plan allows for only <strong>{{ auth()->user()->business->plan->max_dukas }}</strong> active branches. You have <strong>{{ $excessCount }}</strong> extra active branches.</p>
            <p class="small mb-0 mt-2 text-danger fw-bold"><i class="bi bi-info-circle-fill me-1"></i> Please inactivate some branches to restore full system functionality.</p>
        </div>
    </div>
</div>
@endif

<div class="br-card">
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="bg-light text-muted" style="border-bottom: 1px solid var(--sf-border-color);">
                <tr>
                    <th class="ps-4 py-3 text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.branch_details') }}</th>
                    <th class="py-3 text-center text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.code') }}</th>
                    <th class="py-3 text-center text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.status') }}</th>
                    <th class="py-3 text-center text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.main') }}</th>
                    <th class="py-3 text-center text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.location') }}</th>
                    <th class="pe-4 py-3 text-end text-uppercase small fw-bold" style="font-size: 11px; letter-spacing: 0.5px;">{{ __('messages.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($branches as $branch)
                <tr>
                    <td class="ps-4 py-3.5">
                        <div class="d-flex align-items-center gap-3">
                            @if($branch->logo)
                                <img src="{{ asset('storage/' . $branch->logo) }}" alt="{{ $branch->name }}" class="rounded-3 border shadow-sm" style="width: 44px; height: 44px; object-fit: cover;">
                            @else
                                <div class="avatar-box bg-primary-soft rounded-3 d-flex align-items-center justify-content-center" style="width: 44px; height: 44px; font-size: 1.25rem;">
                                    <i class="bi bi-shop"></i>
                                </div>
                            @endif
                            <div>
                                <div class="d-flex align-items-center gap-2">
                                    <h6 class="mb-0 fw-bold text-dark" style="font-size: 0.95rem;">{{ $branch->name }}</h6>
                                    @if(($branch->type ?? 'both') === 'product')
                                        <span class="badge bg-success-soft px-2 py-0.5 rounded-pill" style="font-size: 0.68rem; font-weight: 700;">Product</span>
                                    @elseif(($branch->type ?? 'both') === 'service')
                                        <span class="badge bg-info-soft px-2 py-0.5 rounded-pill" style="font-size: 0.68rem; font-weight: 700;">Service</span>
                                    @else
                                        <span class="badge bg-primary-soft px-2 py-0.5 rounded-pill" style="font-size: 0.68rem; font-weight: 700;">Both</span>
                                    @endif
                                </div>
                                <div class="text-muted small mt-0.5 d-flex align-items-center gap-2 flex-wrap" style="font-size: 12px;">
                                    <span><i class="bi bi-telephone me-1 text-muted"></i>{{ $branch->phone ?? 'N/A' }}</span>
                                    @if($branch->whatsapp_number)
                                        <span class="text-success"><i class="bi bi-whatsapp me-1"></i>{{ $branch->whatsapp_number }}</span>
                                    @endif
                                    @if($branch->city)
                                        <span class="text-secondary"><i class="bi bi-geo-alt me-1"></i>{{ $branch->city }}</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </td>
                    <td class="text-center py-3">
                        <span class="badge bg-light text-dark border fw-bold px-3 py-1.5 rounded-pill small" style="font-size: 0.8rem; letter-spacing: 0.5px;">
                            {{ $branch->code }}
                        </span>
                    </td>
                    <td class="text-center py-3">
                        @if($branch->status === 'active')
                        <span class="badge bg-success-soft px-3 py-1.5 rounded-pill fw-bold" style="font-size: 0.72rem;">
                            <i class="bi bi-check-circle-fill me-1"></i> {{ __('messages.active_status') }}
                        </span>
                        @else
                        <span class="badge bg-soft-secondary text-secondary px-3 py-1.5 rounded-pill fw-bold" style="font-size: 0.72rem;">
                            <i class="bi bi-x-circle-fill me-1"></i> {{ __('messages.inactive_status') }}
                        </span>
                        @endif
                    </td>
                    <td class="text-center py-3">
                        @if($branch->is_main)
                        <div class="text-warning fs-5" title="Main Branch">
                            <i class="bi bi-star-fill"></i>
                        </div>
                        @else
                        <span class="text-muted opacity-25">-</span>
                        @endif
                    </td>
                    <td class="text-center py-3">
                        @if($branch->latitude && $branch->longitude)
                        <a href="https://www.google.com/maps?q={{ $branch->latitude }},{{ $branch->longitude }}" target="_blank" class="btn btn-icon bg-info-soft rounded-circle" title="View on map">
                            <i class="bi bi-geo-alt-fill"></i>
                        </a>
                        @else
                        <span class="text-muted small">Not Set</span>
                        @endif
                    </td>
                    <td class="pe-4 py-3 text-end">
                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('tenant.branches.edit', $branch->id) }}" class="btn btn-icon bg-primary-soft rounded-circle text-primary" title="Edit">
                                <i class="bi bi-pencil-square"></i>
                            </a>
                            @if(!$branch->is_main)
                            <form action="{{ route('tenant.branches.destroy', $branch->id) }}" method="POST" onsubmit="return confirm('Are you sure you want to delete this branch?');" class="d-inline">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-icon bg-danger-soft rounded-circle text-danger" title="Delete">
                                    <i class="bi bi-trash-fill"></i>
                                </button>
                            </form>
                            @endif
                        </div>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="6" class="text-center py-5">
                        <div class="py-4">
                            <i class="bi bi-shop fs-1 text-muted opacity-50 mb-3 d-block"></i>
                            <h5 class="fw-bold text-dark">{{ __('messages.no_branches_found') }}</h5>
                            <p class="text-muted small mb-4">{{ __('messages.no_branches_desc') }}</p>
                            <a href="{{ route('tenant.branches.create') }}" class="btn btn-primary px-4 py-2 fw-bold rounded-3">{{ __('messages.add_your_first_branch') }}</a>
                        </div>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection