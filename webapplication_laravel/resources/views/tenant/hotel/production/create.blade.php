@extends('layouts.business')

@section('title', 'Plan Kitchen Production Batch')

@push('styles')
<style>
    .create-prod-wrapper { padding: 1.5rem; }
</style>
@endpush

@section('content')
<div class="create-prod-wrapper container-fluid">
    {{-- Alerts --}}
    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
            <div class="d-flex align-items-center">
                <i class="bi bi-exclamation-triangle-fill fs-5 me-2"></i>
                <ul class="mb-0 small fw-bold list-unstyled">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <!-- Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="bi bi-play-circle-fill text-primary me-2"></i>Plan / Start Kitchen Production Batch
            </h3>
            <p class="text-muted mb-0 small">Select a master recipe and target yield to automatically explode raw material requirements & create a production order.</p>
        </div>
        <a href="{{ route('tenant.hotel.production.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
            <i class="bi bi-arrow-left me-1"></i> Back to Production Batches
        </a>
    </div>

    <div class="row g-4">
        <!-- Form Column -->
        <div class="col-lg-7">
            <div class="card border-0 rounded-4 shadow-sm">
                <div class="card-body p-4">
                    <form action="{{ route('tenant.hotel.production.store') }}" method="POST">
                        @csrf
                        
                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark">Master Food Recipe <span class="text-danger">*</span></label>
                            <select name="product_recipe_id" id="product_recipe_id" class="form-select form-select-lg rounded-3" required onchange="updateRecipePreview(this)">
                                <option value="">-- Select Master Recipe --</option>
                                @foreach($recipes as $rec)
                                    <option value="{{ $rec->id }}" 
                                        data-yield="{{ $rec->yield_quantity }}"
                                        data-unit="{{ $rec->yieldUnit?->short_name ?? 'Portions' }}"
                                        data-product="{{ $rec->product?->name }}"
                                        data-labor="{{ $rec->labor_cost }}"
                                        data-overhead="{{ $rec->overhead_cost }}"
                                        {{ (old('product_recipe_id') == $rec->id || $selectedRecipeId == $rec->id) ? 'selected' : '' }}>
                                        {{ $rec->code }} - {{ $rec->name }} (Base Yield: {{ number_format($rec->yield_quantity, 2) }} {{ $rec->yieldUnit?->short_name }})
                                    </option>
                                @endforeach
                            </select>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark">Kitchen Inventory Store / Location <span class="text-danger">*</span></label>
                            <select name="inventory_location_id" class="form-select rounded-3" required>
                                <option value="">-- Select Kitchen Location --</option>
                                @foreach($locations as $loc)
                                    <option value="{{ $loc->id }}" {{ old('inventory_location_id') == $loc->id ? 'selected' : '' }}>
                                        {{ $loc->name }} ({{ strtoupper($loc->location_type) }})
                                    </option>
                                @endforeach
                            </select>
                            <div class="form-text small">Location from which raw material FIFO stock will be deducted upon completion.</div>
                        </div>

                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Target Yield Quantity <span class="text-danger">*</span></label>
                                <div class="input-group">
                                    <input type="number" step="0.0001" name="target_yield_qty" id="target_yield_qty" class="form-control form-control-lg font-monospace" placeholder="e.g. 500" value="{{ old('target_yield_qty', 100) }}" required oninput="recalculateScaling()">
                                    <span class="input-group-text font-monospace" id="yield_unit_label">Portions</span>
                                </div>
                                <div class="form-text small">Desired quantity to be produced in this batch.</div>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Initial Batch Status <span class="text-danger">*</span></label>
                                <select name="status" class="form-select form-select-lg rounded-3" required>
                                    <option value="planned" {{ old('status', 'planned') === 'planned' ? 'selected' : '' }}>Planned (Requirements Snapshot Created)</option>
                                    <option value="in_progress" {{ old('status') === 'in_progress' ? 'selected' : '' }}>In Progress (Kitchen Cooking Started)</option>
                                    <option value="draft" {{ old('status') === 'draft' ? 'selected' : '' }}>Draft (Preparation Only)</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-bold text-dark">Batch Notes / Event Purpose</label>
                            <textarea name="notes" class="form-control rounded-3" rows="3" placeholder="e.g. Breakfast buffet preparation, Banqueting order #104"></textarea>
                        </div>

                        <div class="d-flex justify-content-end gap-2">
                            <a href="{{ route('tenant.hotel.production.index') }}" class="btn btn-light rounded-pill px-4">Cancel</a>
                            <button type="submit" class="btn btn-primary rounded-pill px-4 shadow-sm">
                                <i class="bi bi-gear-wide-connected me-1"></i> Generate Requirements & Plan Batch
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Recipe & Scaling Info Column -->
        <div class="col-lg-5">
            <div class="card border-0 rounded-4 shadow-sm bg-primary-subtle text-dark mb-4">
                <div class="card-body p-4">
                    <h5 class="fw-bold mb-3"><i class="bi bi-calculator-fill text-primary me-2"></i>Live Scaling & BoM Preview</h5>
                    <div id="no-recipe-alert" class="text-muted small">
                        Select a recipe above to view live scaling factor, expected labor & overhead costs, and raw ingredient requirements.
                    </div>
                    <div id="recipe-preview-details" class="d-none">
                        <div class="p-3 bg-white rounded-3 shadow-sm mb-3">
                            <div class="small text-muted text-uppercase fw-bold">Food Product</div>
                            <div class="fw-bold fs-5 text-primary" id="preview_product">Pilau</div>
                            <hr class="my-2">
                            <div class="row g-2 text-center small">
                                <div class="col-6">
                                    <span class="text-muted">Base Yield:</span>
                                    <div class="fw-bold" id="preview_base_yield">100 Portions</div>
                                </div>
                                <div class="col-6">
                                    <span class="text-muted">Scaling Factor:</span>
                                    <div class="fw-bold text-success font-monospace" id="preview_scaling_factor">1.00x</div>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 bg-white rounded-3 shadow-sm mb-3">
                            <div class="small text-muted text-uppercase fw-bold mb-2">Static Overhead Estimates</div>
                            <div class="d-flex justify-content-between small mb-1">
                                <span>Estimated Labor Cost:</span>
                                <span class="fw-bold font-monospace" id="preview_labor">TZS 0.00</span>
                            </div>
                            <div class="d-flex justify-content-between small">
                                <span>Estimated Overhead Cost:</span>
                                <span class="fw-bold font-monospace" id="preview_overhead">TZS 0.00</span>
                            </div>
                        </div>

                        <div class="alert alert-info border-0 rounded-3 small mb-0">
                            <i class="bi bi-info-circle-fill me-1"></i> Submitting will trigger <code>RecipeExplosionService</code> to calculate gross requirement quantities (factoring in waste percentages & prep stock) and store a permanent requirement snapshot.
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    function updateRecipePreview(selectElement) {
        const option = selectElement.options[selectElement.selectedIndex];
        const previewBox = document.getElementById('recipe-preview-details');
        const alertBox = document.getElementById('no-recipe-alert');

        if (!option.value) {
            previewBox.classList.add('d-none');
            alertBox.classList.remove('d-none');
            return;
        }

        alertBox.classList.add('d-none');
        previewBox.classList.remove('d-none');

        const yieldQty = parseFloat(option.getAttribute('data-yield')) || 1;
        const unitName = option.getAttribute('data-unit') || 'Portions';
        const productName = option.getAttribute('data-product') || 'Food Item';
        const laborCost = parseFloat(option.getAttribute('data-labor')) || 0;
        const overheadCost = parseFloat(option.getAttribute('data-overhead')) || 0;

        document.getElementById('yield_unit_label').textContent = unitName;
        document.getElementById('preview_product').textContent = productName;
        document.getElementById('preview_base_yield').textContent = yieldQty.toFixed(2) + ' ' + unitName;

        recalculateScaling();
    }

    function recalculateScaling() {
        const selectElement = document.getElementById('product_recipe_id');
        const option = selectElement.options[selectElement.selectedIndex];
        if (!option || !option.value) return;

        const baseYield = parseFloat(option.getAttribute('data-yield')) || 1;
        const targetYield = parseFloat(document.getElementById('target_yield_qty').value) || 0;
        const laborCost = parseFloat(option.getAttribute('data-labor')) || 0;
        const overheadCost = parseFloat(option.getAttribute('data-overhead')) || 0;

        const scalingFactor = targetYield > 0 ? (targetYield / baseYield) : 0;

        document.getElementById('preview_scaling_factor').textContent = scalingFactor.toFixed(2) + 'x';
        document.getElementById('preview_labor').textContent = 'TZS ' + (laborCost * scalingFactor).toLocaleString(undefined, {minimumFractionDigits: 2});
        document.getElementById('preview_overhead').textContent = 'TZS ' + (overheadCost * scalingFactor).toLocaleString(undefined, {minimumFractionDigits: 2});
    }

    document.addEventListener('DOMContentLoaded', function() {
        const sel = document.getElementById('product_recipe_id');
        if (sel.value) {
            updateRecipePreview(sel);
        }
    });
</script>
@endpush
@endsection
