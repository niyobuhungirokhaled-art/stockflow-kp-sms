@extends('layouts.business')

@section('title', 'Smart POS')

@section('content')
@php
    $salesIndexRoute = $salesIndexRoute ?? route('tenant.sales.index');
    $salesStoreRoute = $salesStoreRoute ?? route('tenant.sales.store');
    $customerStoreRoute = route('tenant.customers.store');
    $customerSearchRoute = route('tenant.sales.catalog.customers');
    $currency = business_setting('currency', 'TZS');
    $storageBaseUrl = rtrim(Storage::url(''), '/') . '/';
    $branches = $branches ?? collect();
    $currentBranch = $currentBranch ?? $branches->firstWhere('id', $branchId);
@endphp
<link rel="stylesheet" href="{{ asset('css/smart-pos.css') }}?v={{ filemtime(public_path('css/smart-pos.css')) }}">
<div class="pos-page">

<!-- POS PRELOADER OVERLAY -->
<div id="pos-preloader-overlay" class="d-none">
    <div class="pos-preloader-card">
        <div class="spinner-border text-primary" style="width: 3.5rem; height: 3.5rem; border-width: 0.3em;" role="status">
            <span class="visually-hidden">Loading...</span>
        </div>
        <h5 class="fw-bold text-dark mt-4 mb-1" id="preloader-title">Processing Sale...</h5>
        <p class="text-muted small mb-0" id="preloader-subtitle">Inaproprocess Mauzo... Tafadhali subiri</p>
    </div>
</div>

