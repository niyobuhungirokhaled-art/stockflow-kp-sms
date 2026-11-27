<table>
    <thead>
        <tr>
            <th colspan="12" style="text-align: center; font-size: 16px; font-weight: bold;">
                {{ auth()->user()->business->name }} - {{ __('messages.stock_overview') }}
            </th>
        </tr>
        <tr>
            <th colspan="12" style="text-align: center; font-size: 12px; color: #666;">
                {{ __('messages.branch') }}: {{ $filters['branch_name'] ?? __('messages.all_branches') }} | {{ __('messages.status') }}: {{ ucfirst(str_replace('_', ' ', $filters['status'] ?? 'all')) }}
            </th>
        </tr>
        <tr>
            <th colspan="12" style="text-align: center; font-size: 11px; color: #888;">
                {{ __('messages.total_stock_value') }}: {{ number_format($summary['total_stock_value'], 2) }} {{ business_setting('currency', 'TZS') }}
            </th>
        </tr>
        <tr style="background-color: #f8f9fa; font-weight: bold; border-bottom: 2px solid #000;">
            <th>{{ __('messages.product_name') }}</th>
            <th>{{ __('messages.category') }}</th>
            <th>{{ __('messages.stock_qty') }}</th>
            <th>{{ __('messages.unit') }}</th>
            <th>{{ __('messages.stock_qty') }} ({{ __('product_units.purchase_unit') }})</th>
            <th>{{ __('product_units.purchase_unit') }}</th>
            <th>{{ __('messages.alert_level') }}</th>
            <th>{{ __('messages.sell_price') }} ({{ __('messages.unit') }}) — {{ business_setting('currency', 'TZS') }}</th>
            <th>{{ __('product_units.sell_price') }} — {{ business_setting('currency', 'TZS') }}</th>
            <th>{{ __('messages.status') }}</th>
            <th>{{ __('messages.potential_sales_value') }} — {{ business_setting('currency', 'TZS') }}</th>
            <th>{{ __('messages.potential_sales_value') }}</th>
            <th>IMEI / Serial Zilizobaki</th>
        </tr>
    </thead>
    <tbody>
        @foreach($products as $product)
        @php
            $stockUnit = ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs');
            $alternateUnit = ($product->purchaseUnit->short_name ?? null) ?: ($product->purchaseUnit->name ?? '');
            $factor = (float) ($product->purchase_unit_factor ?? 1);
            $hasAlternate = $product->purchaseUnit && $product->purchase_unit_id != $product->unit_id && $factor > 0;
            $price = (float) ($product->current_sell_price ?? $product->sell_price ?? 0);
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
        <tr>
            <td>{{ $product->name }}</td>
            <td>{{ $product->category->name ?? 'N/A' }}</td>
            <td data-type="n" data-format="#,##0.###">{{ (float) $product->quantity }}</td>
            <td>{{ $stockUnit }}</td>
            <td @if($hasAlternate) data-type="n" data-format="#,##0.###" @endif>{{ $hasAlternate ? round((float) $product->quantity / $factor, 3) : '' }}</td>
            <td>{{ $hasAlternate ? $alternateUnit : '' }}</td>
            <td data-type="n" data-format="#,##0.###">{{ (float) $product->alert_quantity }}</td>
            <td data-type="n" data-format="#,##0.00">{{ $price }}</td>
            <td @if($hasAlternate) data-type="n" data-format="#,##0.00" @endif>{{ $hasAlternate ? ($product->purchase_unit_sell_price ?? '') : '' }}</td>
            <td>
                @if((float) $product->quantity <= 0)
                    {{ __('messages.out_of_stock') }}
                @elseif((float) $product->quantity <= (float) $product->alert_quantity)
                    {{ __('messages.low_stock') }}
                @else
                    {{ __('messages.healthy') }}
                @endif
            </td>
            <td data-type="n" data-format="#,##0.00">{{ (float) ($product->potential_sales_value ?? 0) }}</td>
            <td>{{ __('product_units.value_basis', ['unit' => $stockUnit]) }}</td>
            <td>{{ $remainingSerials->implode(', ') }}</td>
        </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr style="background-color: #f8f9fa; font-weight: bold;">
            <td colspan="10">{{ __('messages.total') }}</td>
            <td data-type="n" data-format="#,##0.00">{{ $products->sum('potential_sales_value') }}</td>
            <td></td>
        </tr>
    </tfoot>
</table>
