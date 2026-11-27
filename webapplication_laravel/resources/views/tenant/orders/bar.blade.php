@extends('layouts.business')

@section('title', 'Kitchen / Bar Display')

@push('styles')
<style>
    .kds-board {
        display: flex;
        gap: 24px;
        overflow-x: auto;
        padding-bottom: 20px;
        min-height: 70vh;
    }
    
    .kds-column {
        flex: 1;
        min-width: 350px;
        max-width: 500px;
        background: #f8fafc;
        border-radius: 16px;
        padding: 16px;
        display: flex;
        flex-direction: column;
        gap: 16px;
        border: 1px solid #e2e8f0;
    }
    
    .kds-column-header {
        font-size: 16px;
        font-weight: 800;
        color: #1e293b;
        padding-bottom: 12px;
        border-bottom: 2px solid #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .kds-card {
        background: #ffffff;
        border-radius: 12px;
        border: 1px solid #e2e8f0;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05);
        transition: transform 0.2s, box-shadow 0.2s;
    }

    .kds-card:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 15px -3px rgba(0, 0, 0, 0.1);
    }

    .kds-card.urgent {
        border-left: 4px solid #ef4444;
    }

    .table-badge {
        font-size: 20px;
        font-weight: 900;
        color: #111827;
        background: #f1f5f9;
        padding: 6px 12px;
        border-radius: 8px;
        border: 1px solid #cbd5e1;
    }
    
    .time-badge {
        font-size: 12px;
        font-weight: 700;
        color: #64748b;
    }

    .kds-item {
        font-size: 15px;
        font-weight: 600;
        color: #334155;
        padding: 8px 0;
        border-bottom: 1px dashed #e2e8f0;
        display: flex;
        justify-content: space-between;
        align-items: flex-start;
    }
    
    .kds-item:last-child {
        border-bottom: none;
    }

    .qty-badge {
        background: #1e293b;
        color: #fff;
        font-size: 14px;
        font-weight: 800;
        padding: 2px 8px;
        border-radius: 6px;
        margin-right: 12px;
    }
</style>
@endpush

