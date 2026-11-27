@extends('layouts.business')

@php
    $isSw = app()->getLocale() === 'sw';
@endphp

@section('title', $isSw ? 'AI Background Remover — Vifurushi na Malipo' : 'AI Background Remover — Plans & Billing')

@push('styles')
    @include('tenant.inventory.partials.styles')
    <style>
        .bg-plan-card {
            border-radius: 16px;
            border: 1px solid #f0f2f5;
            background: #ffffff;
            box-shadow: 0 1px 3px rgba(16, 24, 40, 0.06);
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }
        .bg-plan-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 24px rgba(16, 24, 40, 0.08);
        }
        .bg-plan-popular {
            border: 2px solid #1264f4 !important;
            box-shadow: 0 10px 28px rgba(18, 100, 244, 0.14);
        }
        .bg-sys-btn-outline {
            border: 1px solid #c8d6eb;
            color: #475467;
            font-weight: 600;
            font-size: 13.5px;
            background: #ffffff;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
            transition: all 0.2s ease;
        }
        .bg-sys-btn-outline:hover {
            border-color: #1264f4;
            color: #1264f4;
            background: #f8fbff;
        }
        .bg-sys-btn-primary {
            background-color: #1264f4;
            border-color: #1264f4;
            color: #ffffff;
            font-weight: 600;
            font-size: 13.5px;
            box-shadow: 0 1px 2px rgba(16, 24, 40, 0.05);
            transition: all 0.2s ease;
        }
        .bg-sys-btn-primary:hover {
            background-color: #0f54d1;
            border-color: #0f54d1;
            color: #ffffff;
        }
    </style>
@endpush

