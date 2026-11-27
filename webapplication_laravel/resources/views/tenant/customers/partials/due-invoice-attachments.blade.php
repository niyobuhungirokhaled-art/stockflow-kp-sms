<div class="table-scroll">
    <table class="records due-sales-table">
        <thead><tr>
            <th>{{ __('customer_invoice.item') }}</th>
            <th class="right">{{ __('customer_invoice.quantity') }}</th>
            <th>{{ __('customer_invoice.unit') }}</th>
            <th class="right">{{ __('customer_invoice.price') }} ({{ $currency }})</th>
            <th class="right">{{ __('customer_invoice.line_total') }} ({{ $currency }})</th>
        </tr></thead>
        @foreach($sales as $sale)
            @php($saleSummary = $saleSummaries[$sale->id])
            <tbody class="sale-attachment" aria-label="{{ __('customer_invoice.attached_sale') }} {{ $sale->sale_no }}">
                <tr class="sale-heading">
                    <td colspan="3"><strong>{{ $sale->sale_no }}</strong> <span class="muted"> · {{ $sale->branch?->name ?? '—' }}</span></td>
                    <td colspan="2" class="right">{{ __('customer_invoice.date') }}: <strong>{{ $sale->sale_date?->format('d M Y') }}</strong></td>
                </tr>
                @forelse($saleSummary['items'] as $line)
                    <tr>
                        <td>{{ $line['item']->product?->name ?? $line['item']->service?->name ?? __('customer_invoice.unavailable_item') }}</td>
                        <td class="right">{{ format_quantity($line['quantity']) }}</td>
                        <td>{{ $line['item']->input_unit_name ?? '' }}</td>
                        <td class="right">{{ number_format($line['price'], 2) }}</td>
                        <td class="right">{{ number_format($line['total'], 2) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="empty">{{ __('customer_invoice.no_items') }}</td></tr>
                @endforelse
        @if($saleSummary['additional_charges'] != 0 || $saleSummary['discount'] != 0 || $saleSummary['tax'] != 0 || $sale->round_off != 0)
            <tr><td colspan="5" class="sale-adjustments muted">
                {{ __('customer_invoice.subtotal') }}: {{ number_format($saleSummary['subtotal'], 2) }}
                @foreach(['additional_charges', 'discount', 'tax'] as $adjustment)
                    @if($saleSummary[$adjustment] != 0)
                        · {{ __('customer_invoice.'.$adjustment) }}: {{ number_format($saleSummary[$adjustment], 2) }}
                    @endif
                @endforeach
                @if($sale->round_off != 0)
                    · {{ __('customer_invoice.round_off') }}: {{ number_format($sale->round_off, 2) }}
                @endif
            </td></tr>
        @endif
                <tr class="sale-balance"><td colspan="5" class="right">
                    {{ __('customer_invoice.total') }}: <strong>{{ number_format($sale->total, 2) }}</strong>
                    &nbsp; · &nbsp; {{ __('customer_invoice.paid') }}: <strong>{{ number_format($sale->paid_amount, 2) }}</strong>
                    &nbsp; · &nbsp; {{ __('customer_invoice.balance_due') }}: <strong>{{ number_format($sale->due_amount, 2) }}</strong>
                </td></tr>
            </tbody>
        @endforeach
        <tfoot><tr>
            <td colspan="3">{{ __('customer_invoice.balance_due') }} ({{ $currency }})</td>
            <td colspan="2" class="right">{{ number_format($totals['due_amount'], 2) }}</td>
        </tr></tfoot>
    </table>
</div>