<div class="pos-wrapper">
    <form action="{{ $salesStoreRoute }}" method="POST" id="sale-form" style="display: contents;">
        @csrf
        <input type="hidden" name="client_request_id" value="{{ old('client_request_id', (string) \Illuminate\Support\Str::uuid()) }}">
        <input type="hidden" name="branch_id" value="{{ $branchId }}">
        <input type="hidden" name="sale_status" id="sale_status" value="completed">
        
        <button type="button" class="pos-cart-backdrop d-lg-none" id="pos-cart-backdrop" aria-label="Close cart" tabindex="-1"></button>
        <!-- Sale cart -->
        <div class="pos-cart-sidebar" id="pos-cart">
            <div class="cart-header">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h6 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 14px;">
                        Current Sale <span class="badge bg-primary rounded-circle" id="cart-badge" style="font-size: 11px; padding: 4px 7px;">0</span>
                    </h6>
                    <button type="button" class="btn btn-sm btn-outline-secondary d-lg-none" id="pos-cart-close" aria-label="Close cart and continue shopping"><i class="bi bi-arrow-left" aria-hidden="true"></i> Products</button>
                    <button type="button" class="btn btn-sm btn-link text-danger p-0" id="clear-cart" style="text-decoration: none;">
                        <i class="bi bi-trash3 me-1"></i> Clear Cart
                    </button>
                </div>
                
                <!-- Customer selection -->
                <div class="mb-1 d-flex align-items-center gap-2">
                    <div class="flex-grow-1" style="min-width: 0;">
                        <select name="customer_id" class="form-select select2" id="customer-select" data-placeholder="Search customer by name or phone..." data-search-url="{{ $customerSearchRoute }}">
                            <option value="">Search customer...</option>
                            @if($selectedCustomer)
                            <option value="{{ $selectedCustomer->id }}" selected>{{ $selectedCustomer->name }}{{ $selectedCustomer->phone ? ' (' . $selectedCustomer->phone . ')' : '' }}</option>
                            @endif
                        </select>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm flex-shrink-0" data-bs-toggle="modal" data-bs-target="#quick-customer-modal" title="Add customer">
                        <i class="bi bi-person-plus"></i><span class="d-none d-lg-inline ms-1">Customer</span>
                    </button>
                </div>
                
                <!-- Sale Date -->
                <div>
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-light border-end-0 text-muted"><i class="bi bi-calendar3"></i></span>
                        <input type="date" name="sale_date" class="form-control form-control-sm border-start-0" value="{{ date('Y-m-d') }}">
                    </div>
                </div>
            </div>

            <!-- Scrollable Cart Items Visual List -->
            <div class="cart-items-list border-bottom" id="visual-cart-list">
                <div id="empty-cart-msg" class="text-center py-5 opacity-50">
                    <div class="empty-cart-icon mb-3">
                        <i class="bi bi-cart-x text-muted" style="font-size: 2.5rem;"></i>
                    </div>
                    <p class="small fw-bold text-muted mb-1">Cart is empty</p>
                    <span class="text-xs text-muted" style="font-size: 11px;">Choose a product or service to start a sale</span>
                </div>
            </div>

            <!-- Footer: Totals and Checkout -->
            <div class="cart-footer">
                <div class="mb-2">
                    <div class="summary-line">
                        <span class="text-muted small fw-medium">Subtotal</span>
                        <span id="subtotal-display" class="fw-bold text-dark">0.00 {{ $currency }}</span>
                    </div>
                    
                    <div class="summary-line align-items-center my-1">
                        <span class="text-muted small fw-medium">Discount</span>
                        <div class="d-flex align-items-center gap-1">
                            <div class="input-group input-group-sm" style="width: 135px;">
                                <span class="input-group-text bg-white border-end-0 text-muted fw-bold" style="font-size: 11px;">{{ $currency }}</span>
                                <input type="number" id="discount-input" name="discount" class="form-control form-control-sm border-start-0 text-end fw-semibold" value="0" min="0" step="any" placeholder="0">
                            </div>
                        </div>
                    </div>

                    <div class="summary-line align-items-center my-1">
                        <button type="button" class="btn btn-sm btn-link text-decoration-none p-0 text-primary fw-semibold d-flex align-items-center gap-1" id="toggle-additional-charges" style="font-size: 12px;">
                            <i class="bi bi-plus-circle"></i> Additional charges
                        </button>
                        <span id="additional-charges-display" class="fw-semibold text-dark">0.00 {{ $currency }}</span>
                    </div>

                    <div class="summary-line align-items-center my-1 d-none" id="additional-charges-row">
                        <span class="text-muted small fw-medium">Charges amount</span>
                        <div class="d-flex align-items-center gap-1">
                            <div class="input-group input-group-sm" style="width: 125px;">
                                <span class="input-group-text bg-white border-end-0 text-muted fw-bold" style="font-size: 11px;">{{ $currency }}</span>
                                <input type="number" id="additional-charges-input" name="additional_charges" class="form-control form-control-sm border-start-0 text-end fw-semibold" value="0" min="0" step="any" placeholder="0">
                            </div>
                            <button type="button" class="btn btn-sm btn-outline-primary fw-semibold rounded-3" id="distribute-additional-charges" style="font-size: 11px; padding: 0.22rem 0.45rem;" title="Distribute charges into current cart item prices">
                                Distribute
                            </button>
                        </div>
                    </div>
                    
                    <div class="summary-line align-items-center">
                        <div class="form-check form-switch p-0 m-0 d-flex align-items-center gap-2">
                            <input class="form-check-input ms-0" type="checkbox" id="tax-toggle" style="cursor: pointer;">
                            <label class="form-check-label text-muted small fw-medium" for="tax-toggle" style="cursor: pointer;">Tax</label>
                            <div class="input-group input-group-sm pos-tax-rate">
                                <label for="tax-rate" class="visually-hidden">Tax rate (%)</label>
                                <input type="number" id="tax-rate" class="form-control form-control-sm text-end" value="18" min="0" step="0.01" required disabled>
                                <span class="input-group-text">%</span>
                            </div>
                        </div>
                        <span id="tax-display-value" class="fw-semibold text-dark">0.00 {{ $currency }}</span>
                        <input type="hidden" id="tax-input" name="tax" value="0">
                    </div>
                </div>

                <div class="pos-total d-flex justify-content-between align-items-center mb-2">
                    <span class="fw-bold text-dark fs-6">Total ({{ $currency }})</span>
                    <span class="fw-extrabold text-primary fs-5" id="grand-total-display">0.00 {{ $currency }}</span>
                    <input type="hidden" name="total_amount" id="grand-total-input">
                </div>

                <div class="pos-payment-methods">
                    <label for="cart-payment-method">Payment Method</label>
                    <select id="cart-payment-method" class="form-select form-select-sm" aria-label="Payment method for this sale">
                        <option value="cash">Cash</option>
                        <option value="mobile_money">Mobile Money</option>
                        <option value="card">Card</option>
                        <option value="bank">Bank Transfer</option>
                        <option value="cheque">Cheque</option>
                    </select>
                </div>
                <div class="pos-checkout-actions d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary flex-grow-1 py-2 d-flex align-items-center justify-content-center gap-1.5 fw-semibold rounded-3" id="hold-sale-btn" style="font-size: 0.82rem;">
                        Hold Sale
                    </button>
                    <button type="button" class="btn btn-outline-warning flex-grow-1 py-2 d-flex align-items-center justify-content-center gap-1.5 fw-bold rounded-3" id="proforma-btn" style="font-size: 0.82rem;">
                        <i class="bi bi-file-earmark-text"></i> Proforma
                    </button>
                    <button type="button" class="btn btn-primary flex-grow-1 py-2 d-flex align-items-center justify-content-center gap-1.5 fw-bold rounded-3" id="pay-now-btn" style="font-size: 0.82rem;">
                        <i class="bi bi-credit-card"></i><span>Proceed to Payment <small>(F9)</small></span><span id="pay-btn-label">0.00</span><i class="bi bi-chevron-right"></i>
                    </button>
                </div>


            </div>

            {{-- Hidden table for standard processing parameters --}}
            <table class="d-none">
                <tbody id="sale-items"></tbody>
            </table>
        </div>

        <!-- Right Side: POS Items Grid -->
        <div class="pos-main-content" id="pos-catalog">
            <header class="pos-topbar">
                <div class="pos-search-wrapper">
                    <button type="button" class="pos-menu-toggle d-lg-none" aria-label="Open menu" onclick="document.getElementById('sidebarToggle')?.click()"><i class="bi bi-list" aria-hidden="true"></i></button>
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <label for="pos-search" class="visually-hidden">Search products or services by name, SKU, barcode or unique device number</label>
                    <input type="search" id="pos-search" class="pos-search-input" placeholder="Search name, SKU, barcode, IMEI or unique ID... (Press / to focus)" autocomplete="off" autofocus>
                    <button type="button" id="pos-search-clear" class="pos-search-clear d-none" aria-label="Clear search" title="Clear search (Esc)">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                    <i class="bi bi-upc-scan pos-scan-icon" aria-hidden="true" title="Barcode Scanner Ready"></i>
                </div>

                <div class="pos-topbar-actions">
                    @if($branches->count() > 1)
                        <div class="dropdown">
                            <button type="button" class="btn btn-sm btn-light border rounded-pill px-3 py-1.5 d-flex align-items-center gap-1.5 fw-semibold text-dark dropdown-toggle" data-bs-toggle="dropdown" aria-expanded="false" title="Switch Branch">
                                <i class="bi bi-shop text-primary"></i>
                                <span class="text-truncate" style="max-width: 150px;">{{ $currentBranch?->name ?? 'Branch' }}</span>
                            </button>
                            <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0 rounded-3">
                                <li class="dropdown-header text-uppercase small fw-bold text-muted" style="font-size: 10px;">Switch POS Branch</li>
                                @foreach($branches as $b)
                                    <li>
                                        <a class="dropdown-item d-flex align-items-center justify-content-between gap-2 {{ (int)$b->id === (int)$branchId ? 'active fw-bold' : '' }}"
                                           href="{{ request()->fullUrlWithQuery(['branch_id' => $b->id]) }}">
                                            <span><i class="bi bi-geo-alt me-1.5"></i>{{ $b->name }}</span>
                                            @if((int)$b->id === (int)$branchId)
                                                <i class="bi bi-check2"></i>
                                            @endif
                                        </a>
                                    </li>
                                @endforeach
                            </ul>
                        </div>
                    @elseif($currentBranch)
                        <span class="pos-status-pill" title="Active Branch">
                            <i class="bi bi-shop text-primary"></i>
                            <span>{{ $currentBranch->name }}</span>
                        </span>
                    @endif

                    <span id="pos-connection" class="pos-status-pill d-none d-sm-inline-flex" title="Network status">
                        <i class="bi bi-wifi"></i><span>Online</span>
                    </span>

                    <a href="{{ $salesIndexRoute }}" class="btn btn-sm btn-outline-secondary rounded-pill px-2.5 py-1 d-flex align-items-center gap-1 fw-semibold" title="Back to Sales List">
                        <i class="bi bi-arrow-left"></i><span class="d-none d-md-inline">Sales</span>
                    </a>
                </div>
            </header>
            <button type="button" id="pos-cart-open" class="pos-mobile-cart-link d-lg-none" aria-controls="pos-cart" aria-expanded="false">
                <span class="pos-mobile-cart-label"><i class="bi bi-cart3" aria-hidden="true"></i> View cart <span class="pos-mobile-cart-count" id="mobile-cart-count" aria-live="polite">0</span></span>
                <span class="pos-mobile-cart-total"><span id="mobile-cart-total">0.00 {{ $currency }}</span> <i class="bi bi-chevron-right" aria-hidden="true"></i></span>
            </button>
            <div class="cat-scroll-shell mb-2">
                <button type="button" class="cat-scroll-btn" id="cat-scroll-left" aria-label="Scroll categories left"><i class="bi bi-chevron-left"></i></button>
                <div class="cat-bar" id="pos-cat-bar">
                    <button type="button" class="cat-item active" aria-pressed="true" data-id="all" title="All Items">
                        <i class="bi bi-grid-fill me-1.5"></i> <span class="cat-label">All Items</span><span class="cat-count">{{ $productCount + $services->count() }}</span>
                    </button>
                    @foreach($categories as $cat)
                    <button type="button" class="cat-item" aria-pressed="false" data-id="{{ $cat->id }}" title="{{ $cat->name }}">
                        @if(str_contains(strtolower($cat->name), 'drink'))
                            <i class="bi bi-cup-straw me-1.5"></i>
                        @elseif(str_contains(strtolower($cat->name), 'shoe'))
                            <i class="bi bi-shoe-prints me-1.5"></i>
                        @elseif(str_contains(strtolower($cat->name), 'grocery'))
                            <i class="bi bi-basket me-1.5"></i>
                        @else
                            <i class="bi bi-tag-fill me-1.5"></i>
                        @endif
                        <span class="cat-label">{{ $cat->name }}</span><span class="cat-count">{{ $cat->products_count }}</span>
                    </button>
                    @endforeach
                    <button type="button" class="cat-item" aria-pressed="false" data-id="services" title="Services">
                        <i class="bi bi-briefcase me-1.5"></i> <span class="cat-label">Services</span><span class="cat-count">{{ $services->count() }}</span>
                    </button>
                </div>
                <button type="button" class="cat-scroll-btn" id="cat-scroll-right" aria-label="Scroll categories right"><i class="bi bi-chevron-right"></i></button>
            </div>

            <!-- Categories and view settings row -->
            <div class="product-controls-row d-flex justify-content-between align-items-center mb-3">
                <div class="product-controls-left d-flex align-items-center gap-3">
                    <div class="pos-catalog-title"><h1>Products &amp; Services</h1><span class="text-muted small">Showing <span id="product-count">{{ $products->count() + $services->count() }}</span> of <span id="product-total">{{ $productCount + $services->count() }}</span> items</span></div>
                    <div class="form-check form-switch ms-3 mb-0">
                        <input class="form-check-input" type="checkbox" id="availableOnlyToggle">
                        <label class="form-check-label small text-muted ms-1" for="availableOnlyToggle">Available only</label>
                    </div>
                </div>
                
                <div class="product-controls-right d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center gap-2">
                        <span class="text-muted small">Sort by:</span>
                        <select id="pos-sort" aria-label="Sort products" class="form-select form-select-sm text-muted fw-medium" style="width: auto; padding-left: 0;">
                            <option value="name_asc">Name A-Z</option>
                            <option value="name_desc">Name Z-A</option>
                            <option value="price_asc">Price Low to High</option>
                            <option value="price_desc">Price High to Low</option>
                        </select>
                    </div>
                    <div class="btn-group border rounded-3 p-1 bg-white" role="group">
                        <button type="button" class="btn btn-sm btn-primary rounded-2 px-2 py-1" data-view="grid" aria-pressed="true"><i class="bi bi-grid"></i> Grid</button>
                        <button type="button" class="btn btn-sm btn-light bg-transparent rounded-2 px-2 py-1 text-muted" data-view="list" aria-pressed="false"><i class="bi bi-list-ul"></i> List</button>
                    </div>
                </div>
            </div>

            <!-- Products layout grid -->
            <div class="product-grid" data-branch-id="{{ $branchId }}">
                @include('tenant.sales.partials.product-cards', ['products' => $products, 'currency' => $currency])

                {{-- Loop Services --}}
                @foreach($services as $service)
                @php 
                    $hasImage = !empty($service->image);
                    $serviceImageUrl = $hasImage ? ($storageBaseUrl . ltrim($service->image, '/')) : '';
                    $serviceSku = 'SRV-' . str_pad($service->id, 4, '0', STR_PAD_LEFT);
                    $formattedServicePrice = $currency . ' ' . number_format($service->price, 0);
                @endphp
                <div class="pos-card pos-service-card position-relative"
                    tabindex="0"
                    role="button"
                    data-id="{{ $service->id }}"
                    data-type="service"
                    data-decimal="1"
                    data-unit=""
                    aria-label="{{ $service->name }} — {{ $formattedServicePrice }}"
                    data-name="{{ $service->name }}"
                    data-price="{{ $service->price }}"
                    data-stock="99999"
                    data-sku="{{ $serviceSku }}"
                    data-barcode=""
                    data-category="services"
                    data-image="{{ $serviceImageUrl }}">

                    <div class="selected-badge">
                        <i class="bi bi-check-lg"></i>
                    </div>

                    <div class="pos-card-image-wrapper">
                        @if($hasImage)
                        <img src="{{ $serviceImageUrl }}" class="pos-card-img" alt="{{ $service->name }}" loading="lazy" decoding="async">
                        <button type="button" class="pos-card-zoom-btn btn-zoom-preview"
                            data-image="{{ $serviceImageUrl }}"
                            data-name="{{ $service->name }}"
                            data-sku="{{ $serviceSku }}"
                            data-price="{{ $formattedServicePrice }}"
                            data-stock="SERVICE / AVAILABLE"
                            data-id="{{ $service->id }}"
                            data-type="service"
                            title="Bofya Kuza Picha (Zoom & Inspect Image)">
                            <i class="bi bi-zoom-in"></i>
                        </button>
                        @else
                        <div class="pos-card-icon-fallback" >
                            <i class="bi bi-briefcase text-primary" style="font-size: 2rem;"></i>
                        </div>
                        @endif
                    </div>

                    <span class="pos-add-icon" aria-hidden="true"><i class="bi bi-cart-plus"></i></span>
                    <div class="pos-card-body">
                        <div class="pos-card-name" title="{{ $service->name }}">{{ $service->name }}</div>
                        <div class="text-muted mb-2" style="font-size: 11px;"><i class="bi bi-briefcase me-1" aria-hidden="true"></i>{{ __('messages.service') }} · {{ $serviceSku }}</div>
                        <div class="d-flex justify-content-between align-items-center mt-2">
                            <span class="badge bg-info-subtle text-info rounded-pill px-2 py-1" style="font-size: 10px; font-weight: 600;">{{ __('messages.available') }}</span>
                            <span class="pos-service-price-label">{{ __('messages.service_price') }}</span>
                            <div class="pos-card-price" style="font-weight: 800; color: var(--pos-primary); font-size: 0.9rem;">{{ $formattedServicePrice }}</div>
                        </div>
                    </div>
                </div>
                @endforeach
            </div>
            <div id="pos-no-results" class="d-none text-center text-muted py-5" role="status"><i class="bi bi-search fs-2"></i><p class="mt-2">No matching products or services. Try another search or category.</p></div>
        </div>
    </form>