@section('content')
<div class="row mb-4 card">
    <div class="col-12 d-flex justify-content-between align-items-center mt-4">
        <div>
            <h3 class="mb-1 fw-bold text-dark"><i class="ri-restaurant-2-line text-primary me-2"></i>Kitchen & Bar Display</h3>
            <p class="text-muted mb-0">Live orders coming from tables. Process them from left to right.</p>
        </div>
        <div>
            <button class="btn btn-outline-primary rounded-pill fw-bold px-4" onclick="window.location.reload()">
                <i class="ri-refresh-line me-1"></i> Refresh Board
            </button>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                
                <ul class="nav nav-tabs nav-tabs-custom mb-4" id="barOrdersTab" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active fw-bold px-4" id="pending-tab" data-bs-toggle="tab" data-bs-target="#pending" type="button" role="tab" aria-controls="pending" aria-selected="true">
                            <i class="ri-fire-line text-danger me-1"></i> New Orders <span class="badge bg-danger rounded-pill ms-2">{{ $pendingOrders->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold px-4" id="processing-tab" data-bs-toggle="tab" data-bs-target="#processing" type="button" role="tab" aria-controls="processing" aria-selected="false">
                            <i class="ri-loader-4-line text-warning me-1"></i> Being Prepared <span class="badge bg-warning text-dark rounded-pill ms-2">{{ $processingOrders->count() }}</span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link fw-bold px-4" id="served-tab" data-bs-toggle="tab" data-bs-target="#served" type="button" role="tab" aria-controls="served" aria-selected="false">
                            <i class="ri-checkbox-circle-line text-success me-1"></i> Served & Unpaid <span class="badge bg-success rounded-pill ms-2">{{ $servedUnpaidOrders->count() }}</span>
                        </button>
                    </li>
                </ul>

                <div class="tab-content" id="barOrdersTabContent">
                    <!-- PENDING TAB -->
                    <div class="tab-pane fade show active" id="pending" role="tabpanel" aria-labelledby="pending-tab">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-soft-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4">Table</th>
                                        <th>Time Waiting</th>
                                        <th>Order Details</th>
                                        <th>Customer & Bill</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($pendingOrders as $order)
                                        @php
                                            $minutesAgo = $order->created_at->diffInMinutes(now());
                                            $isUrgent = $minutesAgo > 15;
                                        @endphp
                                        <tr class="{{ $isUrgent ? 'bg-soft-danger' : '' }}">
                                            <td class="ps-4">
                                                <div class="table-badge d-inline-block px-3 py-2 bg-light border rounded fw-bold fs-5 text-dark">
                                                    T-{{ $order->table->table_number ?? '?' }}
                                                </div>
                                                <div class="small text-muted mt-2 fw-semibold">#{{ $order->order_number }}</div>
                                            </td>
                                            <td>
                                                <span class="badge {{ $isUrgent ? 'bg-danger' : 'bg-secondary' }} px-2 py-1 fs-6">
                                                    <i class="ri-time-line"></i> {{ $order->created_at->diffForHumans() }}
                                                </span>
                                            </td>
                                            <td>
                                                <ul class="list-unstyled mb-0">
                                                    @foreach($order->items as $item)
                                                        <li class="mb-1">
                                                            <span class="badge bg-dark rounded-pill me-2">{{ $item->quantity }}</span>
                                                            <span class="fw-semibold text-dark">{{ $item->product->name ?? 'Unknown Item' }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <span class="fw-bold">{{ $order->customer_name ?? ($order->user ? $order->user->name : 'Walk-in Guest') }}</span>
                                                    <span class="fw-bold fs-6 text-primary mt-1">TZS {{ number_format($order->total_amount) }}</span>
                                                    <div>
                                                        @if($order->payment_status == 'paid')
                                                            <span class="badge bg-success mt-1 px-2">Paid</span>
                                                        @else
                                                            <span class="badge bg-danger mt-1 px-2">Unpaid (Anadaiwa)</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <button type="button" class="btn btn-outline-secondary fw-bold rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#orderModal{{ $order->id }}">
                                                        <i class="ri-bill-line me-1"></i> View Bill
                                                    </button>
                                                    <form action="{{ route('tenant.orders.update', $order) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="status" value="processing">
                                                        <input type="hidden" name="payment_status" value="{{ $order->payment_status }}">
                                                        <button type="submit" class="btn btn-primary fw-bold rounded-pill shadow-sm">
                                                            <i class="ri-play-fill me-1"></i> Prepare
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-5 text-muted">
                                                <i class="ri-check-double-line fa-3x opacity-20 mb-3"></i>
                                                <p class="mb-0 fw-semibold">No new orders waiting!</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- PROCESSING TAB -->
                    <div class="tab-pane fade" id="processing" role="tabpanel" aria-labelledby="processing-tab">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-soft-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4">Table</th>
                                        <th>Started</th>
                                        <th>Order Details</th>
                                        <th>Customer & Bill</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($processingOrders as $order)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="table-badge d-inline-block px-3 py-2 bg-light border rounded fw-bold fs-5 text-dark" style="border-color: #f59e0b !important;">
                                                    T-{{ $order->table->table_number ?? '?' }}
                                                </div>
                                                <div class="small text-muted mt-2 fw-semibold">#{{ $order->order_number }}</div>
                                            </td>
                                            <td>
                                                <span class="badge bg-warning text-dark px-2 py-1 fs-6">
                                                    <i class="ri-time-line"></i> {{ $order->created_at->diffForHumans() }}
                                                </span>
                                            </td>
                                            <td>
                                                <ul class="list-unstyled mb-0">
                                                    @foreach($order->items as $item)
                                                        <li class="mb-1">
                                                            <span class="badge bg-warning text-dark rounded-pill me-2">{{ $item->quantity }}</span>
                                                            <span class="fw-semibold text-dark">{{ $item->product->name ?? 'Unknown Item' }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <span class="fw-bold">{{ $order->customer_name ?? ($order->user ? $order->user->name : 'Walk-in Guest') }}</span>
                                                    <span class="fw-bold fs-6 text-primary mt-1">TZS {{ number_format($order->total_amount) }}</span>
                                                    <div>
                                                        @if($order->payment_status == 'paid')
                                                            <span class="badge bg-success mt-1 px-2">Paid</span>
                                                        @else
                                                            <span class="badge bg-danger mt-1 px-2">Unpaid (Anadaiwa)</span>
                                                        @endif
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <button type="button" class="btn btn-outline-secondary fw-bold rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#orderModal{{ $order->id }}">
                                                        <i class="ri-bill-line me-1"></i> View Bill
                                                    </button>
                                                    <form action="{{ route('tenant.orders.update', $order) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="status" value="completed">
                                                        <input type="hidden" name="payment_status" value="{{ $order->payment_status }}">
                                                        <button type="submit" class="btn btn-success fw-bold rounded-pill shadow-sm">
                                                            <i class="ri-check-line me-1"></i> Served
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="4" class="text-center py-5 text-muted">
                                                <i class="ri-cup-line fa-3x opacity-20 mb-3"></i>
                                                <p class="mb-0 fw-semibold">Nothing is being prepared currently.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <!-- SERVED & UNPAID TAB -->
                    <div class="tab-pane fade" id="served" role="tabpanel" aria-labelledby="served-tab">
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="bg-soft-light text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4">Table</th>
                                        <th>Served Time</th>
                                        <th>Order Details</th>
                                        <th>Customer & Bill</th>
                                        <th class="text-end pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($servedUnpaidOrders as $order)
                                        <tr>
                                            <td class="ps-4">
                                                <div class="table-badge d-inline-block px-3 py-2 bg-light border rounded fw-bold fs-5 text-success" style="border-color: #10b981 !important;">
                                                    T-{{ $order->table->table_number ?? '?' }}
                                                </div>
                                                <div class="small text-muted mt-2 fw-semibold">#{{ $order->order_number }}</div>
                                            </td>
                                            <td>
                                                <span class="badge bg-success px-2 py-1 fs-6">
                                                    <i class="ri-time-line"></i> {{ $order->updated_at->diffForHumans() }}
                                                </span>
                                            </td>
                                            <td>
                                                <ul class="list-unstyled mb-0">
                                                    @foreach($order->items as $item)
                                                        <li class="mb-1">
                                                            <span class="badge bg-success rounded-pill me-2">{{ $item->quantity }}</span>
                                                            <span class="fw-semibold text-dark">{{ $item->product->name ?? 'Unknown Item' }}</span>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </td>
                                            <td>
                                                <div class="d-flex flex-column">
                                                    <span class="fw-bold">{{ $order->customer_name ?? ($order->user ? $order->user->name : 'Walk-in Guest') }}</span>
                                                    <span class="fw-bold fs-6 text-primary mt-1">TZS {{ number_format($order->total_amount) }}</span>
                                                    <div>
                                                        <span class="badge bg-danger mt-1 px-2">Unpaid (Anadaiwa)</span>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end pe-4">
                                                <div class="d-flex justify-content-end gap-2">
                                                    <button type="button" class="btn btn-outline-secondary fw-bold rounded-pill shadow-sm" data-bs-toggle="modal" data-bs-target="#orderModal{{ $order->id }}">
                                                        <i class="ri-bill-line me-1"></i> View Bill
                                                    </button>
                                                    <form action="{{ route('tenant.orders.update', $order) }}" method="POST">
                                                        @csrf
                                                        @method('PUT')
                                                        <input type="hidden" name="status" value="completed">
                                                        <input type="hidden" name="payment_status" value="paid">
                                                        <button type="submit" class="btn btn-success fw-bold rounded-pill shadow-sm">
                                                            <i class="ri-coins-line me-1"></i> Mark Paid
                                                        </button>
                                                    </form>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="5" class="text-center py-5 text-muted">
                                                <i class="ri-checkbox-circle-line fa-3x opacity-20 mb-3 text-success"></i>
                                                <p class="mb-0 fw-semibold">No served orders waiting for payment.</p>
                                            </td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    </div>
</div>

<!-- Order Details Modals -->
@foreach($pendingOrders->merge($processingOrders)->merge($servedUnpaidOrders) as $order)
<div class="modal fade" id="orderModal{{ $order->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-soft-primary border-0 d-flex justify-content-between align-items-center">
                <h5 class="modal-title mb-0">Bill Details: <span class="fw-bold">#{{ $order->order_number }}</span></h5>
                <div class="d-flex align-items-center gap-2">
                    <a href="{{ route('tenant.orders.invoice', $order) }}" class="btn btn-sm btn-outline-primary fw-bold rounded-pill shadow-sm">
                        <i class="ri-file-download-line me-1"></i> Download PDF
                    </a>
                    <button type="button" class="btn-close m-0" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body p-4">
                <div class="row mb-4 bg-light p-3 rounded mx-0">
                    <div class="col-md-6">
                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Customer Details</small>
                        <h6 class="mb-0 fw-bold">{{ $order->customer_name ?? ($order->user ? $order->user->name : 'Walk-in Guest') }}</h6>
                        @if($order->customer_phone || ($order->user && $order->user->phone))
                            <p class="mb-0 small text-muted"><i class="fas fa-phone-alt me-1"></i> {{ $order->customer_phone ?? $order->user->phone }}</p>
                        @endif
                        @if($order->table)
                            <div class="mt-2">
                                <span class="badge bg-primary fs-6"><i class="fas fa-chair me-1"></i> Table: {{ $order->table->table_number }}</span>
                            </div>
                        @endif
                    </div>
                    <div class="col-md-6 text-md-end border-start">
                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Order Date</small>
                        <p class="mb-0 fw-bold">{{ $order->created_at->format('d M Y, h:i A') }}</p>
                        <div class="mt-2">
                            @if($order->payment_status == 'paid')
                                <span class="badge bg-success px-3 py-2 fs-6">PAID</span>
                            @else
                                <span class="badge bg-danger px-3 py-2 fs-6">UNPAID (ANADAIWA)</span>
                            @endif
                        </div>
                    </div>
                </div>

                <h6 class="fw-bold mb-3 border-bottom pb-2">Purchased Items</h6>
                <div class="table-responsive mb-4 border rounded">
                    <table class="table table-borderless table-sm mb-0">
                        <thead class="bg-soft-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-3 py-2">Item</th>
                                <th class="text-center py-2">Qty</th>
                                <th class="text-end py-2">Price</th>
                                <th class="text-end pe-3 py-2">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr class="border-top">
                                    <td class="ps-3 py-2">{{ $item->product->name ?? 'Unknown Item' }}</td>
                                    <td class="text-center py-2">{{ $item->quantity }}</td>
                                    <td class="text-end py-2">{{ number_format($item->unit_price, 2) }}</td>
                                    <td class="text-end pe-3 fw-bold py-2">{{ number_format($item->total_price, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-top bg-light">
                            <tr>
                                <td colspan="3" class="text-end fw-bold py-3 text-uppercase small text-muted">Grand Total:</td>
                                <td class="text-end fw-bold text-primary pe-3 py-3 fs-5">{{ number_format($order->total_amount, 2) }} <small class="fs-6">TZS</small></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <form action="{{ route('tenant.orders.update', $order) }}" method="POST" class="bg-soft-light p-4 rounded border">
                    @csrf
                    @method('PUT')
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar-40 bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3">
                            <i class="fas fa-money-bill-wave"></i>
                        </div>
                        <h6 class="fw-bold mb-0 text-uppercase">Update Payment & Status</h6>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label fw-bold">Order Status</label>
                            <select name="status" class="form-select border-0 shadow-sm">
                                <option value="pending" {{ $order->status == 'pending' ? 'selected' : '' }}>Pending</option>
                                <option value="processing" {{ $order->status == 'processing' ? 'selected' : '' }}>Processing</option>
                                <option value="completed" {{ $order->status == 'completed' ? 'selected' : '' }}>Completed (Served)</option>
                                <option value="cancelled" {{ $order->status == 'cancelled' ? 'selected' : '' }}>Cancelled</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-bold">Payment Status</label>
                            <select name="payment_status" class="form-select border-0 shadow-sm">
                                <option value="unpaid" {{ $order->payment_status == 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                                <option value="paid" {{ $order->payment_status == 'paid' ? 'selected' : '' }}>Paid</option>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-end">
                            <button type="submit" class="btn btn-primary w-100 rounded-pill shadow-sm">
                                <i class="fas fa-save me-1"></i> Update
                            </button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endforeach

@endsection
