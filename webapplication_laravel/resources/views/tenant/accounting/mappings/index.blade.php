@extends('layouts.business')
@section('title', __('accounting.account_mappings'))
@include('tenant.accounting.mappings.styles')

@section('content')
<div class="coa-page" id="mapping-page">
    <header class="coa-header">
        <div>
            <h1>{{ __('accounting.account_mappings') }}</h1>
            <p>{{ __('accounting.account_mappings_intro') }}</p>
        </div>
        <div class="fy-actions">
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canView(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.accounts.index') }}">
                <i class="bi bi-diagram-3" aria-hidden="true"></i>{{ __('accounting.chart') }}
            </a>@endif
            @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canViewJournals(auth()->user()))<a class="coa-button" href="{{ route('tenant.accounting.journals.index') }}">
                <i class="bi bi-journal-bookmark" aria-hidden="true"></i>{{ __('accounting.journals') }}
            </a>@endif
        </div>
    </header>

    @if(session('success'))
        <div class="alert alert-success mb-3" role="status">{{ session('success') }}</div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger mb-3" role="alert">
            <ul class="mb-0 ps-3">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <section class="coa-panel p-3 mb-3">
        @if($branches->count() > 1)
            <form method="GET" action="{{ route('tenant.accounting.mappings.index') }}">
                <label for="mapping-branch" class="form-label">{{ __('accounting.branch') }}</label>
                <div class="d-flex gap-2">
                    <select id="mapping-branch" name="branch_id" class="form-select">
                        @if(auth()->user()->isBusinessOwner())<option value="">{{ __('accounting.mapping_business_defaults') }}</option>@endif
                        @foreach($branches as $branch)
                            <option value="{{ $branch->id }}" @selected((int) $branchId === (int) $branch->id)>{{ $branch->name }}</option>
                        @endforeach
                    </select>
                    <button class="coa-button" type="submit">{{ __('accounting.journal_filter') }}</button>
                </div>
            </form>
        @else
            <strong>{{ $branches->first()?->name }}</strong>
        @endif
        <p class="mapping-hint mt-2 mb-0">{{ __('accounting.mapping_branch_hint') }}</p>
    </section>

    <form method="POST" action="{{ route('tenant.accounting.mappings.update') }}">
        @csrf
        <input type="hidden" name="branch_id" value="{{ $branchId }}">
        <section class="coa-panel" aria-label="{{ __('accounting.sales_and_payment_mappings') }}">
            <table class="mapping-table">
                <thead>
                    <tr>
                        <th scope="col">{{ __('accounting.transaction_channel') }}</th>
                        <th scope="col">{{ __('accounting.mapped_ledger_account') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($definitions as $key => $def)
                        @php
                            $selectedAccount = $resolved[$key] ?? null;
                            $eligibleAccounts = $postingAccounts->filter(fn ($a) => in_array($a->type, $def['allowed_types'], true));
                        @endphp
                        <tr>
                            <td>
                                <label class="mapping-label" for="mapping-{{ $key }}">{{ __('accounting.'.$def['label_key']) }}</label>
                                <p class="mapping-hint" id="mapping-{{ $key }}-hint">{{ __('accounting.'.$def['hint_key']) }}</p>
                            </td>
                            <td>
                                <select
                                    id="mapping-{{ $key }}"
                                    aria-describedby="mapping-{{ $key }}-hint"
                                    name="mappings[{{ $key }}]"
                                    class="form-select"
                                    required
                                    @disabled(!$canManage)
                                >
                                    @if($def['requires_explicit'] ?? false)
                                        <option value="" disabled @selected(!old("mappings.{$key}") && ! $selectedAccount)>
                                            {{ __('accounting.mapping_choose_account') }}
                                        </option>
                                    @endif
                                    @foreach($eligibleAccounts as $acc)
                                        <option value="{{ $acc->id }}" @selected((int) old("mappings.{$key}", $selectedAccount?->id) === (int) $acc->id)>
                                            {{ $acc->code }} — {{ $acc->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </section>

        @if($canManage)
            <div class="mapping-actions">
                @if(app(\App\Services\Tenant\Accounting\AccountingAccess::class)->canView(auth()->user()))<a href="{{ route('tenant.accounting.accounts.index') }}" class="coa-button">{{ __('accounting.cancel') }}</a>@endif
                <button type="submit" class="coa-button coa-button-primary">
                    <i class="bi bi-check2-circle" aria-hidden="true"></i>{{ __('accounting.save_mappings') }}
                </button>
            </div>
        @endif
    </form>
</div>
@endsection
