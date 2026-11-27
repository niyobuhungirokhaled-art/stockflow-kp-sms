@extends('layouts.business')

@section('title', 'Import Historical Sales')

@push('styles')
<style>
    .sf-import-card {
        border-radius: 20px;
        box-shadow: 0 4px 20px rgba(0,0,0,0.03);
    }
    
    .sf-header-icon {
        width: 64px;
        height: 64px;
        border-radius: 50%;
        background: linear-gradient(135deg, #4da3ff 0%, #1264f4 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 28px;
        box-shadow: 0 8px 16px rgba(18, 100, 244, 0.2);
    }

    .sf-btn-back {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        color: #475569;
        font-weight: 600;
        padding: 8px 16px;
        transition: all 0.2s;
    }
    
    .sf-btn-back:hover {
        background-color: #f8fafc;
        color: #0f172a;
    }

    .sf-drag-drop-area {
        border: 2px dashed #cbd5e1;
        border-radius: 16px;
        background-color: #f8fafc;
        padding: 40px 20px;
        text-align: center;
        transition: all 0.3s ease;
        cursor: pointer;
    }
    
    .sf-drag-drop-area:hover, .sf-drag-drop-area.dragover {
        border-color: #3b82f6;
        background-color: #eff6ff;
    }

    .sf-custom-input-box {
        border: 1px solid #e2e8f0;
        border-radius: 10px;
        padding: 6px;
        display: flex;
        align-items: center;
        background-color: #fff;
    }

    .sf-btn-choose {
        background-color: #eff6ff;
        color: #2563eb;
        border: none;
        border-radius: 8px;
        font-weight: 600;
        padding: 8px 16px;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: background-color 0.2s;
    }
    
    .sf-btn-choose:hover {
        background-color: #dbeafe;
    }

    .sf-warning-box {
        background-color: #fffbeb;
        border: 1px solid #fde68a;
        border-radius: 16px;
        padding: 24px;
    }
    
    .sf-warning-icon {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        background-color: #f59e0b;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        box-shadow: 0 4px 10px rgba(245, 158, 11, 0.2);
    }

    .sf-tip-box {
        background-color: #f0fdf4;
        border: 1px solid #bbf7d0;
        border-radius: 16px;
        padding: 24px;
    }
    
    .sf-tip-icon {
        width: 52px;
        height: 52px;
        border-radius: 12px;
        background-color: #22c55e;
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        box-shadow: 0 4px 10px rgba(34, 197, 94, 0.2);
    }
    
    .sf-btn-download {
        background-color: white;
        border: 1px solid #86efac;
        color: #16a34a;
        font-weight: 600;
        border-radius: 10px;
        padding: 10px 20px;
        transition: all 0.2s;
    }
    
    .sf-btn-download:hover {
        background-color: #f0fdf4;
        border-color: #4ade80;
    }
    
    .sf-btn-import {
        background: #2563eb;
        color: white;
        font-weight: 700;
        font-size: 16px;
        border-radius: 12px;
        padding: 16px;
        border: none;
        transition: background 0.2s;
    }
    
    .sf-btn-import:hover {
        background: #1d4ed8;
    }
</style>
@endpush

@section('content')
<div class="row justify-content-center">
    <div class="col-12 col-xl-10">
        <div class="card border-0 sf-import-card bg-white p-2 mb-5">
            <div class="card-body p-4 p-lg-5">
                
                <!-- Header Section -->
                <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-4 mb-5">
                    <div class="d-flex align-items-center gap-4">
                        <div class="sf-header-icon">
                            <i class="bi bi-receipt"></i>
                        </div>
                        <div>
                            <h3 class="mb-1 fw-bold text-dark">Import Historical Sales</h3>
                            <p class="text-muted mb-0 fw-medium">Upload your past sales from Excel or CSV files.</p>
                        </div>
                    </div>
                    <a href="{{ route('tenant.sales.index') }}" class="sf-btn-back text-decoration-none d-inline-flex align-items-center gap-2">
                        <i class="bi bi-chevron-left"></i> Back to Sales
                    </a>
                </div>

                <!-- Warning Box -->
                <div class="sf-warning-box mb-5">
                    <div class="d-flex flex-column flex-md-row align-items-md-center gap-4">
                        <div class="sf-warning-icon flex-shrink-0">
                            <i class="bi bi-exclamation-triangle"></i>
                        </div>
                        <div>
                            <h6 class="fw-bold text-dark mb-2" style="font-size: 16px;">Important: Neutral Stock Impact</h6>
                            <p class="text-muted mb-0 fw-medium" style="font-size: 14px; line-height: 1.5;">For every sale imported, the system will automatically add stock at the buying price and then remove it at the selling price. This ensures your <strong>current stock remains unchanged</strong> while populating your historical reports and profits.</p>
                        </div>
                    </div>
                </div>

                <form action="{{ route('tenant.sales.import') }}" method="POST" enctype="multipart/form-data" id="importForm">
                    @csrf

                    <!-- Drag & Drop Area -->
                    <div class="sf-drag-drop-area mb-5" onclick="document.getElementById('fileUpload').click()" id="dropZone">
                        <i class="bi bi-cloud-arrow-up text-primary mb-3 d-block" style="font-size: 48px;"></i>
                        <h5 class="fw-bold text-dark mb-2">Drag & drop your file here</h5>
                        <p class="text-muted mb-3">or click to browse</p>
                        <p class="small text-muted mb-0">Supports .xlsx, .xls and .csv files (Max 5MB)</p>
                    </div>

                    <div class="row g-4 mb-5">
                        <!-- Selected Branch -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark mb-2" style="font-size: 13px;">Target Branch</label>
                            <div class="sf-custom-input-box py-1" style="background-color: #f8fafc;">
                                <span class="text-muted px-3"><i class="bi bi-buildings"></i></span>
                                @php
                                    $activeBranch = collect($branches)->firstWhere('id', $selectedBranch);
                                @endphp
                                <span class="fw-medium text-dark py-2 d-block w-100">{{ $activeBranch ? $activeBranch->name : 'Main Branch' }}</span>
                                <input type="hidden" name="branch_id" value="{{ $selectedBranch }}">
                            </div>
                        </div>

                        <!-- Select File -->
                        <div class="col-md-6">
                            <label class="form-label fw-bold text-dark mb-2" style="font-size: 13px;">Select Excel / CSV File</label>
                            <div class="sf-custom-input-box">
                                <button type="button" class="sf-btn-choose" onclick="document.getElementById('fileUpload').click()">
                                    <i class="bi bi-file-earmark-text"></i> Choose File
                                </button>
                                <span class="text-muted small fw-medium ms-3" id="fileName">No file chosen</span>
                                <input type="file" id="fileUpload" name="file" class="d-none" accept=".xlsx,.xls,.csv" required onchange="handleFileSelect(this)">
                            </div>
                            <div class="form-text mt-2 small text-muted">
                                Max file size: 5MB (.xlsx, .xls, .csv)
                            </div>
                        </div>
                    </div>

                    <!-- Tip Box -->
                    <div class="sf-tip-box mb-5">
                        <div class="d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-4">
                            <div class="d-flex align-items-start gap-4">
                                <div class="sf-tip-icon flex-shrink-0">
                                    <i class="bi bi-file-earmark-spreadsheet"></i>
                                </div>
                                <div>
                                    <h6 class="fw-bold text-dark mb-2" style="font-size: 16px;">Tip: Use our template</h6>
                                    <p class="text-muted mb-0 fw-medium" style="max-width: 500px; font-size: 14px; line-height: 1.5;">Ensure your Excel columns match our template for successful import. If a product doesn't exist, it will be automatically registered.</p>
                                </div>
                            </div>
                            <a href="{{ route('tenant.sales.download-template') }}" class="sf-btn-download text-decoration-none d-inline-flex align-items-center justify-content-center gap-2 flex-shrink-0">
                                <i class="bi bi-download"></i> Download Sales Template
                            </a>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" class="sf-btn-import w-100 d-flex align-items-center justify-content-center gap-2">
                        <i class="bi bi-cloud-arrow-up"></i> Start Importing Sales
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    function handleFileSelect(input) {
        const fileName = input.files[0] ? input.files[0].name : 'No file chosen';
        document.getElementById('fileName').textContent = fileName;
    }

    document.addEventListener('DOMContentLoaded', function() {
        const dropZone = document.getElementById('dropZone');
        const fileInput = document.getElementById('fileUpload');

        // Prevent default drag behaviors
        ['dragenter', 'dragover', 'dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, preventDefaults, false);
            document.body.addEventListener(eventName, preventDefaults, false);
        });

        // Highlight drop zone when item is dragged over it
        ['dragenter', 'dragover'].forEach(eventName => {
            dropZone.addEventListener(eventName, highlight, false);
        });

        ['dragleave', 'drop'].forEach(eventName => {
            dropZone.addEventListener(eventName, unhighlight, false);
        });

        // Handle dropped files
        dropZone.addEventListener('drop', handleDrop, false);

        function preventDefaults (e) {
            e.preventDefault();
            e.stopPropagation();
        }

        function highlight(e) {
            dropZone.classList.add('dragover');
        }

        function unhighlight(e) {
            dropZone.classList.remove('dragover');
        }

        function handleDrop(e) {
            const dt = e.dataTransfer;
            const files = dt.files;
            
            if (files.length) {
                fileInput.files = files;
                handleFileSelect(fileInput);
            }
        }
    });
</script>
@endpush
