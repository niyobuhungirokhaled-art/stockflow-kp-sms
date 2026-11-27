@extends('layouts.business')

@section('title', __('messages.inventory_report'))

@push('styles')
<style>
    .sf-inv-header-card {
        border-radius: 16px;
    }
    
    .sf-stat-card {
        border-radius: 16px;
        overflow: hidden;
        position: relative;
        transition: transform 0.2s ease, box-shadow 0.2s ease;
    }
    
    .sf-stat-card:hover {
        transform: translateY(-3px);
        box-shadow: 0 10px 20px rgba(0,0,0,0.08);
    }

    .sf-bg-blue {
        background: linear-gradient(135deg, #4da3ff 0%, #1264f4 100%);
        color: white;
    }

    .sf-bg-orange {
        background: linear-gradient(135deg, #ffca28 0%, #f57c00 100%);
        color: white;
    }

    .sf-bg-red {
        background: linear-gradient(135deg, #ff758c 0%, #ff7eb3 100%);
        color: white;
    }

    .sf-stat-icon-wrapper {
        width: 56px;
        height: 56px;
        border-radius: 50%;
        background-color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
    }
    
    .sf-bg-blue .sf-stat-icon-wrapper { color: #1264f4; }
    .sf-bg-orange .sf-stat-icon-wrapper { color: #f57c00; }
    .sf-bg-red .sf-stat-icon-wrapper { color: #ff4b2b; }

    .sf-stat-chart-bg {
        position: absolute;
        bottom: 0;
        right: 0;
        width: 100%;
        height: 50%;
        opacity: 0.15;
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1440 320'%3E%3Cpath fill='%23ffffff' fill-opacity='1' d='M0,224L48,213.3C96,203,192,181,288,186.7C384,192,480,224,576,213.3C672,203,768,149,864,138.7C960,128,1056,160,1152,181.3C1248,203,1344,213,1392,218.7L1440,224L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z'%3E%3C/path%3E%3C/svg%3E");
        background-size: cover;
        background-position: bottom;
    }

    .sf-bg-orange .sf-stat-chart-bg {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1440 320'%3E%3Cpath fill='%23ffffff' fill-opacity='1' d='M0,160L48,144C96,128,192,96,288,96C384,96,480,128,576,160C672,192,768,224,864,213.3C960,203,1056,149,1152,133.3C1248,117,1344,139,1392,149.3L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z'%3E%3C/path%3E%3C/svg%3E");
    }

    .sf-bg-red .sf-stat-chart-bg {
        background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 1440 320'%3E%3Cpath fill='%23ffffff' fill-opacity='1' d='M0,96L48,112C96,128,192,160,288,160C384,160,480,128,576,106.7C672,85,768,75,864,101.3C960,128,1056,192,1152,208C1248,224,1344,192,1392,176L1440,160L1440,320L1392,320C1344,320,1248,320,1152,320C1056,320,960,320,864,320C768,320,672,320,576,320C480,320,384,320,288,320C192,320,96,320,48,320L0,320Z'%3E%3C/path%3E%3C/svg%3E");
    }

    .sf-table-card {
        border-radius: 16px;
        box-shadow: 0 4px 15px rgba(0,0,0,0.02);
    }
    
    .sf-table-header {
        font-size: 11px;
        text-transform: uppercase;
        letter-spacing: 0.5px;
        color: #8c98a4;
        font-weight: 700;
        border-bottom: 2px solid #f1f5f9;
        background-color: transparent !important;
    }
    
    .sf-product-img {
        width: 32px;
        height: 32px;
        border-radius: 6px;
        object-fit: cover;
        background-color: #f8fafc;
    }

    .sf-alert-progress {
        height: 4px;
        border-radius: 2px;
        background-color: #f1f5f9;
        margin-top: 4px;
        overflow: hidden;
    }
    
    .sf-alert-progress-bar {
        height: 100%;
        border-radius: 2px;
    }
    
    .sf-btn-action {
        color: #94a3b8;
        background: transparent;
        border: none;
        padding: 4px 8px;
        border-radius: 6px;
    }
    
    .sf-btn-action:hover {
        background-color: #f1f5f9;
        color: #334155;
    }

    .sf-value-box {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 20px;
        display: flex;
        align-items: center;
        gap: 12px;
    }

    .sf-value-icon {
        width: 40px;
        height: 40px;
        background: #eff6ff;
        color: #3b82f6;
        border-radius: 10px;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 18px;
    }
</style>
@endpush

@section('content')
<div class="row mb-4">
    <div class="col-12">
        <div class="card border-0 sf-inv-header-card bg-white p-2">
            <div class="card-body d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-4">
                <div>
                    <h3 class="mb-1 fw-bold text-dark">{{ __('messages.inventory_health_report') }}</h3>
                    <p class="text-muted mb-0">{{ __('messages.monitor_stock_levels') ?? 'Monitor stock levels and prevent stockouts.' }}</p>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3">
                    <!-- Total Value Box -->
                    <div class="sf-value-box">
                        <div class="sf-value-icon">
                            <i class="bi bi-folder2-open"></i>
                        </div>
                        <div>
                            <span class="text-muted small fw-medium d-block" style="font-size: 11px;">Total Inventory Value</span>
                            <span class="fw-extrabold text-dark fs-5">
                                {{ number_format($summary['total_stock_value'], 2) }}
                                {{ business_setting('currency', 'TZS') }}
                            </span>
                        </div>
                    </div>

                    <form action="{{ route('tenant.reports.inventory') }}" method="GET" class="d-flex align-items-center gap-2 m-0">
                        @if(count($branches) > 1)
                        <select name="branch_id" class="form-select border rounded-3 px-3 shadow-none fw-medium text-muted" onchange="this.form.submit()" style="min-width: 140px; font-size: 13px; height: 42px;">
                            <option value="">{{ __('messages.all_branches') }}</option>
                            @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" {{ ($filters['branch_id'] ?? '') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                            @endforeach
                        </select>
                        @elseif(count($branches) === 1)
                        <input type="hidden" name="branch_id" value="{{ $branches->first()->id }}">
                        <span class="badge border px-3 py-2">{{ $branches->first()->name }}</span>
                        @endif
                        <select name="status" class="form-select border rounded-3 px-3 shadow-none fw-medium text-muted" onchange="this.form.submit()" style="min-width: 140px; font-size: 13px; height: 42px;">
                            <option value="in_stock" {{ ($filters['status'] ?? 'in_stock') == 'in_stock' ? 'selected' : '' }}>{{ __('messages.in_stock') ?? 'In Stock' }}</option>
                            <option value="all" {{ ($filters['status'] ?? '') == 'all' ? 'selected' : '' }}>{{ __('messages.all_inventory') ?? 'All Inventory' }}</option>
                            <option value="low_stock" {{ ($filters['status'] ?? '') == 'low_stock' ? 'selected' : '' }}>{{ __('messages.low_stock') }}</option>
                            <option value="out_of_stock" {{ ($filters['status'] ?? '') == 'out_of_stock' ? 'selected' : '' }}>{{ __('messages.out_of_stock') }}</option>
                        </select>
                    </form>
                    
                    <div class="d-flex gap-2">
                        <a href="{{ route('tenant.reports.inventory.export-excel', $filters) }}" class="btn btn-outline-success fw-bold d-flex align-items-center gap-2" style="border-radius: 8px; height: 42px; font-size: 13px; border-width: 1.5px;">
                            <i class="bi bi-file-earmark-excel"></i> Excel
                        </a>
                        <a href="{{ route('tenant.reports.inventory.export-pdf', $filters) }}" class="btn btn-outline-danger fw-bold d-flex align-items-center gap-2" style="border-radius: 8px; height: 42px; font-size: 13px; border-width: 1.5px;">
                            <i class="bi bi-file-earmark-pdf"></i> PDF
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-4">
        <div class="sf-stat-card sf-bg-blue p-4 h-100">
            <div class="sf-stat-chart-bg"></div>
            <div class="d-flex align-items-start gap-4 position-relative z-1">
                <div class="sf-stat-icon-wrapper">
                    <i class="bi bi-box-seam"></i>
                </div>
                <div>
                    <h6 class="text-uppercase mb-1 fw-bold opacity-75" style="letter-spacing: 0.5px; font-size: 12px;">{{ __('messages.total_products') ?? 'TOTAL PRODUCTS' }}</h6>
                    <h2 class="mb-1 fw-extrabold" style="font-size: 2.2rem;">{{ $summary['total_items'] }}</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="sf-stat-card sf-bg-orange p-4 h-100" style="cursor: pointer;" onclick="window.location.href='?status=low_stock'">
            <div class="sf-stat-chart-bg"></div>
            <div class="d-flex align-items-start gap-4 position-relative z-1">
                <div class="sf-stat-icon-wrapper">
                    <i class="bi bi-exclamation-circle"></i>
                </div>
                <div>
                    <h6 class="text-uppercase mb-1 fw-bold opacity-75" style="letter-spacing: 0.5px; font-size: 12px;">{{ __('messages.low_stock_count') ?? 'LOW STOCK' }}</h6>
                    <h2 class="mb-1 fw-extrabold" style="font-size: 2.2rem;">{{ $summary['low_stock_count'] }}</h2>
                </div>
            </div>
        </div>
    </div>

    <div class="col-md-4">
        <div class="sf-stat-card sf-bg-red p-4 h-100" style="cursor: pointer;" onclick="window.location.href='?status=out_of_stock'">
            <div class="sf-stat-chart-bg"></div>
            <div class="d-flex align-items-start gap-4 position-relative z-1">
                <div class="sf-stat-icon-wrapper">
                    <i class="bi bi-x-circle"></i>
                </div>
                <div>
                    <h6 class="text-uppercase mb-1 fw-bold opacity-75" style="letter-spacing: 0.5px; font-size: 12px;">{{ __('messages.out_of_stock_count') ?? 'OUT OF STOCK' }}</h6>
                    <h2 class="mb-1 fw-extrabold" style="font-size: 2.2rem;">{{ $summary['out_of_stock_count'] }}</h2>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-12">
        <div class="card border-0 sf-table-card bg-white">
            <div class="card-header bg-transparent border-0 pt-4 pb-3 px-4 d-flex justify-content-between align-items-center">
                <h5 class="mb-0 fw-bold text-primary d-flex align-items-center gap-2">
                    <i class="bi bi-bar-chart-line-fill"></i> {{ __('messages.stock_overview') ?? 'Stock Overview' }}
                </h5>
                <div class="d-flex align-items-center gap-2">
                    <div class="input-group border rounded-3" style="width: 280px;">
                        <span class="input-group-text bg-transparent border-0 text-muted ps-3 pe-2"><i class="bi bi-search"></i></span>
                        <input type="text" class="form-control border-0 shadow-none bg-transparent" placeholder="Search product or IMEI / Serial..." id="tableSearch">
                    </div>
                    <button class="btn btn-outline-secondary border-1 rounded-3 px-3"><i class="bi bi-funnel"></i></button>
                    <button class="btn btn-outline-secondary border-1 rounded-3 px-3"><i class="bi bi-arrow-down-up"></i></button>
                </div>
            </div>

            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0" id="inventoryTable">
                        <thead>
                            <tr>
                                <th class="sf-table-header ps-4">{{ __('messages.product_name') ?? 'PRODUCT NAME' }}</th>
                                <th class="sf-table-header">{{ __('messages.category') ?? 'CATEGORY' }}</th>
                                <th class="sf-table-header text-end">{{ __('messages.stock_qty') ?? 'STOCK' }}</th>
                                <th class="sf-table-header text-end">{{ __('messages.alert_level') ?? 'ALERT LEVEL' }}</th>
                                <th class="sf-table-header text-end">{{ __('messages.sell_price') ?? 'SELL PRICE' }}</th>
                                <th class="sf-table-header text-center">{{ __('messages.status') ?? 'STATUS' }}</th>
                                <th class="sf-table-header text-end">{{ __('messages.potential_sales_value') ?? 'POTENTIAL SALES VALUE' }}</th>
                                <th class="sf-table-header text-center pe-4"></th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($products as $product)
                            @php
                                $stockQty = (float) $product->quantity;
                                $alertQty = (float) $product->alert_quantity;
                                $isOut = $stockQty <= 0;
                                $isLow = !$isOut && $stockQty <= $alertQty;
                                
                                // Calculate progress
                                $progPercent = 0;
                                if($alertQty > 0) {
                                    $progPercent = min(100, ($stockQty / ($alertQty * 2)) * 100);
                                } elseif ($stockQty > 0) {
                                    $progPercent = 100;
                                }
                                
                                $progColor = $isOut ? '#ef4444' : ($isLow ? '#f59e0b' : '#10b981');
                                $stockColor = $isOut ? 'text-danger' : ($isLow ? 'text-warning' : 'text-success');

                                $remainingSerials = collect($product->serials ?? [])
                                    ->filter(fn ($serial) => ($serial->status ?? 'in_stock') === 'in_stock')
                                    ->map(function ($serial) {
                                        $vals = collect($serial->identifiers ?? [])
                                            ->pluck('identifier')
                                            ->map(fn ($v) => trim((string) $v))
                                            ->filter()
                                            ->values();
                                        return $vals->implode(' / ');
                                    })
                                    ->filter()
                                    ->values();
                            @endphp
                            <tr class="product-row">
                                <td class="ps-4">
                                    <div class="d-flex align-items-start gap-3">
                                        @if($product->image)
                                            <img src="{{ asset('storage/' . $product->image) }}" class="sf-product-img shadow-sm mt-1" alt="{{ $product->name }}">
                                        @else
                                            <div class="sf-product-img d-flex align-items-center justify-content-center bg-light text-muted shadow-sm mt-1">
                                                <i class="bi bi-box"></i>
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <a href="{{ route('tenant.inventory.history', [$product->id, 'branch_id' => $filters['branch_id'] ?? '']) }}" class="text-decoration-none fw-bold text-dark d-block text-truncate" style="max-width: 260px;">
                                                {{ $product->name }}
                                            </a>
                                            @if($remainingSerials->isNotEmpty())
                                                <div class="mt-1">
                                                    <div class="d-flex align-items-center gap-2 mb-1">
                                                        <span class="text-success fw-bold" style="font-size: 10.5px;">
                                                            <i class="bi bi-phone me-1"></i>IMEI / Serial Zilizobaki ({{ $remainingSerials->count() }}):
                                                        </span>
                                                        <a href="{{ route('tenant.products.serials', array_filter(['product' => $product->id, 'branch_id' => $filters['branch_id'] ?? null])) }}" class="text-primary text-decoration-none fw-semibold" style="font-size: 10.5px;">
                                                            Fungua Zote
                                                        </a>
                                                    </div>
                                                    <div class="d-flex flex-wrap gap-1" style="max-width: 420px;">
                                                        @foreach($remainingSerials as $serialText)
                                                            <span class="badge rounded-2 px-2 py-1 fw-semibold" style="background: rgba(16,185,129,0.10); color: #047857; border: 1px solid rgba(16,185,129,0.28); font-size: 10.5px; font-family: monospace;">
                                                                <i class="bi bi-upc-scan me-1"></i>{{ $serialText }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                </div>
                                            @elseif($product->track_serials && $stockQty > 0)
                                                <div class="mt-1">
                                                    <a href="{{ route('tenant.products.serials', array_filter(['product' => $product->id, 'branch_id' => $filters['branch_id'] ?? null])) }}" class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle text-decoration-none" style="font-size: 10px;">
                                                        <i class="bi bi-exclamation-triangle me-1"></i>Sajili IMEI / Serial ({{ (int) $stockQty }} zimebaki)
                                                    </a>
                                                </div>
                                            @endif
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="text-muted fw-medium small">
                                        {{ $product->category->name ?? 'N/A' }}
                                    </span>
                                </td>

                                <td class="text-end fw-bold {{ $stockColor }}">
                                    @include('tenant.inventory.partials.quantity', ['quantity' => $stockQty])
                                </td>

                                <td class="text-end" style="width: 130px;">
                                    <span class="text-muted small fw-medium">@include('tenant.inventory.partials.quantity', ['quantity' => $alertQty])</span>
                                    <div class="sf-alert-progress">
                                        <div class="sf-alert-progress-bar" style="width: {{ max(5, $progPercent) }}%; background-color: {{ $progColor }};"></div>
                                    </div>
                                </td>

                                <td class="text-end fw-semibold text-dark">
                                    @include('tenant.reports.partials.unit-price')
                                </td>

                                <td class="text-center">
                                    @if($isOut)
                                        <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-2 fw-bold" style="font-size: 10px; letter-spacing: 0.3px;">
                                            {{ __('messages.out_of_stock') ?? 'Out of Stock' }}
                                        </span>
                                    @elseif($isLow)
                                        <span class="badge bg-warning-subtle text-warning rounded-pill px-3 py-2 fw-bold" style="font-size: 10px; letter-spacing: 0.3px;">
                                            {{ __('messages.low_stock') ?? 'Low Stock' }}
                                        </span>
                                    @else
                                        <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 fw-bold" style="font-size: 10px; letter-spacing: 0.3px;">
                                            {{ __('messages.healthy') ?? 'Healthy' }}
                                        </span>
                                    @endif
                                </td>

                                <td class="text-end fw-semibold text-dark">
                                    {{ number_format((float) ($product->potential_sales_value ?? 0), 2) }} <span class="text-muted small ms-1">{{ business_setting('currency', 'TZS') }}</span>
                                    <small class="d-block text-muted fw-normal">{{ __('product_units.value_basis', ['unit' => ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs')]) }}</small>
                                </td>
                                
                                <td class="text-center pe-4">
                                    <div class="dropdown">
                                        <button class="sf-btn-action" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                                            <i class="bi bi-three-dots-vertical"></i>
                                        </button>
                                        <ul class="dropdown-menu dropdown-menu-end shadow-sm border-0" style="font-size: 13px;">
                                            @if($product->track_serials || $remainingSerials->isNotEmpty())
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('tenant.products.serials', array_filter(['product' => $product->id, 'branch_id' => $filters['branch_id'] ?? null])) }}">
                                                    <i class="bi bi-upc-scan text-success"></i> IMEI / Serials ({{ $remainingSerials->count() }})
                                                </a>
                                            </li>
                                            @endif
                                            <li>
                                                <a class="dropdown-item d-flex align-items-center gap-2 py-2" href="{{ route('tenant.inventory.history', [$product->id, 'branch_id' => $filters['branch_id'] ?? '']) }}">
                                                    <i class="bi bi-clock-history text-primary"></i> View History
                                                </a>
                                            </li>
                                        </ul>
                                    </div>
                                </td>
                            </tr>
                            @empty
                            <tr>
                                <td colspan="8" class="text-center py-5 small text-muted">
                                    <i class="bi bi-box-seam fs-1 mb-3 d-block opacity-25"></i>
                                    {{ __('messages.no_inventory_data') ?? 'No inventory data found' }}
                                </td>
                            </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="card-footer bg-transparent border-top border-light py-3 d-flex justify-content-between align-items-center px-4">
                <span class="text-muted small fw-medium">Showing {{ count($products) }} products</span>
                <div class="d-flex align-items-center gap-2">
                    <button class="btn btn-sm btn-light text-muted rounded-3 px-2 disabled"><i class="bi bi-chevron-left"></i></button>
                    <button class="btn btn-sm btn-primary rounded-3 px-3 fw-bold">1</button>
                    <button class="btn btn-sm btn-light text-muted rounded-3 px-2 disabled"><i class="bi bi-chevron-right"></i></button>
                    <select class="form-select form-select-sm border-0 bg-light rounded-3 ms-3 fw-medium text-muted" style="width: auto;">
                        <option>10 / page</option>
                        <option>25 / page</option>
                        <option>50 / page</option>
                    </select>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const searchInput = document.getElementById('tableSearch');
        const rows = document.querySelectorAll('.product-row');
        
        if(searchInput) {
            searchInput.addEventListener('keyup', function() {
                const term = this.value.toLowerCase();
                rows.forEach(row => {
                    const text = row.textContent.toLowerCase();
                    row.style.display = text.includes(term) ? '' : 'none';
                });
            });
        }
    });
</script>
@endpush
