<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('receivables.pdf_report') }} — {{ $reference }}</title>
    <style>
        @page { margin: 30px 32px 58px; }
        body { margin: 0; font: 9px 'DejaVu Sans', sans-serif; color: #27364b; line-height: 1.5; }
        h1 { margin: 0 0 4px; font-size: 23px; font-weight: bold; color: #fff; }
        h2 { margin: 15px 0 8px; padding: 7px 10px; border-left: 3px solid #3169e7; background: #f0f5fc; font-size: 11px; color: #1e3d64; page-break-after: avoid; }
        p { margin: 3px 0; }
        .muted { color: #718096; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th, td { text-align: left; padding: 9px 10px; vertical-align: top; word-wrap: break-word; }
        .right { text-align: right; white-space: nowrap; }
        .masthead { background: #142b49; border-bottom: 4px solid #4383ee; margin-bottom: 18px; }
        .masthead td { padding: 15px 18px; color: #dce7f6; }
        .masthead .reference { color: #fff; font-size: 14px; font-weight: bold; margin-top: 5px; }
        .eyebrow { font-size: 8px; letter-spacing: 1px; text-transform: uppercase; }
        .customer { margin-bottom: 18px; }
        .customer td { padding: 0; }
        .customer-name { font-size: 17px; color: #183659; font-weight: bold; margin-top: 4px; }
        .status { display: inline-block; border-radius: 4px; padding: 5px 12px; font-size: 9px; font-weight: bold; }
        .status-unpaid { background: #ffebee; color: #b42335; }
        .status-partial { background: #fff1d6; color: #8b5b10; }
        .status-paid { background: #e4f5ee; color: #146c50; }
        .summary { border-collapse: separate; border-spacing: 5px 0; margin: 0 -5px 13px; }
        .summary td { background: #f1f5fa; width: 33.33%; padding: 10px 12px; border-radius: 5px; border-top: 3px solid #587ba5; }
        .summary .summary-paid { background: #edf8f3; border-color: #219673; }
        .summary .summary-balance { background: #edf3ff; border-color: #3169e7; }
        .summary .summary-label { color: #5b6f88; font-size: 8px; min-height: 25px; }
        .summary strong { display: block; margin-top: 4px; font-size: 16px; color: #1b3558; }
        .summary .currency { font-size: 8px; color: #718096; }
        .progress-track { background: #e7edf5; height: 5px; border-radius: 3px; margin: 6px 0 17px; }
        .progress-fill { background: #219673; height: 5px; border-radius: 3px; }
        .details th { width: 31%; color: #63758d; font-size: 8px; font-weight: normal; background: #f8fafc; }
        .details td, .details th { padding: 6px 10px; border-bottom: 1px solid #e9eef5; }
        .text { white-space: pre-wrap; word-wrap: break-word; }
        .records th { background: #203c5f; color: #fff; font-size: 8px; font-weight: normal; }
        .records td { border-bottom: 1px solid #e5ebf2; font-size: 8px; }
        .records tbody tr:nth-child(even) { background: #f7f9fc; }
        .money-paid { color: #146c50; }
        .money-balance { color: #234e89; font-weight: bold; }
        .note { margin: 7px 0 10px; padding: 6px 10px; background: #f8fafc; border-left: 2px solid #cad8e8; font-size: 8px; line-height: 1.6; color: #63758d; }
        .historical-total { text-align: right; margin: 8px 0; color: #425a78; }
        .attachment { padding: 6px 10px; border-bottom: 1px solid #e9eef5; color: #425a78; }
        .footer { position: fixed; bottom: -35px; left: 0; right: 0; border-top: 1px solid #dce5f0; padding-top: 7px; color: #718096; font-size: 7px; }
        .footer td { padding: 0; }
        .page-number:after { content: counter(page); }
    </style>
</head>
<body>
    @php
        $status = (float) $totals['debtor_outstanding'] <= 0 ? 'paid' : ((float) $totals['debtor_paid'] > 0 ? 'partial' : 'unpaid');
        $progress = (float) $totals['debtor_amount'] > 0 ? min(100, max(0, (float) $totals['debtor_paid'] / (float) $totals['debtor_amount'] * 100)) : 0;
    @endphp
    <div class="footer"><table><tr><td>{{ $business->name }} · {{ $reference }}</td><td class="right">{{ __('receivables.generated_by') }}: {{ $generatedBy }} · {{ __('receivables.pdf_page') }} <span class="page-number"></span></td></tr></table></div>
    <table class="masthead"><tr>
        <td style="width: 65%;"><h1>{{ $business->name }}</h1><div class="eyebrow">{{ __('receivables.pdf_report') }}</div></td>
        <td class="right"><div class="eyebrow">{{ __('accounting.reference') }}</div><div class="reference">{{ $reference }}</div><div>{{ $issuedAt->format('d M Y · H:i') }}</div></td>
    </tr></table>
    <table class="customer"><tr>
        <td><div class="muted eyebrow">{{ __('accounting.debtor_name') }}</div><div class="customer-name">{{ $customerName }}</div></td>
        <td class="right"><div class="muted" style="margin-bottom: 6px;">{{ __('accounting.debtor_payment_status') }}</div><span class="status status-{{ $status }}">{{ __('accounting.debtor_status_'.$status) }}</span></td>
    </tr></table>
    <table class="summary"><tr>
        @foreach($totals as $label => $value)
            <td class="{{ $label === 'debtor_paid' ? 'summary-paid' : ($label === 'debtor_outstanding' ? 'summary-balance' : '') }}"><div class="summary-label">{{ __($label === 'debtor_amount' ? $amountLabel : 'accounting.'.$label) }}</div><div class="currency">{{ $currency }}</div><strong>{{ number_format((float) $value, 2) }}</strong></td>
        @endforeach
    </tr></table>
    <div class="progress-track"><div class="progress-fill" style="width: {{ number_format($progress, 2, '.', '') }}%;"></div></div>
    <h2>{{ __('receivables.pdf_details') }}</h2>
    <table class="details">
        @foreach($details as $label => $value)
            <tr><th>{{ __($label) }}</th><td class="text">{{ in_array($label, ['receivables.original_amount', 'receivables.historical_paid_amount', 'receivables.installment_amount'], true) ? $currency.' '.number_format((float) $value, 2) : $value }}</td></tr>
        @endforeach
        @if($attachments)
            <tr><th>{{ __('receivables.attachments') }}</th><td>@foreach($attachments as $name)<p>{{ $name }}</p>@endforeach</td></tr>
        @endif
    </table>

    @if($schedule)
        <h2>{{ __('receivables.schedule_title') }}</h2>
        <p class="note">{{ __('receivables.schedule_progress_hint') }}</p>
        <table class="records"><thead><tr><th>{{ __('receivables.stage_label') }}</th><th>{{ __('accounting.debtor_due') }}</th><th class="right">{{ __('accounting.debtor_amount') }}</th><th class="right">{{ __('accounting.debtor_paid') }}</th><th class="right">{{ __('accounting.debtor_outstanding') }}</th></tr></thead><tbody>
            @foreach($schedule as $index => $stage)
                <tr><td>{{ $stage['label'] ?? __('receivables.stage_label').' '.($index + 1) }}</td><td>{{ $stage['due_date'] }}</td><td class="right">{{ number_format((float) $stage['amount'], 2) }}</td><td class="right money-paid">{{ number_format((float) $stage['paid'], 2) }}</td><td class="right money-balance">{{ number_format((float) $stage['remaining'], 2) }}</td></tr>
            @endforeach
        </tbody></table>
    @endif

    <h2>{{ __('accounting.debtor_history') }} ({{ $currency }})</h2>
    <table class="records"><thead><tr><th>{{ __('accounting.debtor_paid_on') }}</th><th>{{ __('accounting.debtor_receiving_account') }}</th><th>{{ __('accounting.reference') }}</th><th>{{ __('receivables.registered_by') }}</th><th>{{ __('receivables.recorded_at') }}</th><th class="right">{{ __('accounting.debtor_payment_amount') }}</th></tr></thead><tbody>
        @forelse($payments as $payment)
            <tr><td>{{ $payment['date'] }}</td><td>{{ $payment['account'] }}</td><td>{{ $payment['reference'] }}</td><td>{{ $payment['creator'] }}</td><td>{{ $payment['recorded'] }}</td><td class="right">{{ number_format((float) $payment['amount'], 2) }}</td></tr>
        @empty
            <tr><td colspan="6" class="muted">{{ __('accounting.debtor_no_payments') }}</td></tr>
        @endforelse
    </tbody></table>

    @if($historicalPayments->isNotEmpty())
        <h2>{{ __('receivables.history_payments_title') }}</h2>
        <p class="note">{{ __('receivables.history_payments_hint') }}</p>
        <p class="historical-total">{{ __('receivables.history_itemized_total') }}: {{ $currency }} {{ number_format((float) $historicalPayments->sum('amount'), 2) }}</p>
        <table class="records"><thead><tr><th>{{ __('accounting.debtor_paid_on') }}</th><th>{{ __('receivables.payment_details') }}</th><th>{{ __('receivables.registered_by') }}</th><th>{{ __('receivables.recorded_at') }}</th><th class="right">{{ __('accounting.debtor_payment_amount') }}</th></tr></thead><tbody>
            @foreach($historicalPayments as $payment)
                <tr>
                    <td>{{ $payment->paid_on->toDateString() }}</td>
                    <td>@foreach(['received_by' => 'receivables.original_received_by', 'payment_method' => 'receivables.historical_payment_method', 'reference' => 'accounting.reference', 'note' => 'accounting.debtor_note'] as $field => $label)
                        @if(filled($payment->{$field}))<p class="text"><strong>{{ __($label) }}:</strong> {{ $payment->{$field} }}</p>@endif
                    @endforeach</td>
                    <td>{{ $payment->creator?->name }}</td><td>{{ $payment->created_at?->format('Y-m-d H:i') }}</td><td class="right">{{ number_format((float) $payment->amount, 2) }}</td>
                </tr>
            @endforeach
        </tbody></table>
    @endif
</body>
</html>
