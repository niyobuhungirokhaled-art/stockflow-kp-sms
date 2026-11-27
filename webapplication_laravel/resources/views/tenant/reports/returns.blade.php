@extends('layouts.business')

@section('title', 'Returned Sales Report')

@section('content')
@php
    $currency = business_setting('currency', 'TZS');
    $leadingSupplier = $supplierSummary->first();
@endphp

<div class="container-fluid py-3">
    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <div class="text-muted small mb-1">
                <a href="{{ route('tenant.reports.index') }}" class="text-decoration-none">Reports</a>
                <span class="mx-1">/</span> Returned Sales
            </div>
            <h3 class="fw-bold text-dark mb-1">Returned Sales Report</h3>
            <p class="text-muted mb-0">Track returned items by original sale, purchase batch, and supplier.</p>
        </div>
        <a href="{{ route('tenant.reports.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i> All Reports
        </a>
    </div>

    <form method="GET" action="{{ route('tenant.reports.returns') }}" class="card border-0 shadow-sm mb-4">
        <div class="card-body d-flex align-items-end flex-wrap gap-3">
            @if($branches->count() > 1)
                <div>
                    <label for="branch_id" class="form-label small fw-semibold">Branch</label>
                    <select id="branch_id" name="branch_id" class="form-select">
                        @if(auth()->user()->isBusinessOwner())
                            <option value="">All branches</option>
                        @endif
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ ($filters['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <div>
                <label for="start_date" class="form-label small fw-semibold">From</label>
                <input id="start_date" type="date" name="start_date" class="form-control" value="{{ $filters['start_date'] ?? '' }}">
            </div>
            <div>
                <label for="end_date" class="form-label small fw-semibold">To</label>
                <input id="end_date" type="date" name="end_date" class="form-control" value="{{ $filters['end_date'] ?? '' }}">
            </div>
            <button class="btn btn-primary" type="submit"><i class="bi bi-funnel me-1"></i> Apply</button>
            <a class="btn btn-light" href="{{ route('tenant.reports.returns') }}">Clear</a>
        </div>
    </form>

    <div class="row g-3 mb-4">
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small text-uppercase fw-bold">Return records</div>
                <div class="fs-3 fw-bold">{{ number_format((int) $summary->return_count) }}</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small text-uppercase fw-bold">Sales affected</div>
                <div class="fs-3 fw-bold">{{ number_format((int) $summary->affected_sales) }}</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small text-uppercase fw-bold">Units returned</div>
                <div class="fs-3 fw-bold text-danger">{{ number_format((float) $summary->returned_quantity, 2) }}</div>
            </div></div>
        </div>
        <div class="col-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="text-muted small text-uppercase fw-bold">Return value</div>
                <div class="fs-3 fw-bold text-danger">{{ $currency }} {{ number_format((float) $summary->returned_value, 2) }}</div>
            </div></div>
        </div>
    </div>

    <div class="row g-4 mb-4">
        <div class="col-xl-4">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold"><i class="bi bi-trophy text-warning me-2"></i>Supplier with Most Returns</h5>
                </div>
                <div class="card-body">
                    @if($leadingSupplier)
                        <div class="fs-5 fw-bold text-dark">{{ $leadingSupplier->supplier_name }}</div>
                        <div class="text-muted small mb-3">Ranked by return value</div>
                        <div class="d-flex justify-content-between py-2 border-top">
                            <span>Return value</span>
                            <strong class="text-danger">{{ $currency }} {{ number_format((float) $leadingSupplier->returned_value, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-top">
                            <span>Units returned</span>
                            <strong>{{ number_format((float) $leadingSupplier->returned_quantity, 2) }}</strong>
                        </div>
                        <div class="d-flex justify-content-between py-2 border-top">
                            <span>Affected sales</span>
                            <strong>{{ number_format((int) $leadingSupplier->affected_sales) }}</strong>
                        </div>
                    @else
                        <div class="text-muted py-4 text-center">No returns found for these filters.</div>
                    @endif
                </div>
            </div>
        </div>
        <div class="col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white py-3">
                    <h5 class="mb-0 fw-bold">Supplier Ranking</h5>
                </div>
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-3">#</th>
                                <th>Supplier</th>
                                <th class="text-end">Units</th>
                                <th class="text-end">Return records</th>
                                <th class="text-end pe-3">Return value</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($supplierSummary as $supplier)
                                <tr>
                                    <td class="ps-3 fw-bold">{{ $loop->iteration }}</td>
                                    <td class="fw-semibold">{{ $supplier->supplier_name }}</td>
                                    <td class="text-end">{{ number_format((float) $supplier->returned_quantity, 2) }}</td>
                                    <td class="text-end">{{ number_format((int) $supplier->return_count) }}</td>
                                    <td class="text-end pe-3 fw-bold text-danger">{{ $currency }} {{ number_format((float) $supplier->returned_value, 2) }}</td>
                                </tr>
                            @empty
                                <tr><td colspan="5" class="text-center text-muted py-4">No returns found.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white py-3">
            <h5 class="mb-0 fw-bold">Returned Items</h5>
            <small class="text-muted">Supplier is taken from the purchase batch consumed by the original sale.</small>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="ps-3">Returned</th>
                        <th>Return No.</th>
                        <th>Sale / Details</th>
                        <th>Product</th>
                        <th>Supplier</th>
                        <th>Purchase Order</th>
                        <th>Reason</th>
                        <th class="text-end">Qty</th>
                        <th class="text-end pe-3">Return value</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($returns as $return)
                        <tr>
                            <td class="ps-3 text-nowrap">{{ \Illuminate\Support\Carbon::parse($return->returned_at)->format('d M Y H:i') }}</td>
                            <td class="fw-semibold">{{ $return->return_no }}</td>
                            <td>
                                <div class="fw-semibold mb-1">{{ $return->sale_no }}</div>
                                <a href="{{ route('tenant.sales.show', $return->sale_id) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye me-1"></i> View sale details
                                </a>
                            </td>
                            <td>{{ $return->product_name ?? 'Deleted product' }}</td>
                            <td>{{ $return->supplier_name ?? 'Unknown / legacy supplier' }}</td>
                            <td>
                                @if($return->purchase_id)
                                    <a href="{{ route('tenant.purchases.show', $return->purchase_id) }}" class="text-decoration-none">{{ $return->purchase_no }}</a>
                                @else
                                    <span class="text-muted">Not linked</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge bg-warning text-dark">
                                    {{ $return->reason ? ucwords(str_replace('_', ' ', $return->reason)) : 'Not specified' }}
                                </span>
                                @if($return->note)
                                    <div class="small text-muted mt-1">{{ $return->note }}</div>
                                @endif
                            </td>
                            <td class="text-end">{{ number_format((float) $return->quantity, 2) }}</td>
                            <td class="text-end pe-3 fw-bold text-danger">{{ $currency }} {{ number_format((float) $return->return_value, 2) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="text-center text-muted py-5">No returned items found.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="card-footer bg-white">{{ $returns->links() }}</div>
    </div>
</div>
@endsection
