@extends('layouts.superadmin')

@section('title', 'SuperAdmin — AI Background Remover Management')

@section('content')
<div class="container-fluid py-4">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="fw-bold mb-1">AI Background Remover — Usimamizi wa Vifurushi na Malipo</h3>
            <p class="text-muted mb-0">Simamia bei za vifurushi, thibitisha malipo ya wateja, na fuatilia matumizi ya picha.</p>
        </div>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#createPlanModal">
                + Ongeza Kifurushi Kipya
            </button>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#manualPaymentModal">
                + Rekodi Malipo ya Moja kwa Moja
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <!-- KPI Cards -->
    <div class="row g-3 mb-4">
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Pending Payments</div>
                    <div class="fs-3 fw-bold text-warning">{{ number_format($stats['pending_payments']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Active Subscriptions</div>
                    <div class="fs-3 fw-bold text-success">{{ number_format($stats['active_subscriptions']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Total Paid Revenue</div>
                    <div class="fs-4 fw-bold text-primary">TZS {{ number_format($stats['total_revenue_tzs']) }}</div>
                </div>
            </div>
        </div>
        <div class="col-md-3 col-6">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="text-muted small">Processed Images (Success / Failed)</div>
                    <div class="fs-4 fw-bold">
                        <span class="text-success">{{ number_format($stats['images_completed']) }}</span>
                        <span class="text-muted fs-6">/</span>
                        <span class="text-danger fs-6">{{ number_format($stats['images_failed']) }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Subscription Plans Configuration -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3">
            <h5 class="fw-bold mb-0">1. Vifurushi na Bei (Plans Configuration)</h5>
        </div>
        <div class="card-body">
            <div class="row g-3">
                @foreach($plans as $plan)
                    <div class="col-md-4">
                        <form action="{{ route('superadmin.bg-remover.plans.update', $plan->id) }}" method="POST" class="border rounded-3 p-3 h-100">
                            @csrf
                            @method('PUT')
                            <div class="d-flex justify-content-between align-items-center mb-2">
                                <span class="badge {{ $plan->is_active ? 'bg-success' : 'bg-secondary' }}">
                                    {{ $plan->is_active ? 'Active' : 'Inactive' }}
                                </span>
                                <span class="small text-muted">Active Subs: <strong>{{ $plan->active_subscriptions_count }}</strong></span>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">Jina la Kifurushi</label>
                                <input type="text" name="name" value="{{ $plan->name }}" class="form-control form-control-sm" required>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-bold mb-1">Bei (TZS)</label>
                                    <input type="number" step="0.01" name="price_tzs" value="{{ $plan->price_tzs }}" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold mb-1">Idadi ya Picha</label>
                                    <input type="number" name="image_limit" value="{{ $plan->image_limit }}" class="form-control form-control-sm" required>
                                </div>
                            </div>
                            <div class="row g-2 mb-2">
                                <div class="col-6">
                                    <label class="form-label small fw-bold mb-1">Muda (Siku)</label>
                                    <input type="number" name="duration_days" value="{{ $plan->duration_days }}" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-6">
                                    <label class="form-label small fw-bold mb-1">Mpangilio (Order)</label>
                                    <input type="number" name="sort_order" value="{{ $plan->sort_order }}" class="form-control form-control-sm">
                                </div>
                            </div>
                            <div class="mb-2">
                                <label class="form-label small fw-bold mb-1">Maelezo</label>
                                <input type="text" name="description" value="{{ $plan->description }}" class="form-control form-control-sm">
                            </div>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" name="is_active" value="1" id="plan_active_{{ $plan->id }}" @checked($plan->is_active)>
                                <label class="form-check-label small" for="plan_active_{{ $plan->id }}">Kifurushi kinapatikana kwa wateja</label>
                            </div>
                            <button type="submit" class="btn btn-sm btn-primary w-100">Hifadhi Mabadiliko</button>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <!-- Payments Verification Table -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <h5 class="fw-bold mb-0">2. Uhakiki wa Malipo (Payments Verification)</h5>
            <div class="btn-group btn-group-sm">
                <a href="{{ route('superadmin.bg-remover.index') }}" class="btn {{ !$paymentStatus ? 'btn-primary' : 'btn-outline-primary' }}">Zote</a>
                <a href="{{ route('superadmin.bg-remover.index', ['payment_status' => 'pending']) }}" class="btn {{ $paymentStatus === 'pending' ? 'btn-primary' : 'btn-outline-primary' }}">Pending</a>
                <a href="{{ route('superadmin.bg-remover.index', ['payment_status' => 'paid']) }}" class="btn {{ $paymentStatus === 'paid' ? 'btn-primary' : 'btn-outline-primary' }}">Paid</a>
                <a href="{{ route('superadmin.bg-remover.index', ['payment_status' => 'rejected']) }}" class="btn {{ $paymentStatus === 'rejected' ? 'btn-primary' : 'btn-outline-primary' }}">Rejected</a>
                <a href="{{ route('superadmin.bg-remover.index', ['payment_status' => 'refunded']) }}" class="btn {{ $paymentStatus === 'refunded' ? 'btn-primary' : 'btn-outline-primary' }}">Refunded</a>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Tarehe</th>
                            <th>Biashara</th>
                            <th>Kifurushi</th>
                            <th>Kiasi (TZS)</th>
                            <th>Reference / Simu</th>
                            <th>Risiti</th>
                            <th>Status</th>
                            <th class="text-end">Hatua (Actions)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($payments as $payment)
                            <tr>
                                <td class="small">{{ $payment->created_at->format('d M Y H:i') }}</td>
                                <td>
                                    <div class="fw-bold">{{ $payment->business->name ?? '—' }}</div>
                                    <small class="text-muted">{{ $payment->user->name ?? '' }}</small>
                                </td>
                                <td>
                                    <span class="fw-semibold">{{ $payment->plan->name ?? '—' }}</span>
                                    <small class="text-muted d-block">Mwezi {{ $payment->duration_months }}</small>
                                </td>
                                <td class="fw-bold">{{ number_format($payment->amount_tzs) }}</td>
                                <td>
                                    <code>{{ $payment->reference }}</code>
                                    @if($payment->payer_phone)
                                        <div class="small text-muted">{{ $payment->payer_phone }}</div>
                                    @endif
                                </td>
                                <td>
                                    @if($payment->receipt_path)
                                        <a href="{{ route('superadmin.bg-remover.payments.receipt', $payment->id) }}" target="_blank" class="btn btn-sm btn-outline-secondary">
                                            Angalia Risiti
                                        </a>
                                    @else
                                        <span class="text-muted small">—</span>
                                    @endif
                                </td>
                                <td>
                                    @if($payment->status === 'paid')
                                        <span class="badge bg-success">Paid</span>
                                    @elseif($payment->status === 'pending')
                                        <span class="badge bg-warning text-dark">Pending</span>
                                    @elseif($payment->status === 'refunded')
                                        <span class="badge bg-info text-dark">Refunded</span>
                                    @else
                                        <span class="badge bg-danger">Rejected</span>
                                    @endif
                                </td>
                                <td class="text-end">
                                    @if($payment->status === 'pending')
                                        <div class="d-inline-flex gap-1">
                                            <form action="{{ route('superadmin.bg-remover.payments.approve', $payment->id) }}" method="POST">
                                                @csrf
                                                <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                            </form>
                                            <form action="{{ route('superadmin.bg-remover.payments.reject', $payment->id) }}" method="POST">
                                                @csrf
                                                <input type="hidden" name="admin_notes" value="Reference haikupatikana">
                                                <button type="submit" class="btn btn-sm btn-outline-danger">Reject</button>
                                            </form>
                                        </div>
                                    @elseif($payment->status === 'paid')
                                        <form action="{{ route('superadmin.bg-remover.payments.refund', $payment->id) }}" method="POST" class="d-inline"
                                              onsubmit="return confirm('Una uhakika unataka kurejesha (refund) malipo haya na kusitisha subscription yake?');">
                                            @csrf
                                            <button type="submit" class="btn btn-sm btn-outline-warning">Refund &amp; Cancel</button>
                                        </form>
                                    @else
                                        <span class="text-muted small">{{ $payment->reviewer->name ?? 'Reviewed' }}</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-muted py-4">Hakuna malipo yaliyopatikana.</td>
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

    <!-- Subscriptions & Quota Management -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-header bg-transparent py-3">
            <h5 class="fw-bold mb-0">3. Subscriptions za Biashara &amp; Udhibiti wa Quota</h5>
        </div>
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Biashara</th>
                            <th>Kifurushi</th>
                            <th>Quota (Used / Reserved / Limit)</th>
                            <th>Kipindi</th>
                            <th>Status na Marekebisho</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($subscriptions as $sub)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $sub->business->name ?? '—' }}</div>
                                    <small class="text-muted">{{ $sub->business->code ?? '' }}</small>
                                </td>
                                <td>{{ $sub->plan->name ?? '—' }}</td>
                                <td>
                                    <strong>{{ $sub->images_used }}</strong> used •
                                    <span class="text-warning">{{ $sub->images_reserved }} reserved</span> •
                                    <span class="text-primary fw-bold">{{ $sub->remainingImages() }} remaining</span>
                                    (Limit: {{ $sub->image_limit }})
                                </td>
                                <td class="small">
                                    {{ $sub->starts_at?->format('d M Y') }} → {{ $sub->ends_at?->format('d M Y') }}
                                </td>
                                <td>
                                    <form action="{{ route('superadmin.bg-remover.subscriptions.adjust', $sub->id) }}" method="POST" class="row g-2 align-items-center">
                                        @csrf
                                        @method('PUT')
                                        <div class="col-auto">
                                            <select name="status" class="form-select form-select-sm">
                                                @foreach(['active', 'suspended', 'expired', 'cancelled'] as $st)
                                                    <option value="{{ $st }}" @selected($sub->status === $st)>{{ ucfirst($st) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-auto" style="width: 110px;">
                                            <input type="number" name="image_limit" value="{{ $sub->image_limit }}" class="form-control form-control-sm" title="Image Limit">
                                        </div>
                                        <div class="col-auto">
                                            <button type="submit" class="btn btn-sm btn-outline-primary">Update</button>
                                        </div>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">Hakuna subscriptions bado.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Create New Plan -->
<div class="modal fade" id="createPlanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('superadmin.bg-remover.plans.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Unda Kifurushi Kipya cha AI Background Remover</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Jina la Kifurushi</label>
                    <input type="text" name="name" class="form-control" placeholder="Mfano: Enterprise" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-bold">Bei (TZS)</label>
                        <input type="number" step="0.01" name="price_tzs" class="form-control" placeholder="50000" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold">Idadi ya Picha</label>
                        <input type="number" name="image_limit" class="form-control" placeholder="2500" required>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-bold">Muda (Siku)</label>
                        <input type="number" name="duration_days" value="30" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold">Mpangilio (Sort Order)</label>
                        <input type="number" name="sort_order" value="4" class="form-control">
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Maelezo</label>
                    <textarea name="description" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Funga</button>
                <button type="submit" class="btn btn-primary">Unda Kifurushi</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Record Manual Payment -->
<div class="modal fade" id="manualPaymentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form action="{{ route('superadmin.bg-remover.payments.store-manual') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title fw-bold">Rekodi Malipo na Washa Subscription</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-bold">Chagua Biashara</label>
                    <select name="business_id" class="form-select" required>
                        <option value="">-- Chagua Biashara --</option>
                        @foreach($businesses as $biz)
                            <option value="{{ $biz->id }}">{{ $biz->name }} ({{ $biz->code }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Chagua Kifurushi</label>
                    <select name="plan_id" class="form-select" required>
                        @foreach($plans as $plan)
                            <option value="{{ $plan->id }}">{{ $plan->name }} — TZS {{ number_format($plan->price_tzs) }} ({{ $plan->image_limit }} picha)</option>
                        @endforeach
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-bold">Miezi</label>
                        <input type="number" name="duration_months" value="1" min="1" max="12" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold">Kiasi Kilicholipwa (TZS)</label>
                        <input type="number" step="0.01" name="amount_tzs" value="15000" class="form-control" required>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Transaction Reference</label>
                    <input type="text" name="reference" class="form-control" placeholder="ADMIN-REF-..." required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-bold">Maelezo ya Admin</label>
                    <input type="text" name="admin_notes" class="form-control" placeholder="Malipo ya moja kwa moja">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Funga</button>
                <button type="submit" class="btn btn-primary">Rekodi &amp; Washa</button>
            </div>
        </form>
    </div>
</div>
@endsection

