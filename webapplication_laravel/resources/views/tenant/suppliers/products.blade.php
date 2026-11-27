@extends('layouts.business')

@section('title', 'Products from ' . $supplier->name)

@section('content')
<div class="card border-0 shadow-sm mb-4">
    <div class="card-body p-4 d-flex justify-content-between align-items-center">
        <div>
            <h3 class="mb-1">{{ __('messages.products_from') ?? 'Products from' }} {{ $supplier->name }}</h3>
            <p class="text-muted mb-0 small">{{ __('messages.supplier_products_desc') ?? 'List of products purchased from this supplier' }}</p>
        </div>

        <a href="{{ route('tenant.suppliers.index') }}" class="btn btn-outline-secondary rounded-pill px-4">
            <i class="fas fa-arrow-left me-2"></i> {{ __('messages.back_to_suppliers') ?? 'Back to Suppliers' }}
        </a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="bg-soft-light text-muted small text-uppercase">
                    <tr>
                        <th class="ps-4">Product</th>
                        <th>Category</th>
                        <th>Unit</th>
                        <th>SKU</th>
                        <th>Buy Price</th>
                        <th>Sell Price</th>
                        <th class="text-end pe-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($products as $product)
                    <tr>
                        <td class="ps-4">
                            <div class="d-flex align-items-center">
                                @if($product->image)
                                <img src="{{ asset('storage/' . $product->image) }}" class="rounded me-3" width="40" height="40" alt="{{ $product->name }}">
                                @else
                                <div class="rounded me-3 bg-light d-flex align-items-center justify-content-center" style="width: 40px; height: 40px;">
                                    <i class="fas fa-box text-muted"></i>
                                </div>
                                @endif
                                <div>
                                    <div class="fw-bold">{{ $product->name }}</div>
                                    <div class="text-muted small">{{ $product->barcode ?? 'No barcode' }}</div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge bg-light text-dark fw-normal">{{ $product->category->name ?? 'Uncategorized' }}</span>
                        </td>
                        <td>{{ $product->unit->name ?? '-' }}</td>
                        <td>{{ $product->sku ?? '-' }}</td>
                        <td>{{ number_format($product->buy_price, 2) }}</td>
                        <td>{{ number_format($product->sell_price, 2) }}</td>
                        <td class="text-end pe-4">
                            <span class="badge rounded-pill bg-{{ $product->status == 'active' ? 'success' : 'danger' }} bg-opacity-10 text-{{ $product->status == 'active' ? 'success' : 'danger' }} px-3">
                                {{ ucfirst($product->status) }}
                            </span>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="text-center py-5">
                            <div class="text-muted mb-3">
                                <i class="fas fa-box-open fa-3x opacity-20"></i>
                            </div>
                            <h5>No Products Found</h5>
                            <p class="text-muted small mb-0">No products have been purchased from this supplier yet.</p>
                        </td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($products->hasPages())
        <div class="card-footer bg-white border-top-0 py-4 d-flex justify-content-between align-items-center">
            <div class="small text-muted">
                {{ __('messages.showing') }} {{ $products->firstItem() }} {{ __('messages.to') }} {{ $products->lastItem() }} {{ __('messages.of') }} {{ $products->total() }} {{ __('messages.results') }}
            </div>
            <div>
                {{ $products->links() }}
            </div>
        </div>
        @endif
    </div>
</div>
@endsection