<label for="{{ $quantityField }}_unit" class="visually-hidden">{{ __('product_units.quantity_unit') }}</label>
<select name="{{ $quantityField }}_unit" id="{{ $quantityField }}_unit" class="form-select mt-2 @error($quantityField . '_unit') is-invalid @enderror" data-quantity-unit="{{ $quantityField }}">
    <option value="base" @selected(old($quantityField . '_unit', 'base') === 'base')>{{ __('product_units.base_unit') }}</option>
    <option value="purchase" @selected(old($quantityField . '_unit') === 'purchase')>{{ __('product_units.purchase_unit') }}</option>
</select>
<div class="form-text" id="{{ $quantityField }}_base_preview" data-quantity-equivalent="{{ $quantityField }}" aria-live="polite"></div>
@error($quantityField . '_unit')<div class="invalid-feedback">{{ $message }}</div>@enderror
