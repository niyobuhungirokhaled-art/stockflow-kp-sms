<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Sales Report</title>
    <style>
        @page { margin: 26px 28px 38px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; line-height: 1.35; color: #1e293b; }
        table { width: 100%; border-collapse: collapse; }
        .header { border-bottom: 2px solid #2563eb; margin-bottom: 12px; }
        .header td { padding-bottom: 10px; vertical-align: top; }
        .business { font-size: 20px; font-weight: bold; color: #0f172a; }
        .title { font-size: 11px; margin-top: 4px; color: #2563eb; letter-spacing: 1px; }
        .right { text-align: right; }
        .muted { color: #64748b; }
        .small { font-size: 8px; }
        .summary { margin-bottom: 10px; background: #f1f5f9; }
        .summary td { padding: 10px 12px; width: 20%; border-top: 3px solid #cbd5e1; border-right: 3px solid #ffffff; }
        .label { font-size: 8px; color: #64748b; margin-bottom: 3px; }
        .value { font-size: 13px; font-weight: bold; color: #0f172a; }
        .green { color: #047857; }
        .red { color: #b91c1c; }
        .notes { margin-bottom: 12px; font-size: 8px; color: #64748b; }
        .transactions { table-layout: fixed; }
        .transactions thead { display: table-header-group; }
        .transactions th { padding: 7px 6px; font-size: 8px; color: #ffffff; background: #17345c; border-bottom: 1px solid #cbd5e1; text-align: left; }
        .transactions th.right { text-align: right; }
        .transactions td { padding: 6px; vertical-align: top; font-size: 9px; overflow-wrap: break-word; }
        .transactions tr { page-break-inside: avoid; }
        .date-row td { padding: 7px 6px; background: #eff6ff; color: #1e40af; font-size: 9px; border-bottom: 1px solid #dbeafe; }
        .stripe td { background: #f8fafc; }
        .daily-totals td { background: #edf3fb; border-top: 1px solid #cbd5e1; font-weight: bold; font-size: 8px; }
        .section-label { font-size: 9px; font-weight: bold; color: #17345c; margin: 14px 0 6px; letter-spacing: 1px; }
        .result { padding: 8px 10px; background: #f1f5f9; margin-bottom: 10px; font-size: 10px; }
        .sale-start td { border-top: 1px solid #dbe2ea; }
        .continuation td { border-top: 1px solid #f1f5f9; }
        .continuation .sale-number { color: #64748b; font-size: 8px; font-weight: normal; }
        .sale-number { font-weight: bold; color: #1d4ed8; }
        .subtext { font-size: 8px; color: #64748b; margin-top: 2px; }
        .money { white-space: nowrap; }
        .totals td { padding: 9px 6px; border-top: 2px solid #94a3b8; font-weight: bold; background: #f1f5f9; }
        .footer { position: fixed; bottom: -24px; left: 0; right: 0; border-top: 1px solid #e2e8f0; padding-top: 6px; font-size: 8px; color: #64748b; }
        .page-number:before { content: counter(page); }
    </style>
</head>
<body>
    @php
        $currency = business_setting('currency', 'TZS');
        $profitShareEnabled = (bool) business_setting('profit_share_enabled', 0);
        $profitSharePercentage = (float) business_setting('profit_share_percentage', 0);
        $periodLabel = 'This month';
        if (($filters['date_range'] ?? 'this_month') === 'custom' && (!empty($filters['start_date']) || !empty($filters['from_date']))) {
            $periodLabel = \Carbon\Carbon::parse($filters['start_date'] ?? $filters['from_date'])->format('d M Y') . ' to ' . (!empty($filters['end_date'] ?? $filters['to_date'] ?? null) ? \Carbon\Carbon::parse($filters['end_date'] ?? $filters['to_date'])->format('d M Y') : 'present');
        } else {
            $periodLabel = ucfirst(str_replace('_', ' ', ($filters['date_range'] ?? '') ?: 'all dates'));
        }
        $branchName = 'All Branches';
        if (!empty($filters['branch_id']) && $filters['branch_id'] !== 'all') {
            $branchName = optional(\App\Models\Branch::find($filters['branch_id']))->name ?? 'Selected Branch';
        }
        $sumGross = $summary['gross_sales'] ?? $sales->sum('total');
        $sumTax = $summary['tax_collected'] ?? $sales->sum('tax');
        $sumDiscount = $summary['discounts'] ?? $sales->sum('discount');
        $sumAdd = $summary['additional_charges'] ?? $sales->sum('additional_charges');
        $sumNet = $summary['net_sales'] ?? ($sumGross - $sumTax);
        $sumPaid = $summary['amount_paid'] ?? $summary['received_amount'] ?? $sales->sum('paid_amount');
        $sumDue = $summary['outstanding_balance'] ?? $summary['due_amount'] ?? $sales->sum('due_amount');
        $saleProfit = function ($sale) {
            $returnedProfit = $sale->relationLoaded('returns')
                ? $sale->returns->flatMap->items->sum(fn ($item) => (float) $item->return_value - ((float) $item->quantity * (float) $item->unit_cost))
                : 0;
            return (float) ($sale->items_sum_profit_amount ?? 0) - (float) ($sale->discount ?? 0)
                + (float) $sale->profit_additional_charges - $returnedProfit;
        };
        $calcItemProfit = $sales->sum($saleProfit);
        $totalProfit = $sales->sum(fn ($sale) => max(0, $saleProfit($sale)));
        $totalLoss = $sales->sum(fn ($sale) => max(0, -$saleProfit($sale)));
        $sumProfit = array_key_exists('item_gross_profit', $summary) ? ($summary['item_gross_profit'] ?? 0) : $calcItemProfit;
        $sumShare = $profitShareEnabled && $sumProfit > 0 ? ($sumProfit * $profitSharePercentage / 100) : 0;
        $sumRemaining = $sumProfit - $sumShare;
        $salesCollection = method_exists($sales, 'getCollection') ? $sales->getCollection() : collect($sales);
        $salesByDate = $salesCollection->groupBy(function ($sale) {
            return \Carbon\Carbon::parse($sale->sale_date)->format('Y-m-d');
        });
    @endphp


    <table class="header">
        <tr>
            <td style="width: 60%;">
                <div class="business">{{ $business->name ?? 'Business' }}</div>
                <div class="title">SALES REPORT <span class="muted small">/ {{ $currency }}</span></div>
            </td>
            <td class="right">
                <strong>{{ $periodLabel }}</strong><br>
                {{ $branchName }}<br>
                <span class="muted small">{{ number_format(method_exists($sales, 'total') ? $sales->total() : $sales->count()) }} sales · Generated {{ now()->format('d M Y, H:i') }}</span>
            </td>
        </tr>
    </table>

    <table class="summary">
        <tr>
            <td><div class="label">Total sales</div><div class="value">{{ number_format($sumGross, 2) }}</div></td>
            <td><div class="label">Amount paid</div><div class="value green">{{ number_format($sumPaid, 2) }}</div></td>
            <td><div class="label">Outstanding due</div><div class="value {{ $sumDue > 0 ? 'red' : '' }}">{{ number_format($sumDue, 2) }}</div></td>
            <td style="border-top-color: #047857;"><div class="label">Total profit</div><div class="value green">{{ number_format($totalProfit, 2) }}</div></td>
            <td style="border-top-color: #b91c1c;"><div class="label">Total loss</div><div class="value red">{{ number_format($totalLoss, 2) }}</div></td>
        </tr>
    </table>
    <div class="result">
        <strong>{{ $sumProfit < 0 ? 'NET LOSS' : 'NET PROFIT' }}</strong>
        <strong class="{{ $sumProfit < 0 ? 'red' : 'green' }}"> &nbsp; {{ $currency }} {{ number_format(abs($sumProfit), 2) }}</strong>
        <span class="muted small"> &nbsp; Total profit less total loss, before operating expenses.</span>
    </div>
    <div class="notes">
        Amounts in {{ $currency }}. Sale totals appear once per invoice.
        @if($sumDiscount != 0) &nbsp; Discount: {{ number_format($sumDiscount, 2) }}. @endif
        @if($sumTax != 0) &nbsp; Tax: {{ number_format($sumTax, 2) }} · Sales excluding tax: {{ number_format($sumNet, 2) }}. @endif
        @if($sumAdd != 0) &nbsp; Additional charges: {{ number_format($sumAdd, 2) }}. @endif
        @if($profitShareEnabled)
            <br>Profit share ({{ number_format($profitSharePercentage, 1) }}%): {{ number_format($sumShare, 2) }} · Remaining profit: {{ number_format($sumRemaining, 2) }}.
        @endif
    </div>

    <div class="section-label">DAILY SALES BREAKDOWN</div>
    <table class="transactions">
        <thead>
            <tr>
                <th style="width: 18%;">Sale / Customer</th>
                <th style="width: 22%;">{{ __('messages.products') }}</th>
                <th style="width: 10%;">Qty / Unit</th>
                <th class="right" style="width: 10%;">Sale total</th>
                <th class="right" style="width: 10%;">Profit</th>
                <th class="right" style="width: 10%;">Loss</th>
                <th class="right" style="width: 10%;">Paid</th>
                <th class="right" style="width: 10%;">Due</th>
            </tr>
        </thead>
        <tbody>
            @forelse($salesByDate as $dateKey => $dateSales)
                <tr class="date-row">
                    <td colspan="8"><strong>{{ \Carbon\Carbon::parse($dateKey)->format('d M Y') }}</strong> &nbsp; · &nbsp; {{ $dateSales->count() }} sales &nbsp; · &nbsp; {{ $currency }} {{ number_format($dateSales->sum('total'), 2) }}</td>
                </tr>
                @foreach($dateSales as $sale)
                    @php
                        $rowProfit = $saleProfit($sale);
                        $stripe = $loop->even;
                        // Individual item rows let long invoices continue onto the next page.
                        $lines = $sale->items->isNotEmpty() ? $sale->items : collect([null]);
                    @endphp
                    @foreach($lines as $item)
                        <tr class="{{ $loop->first ? 'sale-start' : 'continuation' }} {{ $stripe ? 'stripe' : '' }}">
                            <td>
                                <div class="sale-number">{{ $sale->sale_no }}</div>
                                @if($loop->first)
                                    <div>{{ $sale->customer?->name ?? 'Walk-in Customer' }}</div>
                                    <div class="subtext">{{ $sale->creator?->name ?? 'System' }}@if(empty($filters['branch_id']) || $filters['branch_id'] === 'all') · {{ $sale->branch?->name ?? 'Main' }}@endif</div>
                                @endif
                            </td>
                            <td>{{ $item?->product?->name ?? $item?->service?->name ?? '-' }}</td>
                            <td>
                                @if($item)
                                    {{ format_quantity($item->display_quantity) }} {{ $item->display_unit ?: ($item->product?->unit?->name ?? '') }}
                                    @if($item->input_quantity !== null && (float) $item->conversion_factor != 1)
                                        <div class="subtext">{{ format_quantity($item->quantity) }} {{ $item->product?->unit?->short_name ?: ($item->product?->unit?->name ?? '') }}</div>
                                    @endif
                                @else
                                    -
                                @endif
                            </td>
                            @if($loop->first)
                                <td class="right money"><strong>{{ number_format($sale->total, 2) }}</strong></td>
                                <td class="right money green">{{ number_format(max(0, $rowProfit), 2) }}</td>
                                <td class="right money red">{{ number_format(max(0, -$rowProfit), 2) }}</td>
                                <td class="right money">{{ number_format($sale->paid_amount, 2) }}</td>
                                <td class="right money {{ $sale->due_amount > 0 ? 'red' : '' }}">{{ number_format($sale->due_amount ?? ($sale->total - $sale->paid_amount), 2) }}</td>
                            @else
                                <td></td><td></td><td></td><td></td><td></td>
                            @endif
                        </tr>
                    @endforeach
                @endforeach
                <tr class="daily-totals">
                    <td colspan="3">Daily total · {{ \Carbon\Carbon::parse($dateKey)->format('d M Y') }}</td>
                    <td class="right money">{{ number_format($dateSales->sum('total'), 2) }}</td>
                    <td class="right money green">{{ number_format($dateSales->sum(fn ($sale) => max(0, $saleProfit($sale))), 2) }}</td>
                    <td class="right money red">{{ number_format($dateSales->sum(fn ($sale) => max(0, -$saleProfit($sale))), 2) }}</td>
                    <td class="right money">{{ number_format($dateSales->sum('paid_amount'), 2) }}</td>
                    <td class="right money">{{ number_format($dateSales->sum('due_amount'), 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="8" class="muted">No sales found for the selected filters.</td></tr>
            @endforelse
            <tr class="totals">
                <td colspan="3">Grand total · {{ $salesCollection->count() }} sales</td>
                <td class="right money">{{ number_format($salesCollection->sum('total'), 2) }}</td>
                <td class="right money green">{{ number_format($totalProfit, 2) }}</td>
                <td class="right money red">{{ number_format($totalLoss, 2) }}</td>
                <td class="right money">{{ number_format($salesCollection->sum('paid_amount'), 2) }}</td>
                <td class="right money">{{ number_format($salesCollection->sum('due_amount'), 2) }}</td>
            </tr>
        </tbody>
    </table>

    <div class="footer">
        Prepared by {{ auth()->user()->name }} · {{ $business->name ?? 'Business' }}
        <span style="float: right;">Page <span class="page-number"></span></span>
    </div>
</body>
</html>