</div>

<div class="modal fade" id="quick-customer-modal" tabindex="-1" aria-labelledby="quick-customer-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <form id="quick-customer-form" action="{{ $customerStoreRoute }}" method="POST">
                @csrf
                <input type="hidden" name="branch_id" value="{{ $branchId }}">
                <input type="hidden" name="status" value="active">
                <div class="modal-header">
                    <h5 class="modal-title" id="quick-customer-title">Add Customer</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div id="quick-customer-error" class="alert alert-danger d-none" role="alert"></div>
                    <div class="mb-3">
                        <label for="quick-customer-name" class="form-label">Name <span class="text-danger">*</span></label>
                        <input id="quick-customer-name" name="name" class="form-control" maxlength="255" required autocomplete="name">
                    </div>
                    <div class="mb-3">
                        <label for="quick-customer-phone" class="form-label">Phone</label>
                        <input id="quick-customer-phone" name="phone" type="tel" class="form-control" maxlength="20" autocomplete="tel">
                    </div>
                    <div>
                        <label for="quick-customer-email" class="form-label">Email</label>
                        <input id="quick-customer-email" name="email" type="email" class="form-control" maxlength="255" autocomplete="email">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="quick-customer-save">Save Customer</button>
                </div>
            </form>
        </div>
    </div>
</div>

{{-- Payment lives outside the scrolling cart so its actions remain visible. --}}
<div class="modal fade" id="payment-overlay" tabindex="-1" aria-labelledby="payment-title" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title fw-bold" id="payment-title">Complete Payment</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close payment"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex justify-content-between align-items-center gap-3 mb-3">
                    <span class="text-muted">Total ({{ $currency }})</span>
                    <strong id="payment-total-display" class="fs-4">0.00</strong>
                </div>
                    <label for="paid-amount" class="small fw-bold text-dark mb-1.5 text-uppercase" style="font-size: 10px; letter-spacing: 0.5px;">Amount Paid</label>
                    <div class="input-group input-group-sm mb-2 shadow-xs">
                        <span class="input-group-text bg-white border-end-0 text-primary fw-extrabold" style="font-size: 16px;">{{ $currency }}</span>
                        <input type="number" form="sale-form" name="paid_amount" id="paid-amount" class="form-control form-control-sm border-start-0 fw-extrabold text-primary text-end" style="font-size: 16px;" step="0.01">
                    </div>

                    <!-- Payment Method Selector -->
                    <div class="mb-2">
                        <label for="payment-method" class="small fw-bold text-dark mb-1 text-uppercase d-flex align-items-center justify-content-between" style="font-size: 10px; letter-spacing: 0.5px;">
                            <span><i class="bi bi-wallet2 text-primary me-1"></i> Payment Method (Njia ya Malipo)</span>
                        </label>
                        <select form="sale-form" name="payment_method" id="payment-method" class="form-select form-select-md rounded-3 fw-semibold text-dark border-secondary-subtle">
                            <option value="cash" selected>💵 Cash (Pesa Taslimu)</option>
                            <option value="mobile_money">📱 Mobile Money (M-Pesa / Tigo Pesa / Airtel Money)</option>
                            <option value="bank">🏦 Bank Transfer (Benki)</option>
                            <option value="card">💳 Card (Kadi VISA/Mastercard)</option>
                            <option value="cheque">📝 Cheque (Hundi)</option>
                        </select>
                    </div>

            </div>
            <div class="modal-footer pos-payment-footer">
                <button type="submit" form="sale-form" id="finalize-sale-btn" class="btn btn-success w-100 fw-bold d-flex align-items-center justify-content-center gap-2">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i> FINALIZE SALE
                </button>
                <button type="button" class="btn btn-outline-secondary w-100" id="cancel-pay" data-bs-dismiss="modal">Cancel</button>
            </div>
        </div>
    </div>
</div>

{{-- Product Image Zoom & Inspection Lightbox Modal --}}
<div class="modal fade" id="posImagePreviewModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
            <div class="modal-header border-bottom-0 bg-dark text-white p-3">
                <h5 class="modal-title fw-bold d-flex align-items-center gap-2" style="font-size: 15px;">
                    <i class="bi bi-zoom-in text-primary fs-5"></i>
                    <span>PRODUCT IMAGE ZOOM & INSPECTION</span>
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0 bg-light">
                <div class="row g-0">
                    <!-- Image Viewer Column -->
                    <div class="col-md-7 bg-black bg-opacity-95 d-flex flex-column align-items-center justify-content-center p-4 position-relative" style="min-height: 400px; max-height: 480px; overflow: hidden;">
                        <div class="zoom-toolbar position-absolute top-0 end-0 m-3 d-flex gap-1" style="z-index: 10;">
                            <button type="button" class="btn btn-sm btn-dark border border-secondary text-white rounded-circle px-2 py-1 shadow-sm" id="btnZoomIn" title="Zoom In (+)"><i class="bi bi-plus-lg"></i></button>
                            <button type="button" class="btn btn-sm btn-dark border border-secondary text-white rounded-circle px-2 py-1 shadow-sm" id="btnZoomOut" title="Zoom Out (-)"><i class="bi bi-dash-lg"></i></button>
                            <button type="button" class="btn btn-sm btn-dark border border-secondary text-white rounded-circle px-2 py-1 shadow-sm" id="btnZoomReset" title="Reset Zoom"><i class="bi bi-arrow-counterclockwise"></i></button>
                        </div>

                        <div id="posPreviewViewport" class="w-100 h-100 d-flex align-items-center justify-content-center position-relative" style="cursor: grab; overflow: hidden;">
                            <img id="posPreviewImage" src="" class="img-fluid rounded" style="max-height: 380px; object-fit: contain; transition: transform 0.2s ease-out; transform-origin: center center;" alt="Product Zoom">
                        </div>
                        <div class="position-absolute bottom-0 start-0 w-100 p-2 text-center" style="background: rgba(0,0,0,0.5); backdrop-filter: blur(4px);">
                            <span class="text-white-50 small" style="font-size: 11px;"><i class="bi bi-hand-index-thumb me-1"></i>Click image or +/- buttons to inspect fine product details</span>
                        </div>
                    </div>

                    <!-- Details Column -->
                    <div class="col-md-5 p-4 d-flex flex-column justify-content-between bg-white">
                        <div>
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="badge bg-primary-subtle text-primary fw-bold px-2.5 py-1" style="font-size: 10px; letter-spacing: 0.5px;">PRODUCT INSPECTION</span>
                                <span id="previewStockBadge" class="badge bg-success-subtle text-success rounded-pill px-2.5 py-1 fw-bold" style="font-size: 10px;">-</span>
                            </div>
                            <h4 class="fw-extrabold text-dark mb-2" id="previewProductName" style="font-size: 1.2rem; line-height: 1.3;">-</h4>
                            <div class="text-muted small mb-3" style="font-size: 12px;">SKU: <span id="previewProductSku" class="fw-bold text-dark">-</span></div>

                            <div class="p-3 bg-light rounded-3 mb-3 border">
                                <div class="text-muted text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">PRICE</div>
                                <div class="fs-4 fw-extrabold text-primary" id="previewProductPrice">-</div>
                            </div>
                        </div>

                        <div>
                            <button type="button" class="btn btn-primary btn-lg w-100 fw-bold py-2.5 d-flex align-items-center justify-content-center gap-2 rounded-3 shadow-sm" id="btnPreviewAddToCart" style="background-color: var(--pos-primary); border-color: var(--pos-primary);">
                                <i class="bi bi-cart-plus-fill fs-5"></i> ADD TO SALE ORDER
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
@endsection

@push('scripts')
<script>
    (() => {
        const cart = document.getElementById('pos-cart');
        const open = document.getElementById('pos-cart-open');
        const close = document.getElementById('pos-cart-close');
        const backdrop = document.getElementById('pos-cart-backdrop');
        const mobile = window.matchMedia('(max-width: 991px)');
        if (!cart || !open || !close || !backdrop) return;
        document.body.classList.add('pos-cart-enhanced');
        function setOpen(isOpen, restoreFocus = false) {
            const visible = isOpen && mobile.matches;
            document.body.classList.toggle('pos-cart-open', visible);
            open.setAttribute('aria-expanded', String(visible));
            cart.toggleAttribute('inert', mobile.matches && !visible);
            if (visible) close.focus();
            else if (restoreFocus && mobile.matches) open.focus();
        }
        open.addEventListener('click', () => setOpen(true));
        close.addEventListener('click', () => setOpen(false, true));
        backdrop.addEventListener('click', () => setOpen(false, true));
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape' && document.body.classList.contains('pos-cart-open') && !document.querySelector('.modal.show')) setOpen(false, true);
        });
        mobile.addEventListener('change', () => setOpen(false));
        setOpen(false);
    })();
