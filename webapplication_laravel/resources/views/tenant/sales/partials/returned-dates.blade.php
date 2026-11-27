<div class="card shadow-sm border-0 rounded-4 overflow-hidden">
    <div class="card-body border-bottom">
        <h5 class="fw-semibold mb-1">{{ __('sales_returns.by_date') }}</h5>
        <p class="text-muted small mb-0">{{ __('sales_returns.date_help') }}</p>
    </div>
    <div class="list-group list-group-flush">
        @forelse($returnedDateGroups as $day)
            <a class="list-group-item list-group-item-action d-flex align-items-center justify-content-between flex-wrap gap-3 p-3"
               href="{{ route('tenant.sales.index', array_merge(request()->except(['page', 'days_page', 'export', 'return_date']), ['return_status' => 'returned', 'return_date' => $day->sale_day])) }}">
                <div class="d-flex align-items-center gap-3">
                    <span class="rounded-3 bg-primary-subtle text-primary p-3"><i class="bi bi-calendar3" aria-hidden="true"></i></span>
                    <div>
                        <div class="fw-semibold">{{ \Carbon\Carbon::parse($day->sale_day)->format('d M Y') }}</div>
                        <div class="small text-muted">{{ __('sales_returns.sales_count', ['count' => number_format($day->sales_count)]) }}</div>
                    </div>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <div class="text-end">
                        <div class="small text-muted">{{ __('sales_returns.returned_value') }}</div>
                        <div class="fw-semibold text-danger">{{ business_setting('currency', 'TZS') }} {{ number_format($day->returned_value, 2) }}</div>
                    </div>
                    <i class="bi bi-chevron-right text-muted" aria-hidden="true"></i>
                </div>
            </a>
        @empty
            <div class="text-center text-muted p-5">{{ __('messages.no_sales_found') }}</div>
        @endforelse
    </div>
    @if($returnedDateGroups->hasPages())
        <div class="card-footer bg-body py-3">{{ $returnedDateGroups->links() }}</div>
    @endif
</div>
