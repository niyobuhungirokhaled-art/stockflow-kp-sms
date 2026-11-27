@extends('layouts.business')

@section('title', 'Stock Transfer ' . $transfer->transfer_number . ' | ' . config('app.name', 'StockFlowKP'))

@section('content')
@php
    $remainingTransferQty = $transfer->items->sum(fn ($item) => max(0, (float) $item->quantity_sent - (float) ($item->quantity_received ?? 0)));
    $canReceiveTransfer = $transfer->status !== 'cancelled' && $remainingTransferQty > 0;
@endphp
<style>
    .transfer-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        box-shadow: 0 1px 3px rgba(0, 0, 0, 0.03);
    }
    .transfer-totals {
        --bs-table-bg: #f8fafc;
        --bs-table-color: #0f172a;
        --bs-table-border-color: #e2e8f0;
    }
    .transfer-totals > tr > td {
        background-color: var(--bs-table-bg);
        color: var(--bs-table-color);
        border-color: var(--bs-table-border-color);
        box-shadow: none;
    }
    html[data-bs-theme="dark"] .transfer-totals {
        --bs-table-bg: #0e172e;
        --bs-table-color: #e2e8f0;
        --bs-table-border-color: #1e293b;
    }
    .timeline-item {
        position: relative;
        padding-left: 28px;
        margin-bottom: 20px;
    }
    .timeline-item::before {
        content: '';
        position: absolute;
        left: 8px;
        top: 24px;
        bottom: -16px;
        width: 2px;
        background: #e2e8f0;
    }
    .timeline-item:last-child::before {
        display: none;
    }
    .timeline-icon {
        position: absolute;
        left: 0;
        top: 0;
        width: 18px;
        height: 18px;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 10px;
    }

    /* Dark Mode Overrides */
    html[data-bs-theme="dark"] .transfer-card {
        background-color: #0b1329 !important;
        border-color: #1e293b !important;
        color: #f8fafc !important;
    }
    html[data-bs-theme="dark"] .text-dark { color: #ffffff !important; }
    html[data-bs-theme="dark"] .text-muted { color: #94a3b8 !important; }
    html[data-bs-theme="dark"] .table { color: #cbd5e1 !important; }
    html[data-bs-theme="dark"] .table thead th { background-color: #0e172e !important; color: #94a3b8 !important; }
    html[data-bs-theme="dark"] .bg-light { background-color: #0e172e !important; }
</style>

<div class="container-fluid px-3 px-lg-4 py-3">
    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <div class="d-flex align-items-center gap-2">
                <h3 class="fw-extrabold text-dark mb-0" style="letter-spacing: -0.5px;">⚖️ {{ $transfer->transfer_number }}</h3>
                @if($transfer->status === 'completed' && $remainingTransferQty <= 0)
                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1.5 rounded-pill fs-7 fw-bold">
                        <i class="bi bi-check-all me-1"></i> {{ __('messages.completed_status') }}
                    </span>
                @elseif($remainingTransferQty > 0 && (float) $transfer->total_received_quantity > 0)
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1.5 rounded-pill fs-7 fw-bold">
                        <i class="bi bi-hourglass-split me-1"></i> Partially Received
                    </span>
                @elseif(in_array($transfer->status, ['pending', 'in_transit']))
                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle px-3 py-1.5 rounded-pill fs-7 fw-bold">
                        <i class="bi bi-truck me-1"></i> {{ __('messages.in_transit_status') }}
                    </span>
                @elseif($transfer->status === 'cancelled')
                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1.5 rounded-pill fs-7 fw-bold">
                        <i class="bi bi-x-circle me-1"></i> {{ __('messages.cancelled_status') }}
                    </span>
                @endif
            </div>
            <p class="text-muted small mb-0 mt-1">{{ __('messages.created_at_label') }}: {{ $transfer->created_at->format('d M Y, H:i') }}</p>
        </div>
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('tenant.stock-transfers.pdf', $transfer) }}" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold bg-white">
                <i class="bi bi-file-earmark-pdf me-1"></i> {{ $transfer->status === 'completed' ? __('messages.download_received_note') : __('messages.download_dispatch_note') }}
            </a>
            <a href="{{ route('tenant.stock-transfers.index') }}" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold bg-white">
                <i class="bi bi-arrow-left me-1"></i> {{ __('messages.back_to_list') }}
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Main Details -->
        <div class="col-lg-8">
            <!-- Items Table -->
            <div class="transfer-card p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3"><i class="bi bi-box-seam text-primary me-2"></i>{{ __('messages.items_on_transfer') }}</h5>
                <div class="table-responsive">
                    <table class="table align-middle mb-0" style="font-size: 0.9rem;">
                        <thead>
                            <tr class="bg-light">
                                <th>{{ __('messages.product') }}</th>
                                <th class="text-center">{{ __('messages.sent_qty') }}</th>
                                <th class="text-center">{{ __('messages.received_qty') }}</th>
                                <th class="text-center">Remaining</th>
                                <th class="text-end">{{ __('messages.unit_cost') }}</th>
                                <th class="text-end">{{ __('messages.total') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($transfer->items as $item)
                            @php
                                $itemReceivedQty = (float) ($item->quantity_received ?? 0);
                                $itemRemainingQty = max(0, (float) $item->quantity_sent - $itemReceivedQty);
                            @endphp
                            <tr>
                                <td>
                                    <span class="fw-bold text-dark d-block fs-6">{{ $item->product?->name }}</span>
                                    <div class="d-flex align-items-center flex-wrap gap-2 mt-1">
                                        @if($item->product?->category)
                                        <span class="badge bg-light text-dark border"><i class="bi bi-tag-fill me-1 text-primary"></i> {{ $item->product->category->name }}</span>
                                        @endif
                                        @if($item->product?->unit)
                                        <span class="badge bg-light text-dark border"><i class="bi bi-ruler me-1 text-secondary"></i> {{ $item->product->unit->name }}</span>
                                        @endif
                                        @if($item->product?->sku)
                                        <small class="text-muted">SKU: {{ $item->product->sku }}</small>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-center fw-bold fs-6">
                                    {{ format_quantity($item->quantity_sent) }} {{ $item->product?->unit?->name ?? '' }}
                                    @if($item->input_unit_name && (float) $item->conversion_factor != 1)
                                        <small class="d-block text-muted">{{ format_quantity($item->input_quantity) }} {{ $item->input_unit_name }}</small>
                                    @endif
                                </td>
                                <td class="text-center fw-bold fs-6 {{ $item->quantity_received !== null ? 'text-success' : 'text-muted' }}">
                                    {{ $item->quantity_received !== null ? format_quantity($itemReceivedQty) . ' ' . ($item->product?->unit?->name ?? '') : '-' }}
                                </td>
                                <td class="text-center fw-bold fs-6 {{ $itemRemainingQty > 0 ? 'text-warning' : 'text-success' }}">
                                    {{ format_quantity($itemRemainingQty) }} {{ $item->product?->unit?->name ?? '' }}
                                </td>
                                <td class="text-end">
                                    {{ $currency }} {{ number_format($item->unit_cost, 2) }}
                                </td>
                                <td class="text-end fw-bold text-dark">
                                    {{ $currency }} {{ number_format($item->total_cost, 2) }}
                                </td>
                            </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="transfer-totals">
                            <tr class="fw-bold">
                                <td>{{ __('messages.subtotal_cost') }}</td>
                                <td class="text-center text-primary fs-6">{{ format_quantity($transfer->total_sent_quantity) }}</td>
                                <td class="text-center text-success fs-6">{{ $transfer->total_received_quantity ? format_quantity($transfer->total_received_quantity) : '-' }}</td>
                                <td class="text-center text-warning fs-6">{{ format_quantity($remainingTransferQty) }}</td>
                                <td></td>
                                <td class="text-end text-primary fs-6">{{ $currency }} {{ number_format($transfer->total_cost, 2) }}</td>
                            </tr>
                            @if(($transfer->shipping_cost ?? 0) > 0)
                            <tr>
                                <td colspan="5" class="fw-semibold text-muted"><i class="bi bi-truck me-1"></i> {{ __('messages.shipping_cost') }}</td>
                                <td class="text-end fw-bold text-dark">{{ $currency }} {{ number_format($transfer->shipping_cost, 2) }}</td>
                            </tr>
                            @endif
                            <tr class="fw-extrabold fs-6">
                                <td colspan="5" class="text-dark">{{ __('messages.grand_total_cost') }}</td>
                                <td class="text-end text-success fs-6">{{ $currency }} {{ number_format($transfer->total_cost + ($transfer->shipping_cost ?? 0), 2) }}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- Receiving History -->
            <div class="transfer-card p-4 mb-4">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                    <h5 class="fw-bold text-dark mb-0">
                        <i class="bi bi-clock-history text-success me-2"></i>Receiving History
                    </h5>
                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-2">
                        {{ $transfer->receipts->count() }} batches
                    </span>
                </div>

                @if($transfer->receipts->isNotEmpty())
                    <div class="table-responsive">
                        <table class="table align-middle mb-0" style="font-size: 0.88rem;">
                            <thead>
                                <tr class="bg-light">
                                    <th>Receipt #</th>
                                    <th>Received By</th>
                                    <th>Date</th>
                                    <th>Products Received</th>
                                    <th class="text-end">Batch Qty</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transfer->receipts as $receipt)
                                <tr>
                                    <td class="fw-bold text-primary">{{ $receipt->receipt_number }}</td>
                                    <td>
                                        <span class="fw-bold text-dark d-block">{{ $receipt->receiver?->name ?? 'System' }}</span>
                                        <small class="text-muted">{{ $receipt->branch?->name ?? $transfer->toBranch?->name }}</small>
                                    </td>
                                    <td>
                                        <span class="fw-semibold text-dark">{{ $receipt->received_at?->format('d M Y') ?? '-' }}</span>
                                        <small class="text-muted d-block">{{ $receipt->received_at?->format('H:i') ?? '' }}</small>
                                    </td>
                                    <td>
                                        @foreach($receipt->items as $receiptItem)
                                            <div class="d-flex justify-content-between gap-3 py-1 border-bottom border-light">
                                                <span class="fw-semibold text-dark">{{ $receiptItem->product?->name }}</span>
                                                <span class="text-success fw-bold">
                                                    {{ format_quantity($receiptItem->quantity_received) }}
                                                    {{ $receiptItem->product?->unit?->name ?? '' }}
                                                </span>
                                            </div>
                                        @endforeach
                                    </td>
                                    <td class="text-end fw-extrabold text-success">
                                        {{ format_quantity($receipt->total_received_quantity) }}
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-4 bg-light rounded-3 border">
                        <i class="bi bi-inbox text-muted fs-3 d-block mb-2"></i>
                        <p class="text-muted mb-0">Bado hakuna batch iliyopokelewa kwenye transfer hii.</p>
                    </div>
                @endif
            </div>

            <!-- Notes & Cancellation Reasons -->
            @if($transfer->notes || $transfer->rejection_reason)
            <div class="transfer-card p-4">
                @if($transfer->notes)
                <div class="mb-3">
                    <h6 class="fw-bold text-dark"><i class="bi bi-card-text me-1 text-primary"></i> {{ __('messages.notes_instructions') }}:</h6>
                    <p class="mb-0 text-muted bg-light p-3 rounded-3 border">{{ $transfer->notes }}</p>
                </div>
                @endif

                @if($transfer->rejection_reason)
                <div>
                    <h6 class="fw-bold text-danger"><i class="bi bi-x-circle me-1"></i> {{ __('messages.cancellation_reason') }}:</h6>
                    <p class="mb-0 text-danger bg-danger-subtle p-3 rounded-3 border border-danger-subtle">{{ $transfer->rejection_reason }}</p>
                </div>
                @endif
            </div>
            @endif
        </div>

        <!-- Sidebar Info & Audit Trail -->
        <div class="col-lg-4">
            <!-- Branch Route Card -->
            <div class="transfer-card p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3"><i class="bi bi-geo-alt text-primary me-2"></i>{{ __('messages.transfer_route') }}</h5>
                <div class="d-flex align-items-center justify-content-between p-3 bg-light rounded-3 border mb-3">
                    <div>
                        <small class="text-muted d-block uppercase fw-bold" style="font-size: 10px;">{{ __('messages.from_branch') }}:</small>
                        <span class="fw-extrabold text-dark fs-6"><i class="bi bi-building me-1 text-primary"></i> {{ $transfer->fromBranch?->name }}</span>
                    </div>
                    <i class="bi bi-arrow-right fs-4 text-primary"></i>
                    <div>
                        <small class="text-muted d-block uppercase fw-bold" style="font-size: 10px;">{{ __('messages.to_branch') }}:</small>
                        <span class="fw-extrabold text-dark fs-6"><i class="bi bi-buildings-fill me-1 text-success"></i> {{ $transfer->toBranch?->name }}</span>
                    </div>
                </div>

                @if(($transfer->shipping_cost ?? 0) > 0)
                <div class="p-3 bg-light rounded-3 border">
                    <small class="text-muted d-block uppercase fw-bold" style="font-size: 10px;">{{ __('messages.shipping_cost') }}:</small>
                    <span class="fw-extrabold text-dark fs-6"><i class="bi bi-truck me-1 text-warning"></i> {{ $currency }} {{ number_format($transfer->shipping_cost, 2) }}</span>
                </div>
                @endif
            </div>

            <!-- Audit Trail / Accountability Card -->
            <div class="transfer-card p-4 mb-4">
                <h5 class="fw-bold text-dark mb-3"><i class="bi bi-shield-check text-primary me-2"></i>{{ __('messages.staff_verification') }}</h5>

                <!-- Timeline -->
                <div class="timeline">
                    <!-- Dispatcher -->
                    <div class="timeline-item">
                        <div class="timeline-icon bg-primary text-white">
                            <i class="bi bi-box-arrow-up-right"></i>
                        </div>
                        <span class="fw-bold text-dark d-block" style="font-size: 0.9rem;">{{ __('messages.sender') }}</span>
                        <span class="fw-semibold text-primary"><i class="bi bi-person-circle me-1"></i> {{ $transfer->sender?->name ?? 'System' }}</span>
                        <small class="text-muted d-block mt-0.5" style="font-size: 11px;">
                            {{ $transfer->dispatched_at ? $transfer->dispatched_at->format('d M Y, H:i') : $transfer->created_at->format('d M Y, H:i') }}
                        </small>
                    </div>

                    <!-- Receiver -->
                    <div class="timeline-item">
                        <div class="timeline-icon {{ $transfer->receiver ? 'bg-success text-white' : 'bg-secondary text-white' }}">
                            <i class="bi bi-box-arrow-in-down"></i>
                        </div>
                        <span class="fw-bold text-dark d-block" style="font-size: 0.9rem;">{{ __('messages.receiver') }}</span>
                        @if($transfer->receiver)
                            <span class="fw-semibold text-success"><i class="bi bi-check-circle-fill me-1"></i> {{ $transfer->receiver->name }}</span>
                            <small class="text-muted d-block mt-0.5" style="font-size: 11px;">
                                {{ $transfer->received_at ? $transfer->received_at->format('d M Y, H:i') : '-' }}
                            </small>
                        @else
                            <span class="text-muted italic" style="font-size: 12px;">{{ __('messages.pending_confirmation_from') }} {{ $transfer->toBranch?->name }}</span>
                        @endif
                    </div>

                    <!-- Canceller if any -->
                    @if($transfer->canceller)
                    <div class="timeline-item">
                        <div class="timeline-icon bg-danger text-white">
                            <i class="bi bi-x"></i>
                        </div>
                        <span class="fw-bold text-danger d-block" style="font-size: 0.9rem;">{{ __('messages.cancelled_by') }}</span>
                        <span class="fw-semibold text-danger"><i class="bi bi-x-circle me-1"></i> {{ $transfer->canceller->name }}</span>
                        <small class="text-muted d-block mt-0.5" style="font-size: 11px;">
                            {{ $transfer->cancelled_at ? $transfer->cancelled_at->format('d M Y, H:i') : '-' }}
                        </small>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Action Buttons for Pending Transfers -->
            @if($canReceiveTransfer)
            <div class="transfer-card p-4">
                <h5 class="fw-bold text-dark mb-3">Batch Receiving</h5>
                <p class="text-muted small">{{ __('transfer_units.receive_base') }}</p>
                <p class="text-muted small mb-3">Remaining to receive: <strong>{{ format_quantity($remainingTransferQty) }}</strong></p>

                @if(auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('receive_stock_transfer'))
                <button type="button" class="btn btn-success w-100 rounded-pill py-2.5 fw-bold mb-2 shadow-sm" data-bs-toggle="modal" data-bs-target="#receiveModal">
                    <i class="bi bi-box-arrow-in-down me-1"></i> Receive Batch
                </button>
                @endif

                @if(auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('cancel_stock_transfer'))
                <button type="button" class="btn btn-outline-danger w-100 rounded-pill py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#cancelModal">
                    <i class="bi bi-x-circle me-1"></i> {{ __('messages.cancel_transfer') }}
                </button>
                @endif
            </div>
            @endif
        </div>
    </div>
</div>

<!-- RECEIVE MODAL -->
@if($canReceiveTransfer)
<div class="modal fade" id="receiveModal" tabindex="-1" aria-labelledby="receiveModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content rounded-4 border-0">
            <form action="{{ route('tenant.stock-transfers.receive', $transfer) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-dark" id="receiveModalLabel">
                        <i class="bi bi-box-arrow-in-down text-success me-2"></i>Batch Receiving ({{ $transfer->transfer_number }})
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted small">Weka kiasi unachopokea sasa kwenye tawi la <strong>{{ $transfer->toBranch?->name }}</strong>. Unaweza kupokea kwa batch mpaka remaining iishe.</p>

                    <div class="table-responsive">
                        <table class="table align-middle">
                            <thead>
                                <tr class="bg-light">
                                    <th>{{ __('messages.product') }}</th>
                                    <th class="text-center">{{ __('messages.sent_qty') }}</th>
                                    <th class="text-center">Already received</th>
                                    <th class="text-center">Remaining</th>
                                    <th style="width: 25%;">Receive now</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($transfer->items as $item)
                                @php
                                    $alreadyReceived = (float) ($item->quantity_received ?? 0);
                                    $remainingQty = max(0, (float) $item->quantity_sent - $alreadyReceived);
                                @endphp
                                <tr>
                                    <td>
                                        <span class="fw-bold text-dark d-block">{{ $item->product?->name }}</span>
                                        <small class="text-muted">{{ $item->product?->unit?->name ?? 'Pcs' }}</small>
                                    </td>
                                    <td class="text-center fw-bold">
                                        {{ format_quantity($item->quantity_sent) }}
                                    </td>
                                    <td class="text-center fw-bold text-success">
                                        {{ format_quantity($alreadyReceived) }}
                                    </td>
                                    <td class="text-center fw-bold text-warning">
                                        {{ format_quantity($remainingQty) }}
                                    </td>
                                    <td>
                                        <input type="number" step="{{ $item->product?->acceptsDecimalQuantity() ? '0.001' : '1' }}" min="0" max="{{ number_format($remainingQty, 3, '.', '') }}"
                                            name="received_qty_{{ $item->id }}"
                                            class="form-control form-control-sm fw-bold text-success"
                                            value="{{ number_format($remainingQty, 3, '.', '') }}" {{ $remainingQty <= 0 ? 'readonly' : '' }} required>
                                    </td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>

                    <div class="p-3 bg-light rounded-3 border mt-3">
                        <small class="text-muted d-block uppercase fw-bold">{{ __('messages.receiver') }}:</small>
                        <span class="fw-bold text-success"><i class="bi bi-person-check-fill me-1"></i> {{ auth()->user()->name }}</span>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-success rounded-pill px-5 fw-bold shadow-sm">
                        <i class="bi bi-check-circle-fill me-1"></i> Confirm Batch Receive
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- CANCEL MODAL -->
<div class="modal fade" id="cancelModal" tabindex="-1" aria-labelledby="cancelModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0">
            <form action="{{ route('tenant.stock-transfers.cancel', $transfer) }}" method="POST">
                @csrf
                <div class="modal-header border-bottom">
                    <h5 class="modal-title fw-bold text-danger" id="cancelModalLabel">
                        <i class="bi bi-x-circle me-2"></i>{{ __('messages.cancel_transfer') }}
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body p-4">
                    <p class="text-muted small">{{ __('messages.cancel_transfer_confirm_msg') }} (<strong>{{ $transfer->fromBranch?->name }}</strong>).</p>

                    <div class="mb-3">
                        <label class="form-label fw-bold text-dark small">{{ __('messages.cancellation_reason') }}</label>
                        <textarea name="rejection_reason" class="form-control" rows="3" placeholder="{{ __('messages.enter_cancel_reason') }}" required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top">
                    <button type="button" class="btn btn-light rounded-pill px-4" data-bs-dismiss="modal">{{ __('messages.cancel') }}</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-bold shadow-sm">
                        <i class="bi bi-x-circle me-1"></i> {{ __('messages.cancel_transfer') }}
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
@endif
@endsection
