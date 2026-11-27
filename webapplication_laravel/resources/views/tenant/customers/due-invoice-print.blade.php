<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('customer_invoice.title') }} — {{ $customer->name }}</title>
    <style>
        @page { margin: 30px; }
        * { box-sizing: border-box; }
        body { margin: 0; background: #f1f5f9; color: #172b4d; font: 11px 'DejaVu Sans', sans-serif; }
        .toolbar { max-width: 960px; margin: 24px auto 16px; text-align: right; }
        .toolbar a, .toolbar button { display: inline-block; padding: 10px 15px; margin: 3px; border: 1px solid #d5deeb; border-radius: 7px; background: white; color: #172b4d; text-decoration: none; font: inherit; cursor: pointer; }
        .toolbar .primary { background: #1264f4; border-color: #1264f4; color: white; }
        .invoice { max-width: 960px; margin: 0 auto 32px; padding: 24px; background: white; border-top: 5px solid #1264f4; }
        h1 { font-size: 26px; margin: 0 0 7px; }
        h2 { font-size: 18px; margin: 0 0 7px; }
        p { margin: 4px 0; }
        .muted { color: #64748b; }
        .header, .parties, .summary { width: 100%; border-collapse: collapse; margin-bottom: 16px; }
        .header td, .parties td { width: 50%; vertical-align: top; }
        .right { text-align: right; }
        .label { font-size: 10px; color: #64748b; margin-bottom: 6px; }
        .summary td { padding: 10px; background: #f0f6ff; width: 33.33%; }
        .amount { font-size: 18px; font-weight: bold; margin-top: 6px; }
        .records { width: 100%; border-collapse: collapse; }
        .records th { background: #172b4d; color: white; font-size: 10px; }
        .records th, .records td { padding: 6px 7px; text-align: left; }
        .records td { border-bottom: 1px solid #e2e8f0; }
        .records .right { text-align: right; white-space: nowrap; }
        .records tr { page-break-inside: avoid; }
        .records tfoot td { font-weight: bold; background: #f0f6ff; }
        .note { margin-top: 12px; line-height: 1.7; color: #64748b; }
        .empty { padding: 30px; text-align: center; color: #64748b; }
        .invoice-details { page-break-before: always; margin-top: 28px; }
        .sale-adjustments { margin-top: 5px; font-size: 10px; }
        @media (max-width: 650px) {
            .invoice { padding: 18px; }
            .table-scroll { overflow-x: auto; }
            .records { min-width: 600px; }
            h1 { font-size: 21px; }
            .amount { font-size: 15px; }
        }
        @media print {
            body { background: white; }
            .toolbar { display: none; }
            .invoice { max-width: none; margin: 0; padding: 0; }
            .table-scroll { overflow: visible; }
            .records { min-width: 0; }
        }
        @if($isPdf)
            body { background: white; }
            .invoice { padding: 18px 0; margin: 0; }
        @endif
            .due-sales-table { margin-top: 14px; }
        .due-sales-table .sale-heading { background: #edf2f8; page-break-after: avoid; }
        .due-sales-table .sale-heading td { border-top: 1px solid #bdcce0; }
        .due-sales-table .sale-balance td { background: #f7f9fc; font-size: 10px; padding-bottom: 10px; }
        .due-sales-table th, .due-sales-table td { padding: 6px 7px; }
</style>
</head>
<body>
@unless($isPdf)
    <nav class="toolbar">
        <a href="{{ route('tenant.customers.due-invoice', ['customer' => $customer->id, 'branch_id' => $branch?->id]) }}">{{ __('customer_invoice.back') }}</a>
        @if($sales->isNotEmpty())
            <button type="button" onclick="window.print()">{{ __('customer_invoice.print') }}</button>
            <a class="primary" href="{{ route('tenant.customers.due-invoice', ['customer' => $customer->id, 'branch_id' => $branch?->id, 'download' => 1]) }}">{{ __('customer_invoice.download') }}</a>
        @endif
    </nav>
@endunless
@include('tenant.customers.partials.due-invoice-document')
@if(!$isPdf && request()->boolean('print'))
<script>window.addEventListener('load', function () { window.print(); });</script>
@endif
</body>
</html>
