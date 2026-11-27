<!DOCTYPE html>
@php
    $isProforma = $sale->sale_status === 'proforma' || $sale->payment_status === 'proforma';
    $documentTitle = $isProforma ? 'Proforma Invoice' : __('messages.invoice');
    $reference = $isProforma ? $sale->sale_no : str_replace('SAL-', ($invoiceSetting->invoice_prefix ?? 'INV') . '-', $sale->sale_no);
    $currency = $invoiceCurrency ?? business_setting('currency', 'TZS');
    $money = fn ($amount) => number_format((float) $amount, 0);
    $qty = fn ($amount) => format_quantity($amount);
    $branchName = $sale->branch?->name ?? $sale->business->name;
    $status = $isProforma ? 'Proforma' : match ($sale->payment_status) {
        'paid' => __('messages.paid_status'),
        'partial' => __('messages.partial_status'),
        'returned' => 'Returned',
        default => __('messages.due_status'),
    };
    $statusClass = $isProforma || $sale->payment_status === 'partial' ? 'warning' : ($sale->payment_status === 'paid' ? 'paid' : 'due');
    $invoice = app(\App\Services\Tenant\Sales\InvoiceSummary::class)->build($sale);
    $theme = app(\App\Services\Tenant\Sales\InvoiceTheme::class)->forSale($sale, $invoiceSetting ?? null);
    $itemCount = $invoice['items']->count();
    $displaySubtotal = $invoice['subtotal'];
    $pages = $invoice['items']->chunk(10);
    if ($pages->isEmpty()) {
        $pages = collect([collect()]);
    }
