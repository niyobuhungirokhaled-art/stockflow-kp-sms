<section class="coa-panel ob-account-panel ob-{{ $groupType }}" aria-labelledby="ob-{{ $groupType }}-title">
    <div class="ob-heading">
        <div class="ob-heading-main">
            <div><h2 id="ob-{{ $groupType }}-title">{{ __('accounting.'.$groupType) }}</h2><p>{{ $hint }}</p></div>
        </div>
        <span class="ob-account-count">{{ __('accounting.account_count', ['count' => $tableAccounts->count()]) }}</span>
    </div>
    <table class="ob-table">
        <thead><tr><th scope="col">{{ __('accounting.account') }}</th><th scope="col">{{ __('accounting.opening_balance') }}<small>{{ $currency }}</small></th></tr></thead>
        <tbody>
            @forelse($tableAccounts as $account)
                @php
                    $isLiveInventory = $groupType === 'asset' && $account->code === '1150';
                    $isAutoTarget = $groupType === 'equity' && $equityBalancingAccount && $account->id === $equityBalancingAccount->id;
                    $existingVal = old("balances.{$account->id}", $existingAmounts[$account->id]['amount'] ?? '');
                    $suggestedVal = $suggestions['by_code'][$account->code] ?? null;
                    $side = $account->normal_balance ?: ($groupType === 'asset' ? 'debit' : 'credit');
                @endphp
                <tr class="{{ $isAutoTarget ? 'ob-auto-row' : '' }}">
                    <td>
                        <span class="ob-account-code">{{ $account->code }}</span>
                        <label class="ob-account-name" for="{{ $isAutoTarget ? 'ob-capital-display' : 'ob-amount-'.$account->id }}">{{ $account->name }}</label>
                        <div class="ob-account-meta">
                            <span class="ob-side">{{ __('accounting.'.$side) }}</span>
                            @if($isLiveInventory)<span class="ob-auto-badge">{{ __('inventory_reconciliation.from_inventory_page') }}</span>@endif
                            @if($isAutoTarget)<span class="ob-auto-badge">{{ __('accounting.auto_balanced') }}</span>@endif
                        </div>
                        @if($suggestedVal !== null && $suggestedVal > 0 && !$isAutoTarget && !$isLiveInventory)
                            <div class="ob-account-meta">{{ __('accounting.system_value') }}: {{ number_format($suggestedVal, 2) }} {{ $currency }}</div>
                        @endif
                    </td>
                    <td>
                        @if($isLiveInventory)
                            <input id="ob-amount-{{ $account->id }}" type="text" class="form-control fw-bold" value="{{ number_format($suggestions['inventory_value'], 2) }}" readonly aria-describedby="ob-inventory-note">
                            <small id="ob-inventory-note">{{ __('inventory_reconciliation.opening_live_note', ['opening' => number_format((float) ($existingAmounts[$account->id]['amount'] ?? 0), 2).' '.$currency]) }}</small>
                            <input type="hidden" class="ob-input" name="balances[{{ $account->id }}]" value="{{ number_format((float) ($existingAmounts[$account->id]['amount'] ?? 0), 2, '.', '') }}" data-side="{{ $side }}" data-type="{{ $groupType }}" data-code="{{ $account->code }}" @disabled(!$canManage)>
                        @elseif($isAutoTarget)
                            <input type="text" id="ob-capital-display" class="form-control fw-bold" value="{{ number_format((float)($existingVal ?: 0), 2) }}" readonly>
                        @else
                            <input id="ob-amount-{{ $account->id }}" type="text" inputmode="decimal" pattern="[0-9,]+([.][0-9]{1,2})?" name="balances[{{ $account->id }}]" value="{{ $existingVal !== '' && (float)$existingVal > 0 ? number_format((float)$existingVal, 2, '.', ',') : '' }}" class="form-control ob-input" data-side="{{ $side }}" data-type="{{ $groupType }}" data-code="{{ $account->code }}" data-suggested="{{ $suggestedVal ?? '' }}" placeholder="0.00" @disabled(!$canManage)>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="2"><div class="ob-table-empty">{{ __('accounting.ob_no_accounts') }}</div></td></tr>
            @endforelse
        </tbody>
    </table>
</section>
