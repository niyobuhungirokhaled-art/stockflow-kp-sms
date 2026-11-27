@php
    // Keep the historical contributor data intact; this panel shows only live batches.
    $stockContributors = $supplyContributors->map(function ($contributor) {
        $liveBatches = collect($contributor['batches'])->filter(fn ($batch) => (float) $batch['remaining_qty'] > 0)->values();
        $contributor['live_batches'] = $liveBatches;
        $contributor['live_remaining'] = $liveBatches->sum('remaining_qty');
        $contributor['live_value'] = $liveBatches->sum(fn ($batch) => (float) $batch['remaining_qty'] * (float) $batch['buy_price']);
        return $contributor;
    })->filter(fn ($contributor) => $contributor['live_remaining'] > 0)->sortByDesc('live_remaining')->values();
    $liveStockTotal = $stockContributors->sum('live_remaining');
@endphp
<aside class="history-card supplier-stock-sidebar p-3 p-lg-4 w-100" aria-labelledby="supplier-stock-heading">
    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
        <div>
            <h5 id="supplier-stock-heading" class="fw-bold mb-1"><i class="bi bi-truck text-success me-2" aria-hidden="true"></i>{{ __('inventory_history.suppliers_stock') }}</h5>
            <p class="small text-muted mb-0">{{ __('inventory_history.only_stock') }}</p>
        </div>
        <span class="badge bg-success-subtle text-success rounded-pill flex-shrink-0">{{ format_quantity($liveStockTotal) }} {{ $unitLabel }}</span>
    </div>
    <div class="small text-muted mb-3">{{ __('inventory_history.scope_note') }}</div>
    @if($stockContributors->isNotEmpty())
        <label for="supplier-stock-search" class="form-label small fw-semibold">{{ __('inventory_history.search_label') }}</label>
        <div class="input-group input-group-sm mb-2">
            <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
            <input id="supplier-stock-search" class="form-control" type="search" placeholder="{{ __('inventory_history.search_placeholder') }}" aria-controls="supplier-stock-list" autocomplete="off">
        </div>
        <div class="d-flex justify-content-between small text-muted mb-3">
            <span aria-live="polite"><span id="supplier-stock-count">{{ $stockContributors->count() }}</span> {{ __('inventory_history.contributors') }}</span>
            <span>{{ __('inventory_history.most_stock_first') }}</span>
        </div>
        <div id="supplier-stock-list" class="supplier-stock-list" tabindex="0" role="region" aria-label="{{ __('inventory_history.suppliers_stock') }}">
            @foreach($stockContributors as $contributor)
                @php
                    $liveBatches = $contributor['live_batches'];
                    $stockShare = $liveStockTotal > 0 ? $contributor['live_remaining'] / $liveStockTotal * 100 : 0;
                    $minPrice = $liveBatches->min('buy_price');
                    $maxPrice = $liveBatches->max('buy_price');
                    $searchText = $contributor['name'].' '.$contributor['subtext'].' '.$liveBatches->pluck('batch_no')->implode(' ');
                @endphp
                <details class="supplier-stock-card batch-card-row rounded-3 border" data-supplier-stock data-search="{{ $searchText }}">
                    <summary class="p-3">
                        <div class="d-flex justify-content-between align-items-start gap-3">
                            <div class="supplier-stock-name">
                                <div class="fw-bold text-dark text-break"><i class="bi {{ $contributor['type'] === 'Supplier' ? 'bi-building text-success' : 'bi-person-badge text-primary' }} me-1" aria-hidden="true"></i>{{ $contributor['name'] }}</div>
                                <div class="small text-muted mt-1">{{ $contributor['type'] === 'Supplier' ? __('inventory_history.supplier') : __('inventory_history.direct_stock') }} · {{ $liveBatches->count() }} {{ __('inventory_history.active_batches') }}</div>
                            </div>
                            <div class="text-end flex-shrink-0">
                                <strong class="text-success">{{ format_quantity($contributor['live_remaining']) }} {{ $unitLabel }}</strong>
                                <div class="small text-muted">{{ __('inventory_history.remaining') }}</div>
                            </div>
                        </div>
                        <div class="progress my-2" style="height: 4px;" aria-hidden="true"><div class="progress-bar bg-success" style="width: {{ $stockShare }}%"></div></div>
                        <div class="d-flex justify-content-between align-items-center gap-2 small">
                            <span class="text-muted">{{ __('inventory_history.buy_price') }} <strong class="text-dark">{{ $currency }} {{ number_format($minPrice, 2) }}@if(abs($maxPrice - $minPrice) >= 0.01) – {{ number_format($maxPrice, 2) }}@endif</strong></span>
                            <i class="bi bi-chevron-down supplier-stock-chevron text-muted" aria-hidden="true"></i>
                        </div>
                    </summary>
                    <div class="px-3 pb-3 border-top">
                        <div class="small text-muted py-2 text-break">{{ $contributor['subtext'] }}</div>
                        <div class="d-flex justify-content-between small mb-2 gap-2"><span class="text-muted">{{ __('inventory_history.stock_value') }}</span><strong>{{ $currency }} {{ number_format($contributor['live_value'], 2) }}</strong></div>
                        <div class="d-flex flex-column gap-2">
                            @foreach($liveBatches as $batch)
                                <div class="supplier-stock-batch rounded border p-2 small">
                                    <div class="d-flex justify-content-between gap-2">
                                        @if(!empty($batch['purchase_id']))
                                            <a class="fw-semibold text-break" href="{{ route('tenant.purchases.show', $batch['purchase_id']) }}">{{ $batch['batch_no'] }}</a>
                                        @else
                                            <span class="fw-semibold text-break">{{ $batch['batch_no'] }}</span>
                                        @endif
                                        <strong class="text-success text-nowrap">{{ format_quantity($batch['remaining_qty']) }} {{ $unitLabel }}</strong>
                                    </div>
                                    <div class="text-muted mt-1">{{ $batch['date'] }} · {{ $currency }} {{ number_format($batch['buy_price'], 2) }} / {{ $unitLabel }}</div>
                                    @if(!empty($batch['recorded_by']))<div class="text-muted mt-1 text-break">{{ __('inventory_history.received_by') }} {{ $batch['recorded_by'] }}</div>@endif
                                </div>
                            @endforeach
                        </div>
                    </div>
                </details>
            @endforeach
            <p id="supplier-stock-no-results" class="text-muted text-center small py-4 mb-0" hidden>{{ __('inventory_history.no_results') }}</p>
        </div>
    @else
        <div class="text-center py-4 text-muted small"><i class="bi bi-box-seam fs-2 d-block mb-2" aria-hidden="true"></i>{{ __('inventory_history.no_stock') }}</div>
    @endif
</aside>