@endphp
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <title>{{ $documentTitle }} - {{ $sale->sale_no }}</title>
    <style>
        @page { size: A4 portrait; margin: 28px 30px 58px; }
        * { box-sizing: border-box; }
        body { margin: 0; font: 10px/1.35 'Helvetica', 'Arial', sans-serif; color: #17254b; }
        table { width: 100%; border-collapse: collapse; }
        td { vertical-align: top; }
        .page { page-break-before: always; }
        .first-page { page-break-before: auto; }
        .header { margin-bottom: 14px; }
        .brand { width: 55%; padding: 7px 12px 0 0; }
        .brand-name { font-size: 25px; font-weight: bold; color: #10214b; line-height: 1.15; word-wrap: break-word; }
        .business-name { color: #53739d; font-size: 10px; margin-top: 4px; }
        .logo { max-width: 75px; max-height: 52px; margin-bottom: 6px; }
        .contact { margin-top: 13px; font-size: 9px; line-height: 1.8; color: #455879; }
        .contact b { color: {{ $theme['primary'] }}; }
        .document { width: 45%; }
        .title-banner { background: {{ $theme['primary'] }}; color: white; padding: 15px 12px; border-radius: 0 0 0 22px; text-align: right; }
        h1 { font-size: 21px; margin: 0; text-transform: uppercase; line-height: 1.2; }
        .subtitle { font-size: 9px; margin-top: 4px; color: {{ $theme['tint'] }}; }
        .reference-box { margin-top: 10px; padding: 10px 12px; border: 1px solid {{ $theme['border'] }}; border-radius: 7px; background: {{ $theme['soft'] }}; }
        .reference-box td { padding: 2px 0; font-size: 9px; }
        .muted { color: #60779e; }
        .badge { display: inline-block; padding: 2px 9px; border-radius: 10px; font-size: 8px; text-transform: uppercase; font-weight: bold; }
        .warning { background: #fff0a3; color: #915500; }
        .paid { background: #d8f8e6; color: #127347; }
        .due { background: #ffe1e1; color: #ac2c2c; }
        .cards { margin-bottom: 12px; }
        .card { border: 1px solid {{ $theme['border'] }}; border-radius: 7px; padding: 11px; }
        .label { color: #54719b; text-transform: uppercase; font-size: 8px; font-weight: bold; margin-bottom: 5px; }
        .customer-name { font-size: 15px; font-weight: bold; color: #132047; }
        .customer-contact { font-size: 9px; color: #60779e; }
        .metrics td { width: 33.33%; text-align: center; padding: 5px 2px; background: {{ $theme['soft'] }}; border: 3px solid white; font-size: 8px; }
        .metric-value { font-size: 15px; font-weight: bold; color: {{ $theme['primary'] }}; }
        .metric-currency { color: #17254b; }
        .items { table-layout: fixed; margin-bottom: 8px; }
        .items thead { display: table-header-group; }
        .items tr { page-break-inside: avoid; }
        .items th { background: {{ $theme['dark'] }}; color: white; text-transform: uppercase; font-size: 8px; padding: 9px 5px; }
        .items td { padding: 4px 5px; vertical-align: middle; font-size: 9px; border-bottom: 2px solid white; }
        .items tbody tr:nth-child(even) { background: {{ $theme['tint'] }}; }
        .items tbody tr:nth-child(odd) { background: {{ $theme['soft'] }}; }
        .item-name { font-weight: bold; font-size: 9px; line-height: 1.3; word-wrap: break-word; }
        .item-category { font-size: 8px; color: #7385a3; }
        .product-image { width: 22px; height: 25px; }
        .product td { border: 0; padding: 0; background: transparent; }
        .sku { color: #61759a; font-size: 8px !important; word-wrap: break-word; }
        .right { text-align: right; }
        .center { text-align: center; }
        .strong { font-weight: bold; }
        .range { padding: 7px 10px; border-radius: 4px; background: {{ $theme['tint'] }}; color: {{ $theme['dark'] }}; font-size: 8px; margin-bottom: 14px; }
        .range b { color: {{ $theme['primary'] }}; }
        .closing { page-break-inside: avoid; }
        .terms { background: {{ $theme['soft'] }}; border: 1px solid {{ $theme['tint'] }}; border-radius: 7px; padding: 11px; font-size: 8px; color: #637ba0; }
        .terms-title { color: {{ $theme['dark'] }}; font-weight: bold; font-size: 10px; margin-bottom: 6px; }
        .term { margin: 4px 0; }
        .totals { border: 1px solid {{ $theme['border'] }}; }
        .totals td { padding: 3px 10px; font-size: 10px; }
        .totals .grand td { padding: 10px 10px; background: {{ $theme['primary'] }}; color: white; font-size: 14px; font-weight: bold; }
        .currency { font-size: 9px; }
        .verification { margin-top: 8px; page-break-inside: avoid; }
        .verification td { vertical-align: middle; }
        .qr { width: 52px; height: 52px; }
        .verify-card { border: 1px solid {{ $theme['border'] }}; border-radius: 6px; padding: 6px; }
        .thank-you { color: {{ $theme['primary'] }}; font-style: italic; font-size: 22px; text-align: center; }
        .signatures { margin-top: 5px; page-break-inside: avoid; }
        .signatures img { max-height: 32px; max-width: 120px; }
        .footer { position: fixed; bottom: -39px; left: 0; right: 0; height: 30px; border-top: 2px solid {{ $theme['border'] }}; padding-top: 5px; color: #667fa2; font-size: 8px; }
        .footer-brand { font-weight: bold; color: {{ $theme['dark'] }}; font-size: 10px; }
        .footer-note { width: 66%; }
        .compact-header { margin-bottom: 15px; border-bottom: 2px solid {{ $theme['tint'] }}; padding-bottom: 10px; }
        .compact-header .brand-name { font-size: 18px; }
        .compact-title { color: {{ $theme['primary'] }}; text-transform: uppercase; font-weight: bold; font-size: 12px; }
        .theme-classic .title-banner { border-radius: 0; background: white; color: {{ $theme['primary'] }}; border-top: 5px solid {{ $theme['primary'] }}; border-bottom: 1px solid {{ $theme['border'] }}; }
        .theme-classic .subtitle { color: {{ $theme['dark'] }}; }
        .theme-classic .card, .theme-classic .terms { border-radius: 0; }
        .theme-outline .title-banner { border-radius: 8px; background: {{ $theme['soft'] }}; color: {{ $theme['primary'] }}; border-right: 5px solid {{ $theme['primary'] }}; }
        .theme-outline .subtitle { color: {{ $theme['dark'] }}; }
        .theme-outline .items th { background: {{ $theme['soft'] }}; color: {{ $theme['dark'] }}; border-bottom: 2px solid {{ $theme['primary'] }}; }
    </style>
</head>
<body class="theme-{{ $theme['layout'] }}">
    <div class="footer">
        <table><tr>
            <td class="footer-note"><span class="footer-brand">{{ $branchName }}</span><br>{{ $settings->receipt_footer ?? $sale->business->name }}</td>
            <td class="right">{{ $documentTitle }} &middot; #{{ $reference }}</td>
        </tr></table>
    </div>
    @foreach($pages as $pageIndex => $pageItems)
    <div class="page {{ $pageIndex === 0 ? 'first-page' : '' }}">
        @if($pageIndex === 0)
        <table class="header"><tr>
            <td class="brand">
                @if($logo)<img class="logo" src="{{ $logo }}" alt="Logo">@endif
                <div class="brand-name">{{ $branchName }}</div>
                @if($branchName !== $sale->business->name)<div class="business-name">{{ $sale->business->name }}</div>@endif
                <div class="contact">
                    @if($sale->branch?->address)<div><b>&bull;</b> {{ $sale->branch->address }}</div>@endif
                    @if($sale->branch?->phone)<div><b>{{ __('messages.tel') }}:</b> {{ $sale->branch->phone }}</div>@endif
                    @if($sale->branch?->email ?? $sale->business->email)<div><b>@</b> {{ $sale->branch?->email ?? $sale->business->email }}</div>@endif
                    @if($sale->branch?->website)<div>{{ $sale->branch->website }}</div>@endif
                    @if($sale->business?->vat_number || $sale->business?->vrn)
                        <div>
                            @if($sale->business?->vat_number)<b>TIN:</b> {{ $sale->business->vat_number }}@endif
                            @if($sale->business?->vat_number && $sale->business?->vrn) &bull; @endif
                            @if($sale->business?->vrn)<b>VRN:</b> {{ $sale->business->vrn }}@endif
                        </div>
                    @endif
                </div>
            </td>
            <td class="document">
                <div class="title-banner"><h1>{{ $documentTitle }}</h1><div class="subtitle">{{ $isProforma ? 'Quotation / Price Estimate' : __('messages.sale_details') }}</div></div>
                <div class="reference-box"><table>
                    <tr><td class="muted">{{ __('messages.ref') }}:</td><td class="strong">#{{ $reference }}</td></tr>
                    <tr><td class="muted">{{ __('messages.date') }}:</td><td>{{ $sale->sale_date->format('d M Y') }}</td></tr>
                    <tr><td class="muted">Status:</td><td><span class="badge {{ $statusClass }}">{{ $status }}</span></td></tr>
                </table></div>
            </td>
        </tr></table>
        <table class="cards"><tr>
            <td style="width: 52%; padding-right: 10px;"><div class="card">
                <div class="label">{{ __('messages.bill_to') }}</div>
                <div class="customer-name">{{ $sale->customer?->name ?? __('messages.walk_in_customer') }}</div>
                <div class="customer-contact">
                    @if($sale->customer)
                        {{ $sale->customer->phone }} {{ $sale->customer->mobile }}<br>{{ $sale->customer->email }}
                    @else
                        Walk-in
                    @endif
                </div>
            </div></td>
            <td style="width: 48%;"><div class="card">
                <div class="label">{{ $isProforma ? 'Quote Summary' : 'Invoice Summary' }}</div>
                <table class="metrics"><tr>
                    <td>{{ __('messages.items') }}<div class="metric-value">{{ $itemCount }}</div></td>
                    <td>{{ __('messages.total') }} Qty<div class="metric-value">{{ $qty($invoice['quantity']) }}</div></td>
                    <td>Currency<div class="metric-value metric-currency">{{ $currency }}</div></td>
                </tr></table>
            </div></td>
        </tr></table>
        @else
        <table class="compact-header"><tr>
            <td><div class="brand-name">{{ $branchName }}</div><div class="business-name">{{ $sale->business->name }}</div></td>
            <td class="right"><div class="compact-title">{{ $documentTitle }}</div><span class="muted">{{ __('messages.ref') }}: #{{ $reference }}</span></td>
        </tr></table>
        @endif
        <table class="items">
            <thead><tr>
                <th style="width: 4%;">#</th>
                <th style="width: 36%; text-align: left;">{{ __('messages.product') }}</th>
                <th style="width: 16%; text-align: left;">SKU</th>
                <th style="width: 16%;" class="right">{{ __('messages.price') }} ({{ $currency }})</th>
                <th style="width: 12%;" class="center">{{ __('messages.qty') }}</th>
                <th style="width: 16%;" class="right">{{ __('messages.total') }} ({{ $currency }})</th>
            </tr></thead>
            <tbody>
            @foreach($pageItems as $index => $line)
                @php
                    $item = $line['item'];
                    $model = $item->product ?: $item->service;
                    $sku = $item->product?->sku ?? ($item->service ? 'SRV-' . str_pad($item->service->id, 4, '0', STR_PAD_LEFT) : 'N/A');
                    $image = $productImages[$item->product_id] ?? null;
                @endphp
                <tr>
                    <td class="center muted">{{ $index + 1 }}</td>
                    <td><table class="product"><tr>
                        @if($image)<td style="width: 33px;"><img class="product-image" src="{{ $image }}" alt=""></td>@endif
                        <td><div class="item-name">{{ $model?->name ?? 'Deleted Item' }}</div>@if($item->serial_numbers)<small>IMEI / Serial: {{ implode('; ', $item->serial_numbers) }}</small>@endif<div class="item-category">{{ $item->product?->category?->name ?? ($item->service ? __('messages.service') : '') }}</div></td>
                    </tr></table></td>
                    <td class="sku">{{ $sku }}</td>
                    <td class="right">{{ $money($line['price']) }}</td>
                    <td class="center">{{ $qty($line['quantity']) }}<div class="item-category">{{ $item->display_unit }}</div></td>
                    <td class="right strong">{{ $money($line['total']) }}</td>
                </tr>
            @endforeach
            @if($itemCount === 0)
                <tr><td colspan="6" class="center muted">No items remaining on this invoice.</td></tr>
            @endif
            </tbody>
        </table>
        <div class="range"><b>i</b> &nbsp; Showing {{ $itemCount ? $pageIndex * 10 + 1 : 0 }} &ndash; {{ min(($pageIndex + 1) * 10, $itemCount) }} of <strong>{{ $itemCount }} items.</strong> {{ !$loop->last ? 'Please see next page(s) for more items.' : '' }}</div>
        @if($pageIndex === 0)
        <div class="closing">
            <table><tr>
                <td style="width: 52%; padding-right: 14px;">
                    <div class="terms">
                        <div class="terms-title">Terms &amp; Notes</div>
                        @if($isProforma)<div class="term">This is a proforma invoice (quotation) and not a receipt.</div>@endif
                        @if($invoiceSetting?->invoice_terms)
                            {!! nl2br(e($invoiceSetting->invoice_terms)) !!}
                        @else
                            <div class="term">For any question, contact us using the details above.</div>
                        @endif
                        @if($pages->count() > 1)<div class="term">Totals include all {{ $itemCount }} items on this document.</div>@endif
                    </div>
                </td>
                <td style="width: 48%;">
                    <table class="totals">
                        <tr><td class="muted">{{ __('messages.subtotal') }}</td><td class="right strong">{{ $money($displaySubtotal) }}</td></tr>
                        <tr><td class="muted">{{ __('messages.discount') }}</td><td class="right strong">{{ $money($invoice['discount']) }}</td></tr>
                        <tr><td class="muted">{{ __('messages.tax') }} (VAT)</td><td class="right strong">{{ $money($invoice['tax']) }}</td></tr>
                        <tr class="grand"><td>{{ __('messages.grand_total') }}</td><td class="right">{{ $money($sale->total) }} <span class="currency">{{ $currency }}</span></td></tr>
                        @if(!$isProforma)
                            <tr><td class="muted">{{ __('messages.paid_amount') }}</td><td class="right strong">{{ $money($sale->paid_amount) }}</td></tr>
                            @if($sale->due_amount > 0)<tr><td class="muted">{{ __('messages.due_amount') }}</td><td class="right strong">{{ $money($sale->due_amount) }}</td></tr>@endif
                        @endif
                    </table>
                </td>
            </tr></table>
            <table class="verification"><tr>
                <td style="width: 31%;"><div class="label">{{ __('messages.processed_by') }}</div><strong>{{ $sale->creator?->name ?? '—' }}</strong></td>
                <td style="width: 43%;">
                    @if(!empty($invoiceQrCode))
                    <div class="verify-card"><table><tr>
                        <td><div class="label">Invoice Verification</div><span class="muted" style="font-size: 8px;">Scan the QR code to verify this invoice online.</span></td>
                        <td style="width: 70px;"><img class="qr" src="{{ $invoiceQrCode }}" alt="Invoice Verification QR Code"></td>
                    </tr></table></div>
                    @endif
                </td>
                <td style="width: 26%;"><div class="thank-you">Thank You!</div><div class="center muted" style="font-size: 8px;">{{ __('messages.thank_you_business') }}</div></td>
            </tr></table>
            @if(($invoiceSetting?->show_stamp && !empty($stamp)) || ($invoiceSetting?->show_signature && !empty($signature)))
            <table class="signatures"><tr>
                <td>@if($invoiceSetting->show_stamp && !empty($stamp))<div class="label">Official Stamp</div><img src="{{ $stamp }}" alt="Official Stamp">@endif</td>
                <td class="right">@if($invoiceSetting->show_signature && !empty($signature))<div class="label">Authorized Signature</div><img src="{{ $signature }}" alt="Authorized Signature">@endif</td>
            </tr></table>
            @endif
        </div>
        @endif
    </div>
    @endforeach
</body>
</html>