@section('content')
<div class="inventory-page">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="mb-1 fw-bold text-dark" style="font-size: 26px; letter-spacing: -0.5px;">
                {{ $isSw ? 'Vifurushi vya AI Background Remover' : 'AI Background Remover Plans & Billing' }}
            </h3>
            <p class="text-muted mb-0" style="font-size: 14px;">
                {{ $isSw
                    ? 'Chagua kifurushi cha kila mwezi kinacholingana na mahitaji ya picha za biashara yako.'
                    : 'Choose a monthly subscription plan that matches your business image processing needs.' }}
            </p>
        </div>
        <a href="{{ route('tenant.bg-remover.index') }}" class="btn rounded-pill px-4 py-2 d-flex align-items-center gap-2 bg-sys-btn-outline">
            <i class="bi bi-arrow-left"></i>
            <span>{{ $isSw ? 'Rudi Kwenye AI Studio' : 'Back to AI Studio' }}</span>
        </a>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show rounded-4 shadow-sm mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    @if($activeSubscription)
        <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: #ffffff; border: 1px solid #f0f2f5;">
            <div class="card-body p-4 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div class="d-flex align-items-center gap-3">
                    <div class="inventory-summary-icon--products rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px; background-color: #edf4ff; color: #1264f4; flex-shrink: 0;">
                        <i class="bi bi-layers fs-4"></i>
                    </div>
                    <div>
                        <span class="text-uppercase text-muted fw-bold d-block mb-1" style="font-size: 11px; letter-spacing: 0.5px;">
                            {{ $isSw ? 'KIFURUSHI CHAKO CHA SASA' : 'YOUR CURRENT ACTIVE PLAN' }}
                        </span>
                        <h4 class="fw-bold mb-1 text-dark">{{ $activeSubscription->plan->name ?? 'Active Plan' }}</h4>
                        <p class="mb-0 text-muted small">
                            {{ $isSw ? 'Picha zilizobaki:' : 'Remaining quota:' }}
                            <strong class="text-dark">{{ number_format($activeSubscription->remainingImages()) }}</strong> / {{ number_format($activeSubscription->image_limit) }}
                            • {{ $isSw ? 'Inaisha:' : 'Expires:' }}
                            <strong class="text-dark">{{ $activeSubscription->ends_at->format('d M Y, H:i') }}</strong>
                        </p>
                    </div>
                </div>
                <a href="{{ route('tenant.bg-remover.index') }}" class="btn rounded-pill px-4 py-2 bg-sys-btn-primary">
                    <i class="bi bi-magic me-1"></i> {{ $isSw ? 'Fungua Studio ya Picha' : 'Open AI Studio' }}
                </a>
            </div>
        </div>
    @endif

    <!-- Pricing Plans Grid -->
    <div class="row g-4 mb-5">
        @foreach($plans->where('slug', '!=', 'free-trial') as $plan)
            @php
                $isPopular = $plan->slug === 'business';
            @endphp
            <div class="col-md-4">
                <div class="card bg-plan-card h-100 {{ $isPopular ? 'bg-plan-popular' : '' }}">
                    <div class="card-body p-4 d-flex flex-column">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <h4 class="fw-bold mb-0 text-dark">{{ $plan->name }}</h4>
                            @if($isPopular)
                                <span class="badge rounded-pill px-3 py-1" style="background-color: #edf4ff; color: #1264f4; font-weight: 700;">
                                    {{ $isSw ? 'Chaguo Bora' : 'Most Popular' }}
                                </span>
                            @endif
                        </div>
                        <p class="text-muted small mb-4">{{ $plan->description }}</p>

                        <div class="mb-4">
                            <span class="display-6 fw-bold" style="color: #1264f4;">TZS {{ number_format($plan->price_tzs) }}</span>
                            <span class="text-muted">/ {{ $plan->duration_days }} {{ $isSw ? 'siku' : 'days' }}</span>
                        </div>

                        <ul class="list-unstyled mb-4 flex-grow-1 small">
                            <li class="mb-2 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill text-success"></i>
                                <span>
                                    @if($isSw)
                                        Hadi <strong>picha {{ number_format($plan->image_limit) }}</strong> kwa mwezi
                                    @else
                                        Up to <strong>{{ number_format($plan->image_limit) }} images</strong> per month
                                    @endif
                                </span>
                            </li>
                            <li class="mb-2 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill text-success"></i>
                                <span>{{ $isSw ? 'Zoom 500% + Brashi ya Kuhariri Bure' : '500% Zoom + Precision Touch-Up Brush' }}</span>
                            </li>
                            <li class="mb-2 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill text-success"></i>
                                <span>{{ $isSw ? 'Unganisha picha moja kwa moja na Bidhaa' : 'Direct 1-Click Link to Inventory Products' }}</span>
                            </li>
                            <li class="mb-2 d-flex align-items-center gap-2">
                                <i class="bi bi-check-circle-fill text-success"></i>
                                <span>{{ $isSw ? 'Picha zilizofeli hazikatwi kwenye quota' : 'Failed jobs never deduct from your quota' }}</span>
                            </li>
                        </ul>

                        <a href="{{ route('tenant.bg-remover.checkout', $plan->slug) }}"
                           class="btn {{ $isPopular ? 'bg-sys-btn-primary' : 'bg-sys-btn-outline' }} rounded-pill py-2 fw-bold w-100">
                            {{ $isSw ? "Chagua {$plan->name} & Lipia" : "Choose {$plan->name} & Subscribe" }}
                        </a>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    <div class="row g-4">
        <!-- Payment History -->
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: #ffffff; border: 1px solid #f0f2f5;">
                <div class="card-header bg-transparent border-bottom py-3 px-4">
                    <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">
                        <i class="bi bi-receipt me-2" style="color: #1264f4;"></i>
                        {{ $isSw ? 'Historia ya Malipo ya AI Background Remover' : 'AI Background Remover Billing History' }}
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ $isSw ? 'Tarehe' : 'Date' }}</th>
                                    <th>{{ $isSw ? 'Kifurushi' : 'Plan' }}</th>
                                    <th>{{ $isSw ? 'Kiasi (TZS)' : 'Amount (TZS)' }}</th>
                                    <th>Reference</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($payments as $payment)
                                    <tr>
                                        <td class="small">{{ $payment->created_at->format('d M Y H:i') }}</td>
                                        <td>
                                            <span class="fw-semibold">{{ $payment->plan->name ?? '—' }}</span>
                                            <small class="text-muted d-block">{{ $payment->duration_months }} {{ $isSw ? 'Mwezi' : 'Month(s)' }}</small>
                                        </td>
                                        <td class="fw-bold">{{ number_format($payment->amount_tzs) }}</td>
                                        <td><code>{{ $payment->reference }}</code></td>
                                        <td>
                                            @if($payment->status === 'paid')
                                                <span class="badge bg-success-subtle text-success">Paid / Approved</span>
                                            @elseif($payment->status === 'pending')
                                                <span class="badge bg-warning-subtle text-warning">Pending Verification</span>
                                            @elseif($payment->status === 'refunded')
                                                <span class="badge bg-info-subtle text-info">Refunded</span>
                                            @else
                                                <span class="badge bg-danger-subtle text-danger">Rejected</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="text-center text-muted py-4">
                                            {{ $isSw ? 'Hakuna malipo yaliyorekodiwa bado.' : 'No payments recorded yet.' }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if($payments->hasPages())
                    <div class="card-footer bg-transparent">
                        {{ $payments->links() }}
                    </div>
                @endif
            </div>
        </div>

        <!-- Quota Usage Log -->
        <div class="col-lg-5">
            <div class="card border-0 shadow-sm rounded-4 h-100" style="background: #ffffff; border: 1px solid #f0f2f5;">
                <div class="card-header bg-transparent border-bottom py-3 px-4">
                    <h5 class="fw-bold mb-0 text-dark" style="font-size: 1.05rem;">
                        <i class="bi bi-activity me-2" style="color: #1264f4;"></i>
                        {{ $isSw ? 'Rekodi ya Matumizi ya Quota' : 'Quota Usage Activity Log' }}
                    </h5>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm align-middle mb-0">
                            <thead class="table-light">
                                <tr>
                                    <th>{{ $isSw ? 'Tukio' : 'Action' }}</th>
                                    <th>{{ $isSw ? 'Maelezo' : 'Details' }}</th>
                                    <th class="text-end">{{ $isSw ? 'Zimetumika' : 'Used' }}</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($usageLogs as $log)
                                    <tr>
                                        <td>
                                            @if($log->action === 'consume')
                                                <span class="badge bg-success-subtle text-success">Consumed</span>
                                            @elseif($log->action === 'reserve')
                                                <span class="badge bg-warning-subtle text-warning">Reserved</span>
                                            @elseif($log->action === 'release')
                                                <span class="badge bg-info-subtle text-info">Released</span>
                                            @else
                                                <span class="badge bg-secondary-subtle text-secondary">{{ $log->action }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            <div class="small">{{ $log->notes ?? $log->note ?? ($log->job?->original_filename ?? '—') }}</div>
                                            <div class="text-muted" style="font-size: 0.72rem;">{{ $log->created_at->format('d M H:i:s') }}</div>
                                        </td>
                                        <td class="text-end fw-bold small">{{ $log->used_after }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="3" class="text-center text-muted py-4">
                                            {{ $isSw ? 'Hakuna matumizi bado.' : 'No quota activity recorded yet.' }}
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                @if(method_exists($usageLogs, 'hasPages') && $usageLogs->hasPages())
                    <div class="card-footer bg-transparent">
                        {{ $usageLogs->links() }}
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
