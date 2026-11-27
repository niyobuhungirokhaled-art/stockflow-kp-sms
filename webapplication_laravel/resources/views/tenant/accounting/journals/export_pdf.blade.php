<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('accounting.journals') }}</title>
    <style>
        @page { margin: 24px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #172033; }
        h1 { font-size: 18px; margin-bottom: 4px; }
        .meta { color: #64748b; margin-bottom: 12px; }
        table { width: 100%; border-collapse: collapse; table-layout: fixed; }
        thead { display: table-header-group; }
        th { background: #172033; color: white; text-align: left; }
        th, td { padding: 6px; border-bottom: 1px solid #cbd5e1; word-wrap: break-word; }
        tr { page-break-inside: avoid; }
        .amount { text-align: right; }
        .total td { font-weight: bold; background: #eff6ff; }
    </style>
</head>
<body>
    <h1>{{ $business?->company_name ?? $business?->name }} — {{ __('accounting.journals') }}</h1>
    <div class="meta">{{ now()->format('Y-m-d H:i') }} · {{ $currency }} · {{ $entries->count() }} {{ __('accounting.journals') }}</div>
    @if(collect($filters)->filter(fn ($value) => $value !== null && $value !== '')->isNotEmpty())
        <div class="meta">
            @foreach($filters as $key => $value)
                @if($value !== null && $value !== '')
                    {{ __('accounting.'.(['q' => 'journal_search', 'branch_id' => 'branch', 'period_id' => 'period'][$key] ?? $key)) }}: {{ $value }} &nbsp;
                @endif
            @endforeach
        </div>
    @endif
    <table>
        <thead><tr>
            <th style="width: 9%">{{ __('accounting.entry_date') }}</th>
            <th style="width: 11%">{{ __('accounting.entry_number') }}</th>
            <th style="width: 12%">{{ __('accounting.branch') }}</th>
            <th style="width: 12%">{{ __('accounting.entry_type') }}</th>
            <th style="width: 12%">{{ __('accounting.reference') }}</th>
            <th style="width: 20%">{{ __('accounting.description') }}</th>
            <th style="width: 8%">{{ __('accounting.status') }}</th>
            <th class="amount" style="width: 8%">{{ __('accounting.total_debit') }}</th>
            <th class="amount" style="width: 8%">{{ __('accounting.total_credit') }}</th>
        </tr></thead>
        <tbody>
            @forelse($entries as $entry)
                <tr>
                    <td>{{ $entry->entry_date->toDateString() }}</td>
                    <td>{{ $entry->entry_number }}</td>
                    <td>{{ $entry->branch?->name ?? __('accounting.all_branches') }}</td>
                    <td>{{ __('accounting.type_'.$entry->entry_type) }}</td>
                    <td>{{ $entry->reference }}</td>
                    <td>{{ $entry->description }}</td>
                    <td>{{ __('accounting.'.$entry->status) }}</td>
                    <td class="amount">{{ number_format((float) $entry->total_debit, 2) }}</td>
                    <td class="amount">{{ number_format((float) $entry->total_credit, 2) }}</td>
                </tr>
            @empty
                <tr><td colspan="9">{{ __('accounting.no_journals') }}</td></tr>
            @endforelse
            <tr class="total">
                <td colspan="7">{{ __('messages.total') }} ({{ $currency }})</td>
                <td class="amount">{{ number_format((float) $entries->sum('total_debit'), 2) }}</td>
                <td class="amount">{{ number_format((float) $entries->sum('total_credit'), 2) }}</td>
            </tr>
        </tbody>
    </table>
</body>
</html>
