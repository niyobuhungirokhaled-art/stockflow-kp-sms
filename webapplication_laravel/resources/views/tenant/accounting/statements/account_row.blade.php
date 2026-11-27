@php
    $amount = (float) $row->amount;
    $ledgerFilters = array_filter([
        'account_id' => $row->account->id,
        'branch_id' => $branchId,
        'from_date' => in_array($accountType, ['income', 'expense'], true) ? $fromDate : null,
        'to_date' => $toDate,
    ], fn ($value) => $value !== null);
@endphp
<tr class="statement-account statement-{{ $accountType }} {{ abs($amount) < 0.005 ? 'statement-zero' : '' }}">
    <td>
        @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewLedger(auth()->user()))<a class="statement-account-link" href="{{ route('tenant.accounting.ledger.index', $ledgerFilters) }}">
            <span class="statement-code">{{ $row->account->code }}</span>
            <span>{{ $row->account->name }}</span>
            <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
        </a>@endif
    </td>
    <td class="text-end statement-amount {{ $amount < 0 ? 'statement-negative' : '' }}">{{ number_format($amount, 2) }}</td>
</tr>
