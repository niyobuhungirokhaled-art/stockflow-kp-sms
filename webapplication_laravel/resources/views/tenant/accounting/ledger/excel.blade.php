<table>
    <thead>
        <tr>
            <th colspan="7" style="font-size: 16px; font-weight: bold; text-align: center;">
                {{ $business->name ?? config('app.name') }}
            </th>
        </tr>
        <tr>
            <th colspan="7" style="font-size: 13px; font-weight: bold; text-align: center;">
                {{ __('accounting.general_ledger') }} — {{ $data['selectedAccount'] ? ($data['selectedAccount']->code . ' · ' . $data['selectedAccount']->name . ' (' . strtoupper($data['selectedAccount']->normal_balance) . ')') : '' }}
            </th>
        </tr>
        <tr>
            <th colspan="7" style="font-size: 11px; color: #555555; text-align: center;">
                Branch: {{ $branchName ?? __('accounting.all_branches') }}
                @if(!empty($data['fromDate']) || !empty($data['toDate']))
                    | Period: {{ $data['fromDate'] ?? 'Start' }} to {{ $data['toDate'] ?? 'Now' }}
                @endif
                | Currency: {{ $currency }}
            </th>
        </tr>
        <tr>
            <th colspan="7" style="font-size: 10px; color: #777777; text-align: center;">
                Generated: {{ now()->format('d M Y H:i') }}
            </th>
        </tr>
        <tr>
            <th colspan="7"></th>
        </tr>
        <tr style="background-color: #1e293b; color: #ffffff; font-weight: bold;">
            <th style="width: 14px; text-align: center;">{{ __('accounting.entry_date') }}</th>
            <th style="width: 18px; text-align: center;">{{ __('accounting.entry_number') }}</th>
            <th style="width: 22px;">{{ __('accounting.branch') }}</th>
            <th style="width: 38px;">{{ __('accounting.description') }}</th>
            <th style="width: 16px; text-align: right;">{{ __('accounting.debit') }} ({{ $currency }})</th>
            <th style="width: 16px; text-align: right;">{{ __('accounting.credit') }} ({{ $currency }})</th>
            <th style="width: 18px; text-align: right;">{{ __('accounting.running_balance') }} ({{ $currency }})</th>
        </tr>
    </thead>
    <tbody>
        <tr style="background-color: #f1f5f9; font-weight: bold;">
            <td colspan="4" style="font-weight: bold;">{{ __('accounting.opening_balance') }} ({{ strtoupper($data['selectedAccount']->normal_balance ?? 'DEBIT') }})</td>
            <td style="text-align: right;">—</td>
            <td style="text-align: right;">—</td>
            <td style="text-align: right; font-weight: bold;">{{ number_format((float) ($data['openingBalance'] ?? 0), 2, '.', '') }}</td>
        </tr>

        @forelse($data['rows'] ?? [] as $row)
            <tr>
                <td style="text-align: center;">{{ \Illuminate\Support\Carbon::parse($row->entry_date)->format('Y-m-d') }}</td>
                <td style="text-align: center;">
                    {{ $row->entry_number }}
                    @if(!empty($row->reference))
                        ({{ $row->reference }})
                    @endif
                </td>
                <td>{{ $row->branch_name ?? __('accounting.all_branches') }}</td>
                <td>{{ $row->description }}</td>
                <td style="text-align: right;">
                    {{ (float) $row->debit > 0 ? number_format((float) $row->debit, 2, '.', '') : '—' }}
                </td>
                <td style="text-align: right;">
                    {{ (float) $row->credit > 0 ? number_format((float) $row->credit, 2, '.', '') : '—' }}
                </td>
                <td style="text-align: right; font-weight: bold;">
                    {{ number_format((float) $row->running_balance, 2, '.', '') }}
                </td>
            </tr>
        @empty
            <tr>
                <td colspan="7" style="text-align: center; color: #777777; padding: 12px;">
                    {{ __('accounting.no_ledger_movements') }}
                </td>
            </tr>
        @endforelse
    </tbody>
    <tfoot>
        <tr>
            <th colspan="7"></th>
        </tr>
        <tr style="background-color: #e2e8f0; font-weight: bold;">
            <th colspan="4" style="text-align: right; font-weight: bold;">
                {{ __('accounting.closing_balance') }} ({{ strtoupper($data['selectedAccount']->normal_balance ?? 'DEBIT') }})
            </th>
            <th style="text-align: right; font-weight: bold;">
                {{ number_format((float) ($data['periodDebit'] ?? 0), 2, '.', '') }}
            </th>
            <th style="text-align: right; font-weight: bold;">
                {{ number_format((float) ($data['periodCredit'] ?? 0), 2, '.', '') }}
            </th>
            <th style="text-align: right; font-weight: bold;">
                {{ number_format((float) ($data['closingBalance'] ?? 0), 2, '.', '') }}
            </th>
        </tr>
    </tfoot>
</table>

