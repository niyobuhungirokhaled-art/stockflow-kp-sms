@extends('layouts.business')

@section('title', 'Edit Master Food Recipe - ' . $recipe->name)

@push('styles')
<style>
    .recipe-edit-wrapper { padding: 1.5rem; }
    .sf-table-thead { background-color: #f8fafc; color: #475569; }

    /* Theme Adaptive Overrides */
    html[data-bs-theme="dark"] .sf-table-thead,
    html[data-bs-theme="dark"] .sf-table-thead th {
        background-color: #0b1329 !important;
        color: #94a3b8 !important;
        border-bottom-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .card {
        background-color: #0f172a !important;
        border-color: #1e293b !important;
    }
    html[data-bs-theme="dark"] .input-group-text,
    html[data-bs-theme="dark"] .form-control,
    html[data-bs-theme="dark"] .form-select {
        background-color: #0b1329 !important;
        color: #f1f5f9 !important;
        border-color: #1e293b !important;
    }
</style>
@endpush

@section('content')
<div class="recipe-edit-wrapper container-fluid">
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

    <!-- Page Header -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h3 class="fw-bold text-dark mb-1">
                <i class="bi bi-pencil-square text-primary me-2"></i>Edit Master Food Recipe: {{ $recipe->name }}
            </h3>
            <p class="text-muted mb-0 small">Update ingredient proportions, waste loss %, or yield parameters for this formula master.</p>
        </div>
        <div class="d-flex gap-2">
            <a href="{{ route('tenant.hotel.recipes.show', $recipe->id) }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-eye me-1"></i> View Recipe
            </a>
            <a href="{{ route('tenant.hotel.recipes.index') }}" class="btn btn-outline-secondary rounded-pill px-3">
                <i class="bi bi-arrow-left me-1"></i> Back to Recipes
            </a>
        </div>
    </div>

    <form action="{{ route('tenant.hotel.recipes.update', $recipe->id) }}" method="POST" id="recipeForm">
        @csrf
        @method('PUT')
        <div class="row g-4">
            <!-- Left Column: Master Recipe Definition & Bill of Materials -->
            <div class="col-lg-8">
                <!-- Master Recipe Definition Card -->
                <div class="card border-0 rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-journal-check me-2 text-primary"></i>1. Recipe Master Information</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Sellable Menu Item</label>
                                <input type="text" class="form-control form-control-lg bg-light" value="{{ $recipe->product?->name }} ({{ $recipe->product?->sku }})" disabled>
                                <div class="form-text small">Sellable food product associated with this recipe.</div>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Recipe Formula Code <span class="badge bg-secondary-subtle text-secondary rounded-pill ms-1">Auto-Generated</span></label>
                                <input type="text" name="code" id="recipeCodeInput" class="form-control form-control-lg font-monospace" value="{{ old('code', $recipe->code) }}">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold text-dark">Recipe Title / Name <span class="text-danger">*</span></label>
                                <input type="text" name="name" id="recipeNameInput" class="form-control" value="{{ old('name', $recipe->name) }}" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold text-dark">Base Batch Yield Qty <span class="text-danger">*</span></label>
                                <input type="number" step="0.0001" name="yield_quantity" id="yieldQuantityInput" class="form-control font-monospace" value="{{ old('yield_quantity', $recipe->yield_quantity) }}" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold text-dark">Batch Yield Unit <span class="text-danger">*</span></label>
                                <select name="yield_unit_id" class="form-select" required>
                                    <option value="">-- Select Unit --</option>
                                    @foreach($units as $u)
                                        <option value="{{ $u->id }}" {{ old('yield_unit_id', $recipe->yield_unit_id) == $u->id ? 'selected' : '' }}>
                                            {{ $u->name }} ({{ $u->short_name }})
                                        </option>
                                    @endforeach
                                </select>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-bold text-dark">Sellable Portions <span class="text-danger">*</span></label>
                                <input type="number" step="0.0001" name="portion_quantity" id="portionQtyInput" class="form-control font-monospace" value="{{ old('portion_quantity', $recipe->portion_quantity) }}" required>
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Static Labor Cost Estimate (TZS)</label>
                                <input type="number" step="0.01" name="labor_cost" class="form-control font-monospace" value="{{ old('labor_cost', $recipe->labor_cost) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark">Static Overhead Cost Estimate (TZS)</label>
                                <input type="number" step="0.01" name="overhead_cost" class="form-control font-monospace" value="{{ old('overhead_cost', $recipe->overhead_cost) }}">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-bold text-dark">Chef Guidelines / Preparation Notes</label>
                                <textarea name="description" class="form-control" rows="2">{{ old('description', $recipe->description) }}</textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Bill of Materials (Recipe Ingredients) Card -->
                <div class="card border-0 rounded-4 shadow-sm mb-4">
                    <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-list-check me-2 text-primary"></i>2. Recipe Ingredients (Bill of Materials)</h5>
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" onclick="addRecipeItemRow()">
                            <i class="bi bi-plus-circle me-1"></i> Add Ingredient
                        </button>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table align-middle mb-0" id="recipeItemsTable">
                                <thead class="table-light small text-uppercase">
                                    <tr>
                                        <th style="width: 40%;" class="ps-4">Ingredient Product</th>
                                        <th style="width: 20%;">Quantity</th>
                                        <th style="width: 20%;">Unit</th>
                                        <th style="width: 15%;">Tracking Type</th>
                                        <th style="width: 5%;" class="text-center pe-4">Action</th>
                                    </tr>
                                </thead>
                                <tbody id="recipeItemsBody">
                                    {{-- Pre-populated by JS --}}
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="card-footer bg-light border-top p-3 d-flex justify-content-between align-items-center">
                        <small class="text-muted"><i class="bi bi-info-circle me-1"></i>Modifying this recipe updates formula proportions for future cooking batches.</small>
                        <button type="button" class="btn btn-sm btn-outline-primary rounded-pill" onclick="addRecipeItemRow()">
                            <i class="bi bi-plus-lg me-1"></i> Add Row
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right Column: Formula Master Guide Card -->
            <div class="col-lg-4">
                <div class="card border-0 rounded-4 shadow-sm sticky-top" style="top: 1.5rem;">
                    <div class="card-header bg-white border-bottom py-3">
                        <h5 class="fw-bold mb-0 text-dark"><i class="bi bi-info-square-fill me-2 text-primary"></i>Formula Master Guide</h5>
                    </div>
                    <div class="card-body p-4">
                        <div class="alert alert-info border-0 rounded-3 small mb-3">
                            <i class="bi bi-check-square-fill me-1"></i> <strong>Quantities & Ratios Only:</strong> You do not need to enter ingredient prices. The formula strictly defines raw material quantities and waste percentages.
                        </div>

                        <div class="p-3 bg-light rounded-3 mb-3 small">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-lightning-charge-fill text-warning me-1"></i> Dynamic FIFO Costing</div>
                            <p class="text-muted mb-0">When a cooking batch is launched, StockFlowKP will automatically fetch exact purchase costs from active FIFO inventory stock batches.</p>
                        </div>

                        <div class="p-3 bg-light rounded-3 mb-4 small">
                            <div class="fw-bold text-dark mb-1"><i class="bi bi-trash-fill text-danger me-1"></i> Gross Waste Formula</div>
                            <p class="text-muted mb-0">Entering a waste percentage (e.g. 20% sorting loss) will automatically adjust gross requirements at cooking time:
                            <code>Gross = Net / (1 - Waste%)</code>.</p>
                        </div>

                        <div class="form-check form-switch mb-4">
                            <input class="form-check-input" type="checkbox" name="is_active" value="1" id="isActiveSwitch" {{ $recipe->is_active ? 'checked' : '' }}>
                            <label class="form-check-label fw-bold small text-dark" for="isActiveSwitch">Set as Active Master Recipe</label>
                        </div>

                        <button type="submit" class="btn btn-primary btn-lg w-100 rounded-pill shadow-sm fw-bold">
                            <i class="bi bi-check-circle me-1.5"></i> Update Recipe Configuration
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </form>
</div>
@endsection

@push('scripts')
<script>
    const ingredientsCatalog = @json($ingredients);
    const unitsCatalog = @json($units);
    const existingItems = @json($recipe->items);
    let itemIndex = 0;

    document.addEventListener('DOMContentLoaded', function() {
        if (existingItems && existingItems.length > 0) {
            existingItems.forEach(item => {
                addRecipeItemRow(item);
            });
        } else {
            addRecipeItemRow();
        }
    });

    function addRecipeItemRow(itemData = null) {
        const tbody = document.getElementById('recipeItemsBody');
        const rowId = itemIndex++;

        let ingOptions = '<option value="">-- Select Ingredient --</option>';
        ingredientsCatalog.forEach(ing => {
            const isSelected = itemData && itemData.ingredient_product_id == ing.id ? 'selected' : '';
            ingOptions += `<option value="${ing.id}" data-unit="${ing.unit_id || ''}" data-tracked="${ing.track_inventory ? 1 : 0}" ${isSelected}>${ing.name}</option>`;
        });

        let unitOptions = '<option value="">-- Unit --</option>';
        unitsCatalog.forEach(u => {
            const isSelected = itemData && itemData.unit_id == u.id ? 'selected' : '';
            unitOptions += `<option value="${u.id}" ${isSelected}>${u.short_name || u.name}</option>`;
        });

        const trackingType = itemData ? (itemData.tracking_type || 'exact') : 'exact';
        const qty = itemData ? parseFloat(itemData.quantity) : '';
        const wastePct = itemData ? itemData.waste_percentage : 0;
        const yieldPct = itemData ? itemData.yield_percentage : 100;
        const notes = itemData ? (itemData.notes || '') : '';

        const tr = document.createElement('tr');
        tr.className = 'item-row';
        tr.id = `row-${rowId}`;
        tr.innerHTML = `
            <td class="ps-4">
                <select name="items[${rowId}][ingredient_product_id]" class="form-select ingredient-select" required onchange="onIngredientChange(${rowId}, this)">
                    ${ingOptions}
                </select>
                <div class="advanced-section mt-2 d-none" id="advanced-${rowId}">
                    <div class="row g-1">
                        <div class="col-6">
                            <small class="text-muted">Waste %</small>
                            <input type="number" step="0.1" min="0" max="99" name="items[${rowId}][waste_percentage]" class="form-control form-control-sm" value="${wastePct}">
                        </div>
                        <div class="col-6">
                            <small class="text-muted">Yield %</small>
                            <input type="number" step="0.1" min="1" max="100" name="items[${rowId}][yield_percentage]" class="form-control form-control-sm" value="${yieldPct}">
                        </div>
                        <div class="col-12 mt-1">
                            <input type="text" name="items[${rowId}][notes]" class="form-control form-control-sm" value="${notes}" placeholder="Notes (e.g. finely chopped)">
                        </div>
                    </div>
                </div>
                <button type="button" class="btn btn-sm btn-link p-0 text-decoration-none mt-1 small" onclick="toggleAdvanced(${rowId})">
                    <i class="bi bi-sliders me-0.5"></i> Waste & Notes
                </button>
            </td>
            <td>
                <input type="number" step="0.0001" min="0.0001" name="items[${rowId}][quantity]" class="form-control item-qty font-monospace" value="${qty}" placeholder="0.00" required>
            </td>
            <td>
                <select name="items[${rowId}][unit_id]" class="form-select item-unit">
                    ${unitOptions}
                </select>
            </td>
            <td>
                <select name="items[${rowId}][tracking_type]" class="form-select item-tracking">
                    <option value="exact" ${trackingType === 'exact' ? 'selected' : ''}>Exact (Standard)</option>
                    <option value="reusable_process" ${trackingType === 'reusable_process' ? 'selected' : ''}>Reusable (Oil/Fryer)</option>
                    <option value="prep_recipe" ${trackingType === 'prep_recipe' ? 'selected' : ''}>Prep Sub-Recipe</option>
                    <option value="cost_only" ${trackingType === 'cost_only' ? 'selected' : ''}>Cost Only / Fixed</option>
                </select>
            </td>
            <td class="text-center pe-4">
                <button type="button" class="btn btn-sm btn-outline-danger border-0" onclick="removeRow(${rowId})"><i class="bi bi-trash fs-6"></i></button>
            </td>
        `;

        tbody.appendChild(tr);
    }

    function removeRow(rowId) {
        const row = document.getElementById(`row-${rowId}`);
        if (row) {
            row.remove();
        }
    }

    function toggleAdvanced(rowId) {
        const adv = document.getElementById(`advanced-${rowId}`);
        if (adv) {
            adv.classList.toggle('d-none');
        }
    }

    function onIngredientChange(rowId, select) {
        const selectedOpt = select.options[select.selectedIndex];
        if (!selectedOpt.value) return;

        const unitId = selectedOpt.getAttribute('data-unit');
        const row = document.getElementById(`row-${rowId}`);
        const unitSelect = row.querySelector('.item-unit');

        if (unitId && unitSelect) {
            unitSelect.value = unitId;
        }
    }
</script>
@endpush
