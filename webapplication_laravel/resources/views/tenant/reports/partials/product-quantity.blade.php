@if($quantityProduct)
    @include('tenant.inventory.partials.quantity', ['product' => $quantityProduct, 'quantity' => $quantity])
@else
    <span>{{ format_quantity($quantity) }}</span>
@endif