</script>
<script src="{{ asset('js/pos-barcode-scanner.js') }}?v={{ file_exists(public_path('js/pos-barcode-scanner.js')) ? filemtime(public_path('js/pos-barcode-scanner.js')) : '1' }}"></script>
<script>
    $(document).ready(function() {
        const itemsTable = $('#sale-items');
        const visualCart = $('#visual-cart-list');
        let nextItemIndex = 0;
        const currency = "{{ business_setting('currency', 'TZS') }}";

        function formatMoney(n) {
            return (parseFloat(n) || 0).toLocaleString(undefined, {
                minimumFractionDigits: 0,
                maximumFractionDigits: 2
            }) + ' ' + currency;
        }

        function escapeHtml(value) {
            return String(value ?? '')
                .replace(/&/g, '&amp;')
                .replace(/</g, '&lt;')
                .replace(/>/g, '&gt;')
                .replace(/"/g, '&quot;')
                .replace(/'/g, '&#39;');
        }

        // Customer Select2 Initialization
        if ($.fn.select2) {
            $('#customer-select').select2({
                theme: 'bootstrap-5',
                width: '100%',
                placeholder: 'Search customer by name or phone...',
                allowClear: true,
                minimumInputLength: 2,
                ajax: {
                    url: $('#customer-select').data('search-url'),
                    dataType: 'json',
                    delay: 250,
                    data: params => ({ term: params.term || '', page: params.page || 1 }),
                    processResults: data => data,
                    cache: true
                }
            });
        }

        $('#quick-customer-modal').on('shown.bs.modal', function() {
            $('#quick-customer-name').trigger('focus');
        }).on('hidden.bs.modal', function() {
            $('#quick-customer-form')[0]?.reset?.();
            $('#quick-customer-error').addClass('d-none').empty();
        });

        $('#quick-customer-form').on('submit', async function(event) {
            event.preventDefault();
            const form = this;
            const saveButton = $('#quick-customer-save');
            const errorBox = $('#quick-customer-error');
            saveButton.prop('disabled', true).text('Saving...');
            errorBox.addClass('d-none').empty();

            try {
                const response = await fetch(form.action, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json' },
                    body: new FormData(form)
                });
                const result = await response.json();
                if (!response.ok || !result.success || !result.customer) {
                    const firstError = result.errors && Object.values(result.errors).flat()[0];
                    throw new Error(firstError || result.message || 'Could not save customer.');
                }

                const customer = result.customer;
                const label = customer.name + (customer.phone ? ` (${customer.phone})` : '');
                const option = new Option(label, customer.id, true, true);
                $('#customer-select').append(option).trigger('change');
                bootstrap.Modal.getOrCreateInstance(document.getElementById('quick-customer-modal')).hide();
            } catch (error) {
                errorBox.text(error.message || 'Could not save customer. Please try again.').removeClass('d-none');
            } finally {
                saveButton.prop('disabled', false).text('Save Customer');
            }
        });

        // Fast In-Memory Catalog Index & O(1) Card Lookup Map
        const productGrid = $('.product-grid');
        const gridEl = productGrid[0];
        const catalogIndex = [];
        const catalogMap = new Map();
        let activeCategory = 'all';
        let currentSort = 'name_asc';
        let searchDebounceTimer = null;

        function buildCatalogIndex() {
            catalogIndex.length = 0;
            catalogMap.clear();
            if (!gridEl || typeof gridEl.querySelectorAll !== 'function') return;

            const nodes = gridEl.querySelectorAll('.pos-card');
            for (let i = 0; i < nodes.length; i++) {
                const el = nodes[i];
                const ds = el.dataset || {};
                const id = String(ds.id ?? '');
                const type = String(ds.type ?? 'product');
                const name = String(ds.name ?? '');
                const sku = String(ds.sku ?? '');
                const barcode = String(ds.barcode ?? '');
                let deviceUnits = [];
                let deviceIdentifiers = [];
                try {
                    deviceUnits = JSON.parse(ds.deviceIdentifiers || '[]');
                    deviceIdentifiers = deviceUnits.flatMap(device => device.identifiers || []);
                } catch (_) {}
                const category = String(ds.category ?? '');
                const price = Number(ds.price) || 0;
                const stock = Number(ds.stock) || 0;
                const entry = {
                    el,
                    id,
                    type,
                    name,
                    nameLower: name.toLowerCase(),
                    sku,
                    barcode,
                    deviceUnits,
                    deviceIdentifiers,
                    category,
                    price,
                    stock,
                    inStock: stock > 0,
                    searchable: `${name} ${sku} ${barcode} ${deviceIdentifiers.join(' ')}`.toLowerCase(),
                    badgeEl: el.querySelector ? el.querySelector('.selected-badge') : null,
                    stockBadgeEl: el.querySelector ? el.querySelector('.pos-stock-badge') : null,
                    zoomEl: el.querySelector ? el.querySelector('.btn-zoom-preview') : null,
                };
                catalogIndex.push(entry);
                catalogMap.set(`${type}:${id}`, entry);
            }
        }

        buildCatalogIndex();

        function getCardSelector(id, type) {
            return `.pos-card[data-id="${id}"][data-type="${type}"]`;
        }

        function setCardSelectedState(id, type, quantity) {
            const key = `${type}:${id}`;
            const entry = catalogMap.get(key);
            if (entry && entry.el && entry.el.classList) {
                if (quantity > 0) {
                    entry.el.classList.add('selected');
                    if (entry.badgeEl) entry.badgeEl.setAttribute('data-selected-qty', String(quantity));
                } else {
                    entry.el.classList.remove('selected');
                    if (entry.badgeEl) entry.badgeEl.removeAttribute('data-selected-qty');
                }
                return;
            }
            const card = $(getCardSelector(id, type));
            if (quantity > 0) {
                card.addClass('selected');
            } else {
                card.removeClass('selected');
            }
        }

        const lastReservedQuantities = new Map();

        function syncCatalogStock(cartQuantities) {
            const keysToUpdate = new Set([...lastReservedQuantities.keys(), ...cartQuantities.keys()]);
            let availabilityFlipped = false;

            for (const key of keysToUpdate) {
                const reserved = cartQuantities.get(key) || 0;
                const prevReserved = lastReservedQuantities.get(key) || 0;
                if (reserved === prevReserved) continue;

                if (reserved > 0) {
                    lastReservedQuantities.set(key, reserved);
                } else {
                    lastReservedQuantities.delete(key);
                }

                const entry = catalogMap.get(key);
                if (!entry || entry.type !== 'product' || entry.stock === 99999) continue;

                const wasInStock = entry.inStock;
                const remaining = Math.max(0, Math.round((entry.stock - reserved) * 1000) / 1000);
                entry.inStock = remaining > 0;
                if (wasInStock !== entry.inStock) availabilityFlipped = true;

                entry.el.classList.toggle('out-of-stock', !entry.inStock);
                const formatted = remaining.toLocaleString(undefined, { maximumFractionDigits: 3 });
                const stockText = !entry.inStock ? 'OUT OF STOCK' : `${formatted} IN STOCK`;
                if (entry.stockBadgeEl) {
                    entry.stockBadgeEl.textContent = !entry.inStock ? stockText
                        : `${formatted} ${remaining <= 5 ? 'LEFT' : 'IN STOCK'}`;
                    entry.stockBadgeEl.classList.remove('bg-success-subtle', 'text-success',
                        'bg-warning-subtle', 'text-warning', 'bg-danger-subtle', 'text-danger');
                    const color = !entry.inStock ? 'danger' : remaining <= 5 ? 'warning' : 'success';
                    entry.stockBadgeEl.classList.add(`bg-${color}-subtle`, `text-${color}`);
                }
                if (entry.zoomEl) $(entry.zoomEl).data('stock', stockText);
            }

            if (availabilityFlipped && $('#availableOnlyToggle').is(':checked')) {
                updateCatalog();
            }
        }

        function updateCatalog() {
            const rawQuery = String($('#pos-search').val() || '');
            const query = rawQuery.trim().toLowerCase();
            const availableOnly = $('#availableOnlyToggle').is(':checked');
            const sort = String($('#pos-sort').val() || 'name_asc');

            $('#pos-search-clear').toggleClass('d-none', rawQuery.length === 0);

            if (catalogIndex.length > 0) {
                let visible = 0;
                for (let i = 0; i < catalogIndex.length; i++) {
                    const item = catalogIndex[i];
                    const matchesCategory = activeCategory === 'all'
                        || item.category === activeCategory
                        || (item.type === 'service' && activeCategory === 'services');
                    const matchesSearch = !query || item.searchable.includes(query);
                    const matchesStock = !availableOnly || item.type === 'service' || item.inStock;
                    const show = matchesCategory && matchesSearch && matchesStock;

                    if (item.el.hidden === show) {
                        item.el.hidden = !show;
                    }
                    if (item.el && typeof item.el.querySelector === 'function') {
                        let serialBadge = item.el.querySelector('.pos-serial-match-badge');
                        const matchedSerial = query && item.deviceIdentifiers && item.deviceIdentifiers.length
                            ? item.deviceIdentifiers.find(sn => String(sn).toLowerCase().includes(query))
                            : null;
                        if (matchedSerial) {
                            if (!serialBadge) {
                                serialBadge = document.createElement('div');
                                serialBadge.className = 'pos-serial-match-badge badge bg-success text-white rounded-pill px-2 py-1 mt-1 d-inline-block text-truncate';
                                serialBadge.style.cssText = 'font-size: 10px; max-width: 100%;';
                                const bodyEl = item.el.querySelector('.pos-card-body');
                                if (bodyEl) bodyEl.insertBefore(serialBadge, bodyEl.firstChild);
                            }
                            serialBadge.textContent = `✓ IMEI/Serial: ${matchedSerial}`;
                            serialBadge.hidden = false;
                        } else if (serialBadge) {
                            serialBadge.hidden = true;
                        }
                    }
                    if (show) visible++;
                }

                // Only re-sort and touch DOM order when the sort dropdown actually changes
                if (sort !== currentSort) {
                    currentSort = sort;
                    const direction = sort.endsWith('_desc') ? -1 : 1;
                    const byPrice = sort.startsWith('price_');
                    const productEntries = catalogIndex.filter(item => item.type === 'product');
                    productEntries.sort((a, b) => {
                        const leftVal = byPrice ? a.price : a.nameLower;
                        const rightVal = byPrice ? b.price : b.nameLower;
                        return (leftVal < rightVal ? -1 : leftVal > rightVal ? 1 : 0) * direction;
                    });
                    const firstService = gridEl.querySelector('.pos-card[data-type="service"]');
                    const fragment = document.createDocumentFragment ? document.createDocumentFragment() : null;
                    if (fragment) {
                        for (let i = 0; i < productEntries.length; i++) {
                            fragment.appendChild(productEntries[i].el);
                        }
                        gridEl.insertBefore(fragment, firstService);
                    } else {
                        for (let i = 0; i < productEntries.length; i++) {
                            gridEl.insertBefore(productEntries[i].el, firstService);
                        }
                    }
                }

                $('#product-count').text(visible);
                $('#pos-no-results').toggleClass('d-none', visible > 0);
                return;
            }

            // Fallback when catalogIndex is empty (e.g. headless test runner)
            const visible = productGrid.find('.pos-card:visible').length;
            $('#product-count').text(visible);
            $('#pos-no-results').toggleClass('d-none', visible > 0);
        }

        function filterProducts(query) {
            $('#pos-search').val(query);
            updateCatalog();
        }

        updateCatalog();
        $('#pos-search').trigger('focus');

        $('.cat-item').on('click', function() {
            $('.cat-item').removeClass('active').attr('aria-pressed', 'false');
            $(this).addClass('active').attr('aria-pressed', 'true');
            activeCategory = String($(this).data('id'));
            if (typeof this.scrollIntoView === 'function') {
                this.scrollIntoView({ behavior: 'smooth', block: 'nearest', inline: 'center' });
            }
            updateCatalog();
        });

        $('#availableOnlyToggle, #pos-sort').on('change', updateCatalog);

        $('[data-view]').on('click', function() {
            const list = $(this).data('view') === 'list';
            $('.product-grid').toggleClass('pos-list-view', list);
            $('[data-view]').removeClass('btn-primary').addClass('btn-light text-muted').attr('aria-pressed', 'false');
            $(this).removeClass('btn-light text-muted').addClass('btn-primary').attr('aria-pressed', 'true');
        });

        // The payment dialog owns the submitted field; keep both selectors in sync.
        $('#cart-payment-method').on('change', function() {
            $('#payment-method').val(this.value).trigger('change');
        });
        $('#payment-method').on('change', function() {
            $('#cart-payment-method').val(this.value);
        });
        $('#cart-payment-method').val($('#payment-method').val());

        // Keyboard shortcuts: F9 -> Payment, '/' -> Focus Search, 'Escape' in search -> Clear
        $(document).on('keydown', function(e) {
            if (e.key === 'F9') {
                e.preventDefault();
                $('#pay-now-btn').trigger('click');
                return;
            }
            const tag = e.target && e.target.tagName ? e.target.tagName.toLowerCase() : '';
            const isEditable = tag === 'input' || tag === 'textarea' || tag === 'select' || (e.target && e.target.isContentEditable);
            if (e.key === '/' && !isEditable) {
                e.preventDefault();
                $('#pos-search').trigger('focus').trigger('select');
            }
        });

        $('#pos-search').on('keydown', function(e) {
            if (e.key === 'Escape' && $(this).val()) {
                e.preventDefault();
                e.stopPropagation();
                filterProducts('');
            }
        });

        $('#pos-search-clear').on('click', function() {
            filterProducts('');
            $('#pos-search').trigger('focus');
        });

        const catBar = document.getElementById('pos-cat-bar');
        $('#cat-scroll-left').on('click', () => catBar?.scrollBy({ left: -240, behavior: 'smooth' }));
        $('#cat-scroll-right').on('click', () => catBar?.scrollBy({ left: 240, behavior: 'smooth' }));
        catBar?.addEventListener('wheel', (e) => {
            if (Math.abs(e.deltaY) > Math.abs(e.deltaX)) {
                e.preventDefault();
                catBar.scrollLeft += e.deltaY;
            }
        }, { passive: false });

        function updateConnection() {
            $('#pos-connection').toggleClass('offline', !navigator.onLine).find('span').text(navigator.onLine ? 'Online' : 'Offline');
        }
        window.addEventListener('online', updateConnection);
        window.addEventListener('offline', updateConnection);
        updateConnection();

        $(document).on('keydown', '.pos-card', function(e) {
            if (e.target !== this) return;
            if (e.key === 'Enter' || e.key === ' ') {
                e.preventDefault();
                $(this).trigger('click');
            }
        });

        // Debounced Search Filter for smooth typing on large catalogs
        $('#pos-search').on('input', function() {
            const val = $(this).val();
            if (searchDebounceTimer) clearTimeout(searchDebounceTimer);
            if (!val) {
                updateCatalog();
                return;
            }
            searchDebounceTimer = setTimeout(() => {
                updateCatalog();
            }, 60);
        });

        function getDeviceUnitsForProduct(id, $card) {
            const entry = catalogMap.get(`product:${id}`);
            if (entry && Array.isArray(entry.deviceUnits) && entry.deviceUnits.length) {
                return entry.deviceUnits;
            }
            const cardEl = $card && $card.length ? $card : $(getCardSelector(id, 'product'));
            const raw = cardEl.attr ? cardEl.attr('data-device-identifiers') : cardEl.data('device-identifiers');
            if (!raw) return [];
            if (Array.isArray(raw)) return raw;
            try {
                return JSON.parse(String(raw));
            } catch (_) {
                return [];
            }
        }

        function validateCartSerials(id) {
            const row = itemsTable.find(`tr[data-id="${id}"][data-type="product"]`);
            const vRow = $(`#v-row-product-${id}`);
            if (!row.length || !vRow.length) return { valid: true };

            const textarea = vRow.find('.cart-serial-input');
            if (!textarea.length) return { valid: true };

            const rawVal = String(textarea.val() || '');
            const lines = rawVal.split(/\r?\n/).map(v => v.trim()).filter(Boolean);
            const qty = (parseFloat(row.find('.qty').val()) || 0) * (Number(row.data('factor')) || 1);
            const requiredCount = Math.max(1, Math.round(qty));
            const deviceUnits = getDeviceUnitsForProduct(id);

            const matchedDeviceIds = new Set();
            const seenInputs = new Set();
            const badgesHtml = [];
            let validCount = 0;
            let hasInvalid = false;

            for (let i = 0; i < lines.length; i++) {
                const line = lines[i];
                const normalized = line.toUpperCase();
                if (seenInputs.has(normalized)) {
                    hasInvalid = true;
                    badgesHtml.push(`<span class="badge bg-warning-subtle text-warning border border-warning-subtle me-1 mb-1" style="font-size: 10px;"><i class="bi bi-exclamation-triangle-fill me-1"></i>${escapeHtml(line)} — Imerudiwa</span>`);
                    continue;
                }
                seenInputs.add(normalized);

                const matchedDevice = deviceUnits.find(unit =>
                    Array.isArray(unit.identifiers) &&
                    unit.identifiers.some(identifier => String(identifier).trim().toUpperCase() === normalized)
                );

                if (!matchedDevice) {
                    hasInvalid = true;
                    badgesHtml.push(`<span class="badge bg-danger-subtle text-danger border border-danger-subtle me-1 mb-1" style="font-size: 10px;"><i class="bi bi-x-circle-fill me-1"></i>${escapeHtml(line)} — Haipo kwenye stock!</span>`);
                } else if (matchedDeviceIds.has(matchedDevice.id)) {
                    hasInvalid = true;
                    badgesHtml.push(`<span class="badge bg-warning-subtle text-warning border border-warning-subtle me-1 mb-1" style="font-size: 10px;"><i class="bi bi-exclamation-triangle-fill me-1"></i>${escapeHtml(line)} — Kifaa kimeshachaguliwa</span>`);
                } else {
                    matchedDeviceIds.add(matchedDevice.id);
                    validCount++;
                    const allIds = matchedDevice.identifiers.join(' / ');
                    badgesHtml.push(`<span class="badge bg-success-subtle text-success border border-success-subtle me-1 mb-1" style="font-size: 10px;"><i class="bi bi-check-circle-fill me-1"></i>${escapeHtml(allIds)} — Ipo kwenye Stock</span>`);
                }
            }

            const counterEl = vRow.find('.cart-serial-counter');
            counterEl.removeClass('bg-secondary-subtle text-secondary bg-success-subtle text-success bg-danger-subtle text-danger bg-warning-subtle text-warning');
            if (hasInvalid) {
                counterEl.addClass('bg-danger-subtle text-danger').html(`<i class="bi bi-x-circle-fill me-1"></i>Serial Haipo Stock (${validCount}/${requiredCount})`);
            } else if (validCount === requiredCount && lines.length === requiredCount) {
                counterEl.addClass('bg-success-subtle text-success').html(`<i class="bi bi-check-circle-fill me-1"></i>${validCount}/${requiredCount} Ipo Stock`);
            } else {
                counterEl.addClass('bg-warning-subtle text-warning').html(`${validCount}/${requiredCount} IMEI Selected`);
            }

            vRow.find('.cart-serial-feedback').html(badgesHtml.join(''));

            vRow.find('.cart-serial-chip').each(function() {
                const chip = $(this);
                const deviceId = Number(chip.data('device-id'));
                const isSelected = matchedDeviceIds.has(deviceId);
                chip.toggleClass('btn-success text-white', isSelected)
                    .toggleClass('btn-outline-primary', !isSelected);
            });

            return {
                valid: !hasInvalid && validCount === requiredCount && lines.length === requiredCount,
                hasInvalid,
                validCount,
                requiredCount
            };
        }

        // Add to Cart
        $(document).on('click', '.pos-card', function() {
            const $card = $(this);
            const id = $card.data('id');
            const type = $card.data('type');
            const name = $card.data('name');
            const price = parseFloat($card.data('price')) || 0;
            const stock = parseFloat($card.data('stock')) || 0;
            const sku = $card.data('sku') || '';
            const image = $card.data('image') || '';
            const trackSerials = String($card.data('track-serials')) === '1';
            const decimal = !trackSerials && String($card.data('decimal')) === '1';
            const unit = $card.data('unit') || '';
            const unitId = $card.data('unit-id') || '';
            const purchaseUnitId = $card.data('purchase-unit-id') || '';
            const purchaseUnit = $card.data('purchase-unit') || '';
            const minimum = decimal ? 0.001 : 1;
            const initialQty = type === 'product' ? Math.min(1, stock) : 1;

            if (stock <= 0) {
                alert('This product is out of stock!');
                return;
            }

            const exists = itemsTable.find(`tr[data-id="${id}"][data-type="${type}"]`);

            if (exists.length) {
                const qInput = exists.find('.qty');
                const newQ = Math.round(((parseFloat(qInput.val()) || 0) + 1) * 1000) / 1000;

                const factor = Number(exists.data('factor')) || 1;
                if (type === 'product' && stock !== 99999 && newQ * factor > stock) {
                    alert(`Cannot add more. Available stock is only ${stock}`);
                    return;
                }

                qInput.val(newQ);
                updateVisualRow(id, type, newQ);
                setCardSelectedState(id, type, newQ);
                if (trackSerials) validateCartSerials(id);
            } else {
                $('#empty-cart-msg').hide();
                const idx = nextItemIndex++;

                const idInput = type === 'product'
                    ? `<input type="hidden" name="items[${idx}][product_id]" value="${id}">`
                    : `<input type="hidden" name="items[${idx}][service_id]" value="${id}">`;

                itemsTable.append(`
                    <tr class="row-item" data-id="${id}" data-type="${type}">
                        <td>
                            ${idInput}
                            <input type="hidden" class="sale-unit-id" name="items[${idx}][unit_id]" value="${unitId}">
                            <input type="hidden" class="item-type" value="${type}">
                            ${trackSerials ? `<textarea class="sale-serial-input" name="items[${idx}][serial_numbers]"></textarea>` : ''}
                        </td>
                        <td><input type="number" name="items[${idx}][quantity]" class="qty" value="${initialQty}" min="${minimum}" step="${decimal ? 0.001 : 1}"></td>
                        <td><input type="number" name="items[${idx}][price]" class="price" value="${price}" step="any"></td>
                    </tr>
                `);

                const safeName = escapeHtml(name);
                const safeSku = escapeHtml(sku);
                const safeUnit = escapeHtml(unit);
                const safePurchaseUnit = escapeHtml(purchaseUnit);
                const imgHtml = image
                    ? `<img src="${escapeHtml(image)}" class="rounded cart-item-img-preview" style="width: 45px; height: 45px; object-fit: cover; cursor: pointer;" title="Click to zoom image">`
                    : (type === 'service'
                        ? `<div class="d-flex align-items-center justify-content-center bg-info-subtle rounded text-primary" style="width: 45px; height: 45px;"><i class="bi bi-briefcase"></i></div>`
                        : `<div class="d-flex align-items-center justify-content-center bg-light rounded text-secondary" style="width: 45px; height: 45px;"><i class="bi bi-box-seam"></i></div>`);

                const deviceUnits = trackSerials ? getDeviceUnitsForProduct(id, $card) : [];
                const serialChipsHtml = trackSerials && deviceUnits.length
                    ? `<div class="mt-1 mb-1">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <small class="text-muted fw-semibold" style="font-size: 10px;">Available in stock (${deviceUnits.length}) — click to select or search below:</small>
                        </div>
                        <div class="d-flex flex-wrap gap-1 cart-serial-chips-list" style="max-height: 76px; overflow-y: auto;">
                            ${deviceUnits.map(u => {
                                const primary = (u.identifiers && u.identifiers[0]) ? u.identifiers[0] : '';
                                const label = (u.identifiers || []).join(' / ');
                                return `<button type="button" class="btn btn-sm btn-outline-primary rounded-pill px-2 py-0 cart-serial-chip" data-id="${id}" data-device-id="${u.id}" data-serial="${escapeHtml(primary)}" style="font-size: 10px; line-height: 1.5;" title="Click to select ${escapeHtml(label)}">${escapeHtml(label)}</button>`;
                            }).join('')}
                        </div>
                    </div>`
                    : (trackSerials ? `<div class="alert alert-warning py-1 px-2 mt-1 mb-1 small" style="font-size: 10px;"><i class="bi bi-exclamation-circle me-1"></i>No registered in-stock serial numbers found for this product.</div>` : '');

                const serialPanelHtml = trackSerials
                    ? `<div class="w-100 mt-2 pt-2 border-top cart-serial-panel" data-id="${id}">
                        <div class="d-flex align-items-center justify-content-between mb-1">
                            <label class="small fw-bold text-dark mb-0" style="font-size: 11px;">
                                <i class="bi bi-upc-scan text-primary me-1"></i>{{ __('serial_tracking.entries') }}
                            </label>
                            <span class="badge bg-warning-subtle text-warning rounded-pill cart-serial-counter" data-id="${id}" style="font-size: 10px;">0/${initialQty} IMEI Selected</span>
                        </div>
                        ${serialChipsHtml}
                        <textarea class="form-control form-control-sm cart-serial-input" rows="2" data-id="${id}" placeholder="Type or scan IMEI / Serial number (one per line) to verify stock..." aria-label="{{ __('serial_tracking.entries') }}" style="font-size: 11.5px; font-family: monospace;"></textarea>
                        <div class="cart-serial-feedback mt-1 d-flex flex-wrap" data-id="${id}"></div>
                        <small class="text-muted d-block mt-0.5" style="font-size: 10px;">{{ __('serial_tracking.sale_help') }}</small>
                    </div>`
                    : '';

                visualCart.append(`
                    <div class="cart-item animate-slide-up" id="v-row-${type}-${id}" data-id="${id}" data-type="${type}">
                        <div class="cart-item-layout">
                            <div class="cart-item-product">
                                ${imgHtml}
                                <div class="cart-item-info min-w-0">
                                    <div class="cart-item-name text-truncate fw-semibold text-dark mb-0" style="font-size: 0.85rem;" title="${safeName}">${safeName}</div>
                                    <div class="cart-item-meta">
                                        <span class="cart-item-sku text-xs text-muted mb-0">SKU: ${safeSku}</span>
                                        <label class="cart-item-charges text-muted">
                                            <input type="checkbox" class="charge-target" data-id="${id}" data-type="${type}" style="width: 11px; height: 11px;"> Charges
                                        </label>
                                        <div class="cart-item-pricing">
                                            <div class="cart-item-price text-primary fw-bold" style="font-size: 0.8rem;">${formatMoney(price)}${safeUnit ? ' / ' + safeUnit : ''}</div>
                                            ${type === 'product' && purchaseUnitId ? `<select class="form-select form-select-sm sale-unit mt-1" data-id="${id}" data-type="${type}" aria-label="Selling unit">
                                                <option value="${unitId}">${safeUnit}</option>
                                                <option value="${purchaseUnitId}">${safePurchaseUnit}</option>
                                            </select>` : ''}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="cart-item-actions">
                                <div class="qty-controls d-flex align-items-center border rounded-pill bg-light px-1" style="height: 30px;">
                                    <button type="button" class="btn btn-link minus p-0 text-secondary d-flex align-items-center" data-id="${id}" data-type="${type}" style="width:24px; height:24px; justify-content:center;"><i class="bi bi-dash fs-6"></i></button>
                                    <input type="number" class="qty-label qty-input manual-qty text-center border-0 bg-transparent fw-bold p-0" value="${initialQty}" min="${minimum}" step="${decimal ? 0.001 : 1}" inputmode="${decimal ? 'decimal' : 'numeric'}" title="${decimal ? 'Enter quantity, e.g. 4.5 (up to 3 decimal places)' : 'Enter whole units'}" data-id="${id}" data-type="${type}" aria-label="Sale quantity" style="width: 64px; font-size: 0.8rem;">
                                    <button type="button" class="btn btn-link plus p-0 text-primary d-flex align-items-center" data-id="${id}" data-type="${type}" style="width:24px; height:24px; justify-content:center;"><i class="bi bi-plus fs-6"></i></button>
                                </div>
                                <div class="cart-item-total text-end">
                                    <span class="cart-item-total-label">Line total</span>
                                    <span class="item-total-price fw-bold text-dark" style="font-size: 0.85rem;">${formatMoney(price * initialQty)}</span>
                                </div>
                                <button type="button" class="btn btn-outline-danger p-0 remove-item d-flex align-items-center justify-content-center" data-id="${id}" data-type="${type}" title="Remove" aria-label="Remove ${safeName}" style="width: 28px; height: 28px; border-radius: 6px;">
                                    <i class="bi bi-trash" style="font-size: 13px;"></i>
                                </button>
                            </div>
                        </div>
                        ${serialPanelHtml}
                    </div>
                `);

                setCardSelectedState(id, type, initialQty);
                if (trackSerials) validateCartSerials(id);
            }
            calculate();
        });

        $(document).on('input', '.cart-serial-input', function() {
            const id = $(this).data('id');
            itemsTable.find(`tr[data-id="${id}"][data-type="product"] .sale-serial-input`).val(this.value);
            validateCartSerials(id);
        });

        $(document).on('click', '.cart-serial-chip', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const btn = $(this);
            const id = btn.data('id');
            const serial = String(btn.data('serial') || '').trim();
            if (!serial) return;

            const textarea = $(`#v-row-product-${id} .cart-serial-input`);
            const row = itemsTable.find(`tr[data-id="${id}"][data-type="product"]`);
            const lines = String(textarea.val() || '').split(/\r?\n/).map(v => v.trim()).filter(Boolean);
            const existingIdx = lines.findIndex(l => l.toUpperCase() === serial.toUpperCase());

            if (existingIdx >= 0) {
                lines.splice(existingIdx, 1);
            } else {
                const maxQty = Math.max(1, Math.round((parseFloat(row.find('.qty').val()) || 1) * (Number(row.data('factor')) || 1)));
                if (lines.length >= maxQty) {
                    const card = $(getCardSelector(id, 'product'));
                    const stock = parseFloat(card.data('stock')) || 0;
                    if (lines.length + 1 <= stock) {
                        const newQty = lines.length + 1;
                        row.find('.qty').val(newQty);
                        updateVisualRow(id, 'product', newQty);
                    } else {
                        alert(`Quantity is ${maxQty}. Increase quantity or remove an existing IMEI first.`);
                        return;
                    }
                }
                lines.push(serial);
            }

            const joined = lines.join('\n');
            textarea.val(joined);
            row.find('.sale-serial-input').val(joined);
            validateCartSerials(id);
            calculate();
        });

        function updateVisualRow(id, type, q) {
            $(`#v-row-${type}-${id} .manual-qty`).val(q).each(function() { this.setCustomValidity(''); });
        }

        function updateVisualPrice(id, type, price) {
            const card = $(getCardSelector(id, type));
            const row = itemsTable.find(`tr[data-id="${id}"][data-type="${type}"]`);
            const alternate = row.find('.sale-unit-id').val() && String(row.find('.sale-unit-id').val()) === String(card.data('purchase-unit-id'));
            const unit = (alternate ? card.data('purchase-unit') : card.data('unit')) || '';
            $(`#v-row-${type}-${id} .cart-item-price`).text(formatMoney(price) + (unit ? ' / ' + unit : ''));
        }

        function calculate() {
            let sub = 0;
            const rows = itemsTable.find('.row-item');
            const cartQuantities = new Map();
            rows.each(function() {
                const $row = $(this);
                const qtyVal = parseFloat($row.find('.qty').val()) || 0;
                const priceVal = parseFloat($row.find('.price').val()) || 0;
                const rowTotal = Math.round((qtyVal * priceVal) * 100) / 100;
                sub = Math.round((sub + rowTotal) * 100) / 100;

                const itemId = $row.data('id');
                const itemType = $row.data('type');
                cartQuantities.set(`${itemType}:${itemId}`, qtyVal * (Number($row.data('factor')) || 1));
                $(`#v-row-${itemType}-${itemId} .item-total-price`).text(formatMoney(rowTotal));
                updateVisualPrice(itemId, itemType, priceVal);
                setCardSelectedState(itemId, itemType, qtyVal);
                if (itemType === 'product' && $row.find('.sale-serial-input').length) {
                    validateCartSerials(itemId);
                }
            });

            syncCatalogStock(cartQuantities);
            $('#cart-badge, #mobile-cart-count').text(rows.length);

            const disc = parseFloat($('#discount-input').val()) || 0;
            const taxR = parseFloat($('#tax-input').val()) || 0;
            const additionalCharges = parseFloat($('#additional-charges-input').val()) || 0;
            const taxable = Math.max(Math.round((sub - disc) * 100) / 100, 0);
            const taxA = Math.round((taxable * (taxR / 100)) * 100) / 100;
            const grand = Math.round((taxable + taxA + additionalCharges) * 100) / 100;

            $('#subtotal-display').text(formatMoney(sub));
            $('#additional-charges-display').text(formatMoney(additionalCharges));
            $('#tax-display-value').text(formatMoney(taxA));
            $('#grand-total-display, #payment-total-display').text(formatMoney(grand));
            $('#mobile-cart-total').text(formatMoney(grand));
            $('#grand-total-input').val(grand.toFixed(2));
            $('#pay-btn-label').text(formatMoney(grand));
        }

        // Cart Controls
        visualCart.on('change', '.sale-unit', function() {
            const id = $(this).data('id');
            const type = $(this).data('type');
            const card = $(getCardSelector(id, type));
            const row = itemsTable.find(`tr[data-id="${id}"][data-type="${type}"]`);
            const alternate = String(this.value) === String(card.data('purchase-unit-id'));
            const factor = alternate ? Number(card.data('purchase-factor')) : 1;
            const quantity = Number(row.find('.qty').val());
            const stock = Number(card.data('stock'));
            const decimal = String(card.data('decimal')) === '1';
            const baseQuantity = quantity * factor;
            const validBase = (decimal || Number.isInteger(baseQuantity)) && Math.abs(baseQuantity - Math.round(baseQuantity * 1000) / 1000) < 0.0000001;
            if (!validBase || (stock !== 99999 && baseQuantity > stock)) {
                this.value = row.find('.sale-unit-id').val();
                alert(!validBase ? 'This quantity cannot be represented in stock units.' : `Available stock is only ${stock} ${card.data('unit')}. Reduce quantity first.`);
                return;
            }
            row.data('factor', factor);
            row.find('.sale-unit-id').val(this.value);
            row.find('.price').val(alternate ? card.data('purchase-price') : card.data('price'));
            calculate();
        });

        visualCart.on('click', '.plus', function(e) {
            e.stopPropagation();
            const id = $(this).data('id');
            const type = $(this).data('type');
            const card = $(getCardSelector(id, type));
            const stock = parseFloat(card.data('stock')) || 0;
            const q = itemsTable.find(`tr[data-id="${id}"][data-type="${type}"] .qty`);
            const n = Math.round(((parseFloat(q.val()) || 0) + 1) * 1000) / 1000;

            const factor = Number(q.closest('tr').data('factor')) || 1;
            if (type === 'product' && stock !== 99999 && n * factor > stock) {
                alert(`Cannot add more. Available stock is only ${stock}`);
                return;
            }

            q.val(n);
            updateVisualRow(id, type, n);
            calculate();
        });

        visualCart.on('click', '.minus', function(e) {
            e.stopPropagation();
            const id = $(this).data('id');
            const type = $(this).data('type');
            const q = itemsTable.find(`tr[data-id="${id}"][data-type="${type}"] .qty`);
            const n = Math.round(((parseFloat(q.val()) || 0) - 1) * 1000) / 1000;
            if (n > 0) {
                q.val(n);
                updateVisualRow(id, type, n);
                calculate();
            } else {
                removeItem(id, type);
            }
        });

        visualCart.on('click', '.remove-item', function(e) {
            e.stopPropagation();
            const id = $(this).data('id');
            const type = $(this).data('type');
            removeItem(id, type);
        });

        function removeItem(id, type) {
            itemsTable.find(`tr[data-id="${id}"][data-type="${type}"]`).remove();
            $(`#v-row-${type}-${id}`).remove();
            setCardSelectedState(id, type, 0);
            if (!itemsTable.find('tr').length) $('#empty-cart-msg').show();
            calculate();
        }

        visualCart.on('input change', '.manual-qty', function(e) {
            const id = $(this).data('id');
            const type = $(this).data('type');
            const card = $(getCardSelector(id, type));
            const decimal = String(card.data('decimal')) === '1';
            const quantity = Number(this.value);
            const stock = Number(card.data('stock')) || 0;
            const factor = Number(itemsTable.find(`tr[data-id="${id}"][data-type="${type}"]`).data('factor')) || 1;
            const baseQuantity = quantity * factor;
            let message = '';
            if (!this.value || !Number.isFinite(quantity) || quantity <= 0) {
                message = 'Enter a quantity greater than zero.';
            } else if ((!decimal && !Number.isInteger(quantity)) || Math.abs(quantity - Math.round(quantity * 1000) / 1000) > 0.0000001) {
                message = decimal ? 'Use at most 3 decimal places.' : 'This product requires whole units.';
            } else if (type === 'product' && ((!decimal && !Number.isInteger(baseQuantity)) || Math.abs(baseQuantity - Math.round(baseQuantity * 1000) / 1000) > 0.0000001)) {
                message = 'This quantity cannot be represented in stock units.';
            } else if (type === 'product' && stock !== 99999 && baseQuantity > stock) {
                message = `Stock available is only ${stock}.`;
            }
            this.setCustomValidity(message);
            if (message) {
                if (e.type === 'change') this.reportValidity();
                return;
            }
            itemsTable.find(`tr[data-id="${id}"][data-type="${type}"] .qty`).val(quantity);
            calculate();
        });

        $('#clear-cart').on('click', function() {
            itemsTable.empty();
            visualCart.find('.cart-item').remove();
            for (let i = 0; i < catalogIndex.length; i++) {
                const entry = catalogIndex[i];
                if (entry.el && entry.el.classList) entry.el.classList.remove('selected');
                if (entry.badgeEl) entry.badgeEl.removeAttribute('data-selected-qty');
            }
            $('.pos-card').removeClass('selected');
            $('#empty-cart-msg').show();
            calculate();
        });

        $('#discount-input').on('input', calculate);
        $('#additional-charges-input').on('input', calculate);

        $('#distribute-additional-charges').on('click', function() {
            const charge = parseFloat($('#additional-charges-input').val()) || 0;
            const rows = itemsTable.find('.row-item');

            if (charge <= 0) {
                alert('Enter additional charges first.');
                return;
            }

            if (!rows.length) {
                alert('Add products to the cart before distributing charges.');
                return;
            }

            const selectedRows = rows.filter(function() {
                const row = $(this);
                const id = row.data('id');
                const type = row.data('type');
                return $(`#v-row-${type}-${id} .charge-target`).is(':checked');
            });

            if (!selectedRows.length) {
                alert('Select the item(s) that should carry these charges.');
                return;
            }

            const targetCount = selectedRows.length;
            const roundedCharge = charge >= 100 ? Math.round(charge / 100) * 100 : Math.round(charge);
            const chargeUnits = charge >= 100 ? Math.round(roundedCharge / 100) : roundedCharge;
            const baseUnits = Math.floor(chargeUnits / targetCount);
            let remainderUnits = chargeUnits % targetCount;
            let allocatedTotal = 0;

            selectedRows.each(function(index) {
                const row = $(this);
                const qty = parseFloat(row.find('.qty').val()) || 1;
                const priceInput = row.find('.price');
                const currentPrice = parseFloat(priceInput.val()) || 0;
                let lineShare;

                if (charge >= 100) {
                    const lineUnits = baseUnits + (remainderUnits > 0 ? 1 : 0);
                    lineShare = lineUnits * 100;
                } else {
                    lineShare = baseUnits + (remainderUnits > 0 ? 1 : 0);
                }

                if (remainderUnits > 0) {
                    remainderUnits -= 1;
                }

                if (index === targetCount - 1) {
                    lineShare = roundedCharge - allocatedTotal;
                }

                allocatedTotal += lineShare;

                const currentLineTotal = Math.round((currentPrice * qty) * 100) / 100;
                const newPrice = Math.round(((currentLineTotal + lineShare) / qty) * 100) / 100;
                priceInput.val(String(newPrice));
            });

            $('#additional-charges-input').val('0');
            calculate();
        });

        $('#toggle-additional-charges').on('click', function() {
            $('#additional-charges-row').toggleClass('d-none');
            if (!$('#additional-charges-row').hasClass('d-none')) {
                $('#additional-charges-input').focus().select();
            }
        });

        function updateTaxRate() {
            const enabled = $('#tax-toggle').is(':checked');
            const rate = Number($('#tax-rate').val());
            $('#tax-rate').prop('disabled', !enabled);
            $('#tax-input').val(enabled && Number.isFinite(rate) ? Math.max(rate, 0) : 0);
            calculate();
        }
        $('#tax-toggle').on('change', updateTaxRate);
        $('#tax-rate').on('input change', updateTaxRate);

        function checkAllCartSerialsBeforeSale() {
            let firstInvalidMsg = null;
            itemsTable.find('.row-item[data-type="product"]').each(function() {
                const $row = $(this);
                if (!$row.find('.sale-serial-input').length) return;
                const id = $row.data('id');
                const check = validateCartSerials(id);
                if (!check.valid && !firstInvalidMsg) {
                    const pName = $(`#v-row-product-${id} .cart-item-name`).text() || 'Product';
                    if (check.hasInvalid) {
                        firstInvalidMsg = `Bidhaa "${pName}" ina IMEI/Serial ambayo haipo kwenye stock au imerudiwa. Tafadhali hakiki namba za serial.`;
                    } else {
                        firstInvalidMsg = `Bidhaa "${pName}" inahitaji IMEI/Serial ${check.requiredCount} (umeweka ${check.validCount}).`;
                    }
                    $(`#v-row-product-${id} .cart-serial-input`).trigger('focus');
                }
            });
            if (firstInvalidMsg) {
                alert(firstInvalidMsg);
                return false;
            }
            return true;
        }

        // Payment Flow & Quick Tender Calculator
        $('#pay-now-btn').on('click', function() {
            if (!itemsTable.find('tr').length) return;
            if (!checkAllCartSerialsBeforeSale()) return;
            $('#sale_status').val('completed');
            $('#paid-amount').val($('#grand-total-input').val());
            $('#payment-overlay').modal('show');
        });

        $('#payment-overlay').on('shown.bs.modal', function() {
            $('#paid-amount').trigger('focus').trigger('select');
        });
        $('#payment-overlay').on('hidden.bs.modal', function() {
            $('#pay-now-btn').trigger('focus');
        });

        // Hold Sale logic
        $('#hold-sale-btn').on('click', function() {
            if (!itemsTable.find('tr').length) return;
            $('#sale_status').val('draft');
            $('#paid-amount').val(0);
            $('#sale-form').submit();
        });

        // Proforma Invoice logic: save quote without stock deduction or payment
        $('#proforma-btn').on('click', function() {
            if (!itemsTable.find('tr').length) return;
            $('#sale_status').val('proforma');
            $('#paid-amount').val(0);
            $('#sale-form').submit();
        });

        // POS Form Submit Preloader
        $('#sale-form').on('submit', function(e) {
            const hasItems = itemsTable.find('tr').length > 0;
            if (!hasItems) {
                e.preventDefault();
                alert('Tafadhali chagua angalau bidhaa moja kufanya mauzo.');
                return false;
            }

            const status = $('#sale_status').val();
            if (status === 'draft') {
                $('#preloader-title').text('Holding Sale...');
                $('#preloader-subtitle').text('Inahifadhi Mauzo kama Akiba...');
            } else if (status === 'proforma') {
                $('#preloader-title').text('Creating Proforma...');
                $('#preloader-subtitle').text('Inatengeneza Proforma bila kupunguza stock...');
            } else {
                $('#preloader-title').text('Processing Sale...');
                $('#preloader-subtitle').text('Inaproprocess Mauzo... Tafadhali subiri');
            }

            $('#pos-preloader-overlay').removeClass('d-none').addClass('d-flex');
            $(this).find('button[type="submit"]').add('#finalize-sale-btn').prop('disabled', true);
        });

        // Product Image Zoom & Preview Lightbox Handler
        let currentZoomScale = 1.0;
        let previewActiveTarget = null;

        function setZoomScale(scale) {
            currentZoomScale = Math.min(Math.max(scale, 1.0), 3.5);
            $('#posPreviewImage').css('transform', `scale(${currentZoomScale})`);
            $('#posPreviewViewport').css('cursor', currentZoomScale > 1.0 ? 'zoom-out' : 'grab');
        }

        $(document).on('click', '.btn-zoom-preview', function(e) {
            e.preventDefault();
            e.stopPropagation();

            const btn = $(this);
            const imgSrc = btn.data('image');
            if (!imgSrc) return;

            previewActiveTarget = { id: btn.data('id'), type: btn.data('type') };

            $('#posPreviewImage').attr('src', imgSrc);
            $('#previewProductName').text(btn.data('name'));
            $('#previewProductSku').text(btn.data('sku'));
            $('#previewProductPrice').text(btn.data('price'));
            $('#previewStockBadge').text(btn.data('stock'));

            setZoomScale(1.0);
            $('#posImagePreviewModal').modal('show');
        });

        // Click thumbnail in visual cart list to preview
        $(document).on('click', '.cart-item-img-preview', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const imgSrc = $(this).attr('src');
            const row = $(this).closest('.cart-item');
            if (!imgSrc) return;

            previewActiveTarget = { id: row.data('id'), type: row.data('type') };
            $('#posPreviewImage').attr('src', imgSrc);
            $('#previewProductName').text(row.find('.cart-item-name').text());
            $('#previewProductSku').text(row.find('.text-xs').first().text().replace('SKU: ', ''));
            $('#previewProductPrice').text(row.find('.cart-item-price').text());
            $('#previewStockBadge').text('IN CART');
            setZoomScale(1.0);
            $('#posImagePreviewModal').modal('show');
        });

        $('#btnZoomIn').on('click', () => setZoomScale(currentZoomScale + 0.5));
        $('#btnZoomOut').on('click', () => setZoomScale(currentZoomScale - 0.5));
        $('#btnZoomReset').on('click', () => setZoomScale(1.0));
        $('#posPreviewViewport').on('click', () => setZoomScale(currentZoomScale === 1.0 ? 1.8 : 1.0));

        $('#btnPreviewAddToCart').on('click', function() {
            if (previewActiveTarget) {
                const card = $(getCardSelector(previewActiveTarget.id, previewActiveTarget.type));
                if (card.length) card.trigger('click');
            }
            $('#posImagePreviewModal').modal('hide');
        });

        // Manual cart actions must work even if the scanner asset fails to load.
        if (typeof window.initPosBarcodeScanner === 'function') {
            try {
                window.initPosBarcodeScanner({
                    addProduct: (card, device) => {
                        if (!device) { $(card).trigger('click'); return; }
                        const id = String(card.getAttribute('data-id'));
                        let row = itemsTable.find(`tr[data-id="${id}"][data-type="product"]`);
                        const entered = String(row.find('.sale-serial-input').val() || '').split(/\r?\n/).map(v => v.trim()).filter(Boolean);
                        if (entered.some(value => device.identifiers.some(identifier => identifier.toUpperCase() === value.toUpperCase()))) {
                            alert(@json(__('serial_tracking.already_in_cart')));
                            return;
                        }
                        const baseQuantity = (Number(row.find('.qty').val()) || 0) * (Number(row.data('factor')) || 1);
                        if (!row.length || baseQuantity <= entered.length) $(card).trigger('click');
                        row = itemsTable.find(`tr[data-id="${id}"][data-type="product"]`);
                        const capacity = (Number(row.find('.qty').val()) || 0) * (Number(row.data('factor')) || 1);
                        if (!row.length || capacity <= entered.length) return;
                        entered.push(device.scannedIdentifier);
                        row.find('.sale-serial-input').val(entered.join('\n'));
                        $(`#v-row-product-${id} .cart-serial-input`).val(entered.join('\n'));
                        validateCartSerials(id);
                    },
                    filterProducts: filterProducts
                });
            } catch (error) {
                console.warn('Barcode scanner could not start; manual cart entry is available.', error);
            }
        }
    });
</script>
@endpush
