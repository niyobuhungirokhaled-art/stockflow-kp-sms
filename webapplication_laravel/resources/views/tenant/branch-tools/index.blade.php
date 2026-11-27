@extends('layouts.business')

@section('title', __('messages.branch_tools'))

@section('content')
<div class="container-fluid p-0">
    <!-- Header Section -->
    <div class="card border-0 shadow-sm mb-4" style="border-radius: 12px;">
        <div class="card-body p-4 d-flex align-items-center justify-content-between flex-wrap gap-3">
            <div>
                <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">{{ __('messages.branch_tools') }}</h3>
                <div class="d-flex align-items-center gap-1 text-muted small">
                    <span class="badge bg-primary-soft text-primary px-2.5 py-1 fw-bold rounded-2" style="background: #edf4ff; color: #1264f4;">
                        <i class="bi bi-wrench-adjustable me-1"></i> {{ __('messages.organization') }}
                    </span>
                    <i class="bi bi-chevron-right text-muted" style="font-size: 10px;"></i>
                    <span>{{ __('messages.manage_branch_tools') }}</span>
                    @if(isset($branches) && $branches->count() == 1)
                    <i class="bi bi-chevron-right text-muted" style="font-size: 10px;"></i>
                    <span>Branch: <strong>{{ $branches->first()->name }}</strong></span>
                    @endif
                </div>
            </div>
            <div class="d-flex align-items-center flex-wrap gap-2">
                <button type="button" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold" data-bs-toggle="modal" data-bs-target="#importModal" style="font-size: 0.85rem; border-radius: 8px;">
                    <i class="bi bi-upload text-primary"></i>
                    <span>Import</span>
                </button>
                <a href="{{ route('tenant.branch-tools.export.excel', request()->all()) }}" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold" style="font-size: 0.85rem; border-radius: 8px;">
                    <i class="bi bi-file-earmark-excel text-success"></i>
                    <span>Excel</span>
                </a>
                <a href="{{ route('tenant.branch-tools.export.pdf', request()->all()) }}" class="btn btn-light border d-inline-flex align-items-center gap-2 px-3 py-2 fw-semibold" style="font-size: 0.85rem; border-radius: 8px;">
                    <i class="bi bi-file-earmark-pdf text-danger"></i>
                    <span>PDF</span>
                </a>
                <a href="{{ route('tenant.branch-tools.create') }}" class="btn btn-primary d-inline-flex align-items-center gap-2 px-4 py-2 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: #1264f4; border-color: #1264f4;">
                    <i class="bi bi-plus-lg"></i>
                    <span>Register Tool</span>
                </a>
            </div>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
    <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-check-circle me-2"></i> {{ session('success') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    @if(session('error'))
    <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert">
        <i class="fas fa-exclamation-circle me-2"></i> {{ session('error') }}
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
    </div>
    @endif

    <!-- Filter Bar -->
    <div class="card border-0 shadow-sm rounded-4 mb-5 overflow-visible" style="border-radius: 20px;">
        <div class="card-body p-2">
            <form action="{{ route('tenant.branch-tools.index') }}" method="GET" class="row g-2 align-items-center">
                <!-- Search -->
                <div class="col-lg-3 col-md-4">
                    <div class="input-group input-group-modern">
                        <span class="input-group-text bg-transparent border-0 ps-3 text-slate-400">
                            <i class="fas fa-search"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-0 shadow-none ps-2" placeholder="Search by name or code..." value="{{ request('search') }}" style="font-size: 0.9rem;">
                    </div>
                </div>

                <!-- Branch Filter -->
                @if(!isset($branches) || $branches->count() > 1)
                <div class="col-lg-2 col-md-2">
                    <select name="branch_id" class="form-select border-0 shadow-none font-medium text-slate-600" style="font-weight: 500; font-size: 0.9rem;">
                        <option value="">All Branches</option>
                        @foreach($branches as $branch)
                        <option value="{{ $branch->id }}" {{ request('branch_id') == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                </div>
                @endif

                <!-- Type Filter -->
                <div class="col-lg-2 col-md-2">
                    <select name="type" class="form-select border-0 shadow-none font-medium text-slate-600" style="font-weight: 500; font-size: 0.9rem;">
                        <option value="">All Types</option>
                        <option value="consumable" {{ request('type') === 'consumable' ? 'selected' : '' }}>Consumable</option>
                        <option value="non-consumable" {{ request('type') === 'non-consumable' ? 'selected' : '' }}>Non-Consumable</option>
                    </select>
                </div>
                
                <!-- Status Filter -->
                <div class="col-lg-2 col-md-2">
                    <select name="status" class="form-select border-0 shadow-none font-medium text-slate-600" style="font-weight: 500; font-size: 0.9rem;">
                        <option value="">All Status</option>
                        <option value="on_work" {{ request('status') === 'on_work' ? 'selected' : '' }}>On Work</option>
                    </select>
                </div>

                <!-- Action Group -->
                <div class="col-lg-2 ms-auto text-end p-2 d-flex gap-2">
                    <a href="{{ route('tenant.branch-tools.index') }}" class="btn btn-light rounded-3 px-3 border-0" title="Reset Filters" style="background-color: #f1f5f9;">
                        <i class="fas fa-redo-alt text-slate-500"></i>
                    </a>
                    <button type="submit" class="btn btn-dark rounded-3 flex-grow-1 border-0 shadow-sm" style="background-color: #0f172a; font-weight: 600;">
                        Apply
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Table Section -->
    <div class="card border-0 shadow-sm overflow-hidden" style="border-radius: 24px;">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead style="background-color: #f8fafc;">
                        <tr>
                            <th class="ps-4 py-4 border-0 text-slate-400 text-uppercase small ls-wide" style="letter-spacing: 0.05em; font-weight: 700;">Tool Details</th>
                            @if(!isset($branches) || $branches->count() > 1)
                            <th class="py-4 border-0 text-slate-400 text-uppercase small ls-wide" style="letter-spacing: 0.05em; font-weight: 700;">Branch</th>
                            @endif
                            <th class="py-4 border-0 text-slate-400 text-uppercase small ls-wide text-center" style="letter-spacing: 0.05em; font-weight: 700;">Type</th>
                            <th class="py-4 border-0 text-slate-400 text-uppercase small ls-wide text-center" style="letter-spacing: 0.05em; font-weight: 700;">Stock Qty / Condition</th>
                            <th class="pe-4 py-4 border-0 text-slate-400 text-uppercase small ls-wide text-end" style="letter-spacing: 0.05em; font-weight: 700;">Manage</th>
                        </tr>
                    </thead>
                    <tbody class="border-top-0">
                        @forelse($tools as $tool)
                        <tr class="transition-all hover-row">
                            <td class="ps-4 py-4">
                                <div class="d-flex align-items-center">
                                    <div class="icon-box bg-indigo-50 text-indigo rounded-3 me-3 d-flex align-items-center justify-content-center shadow-sm" style="width: 48px; height: 48px; min-width: 48px; background-color: #eef2ff; color: #4338ca;">
                                        <i class="fas fa-wrench text-indigo-500"></i>
                                    </div>
                                    <div>
                                        <h6 class="mb-0 fw-bold text-slate-900 fs-15">{{ $tool->name }}</h6>
                                        <div class="d-flex align-items-center gap-2 mt-1">
                                            <span class="badge bg-light text-dark small fw-medium">{{ $tool->code }}</span>
                                            @if($tool->type === 'non-consumable')
                                            <button type="button" class="btn btn-link p-0 text-indigo hover-indigo-dark barcode-btn border-0 bg-transparent" data-code="{{ $tool->code }}" data-name="{{ $tool->name }}" data-type="{{ $tool->type }}" data-qty="{{ $tool->stock_quantity }} {{ $tool->unit }}" data-price="TZS {{ number_format($tool->cost_price, 2) }}" title="View Barcode" style="text-decoration: none; font-size: 0.85rem;">
                                                <i class="fas fa-barcode"></i>
                                            </button>
                                            @endif
                                            <span class="text-slate-400 small">•</span>
                                            <span class="text-slate-500 small" style="font-size: 11px;">Unit Price: TZS {{ number_format($tool->cost_price, 2) }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>
                            @if(!isset($branches) || $branches->count() > 1)
                            <td class="py-4">
                                <span class="fw-bold text-slate-700 fs-14"><i class="fas fa-store me-1 text-muted"></i> {{ $tool->branch->name }}</span>
                            </td>
                            @endif
                            <td class="py-4 text-center">
                                @if($tool->type === 'consumable')
                                <span class="badge rounded-pill bg-emerald-100 text-emerald-700 px-3 py-1-5 fw-bold" style="background-color: #dcfce7; color: #047857; font-size: 10px;">
                                    CONSUMABLE
                                </span>
                                @else
                                <span class="badge rounded-pill bg-indigo-100 text-indigo-700 px-3 py-1-5 fw-bold" style="background-color: #e0e7ff; color: #4338ca; font-size: 10px;">
                                    NON-CONSUMABLE
                                </span>
                                @endif
                            </td>
                            <td class="py-4 text-center">
                                @if($tool->type === 'consumable')
                                <span class="fw-bold text-slate-800">{{ $tool->stock_quantity }} {{ $tool->unit }}</span>
                                @else
                                    <div class="d-flex flex-column align-items-center">
                                        @php
                                            $activeRequest = $tool->active_service_request;
                                        @endphp
                                        @if($activeRequest)
                                            <span class="badge rounded-pill px-3 py-1 fw-bold mb-1" style="background-color: #fef08a; color: #854d0e; font-size: 10px;">
                                                ON WORK
                                            </span>
                                            <a href="{{ route('tenant.service-requests.index', ['search' => $activeRequest->request_number]) }}" class="text-decoration-none fw-bold" style="font-size: 10px; color: #4f46e5;" title="View Service Request">
                                                {{ $activeRequest->request_number }}
                                            </a>
                                        @else
                                            @if($tool->condition === 'good')
                                            <span class="badge rounded-pill bg-emerald-100 text-emerald-700 px-3 py-1 fw-bold" style="background-color: #dcfce7; color: #047857; font-size: 10px;">
                                                GOOD
                                            </span>
                                            @elseif($tool->condition === 'damaged')
                                            <span class="badge rounded-pill bg-rose-100 text-rose-700 px-3 py-1 fw-bold" style="background-color: #ffe4e6; color: #be123c; font-size: 10px;">
                                                DAMAGED
                                            </span>
                                            @else
                                            <span class="badge rounded-pill bg-amber-100 text-amber-700 px-3 py-1 fw-bold" style="background-color: #fef3c7; color: #b45309; font-size: 10px;">
                                                LOST
                                            </span>
                                            @endif
                                            <span class="text-slate-800 fw-bold mt-1" style="font-size: 11px;">{{ $tool->stock_quantity }} {{ $tool->unit }}</span>
                                        @endif
                                    </div>
                                @endif
                            </td>
                            <td class="pe-4 py-4 text-end">
                                <div class="btn-group shadow-sm rounded-3 overflow-hidden border">
                                    <a href="{{ route('tenant.branch-tools.edit', $tool->id) }}" class="btn btn-white btn-sm px-3 py-2 border-0 bg-white hover-light" title="Edit">
                                        <i class="fas fa-pencil-alt text-indigo-600"></i>
                                    </a>
                                    <div style="width: 1px; background-color: #f1f5f9;"></div>
                                    <form action="{{ route('tenant.branch-tools.destroy', $tool->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this tool?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-white btn-sm px-3 py-2 border-0 bg-white hover-light text-rose-600" title="Delete">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                        @empty
                        <tr>
                            <td colspan="5" class="py-10 text-center">
                                <div class="py-5">
                                    <div class="empty-state-icon mb-4 mx-auto" style="width: 120px; height: 120px; background-color: #f8fafc; border-radius: 50%; display: flex; align-items: center; justify-content: center;">
                                        <i class="fas fa-tools text-slate-200" style="font-size: 50px;"></i>
                                    </div>
                                    <h4 class="fw-bold text-slate-800 mb-2">No branch tools registered</h4>
                                    <p class="text-slate-500 mb-4">Add tools or consumables assigned to specific branches to track inventory or condition status.</p>
                                    <a href="{{ route('tenant.branch-tools.create') }}" class="btn btn-indigo rounded-3 px-4" style="background-color: #4f46e5; color: white;">Register First Tool</a>
                                </div>
                            </td>
                        </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        @if($tools->hasPages())
        <div class="card-footer bg-white border-top-0 py-4 px-4">
            <div class="d-flex align-items-center justify-content-between">
                <div class="text-slate-500 small font-medium">
                    Showing <span class="fw-bold text-slate-700">{{ $tools->firstItem() }}</span> to <span class="fw-bold text-slate-700">{{ $tools->lastItem() }}</span> of <span class="fw-bold text-slate-700">{{ $tools->total() }}</span> tools
                </div>
                <div>
                    {{ $tools->links('pagination::bootstrap-5') }}
                </div>
            </div>
        </div>
        @endif
    </div>
    <!-- Barcode Modal -->
    <div class="modal fade" id="barcodeModal" tabindex="-1" aria-labelledby="barcodeModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <div class="modal-header border-0 pb-0">
                    <h5 class="modal-title fw-bold" id="barcodeModalLabel">Tool Barcode</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body text-center p-4">
                    <div class="mb-4 d-inline-block p-3 bg-white rounded-4 shadow-sm border w-100">
                        <img id="barcode-img" src="" alt="Barcode" style="max-width: 100%; height: auto; min-height: 80px;">
                    </div>
                    <h4 class="fw-bold text-slate-900 mb-1" id="modal-tool-name"></h4>
                    <p class="text-muted mb-3" id="modal-tool-code"></p>
                    
                    <div class="row g-2 text-start mt-2">
                        <div class="col-6">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted d-block small">Stock Qty</span>
                                <strong class="text-slate-800" id="modal-tool-qty"></strong>
                            </div>
                        </div>
                        <div class="col-6">
                            <div class="p-3 bg-light rounded-3">
                                <span class="text-muted d-block small">Unit Price</span>
                                <strong class="text-slate-800" id="modal-tool-price"></strong>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-0 pt-0 justify-content-center">
                    <button type="button" class="btn btn-outline-secondary px-4 py-2 rounded-3" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-primary px-4 py-2 rounded-3" id="print-barcode-btn">
                        <i class="fas fa-print me-1"></i> Print
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Import Modal -->
    <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow-lg" style="border-radius: 20px;">
                <form action="{{ route('tenant.branch-tools.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-header border-0 pb-0">
                        <h5 class="modal-title fw-bold" id="importModalLabel">Import Branch Tools</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="mb-4 text-center">
                            <i class="fas fa-file-excel fa-3x text-success mb-3"></i>
                            <p class="text-muted small">Upload an Excel/CSV file containing branch tools. Duplicate codes will update existing tools.</p>
                            <a href="{{ route('tenant.branch-tools.import.template') }}" class="btn btn-sm btn-outline-secondary rounded-pill px-3">
                                <i class="fas fa-download me-1"></i> Download Template
                            </a>
                        </div>
                        
                        <!-- Target Branch Selection -->
                        @if($branches->count() === 1)
                            <input type="hidden" name="branch_id" id="import_branch_id" value="{{ $branches->first()->id }}">
                        @else
                            <div class="mb-4">
                                <label for="import_branch_id" class="form-label fw-semibold text-slate-700">Target Branch <span class="text-danger">*</span></label>
                                <select name="branch_id" id="import_branch_id" class="form-select rounded-3 border-slate-200" required>
                                    <option value="" disabled selected>Select branch to assign tools</option>
                                    @foreach($branches as $branch)
                                        <option value="{{ $branch->id }}">{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <!-- File Input -->
                        <div class="mb-3">
                            <label for="import_file" class="form-label fw-semibold text-slate-700">Choose File <span class="text-danger">*</span></label>
                            <input type="file" name="file" id="import_file" class="form-control rounded-3 border-slate-200" accept=".xlsx,.xls,.csv" required>
                            <div class="form-text text-muted small mt-1">Supported formats: .xlsx, .xls, .csv (Max 2MB)</div>
                        </div>
                    </div>
                    <div class="modal-footer border-0 pt-0 justify-content-center">
                        <button type="button" class="btn btn-outline-secondary px-4 py-2 rounded-3" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-indigo px-4 py-2 rounded-3 text-white" style="background: linear-gradient(135deg, #4f46e5 0%, #7c3aed 100%);">
                            <i class="fas fa-upload me-1"></i> Import Tools
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');

    body {
        font-family: 'Plus Jakarta Sans', sans-serif;
    }

    .text-slate-900 {
        color: #0f172a;
    }

    .text-slate-700 {
        color: #334155;
    }

    .text-slate-600 {
        color: #475569;
    }

    .text-slate-500 {
        color: #64748b;
    }

    .text-slate-400 {
        color: #94a3b8;
    }

    .text-slate-200 {
        color: #e2e8f0;
    }

    .ls-wide {
        letter-spacing: 0.05em;
    }

    .py-2-5 {
        padding-top: 0.625rem;
        padding-bottom: 0.625rem;
    }

    .input-group-modern {
        background-color: #f8fafc;
        border-radius: 12px;
        transition: all 0.2s ease;
        border: 1px solid transparent;
    }

    .input-group-modern:focus-within {
        background-color: white;
        border-color: #4f46e5;
        box-shadow: 0 0 0 4px rgba(79, 70, 229, 0.05);
    }

    .hover-row {
        transition: background-color 0.2s ease;
    }

    .hover-row:hover {
        background-color: #f8fafc;
    }

    .btn-white:hover {
        background-color: #f8fafc !important;
    }

    .transition-all {
        transition: all 0.3s ease;
    }

    .fs-15 {
        font-size: 15px;
    }

    .fs-14 {
        font-size: 14px;
    }

    /* Custom Paging Style */
    .pagination {
        margin-bottom: 0;
        gap: 5px;
    }

    .pagination .page-link {
        border-radius: 8px !important;
        border: 0;
        margin: 0;
        color: #64748b;
        font-weight: 600;
        padding: 8px 16px;
    }

    .pagination .page-item.active .page-link {
        background-color: #0f172a;
        color: white;
    }
</style>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const barcodeButtons = document.querySelectorAll('.barcode-btn');
        const barcodeModalElement = document.getElementById('barcodeModal');
        let barcodeModal;
        
        if (barcodeModalElement) {
            barcodeModal = new bootstrap.Modal(barcodeModalElement);
        }

        barcodeButtons.forEach(button => {
            button.addEventListener('click', function() {
                const code = this.getAttribute('data-code');
                const name = this.getAttribute('data-name');
                const qty = this.getAttribute('data-qty');
                const price = this.getAttribute('data-price');

                // Generate Barcode URL using public QuickChart API
                const barcodeUrl = `https://quickchart.io/barcode?type=code128&text=${encodeURIComponent(code)}&height=80&width=300&includeText=true`;

                document.getElementById('barcode-img').src = barcodeUrl;
                document.getElementById('modal-tool-name').textContent = name;
                document.getElementById('modal-tool-code').textContent = code;
                document.getElementById('modal-tool-qty').textContent = qty;
                document.getElementById('modal-tool-price').textContent = price;

                barcodeModal.show();
            });
        });

        const printBtn = document.getElementById('print-barcode-btn');
        if (printBtn) {
            printBtn.addEventListener('click', function() {
                const barcodeSrc = document.getElementById('barcode-img').src;
                const toolName = document.getElementById('modal-tool-name').textContent;
                const toolCode = document.getElementById('modal-tool-code').textContent;
                
                const printWindow = window.open('', '_blank');
                printWindow.document.write(`
                    <html>
                    <head>
                        <title>Print Barcode - ${toolName}</title>
                        <style>
                            body {
                                font-family: 'Plus Jakarta Sans', sans-serif;
                                text-align: center;
                                padding: 40px;
                            }
                            .container {
                                border: 2px dashed #ccc;
                                padding: 30px;
                                display: inline-block;
                                border-radius: 15px;
                            }
                            img {
                                max-width: 320px;
                                height: auto;
                            }
                            h2 {
                                margin: 15px 0 5px 0;
                                color: #0f172a;
                            }
                            p {
                                color: #64748b;
                                margin: 0;
                                font-weight: 600;
                                font-size: 1.1rem;
                            }
                        </style>
                    </head>
                    <body>
                        <div class="container">
                            <img src="${barcodeSrc}" />
                            <h2>${toolName}</h2>
                            <p>${toolCode}</p>
                        </div>
                        <script>
                            window.onload = function() {
                                window.print();
                                window.close();
                            }
                        <\/script>
                    </body>
                    </html>
                `);
                printWindow.document.close();
            });
        }
    });
</script>
@endpush
@endsection
