@extends('layouts.business')

@section('title', 'Storefront Orders')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <div>
                    <h3 class="mb-2">{{ __('messages.storefront_orders') }}</h3>
                    <p class="text-muted mb-0">{{ __('messages.manage_storefront_orders_desc') }}</p>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="bg-soft-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-4">{{ __('messages.order_number') }}</th>
                                <th>{{ __('messages.date') }}</th>
                                <th>{{ __('messages.customer') }}</th>
                                <th>{{ __('messages.branch') }}</th>
                                <th class="text-end">{{ __('messages.total_amount') }}</th>
                                <th class="text-center">{{ __('messages.status') }}</th>
                                <th class="text-center">{{ __('messages.payment') }}</th>
                                <th class="text-end pe-4">{{ __('messages.actions') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($orders as $order)
                                <tr>
                                    <td class="ps-4 fw-bold text-primary">
                                        {{ $order->order_number }}
                                        @if($order->customer_confirmed_at)
                                            <i class="fas fa-check-circle text-success ms-1" title="Mzigo umepokelewa na mteja" data-bs-toggle="tooltip"></i>
                                        @endif
                                        <br>
                                        <small class="text-muted fw-normal">Items: {{ $order->items->count() }}</small>
                                        @if($order->sale)
                                            <div class="mt-1">
                                                <span class="badge bg-success bg-opacity-10 text-success border border-success px-2 py-1" style="font-size: 10px;">
                                                    <i class="fas fa-receipt me-1"></i> POS Sale: {{ $order->sale->sale_no }}
                                                </span>
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $order->created_at->format('d M Y') }}<br>
                                        <small class="text-muted">{{ $order->created_at->format('h:i A') }}</small>
                                    </td>
                                    <td>
                                        <div class="d-flex flex-column">
                                            <span class="fw-bold">{{ $order->customer_name ?? ($order->user ? $order->user->name : 'Guest Customer') }}</span>
                                            @php
                                                $phone = $order->customer_phone ?? ($order->user ? $order->user->phone : null);
                                                $cleanPhone = $phone ? preg_replace('/[^0-9]/', '', $phone) : null;
                                            @endphp
                                            @if($phone)
                                                <div class="d-flex align-items-center gap-1 mt-1">
                                                    <small class="text-muted"><i class="fas fa-phone-alt me-1" style="font-size: 0.75rem;"></i>{{ $phone }}</small>
                                                    @if($cleanPhone)
                                                        <a href="https://wa.me/{{ $cleanPhone }}?text={{ urlencode('Habari ' . ($order->customer_name ?? 'Mteja') . ', tunawasiliana nawe kutoka ' . ($order->branch->name ?? 'duka letu') . ' kuhusu oda yako #' . $order->order_number) }}" 
                                                           target="_blank" 
                                                           class="badge bg-success text-white text-decoration-none px-2 py-1"
                                                           title="Chat WhatsApp na Mteja">
                                                            <i class="fab fa-whatsapp"></i> Chat
                                                        </a>
                                                    @endif
                                                </div>
                                            @endif
                                            @if($order->table)
                                                <span class="badge bg-primary mt-1" style="width: fit-content;"><i class="fas fa-chair me-1"></i> Table {{ $order->table->table_number }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td>{{ $order->branch->name ?? 'N/A' }}</td>
                                    <td class="text-end fw-bold">
                                        {{ number_format($order->total_amount, 2) }} <small class="text-muted">{{ business_setting('currency', 'TZS') }}</small>
                                    </td>
                                    <td class="text-center">
                                        @if($order->status == 'pending')
                                            <span class="badge rounded-pill bg-warning text-dark px-3 py-1"><i class="far fa-clock me-1"></i> Pending</span>
                                        @elseif($order->status == 'accepted')
                                            <span class="badge rounded-pill bg-primary bg-opacity-10 text-primary px-3 py-1"><i class="fas fa-check me-1"></i> Accepted</span>
                                        @elseif($order->status == 'processing')
                                            <span class="badge rounded-pill bg-info bg-opacity-10 text-info px-3 py-1"><i class="fas fa-box me-1"></i> Processing</span>
                                        @elseif($order->status == 'out_for_delivery')
                                            <span class="badge rounded-pill text-white px-3 py-1" style="background-color: #6f42c1;"><i class="fas fa-truck me-1"></i> Out for Delivery</span>
                                        @elseif($order->status == 'ready_for_pickup')
                                            <span class="badge rounded-pill bg-dark text-white px-3 py-1"><i class="fas fa-store me-1"></i> Ready for Pickup</span>
                                        @elseif($order->status == 'completed')
                                            <span class="badge rounded-pill bg-success bg-opacity-10 text-success px-3 py-1"><i class="fas fa-check-circle me-1"></i> Completed</span>
                                        @elseif($order->status == 'cancelled')
                                            <span class="badge rounded-pill bg-danger bg-opacity-10 text-danger px-3 py-1"><i class="fas fa-times-circle me-1"></i> Cancelled</span>
                                        @else
                                            <span class="badge rounded-pill bg-secondary px-3 py-1">{{ ucfirst($order->status) }}</span>
                                        @endif
                                    </td>
                                    <td class="text-center">
                                        @if($order->payment_status == 'paid')
                                            <span class="badge rounded-pill bg-success px-3">{{ __('messages.paid') }}</span>
                                        @else
                                            <span class="badge rounded-pill bg-secondary px-3">{{ __('messages.unpaid') }}</span>
                                        @endif
                                    </td>
                                    <td class="text-end pe-4">
                                        <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3" 
                                            data-bs-toggle="modal" data-bs-target="#orderModal{{ $order->id }}">
                                            <i class="fas fa-eye me-1"></i> View Details
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="8" class="text-center py-5 text-muted">
                                        <i class="fas fa-shopping-bag fa-3x opacity-20 mb-3"></i>
                                        <p class="mb-0">{{ __('messages.no_storefront_orders_found') }}</p>
                                    </td>
                                </tr>
                            @endforelse


                        </tbody>
                    </table>
                </div>

                @if($orders->hasPages())
                <div class="card-footer bg-white border-top-0 py-4 d-flex justify-content-between align-items-center">
                    <div class="small text-muted">
                        Showing {{ $orders->firstItem() }} to {{ $orders->lastItem() }} of {{ $orders->total() }} results
                    </div>
                    <div>
                        {{ $orders->links() }}
                    </div>
                </div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- Order Details Modals -->
@foreach($orders as $order)
<div class="modal fade" id="orderModal{{ $order->id }}" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-soft-primary border-0">
                <h5 class="modal-title">Order Details: <span class="fw-bold">{{ $order->order_number }}</span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row mb-4 bg-light p-3 rounded mx-0">
                    <div class="col-md-6">
                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Customer Details</small>
                        <h6 class="mb-0 fw-bold">{{ $order->customer_name ?? ($order->user ? $order->user->name : 'Guest Customer') }}</h6>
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
                        @if($order->customer_confirmed_at)
                            <div class="mt-2">
                                <span class="badge bg-success bg-opacity-10 text-success border border-success"><i class="fas fa-check-circle me-1"></i> Imepokelewa na Mteja</span>
                                <br><small class="text-muted" style="font-size: 10px;">{{ \Carbon\Carbon::parse($order->customer_confirmed_at)->format('d M Y, h:i A') }}</small>
                            </div>
                        @endif
                    </div>
                    @if($order->note)
                    <div class="col-12 mt-3 pt-3 border-top">
                        <small class="text-muted text-uppercase fw-bold d-block mb-1">Customer Note</small>
                        <p class="mb-0 small">{{ $order->note }}</p>
                    </div>
                    @endif
                </div>

                <h6 class="fw-bold mb-3 border-bottom pb-2">Purchased Items</h6>
                <div class="table-responsive mb-4 border rounded">
                    <table class="table table-borderless table-sm mb-0">
                        <thead class="bg-soft-light text-muted small text-uppercase">
                            <tr>
                                <th class="ps-3 py-2">Product</th>
                                <th class="text-center py-2">Qty</th>
                                <th class="text-end py-2">Price</th>
                                <th class="text-end pe-3 py-2">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($order->items as $item)
                                <tr class="border-top">
                                    <td class="ps-3 py-2">{{ $item->product->name ?? 'Unknown Product' }}</td>
                                    <td class="text-center py-2">{{ $item->quantity }}</td>
                                    <td class="text-end py-2">{{ number_format($item->unit_price, 2) }}</td>
                                    <td class="text-end pe-3 fw-bold py-2">{{ number_format($item->total_price, 2) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="border-top bg-light">
                            <tr>
                                <td colspan="3" class="text-end fw-bold py-3 text-uppercase small text-muted">Grand Total:</td>
                                <td class="text-end fw-bold text-primary pe-3 py-3 fs-5">{{ number_format($order->total_amount, 2) }} <small class="fs-6">{{ business_setting('currency', 'TZS') }}</small></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <form action="{{ route('tenant.orders.update', $order) }}" method="POST" class="bg-soft-light p-4 rounded border">
                    @csrf
                    @method('PUT')
                    <div class="d-flex align-items-center mb-3">
                        <div class="avatar-40 bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3">
                            <i class="fas fa-tasks"></i>
                        </div>
                        <h6 class="fw-bold mb-0 text-uppercase">Update Order Status</h6>
                    </div>
                    
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label class="form-label fw-bold">Order Lifecycle</label>
                            <select name="status" class="form-select border-0 shadow-sm">
                                <option value="pending" {{ $order->status == 'pending' ? 'selected' : '' }}>⏳ Pending (Inasubiri)</option>
                                <option value="accepted" {{ $order->status == 'accepted' ? 'selected' : '' }}>✅ Accepted (Imekubaliwa)</option>
                                <option value="processing" {{ $order->status == 'processing' ? 'selected' : '' }}>📦 Processing (Inafungashwa)</option>
                                <option value="out_for_delivery" {{ $order->status == 'out_for_delivery' ? 'selected' : '' }}>🚚 Out for Delivery (Iko Njiani)</option>
                                <option value="ready_for_pickup" {{ $order->status == 'ready_for_pickup' ? 'selected' : '' }}>🛍️ Ready for Pickup (Tayari Dukani)</option>
                                <option value="completed" {{ $order->status == 'completed' ? 'selected' : '' }}>🎉 Completed (Imekamilika & POS Sale)</option>
                                <option value="cancelled" {{ $order->status == 'cancelled' ? 'selected' : '' }}>❌ Cancelled (Imesitishwa)</option>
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
                                <i class="fas fa-save me-1"></i> Save
                            </button>
                        </div>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>
@endforeach
                </div>

                @if($orders->hasPages())
                <div class="card-footer bg-white border-top-0 py-4 d-flex justify-content-between align-items-center">
                    <div class="small text-muted">
                        Showing {{ $orders->firstItem() }} to {{ $orders->lastItem() }} of {{ $orders->total() }} results
                    </div>
                    <div>
                        {{ $orders->links() }}
                    </div>
                </div>
                @endif
            </div>
        </div>
</div>
@push('scripts')
<script src="https://js.pusher.com/8.2.0/pusher.min.js"></script>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-change status to completed when payment status is paid
        document.querySelectorAll('select[name="payment_status"]').forEach(function(select) {
            select.addEventListener('change', function() {
                if (this.value === 'paid') {
                    var statusSelect = this.closest('form').querySelector('select[name="status"]');
                    if (statusSelect) {
                        statusSelect.value = 'completed';
                    }
                }
            });
        });

        // Realtime WebSockets & Notifications
        const businessId = {{ auth()->user()->business_id ?? 0 }};
        const branchId = {{ auth()->user()->branch_id ?? 0 }};
        
        function playNotificationChime() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime);
                osc.frequency.exponentialRampToValueAtTime(880, ctx.currentTime + 0.15);
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.5);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.5);
            } catch (e) { console.log('Audio chime error:', e); }
        }

        if (window.Pusher) {
            try {
                const pusherKey = '{{ env("REVERB_APP_KEY", env("PUSHER_APP_KEY", "stockflowkp-key")) }}';
                const pusherHost = window.location.hostname || '{{ env("REVERB_HOST", "127.0.0.1") }}';
                const pusherPort = {{ env("REVERB_PORT", 8085) }};

                const pusher = new Pusher(pusherKey, {
                    wsHost: pusherHost,
                    wsPort: pusherPort,
                    wssPort: pusherPort,
                    forceTLS: false,
                    enabledTransports: ['ws', 'wss'],
                    cluster: 'mt1'
                });

                // Subscribe to branch channel & public storefront orders channel
                const channelName = 'storefront-orders.' + businessId + '.' + branchId;
                const channel = pusher.subscribe(channelName);
                const globalChannel = pusher.subscribe('storefront-orders');

                function handleNewOrder(data) {
                    playNotificationChime();
                    if (window.Swal) {
                        Swal.fire({
                            title: '🔔 Oda Mpya Mtandaoni!',
                            text: 'Oda #' + data.order_number + ' kutoka kwa ' + (data.customer_name || 'Mteja') + ' imeingia!',
                            icon: 'success',
                            confirmButtonText: 'Angalia Oda',
                            timer: 10000
                        }).then(() => location.reload());
                    } else {
                        alert('🔔 Oda Mpya Mtandaoni! #' + data.order_number + ' kutoka kwa ' + (data.customer_name || 'Mteja'));
                        location.reload();
                    }
                }

                channel.bind('StorefrontOrderPlaced', handleNewOrder);
                channel.bind('.StorefrontOrderPlaced', handleNewOrder);
                globalChannel.bind('StorefrontOrderPlaced', handleNewOrder);
                globalChannel.bind('.StorefrontOrderPlaced', handleNewOrder);
            } catch (err) {
                console.log('WebSocket init fallback:', err);
            }
        }

        // Silent Polling Fallback (check every 15s)
        setInterval(function() {
            fetch(window.location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                .then(res => res.text())
                .then(html => {
                    const parser = new DOMParser();
                    const doc = parser.parseFromString(html, 'text/html');
                    const newTbody = doc.querySelector('tbody');
                    const currentTbody = document.querySelector('tbody');
                    if (newTbody && currentTbody && newTbody.innerHTML !== currentTbody.innerHTML) {
                        currentTbody.innerHTML = newTbody.innerHTML;
                    }
                })
                .catch(() => {});
        }, 15000);
    });
</script>
@endpush
@endsection
