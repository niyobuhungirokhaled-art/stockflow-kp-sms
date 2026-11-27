@extends('layouts.business')

@section('title', 'Edit Branch Tool')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-2">Edit Branch Tool</h3>
                    <p class="text-muted mb-0">Update tool details for {{ $branch_tool->name }} ({{ $branch_tool->code }}).</p>
                </div>
                <a href="{{ route('tenant.branch-tools.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> {{ __('messages.back') }}
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ route('tenant.branch-tools.update', $branch_tool->id) }}" method="POST" id="branch-tool-form">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        @if($branches->count() === 1)
                            <input type="hidden" name="branch_id" id="branch_id" value="{{ $branches->first()->id }}">
                        @else
                            <div class="col-md-6 mb-3">
                                <label for="branch_id" class="form-label fw-bold">Branch <span class="text-danger">*</span></label>
                                <select name="branch_id" id="branch_id" class="form-select @error('branch_id') is-invalid @enderror" required>
                                    <option value="">Select Branch</option>
                                    @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}" {{ old('branch_id', $branch_tool->branch_id) == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                    @endforeach
                                </select>
                                @error('branch_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        @endif

                        <div class="{{ $branches->count() === 1 ? 'col-md-12' : 'col-md-6' }} mb-3">
                            <label for="name" class="form-label fw-bold">Tool Name <span class="text-danger">*</span></label>
                            <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $branch_tool->name) }}" placeholder="e.g. Laser Meter, Printer Paper" required>
                            @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="code" class="form-label fw-bold">Tool Code / Serial No <span class="text-danger">*</span></label>
                            <input type="text" name="code" id="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $branch_tool->code) }}" placeholder="e.g. TOOL-12345" required>
                            @error('code')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="col-md-6 mb-3">
                            <label for="type" class="form-label fw-bold">Tool Type <span class="text-danger">*</span></label>
                            <select name="type" id="type" class="form-select @error('type') is-invalid @enderror" required>
                                <option value="non-consumable" {{ old('type', $branch_tool->type) == 'non-consumable' ? 'selected' : '' }}>Non-Consumable (Equipment, Hardware)</option>
                                <option value="consumable" {{ old('type', $branch_tool->type) == 'consumable' ? 'selected' : '' }}>Consumable (Stock/Supplies)</option>
                            </select>
                            @error('type')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row mt-3">
                        <!-- Kipimo (Unit) -->
                        <div class="col-md-6 mb-3">
                            <label for="unit" class="form-label fw-bold">Unit of Measurement <span class="text-danger">*</span></label>
                            <select name="unit" id="unit" class="form-select @error('unit') is-invalid @enderror" required>
                                <option value="pcs" {{ old('unit', $branch_tool->unit) == 'pcs' ? 'selected' : '' }}>Pieces (Pcs)</option>
                                <option value="liters" {{ old('unit', $branch_tool->unit) == 'liters' ? 'selected' : '' }}>Liters (L)</option>
                                <option value="meters" {{ old('unit', $branch_tool->unit) == 'meters' ? 'selected' : '' }}>Meters (M)</option>
                                <option value="kg" {{ old('unit', $branch_tool->unit) == 'kg' ? 'selected' : '' }}>Kilograms (Kg)</option>
                                <option value="box" {{ old('unit', $branch_tool->unit) == 'box' ? 'selected' : '' }}>Box</option>
                            </select>
                            <div class="form-text text-muted">Select how this tool or supply is measured (e.g., pieces, liters, meters, kg).</div>
                            @error('unit')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <!-- Bei ya Kifaa (Unit Price) -->
                        <div class="col-md-6 mb-3">
                            <label for="cost_price" class="form-label fw-bold">Unit Price (TZS) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text">sh</span>
                                <input type="number" step="0.01" name="cost_price" id="cost_price" class="form-control @error('cost_price') is-invalid @enderror" value="{{ old('cost_price', $branch_tool->cost_price) }}" placeholder="0.00" required>
                            </div>
                            <div class="form-text text-muted">The purchase cost per single unit. Used to calculate service expenses.</div>
                            @error('cost_price')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <hr class="my-4">

                    <!-- Consumable Settings -->
                    <div id="consumable-fields" class="row d-none">
                        <div class="col-md-6 mb-3">
                            <label for="stock_quantity" class="form-label fw-bold">Stock Quantity <span class="text-danger">*</span></label>
                            <input type="number" name="stock_quantity" id="stock_quantity" class="form-control @error('stock_quantity') is-invalid @enderror" value="{{ old('stock_quantity', $branch_tool->stock_quantity) }}" min="0">
                            <div class="form-text text-muted">The starting quantity available in the branch stock.</div>
                            @error('stock_quantity')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3 d-flex align-items-end">
                            <div class="w-100 p-3 rounded-3 bg-light border d-flex justify-content-between align-items-center mb-3">
                                <div>
                                    <span class="text-muted small d-block">Estimated Total Value</span>
                                    <strong class="text-dark fs-5" id="total-value-display">TZS 0.00</strong>
                                </div>
                                <i class="fas fa-calculator text-muted fs-4"></i>
                            </div>
                        </div>
                    </div>

                    <!-- Non-Consumable Settings -->
                    <div id="non-consumable-fields" class="row">
                        <div class="col-md-6 mb-3">
                            <label for="condition" class="form-label fw-bold">Tool Condition <span class="text-danger">*</span></label>
                            <select name="condition" id="condition" class="form-select @error('condition') is-invalid @enderror">
                                <option value="good" {{ old('condition', $branch_tool->condition) == 'good' ? 'selected' : '' }}>Good / Working</option>
                                <option value="damaged" {{ old('condition', $branch_tool->condition) == 'damaged' ? 'selected' : '' }}>Damaged</option>
                                <option value="lost" {{ old('condition', $branch_tool->condition) == 'lost' ? 'selected' : '' }}>Lost</option>
                            </select>
                            <div class="form-text text-muted">The current physical state of this equipment.</div>
                            @error('condition')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="d-grid mt-4">
                        <button type="submit" class="btn btn-primary p-3">
                            <i class="fas fa-save me-1"></i> Update Tool
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const typeSelect = document.getElementById('type');
        const consumableFields = document.getElementById('consumable-fields');
        const nonConsumableFields = document.getElementById('non-consumable-fields');
        const stockInput = document.getElementById('stock_quantity');
        const costPriceInput = document.getElementById('cost_price');
        const totalValueDisplay = document.getElementById('total-value-display');

        function toggleFields() {
            if (typeSelect.value === 'consumable') {
                consumableFields.classList.remove('d-none');
                nonConsumableFields.classList.add('d-none');
                stockInput.setAttribute('required', 'required');
            } else {
                consumableFields.classList.add('d-none');
                nonConsumableFields.classList.remove('d-none');
                stockInput.removeAttribute('required');
            }
            calculateTotalValue();
        }

        function calculateTotalValue() {
            const price = parseFloat(costPriceInput.value) || 0;
            const quantity = parseFloat(stockInput.value) || 0;
            const total = price * quantity;
            totalValueDisplay.textContent = 'TZS ' + total.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        }

        typeSelect.addEventListener('change', toggleFields);
        stockInput.addEventListener('input', calculateTotalValue);
        costPriceInput.addEventListener('input', calculateTotalValue);

        toggleFields(); // Initial run
    });
</script>
@endpush
@endsection
