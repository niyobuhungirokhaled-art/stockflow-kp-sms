@extends('layouts.business')

@section('title', __('messages.inventory_history'))

@section('content')
<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <div class="avatar avatar-30 bg-soft-primary text-primary rounded-circle me-3">
                        <i class="fas fa-boxes-stacked"></i>
                    </div>
                    <h6 class="card-title mb-0">{{ __('messages.total_batches') }}</h6>
                </div>
                <h3 class="mb-1">{{ number_format($stats['total_batches']) }}</h3>
                <p class="text-muted small mb-0">{{ __('messages.all_purchased_batches') ?? 'All tracked purchase batches' }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <div class="avatar avatar-30 bg-soft-success text-success rounded-circle me-3">
                        <i class="fas fa-coins"></i>
                    </div>
                    <h6 class="card-title mb-0">{{ __('messages.in_stock_value') }}</h6>
                </div>
                <h3 class="mb-1 text-success">{{ number_format($stats['in_stock_value'], 2) }} {{ business_setting('currency', 'TZS') }}</h3>
                <p class="text-muted small mb-0">{{ __('messages.remaining_capital_in_store') ?? 'Value of items currently in stock' }}</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-body p-4">
                <div class="d-flex align-items-center mb-3">
                    <div class="avatar avatar-30 bg-soft-info text-info rounded-circle me-3">
                        <i class="fas fa-check-circle"></i>
                    </div>
                    <h6 class="card-title mb-0">{{ __('messages.sold_out_batches') }}</h6>
                </div>
                <h3 class="mb-1">{{ number_format($stats['sold_out_count']) }}</h3>
                <p class="text-muted small mb-0">{{ __('messages.completed_inventories') ?? 'Batches fully sold out' }}</p>
            </div>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
            <div>
                <h4 class="mb-1">{{ __('messages.inventory_history') }}</h4>
                <p class="text-muted mb-0 small">{{ __('messages.track_your_batch_depletion') ?? 'Track how your purchase batches are being sold' }}</p>
            </div>

            <div class="d-flex align-items-center gap-3">
                @if($branches->count() > 1)
                <form action="{{ route('tenant.purchases.inventory_history') }}" method="GET" class="d-flex align-items-center gap-2">
                    <select name="branch_id" class="form-select form-select-sm border-0 bg-light rounded-pill px-3" onchange="this.form.submit()">
                        <option value="">{{ __('messages.all_branches') ?? 'All Branches' }}</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </form>
                @endif
            </div>
        </div>

        <ul class="nav nav-pills mb-4 bg-light p-1 rounded-pill" id="pills-tab" role="tablist" style="width: fit-content;">
            <li class="nav-item" role="presentation">
                <a class="nav-link rounded-pill px-4 {{ !request('status') || request('status') == 'all' ? 'active bg-primary' : 'text-muted' }}"
                    href="{{ route('tenant.purchases.inventory_history', array_merge(request()->query(), ['status' => 'all'])) }}">
                    {{ __('messages.all_batches') ?? 'All' }}
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link rounded-pill px-4 {{ request('status') == 'in_stock' ? 'active bg-success' : 'text-muted' }}"
                    href="{{ route('tenant.purchases.inventory_history', array_merge(request()->query(), ['status' => 'in_stock'])) }}">
                    <i class="fas fa-warehouse me-1"></i> {{ __('messages.in_stock') }}
                    <span class="badge bg-white text-success ms-1 small rounded-circle">{{ $stats['total_batches'] - $stats['sold_out_count'] }}</span>
                </a>
            </li>
            <li class="nav-item" role="presentation">
                <a class="nav-link rounded-pill px-4 {{ request('status') == 'sold_out' ? 'active bg-danger' : 'text-muted' }}"
                    href="{{ route('tenant.purchases.inventory_history', array_merge(request()->query(), ['status' => 'sold_out'])) }}">
                    <i class="fas fa-history me-1"></i> {{ __('messages.sold_out') }}
                    <span class="badge bg-white text-danger ms-1 small rounded-circle">{{ $stats['sold_out_count'] }}</span>
                </a>
            </li>
        </ul>

        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead class="bg-light">
                    <tr>
                        <th class="ps-4 border-0 py-3 small text-uppercase fw-bold">{{ __('messages.product') }}</th>
                        <th class="border-0 py-3 small text-uppercase fw-bold">{{ __('messages.purchase_no') }}</th>
                        <th class="border-0 py-3 small text-uppercase fw-bold">{{ __('messages.date') }}</th>
                        @if($branches->count() > 1)
                        <th class="border-0 py-3 small text-uppercase fw-bold">{{ __('messages.branch') }}</th>
                        @endif
                        <th class="border-0 py-3 small text-uppercase fw-bold text-center">{{ __('messages.original_qty') }}</th>
                        <th class="border-0 py-3 small text-uppercase fw-bold text-center">{{ __('messages.remaining_qty') }}</th>
                        <th class="border-0 py-3 small text-uppercase fw-bold">{{ __('messages.buy_price') }}</th>
                        <th class="border-0 py-3 small text-uppercase fw-bold">{{ __('messages.remaining_value') }}</th>
                        <th class="text-end pe-4 border-0 py-3 small text-uppercase fw-bold">{{ __('messages.batch_status') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($batches as $batch)
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                <div class="avatar avatar-35 bg-soft-primary text-primary rounded me-3">
                                    <i class="fas fa-cube"></i>
                                </div>
                                <div>
                                    <h6 class="mb-0">{{ $batch->product->name }}</h6>
                                    <small class="text-muted">{{ $batch->product->sku ?? $batch->product->category->name ?? '' }}</small>
                                </div>
                            </div>
                        </td>
                        <td>
                            <a href="{{ route('tenant.purchases.show', $batch->purchase_id) }}" class="text-primary fw-bold">
                                {{ $batch->purchase->purchase_no }}
                            </a>
                            <br>
                            <small class="text-muted">{{ $batch->purchase->supplier->name ?? 'N/A' }}</small>
                        </td>
                        <td>{{ $batch->purchase->purchase_date->format('d M Y') }}</td>
                        @if($branches->count() > 1)
                        <td><span class="badge bg-light text-dark rounded-pill">{{ $batch->branch->name }}</span></td>
                        @endif
                        <td class="text-center">
                            <span class="fw-bold">{{ format_quantity($batch->quantity) }}</span>
                            <small class="text-muted ms-1">{{ $batch->product->unit->short_name ?? '' }}</small>
                        </td>
                        <td class="text-center">
                            @php
                            $percent = $batch->quantity > 0 ? ($batch->remaining_qty / $batch->quantity) * 100 : 0;
                            $status_color = $batch->remaining_qty <= 0 ? 'danger' : ($percent < 30 ? 'warning' : 'success' );
                                @endphp
                                <div class="d-flex flex-column align-items-center" style="min-width: 80px;">
                                <span class="fw-bold text-{{ $status_color }}">{{ format_quantity($batch->remaining_qty) }}</span>
                                <div class="progress w-100 mt-1" style="height: 4px;">
                                    <div class="progress-bar bg-{{ $status_color }}" role="progressbar" style="width: {{ $percent }}%"></div>
                                </div>
        </div>
        </td>
        <td>{{ number_format($batch->effective_buy_price, 2) }}</td>
        <td class="fw-bold">{{ number_format($batch->remaining_qty * $batch->effective_buy_price, 2) }}</td>
        <td class="text-end pe-4">
            @if($batch->remaining_qty <= 0)
                <span class="badge rounded-pill bg-soft-danger text-danger px-3">{{ __('messages.sold_out') }}</span>
                @elseif($batch->remaining_qty < $batch->quantity)
                    <span class="badge rounded-pill bg-soft-warning text-warning px-3">{{ __('messages.partial_stock') }}</span>
                    @else
                    <span class="badge rounded-pill bg-soft-success text-success px-3">{{ __('messages.in_stock') }}</span>
                    @endif
        </td>
        </tr>
        @empty
        <tr>
            <td colspan="9" class="text-center py-5 text-muted">
                <i class="fas fa-history fa-3x mb-3 opacity-25"></i>
                <p>{{ __('messages.no_batches_found') ?? 'No purchase history found.' }}</p>
            </td>
        </tr>
        @endforelse
        </tbody>
        </table>
    </div>

    <div class="mt-4">
        {{ $batches->appends(request()->query())->links() }}
    </div>
</div>
</div>
@endsection