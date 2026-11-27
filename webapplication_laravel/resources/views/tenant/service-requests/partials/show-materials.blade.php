@if($service_request->products->isNotEmpty())
    <div class="table-responsive">
        <table class="table sr-table">
            <thead><tr><th>{{ __('service_request_show.item') }}</th><th>{{ __('service_request_show.quantity') }}</th><th class="text-end">{{ __('service_request_show.material_charge') }}</th></tr></thead>
            <tbody>
                @foreach($service_request->products as $item)
                    @php
                        $iQty = (float) ($item->pivot->quantity ?? 1);
                        $iPrice = (float) ($item->pivot->unit_price ?? 0);
                        $iBillable = (bool) $item->pivot->is_billable;
                        $displayQuantity = $item->pivot->input_quantity ?? $iQty;
                        $displayUnit = $item->pivot->input_unit_name ?? $item->unit?->short_name ?? $item->unit?->name;
                    @endphp
                    <tr>
                        <td>
                            <strong>{{ $item->name }}</strong>
                            <small class="d-block sr-muted">{{ __('service_request_show.' . ($iBillable ? 'billable' : 'included')) }}</small>
                            @if(!$service_request->isCompleted() && !$item->pivot->stock_deducted && $service_request->sales->isEmpty())
                                @include('tenant.service-requests.partials.adjust-material')
                            @endif
                        </td>
                        <td>{{ format_quantity($displayQuantity) }} {{ $displayUnit }}
                            @if((float) ($item->pivot->conversion_factor ?? 1) !== 1.0)<small class="d-block sr-muted">{{ format_quantity($iQty) }} {{ $item->unit?->short_name ?? $item->unit?->name }}</small>@endif
                        </td>
                        <td class="text-end text-nowrap">{{ number_format($iBillable ? $iQty * $iPrice : 0, 2) }} {{ $currency }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@else
    <p class="sr-pad sr-muted mb-0">{{ __('service_request_show.no_products') }}</p>
@endif
@if(!$service_request->isCompleted())
    <div class="sr-pad pt-2"><a href="{{ route('tenant.service-requests.edit', $service_request->id) }}" class="btn btn-outline-primary">{{ __('service_request_show.add_products') }}</a></div>
@endif
