@php($materialsLocked = isset($service_request) && $service_request->sales->isNotEmpty())
<fieldset class="border rounded-3 p-3 mb-4" id="external-materials-section" {{ $materialsLocked ? 'disabled' : '' }}>
    <legend class="float-none w-auto px-2 fs-6 fw-bold">{{ __('external_materials.title') }}</legend>
    <p class="small text-muted">{{ __('external_materials.help') }}</p>
    @if($materialsLocked)<p class="small text-muted">{{ __('external_materials.locked') }}</p>@endif
    <input type="hidden" name="external_materials_present" value="1">
    <div id="external-materials-rows" class="d-flex flex-column gap-3"></div>
    <button type="button" id="add-external-material" class="btn btn-outline-primary mt-3">{{ __('external_materials.add') }}</button>
</fieldset>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const labels = @json(__('external_materials'));
    const initial = @json(array_values(old('external_materials', $service_request->external_materials ?? [])));
    const container = document.getElementById('external-materials-rows');
    let index = 0;
    function changed() { document.dispatchEvent(new Event('external-materials-changed')); }
    window.serviceRequestExternalCharge = function () {
        return Array.from(container.children).reduce((total, row) => {
            if (row.querySelector('.external-source').value === 'customer') return total;
            return total + (Number(row.querySelector('.external-quantity').value) || 0) * (Number(row.querySelector('.external-price').value) || 0);
        }, 0);
    };
    function add(material = {}) {
        const idx = index++;
        const row = document.createElement('div');
        row.className = 'external-material-row border rounded-3 p-3';
        row.innerHTML = `
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label" for="external_name_${idx}">${labels.name}</label>
                    <input id="external_name_${idx}" name="external_materials[${idx}][name]" class="form-control external-name" maxlength="150" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="external_source_${idx}">${labels.source}</label>
                    <select id="external_source_${idx}" name="external_materials[${idx}][source]" class="form-select external-source">
                        <option value="external">${labels.external}</option>
                        <option value="customer">${labels.customer}</option>
                    </select>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="external_qty_${idx}">${labels.quantity}</label>
                    <input id="external_qty_${idx}" type="number" step="0.01" min="0.01" max="1000000" name="external_materials[${idx}][quantity]" class="form-control external-quantity" required>
                </div>
                <div class="col-sm-6">
                    <label class="form-label" for="external_price_${idx}">${labels.price}</label>
                    <input id="external_price_${idx}" type="number" step="0.01" min="0" max="1000000000" name="external_materials[${idx}][unit_price]" class="form-control external-price" required>
                </div>
            </div>
            <button type="button" class="btn btn-sm btn-outline-danger mt-3 external-remove">${labels.remove}</button>`;
        row.querySelector('.external-name').value = material.name || '';
        row.querySelector('.external-source').value = material.source === 'customer' ? 'customer' : 'external';
        row.querySelector('.external-quantity').value = Number(material.quantity) || 1;
        row.querySelector('.external-price').value = Number(material.unit_price) || 0;
        function sourceChanged() {
            const supplied = row.querySelector('.external-source').value === 'customer';
            const price = row.querySelector('.external-price');
            price.readOnly = supplied;
            if (supplied) price.value = '0.00';
            changed();
        }
        row.querySelector('.external-source').addEventListener('change', sourceChanged);
        row.addEventListener('input', changed);
        row.querySelector('.external-remove').addEventListener('click', () => { row.remove(); changed(); });
        container.appendChild(row);
        sourceChanged();
    }
    document.getElementById('add-external-material').addEventListener('click', () => add());
    initial.forEach(add);
});
</script>
@endpush
