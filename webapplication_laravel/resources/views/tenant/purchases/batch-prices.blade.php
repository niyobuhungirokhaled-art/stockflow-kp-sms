@extends('layouts.business')
@section('title', __('batch_prices.title'))

@section('content')
<div class="d-flex justify-content-between align-items-center gap-3 mb-3">
    <h4 class="mb-0">{{ __('batch_prices.title') }}</h4>
    <div class="d-flex flex-wrap gap-2">
        @if($search !== '' || $changedOnly)
        <a href="{{ route('tenant.purchases.batch-prices.pdf', ['q' => $search, 'branch_id' => $branchId ?? '', 'view' => $changedOnly ? 'changed' : 'search']) }}" class="btn btn-outline-danger">
            <i class="bi bi-file-earmark-pdf"></i> {{ __('batch_prices.download_pdf') }}
        </a>
        @endif
    <a href="{{ route('tenant.purchases.index') }}" class="btn btn-outline-secondary">{{ __('batch_prices.back') }}</a>
    </div>
</div>
<p class="text-muted">{{ __('batch_prices.help') }}</p>
@if($errors->any())
    <div class="alert alert-danger" role="alert">
        @foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach
    </div>
@endif
<nav class="nav nav-pills gap-2 mb-3" aria-label="{{ __('batch_prices.title') }}">
    <a href="{{ route('tenant.purchases.batch-prices.index', ['branch_id' => $branchId ?? '', 'view' => 'search']) }}" class="nav-link {{ !$changedOnly ? 'active' : '' }}" @if(!$changedOnly) aria-current="page" @endif>{{ __('batch_prices.search_products') }}</a>
    <a href="{{ route('tenant.purchases.batch-prices.index', ['branch_id' => $branchId ?? '', 'view' => 'changed']) }}" class="nav-link {{ $changedOnly ? 'active' : '' }}" @if($changedOnly) aria-current="page" @endif>{{ __('batch_prices.changed_products') }}</a>
</nav>
@if($changedOnly)<p class="text-muted small">{{ __('batch_prices.changed_help') }}</p>@endif
<div class="card border-0 shadow-sm mb-4"><div class="card-body">
    <form method="GET" action="{{ route('tenant.purchases.batch-prices.index') }}" class="row g-3 align-items-end">
        <input type="hidden" name="view" value="{{ $changedOnly ? 'changed' : 'search' }}">
        <div class="col-md-7">
            <label for="batch-search" class="form-label">{{ __('batch_prices.search') }}</label>
            <input id="batch-search" name="q" value="{{ $search }}" maxlength="150" class="form-control" @required(!$changedOnly) autofocus>
        </div>
        @if(auth()->user()->isBusinessOwner() || !auth()->user()->branch_id)
        <div class="col-md-3">
            <label for="batch-branch" class="form-label">{{ __('batch_prices.branch') }}</label>
            <select id="batch-branch" name="branch_id" class="form-select">
                <option value="">{{ __('batch_prices.all_branches') }}</option>
                @foreach($branches as $branch)
                    <option value="{{ $branch->id }}" @selected($branchId == $branch->id)>{{ $branch->name }}</option>
                @endforeach
            </select>
        </div>
        @endif
        <div class="col-md-2"><button class="btn btn-primary w-100">{{ __('batch_prices.find') }}</button></div>
    </form>
</div></div>
<div class="card border-0 shadow-sm"><div class="table-responsive">
    <table class="table align-middle mb-0">
        <thead><tr>
            <th>{{ __('batch_prices.product') }}</th>
            <th>{{ __('batch_prices.batch') }}</th>
            <th>{{ __('batch_prices.supplier') }}</th>
            <th>{{ __('batch_prices.received_date') }}</th>
            <th>{{ __('batch_prices.entered_by') }}</th>
            <th>{{ __('batch_prices.branch') }}</th>
            <th>{{ __('batch_prices.remaining') }}</th>
            <th>{{ __('batch_prices.price') }}</th>
            <th>{{ __('batch_prices.total_cost') }}</th>
            <th>{{ __('batch_prices.actions') }}</th>
        </tr></thead>
        <tbody>
        @forelse($batches as $batch)
            @php($unitName = $batch->product?->unit?->short_name ?: $batch->product?->unit?->name)
            <tr>
                <td><strong>{{ $batch->product?->name }}</strong><div class="small text-muted">{{ $batch->product?->barcode }}</div></td>
                <td>#{{ $batch->id }} · {{ $batch->purchase?->purchase_no ?: __('batch_prices.opening') }}
                </td>
                <td>{{ $batch->purchase?->supplier?->name ?: __('batch_prices.not_recorded') }}</td>
                <td class="text-nowrap">{{ $batch->purchase?->purchase_date?->format('d/m/Y') ?: __('batch_prices.not_recorded') }}</td>
                <td>
                    <strong>{{ $batch->purchase?->creator?->name ?: __('batch_prices.not_recorded') }}</strong>
                    <div class="small text-muted">
                        {{ __('batch_prices.entered_at') }}:
                        {{ ($batch->purchase?->created_at ?? $batch->created_at)?->format('d/m/Y H:i') ?: __('batch_prices.not_recorded') }}
                    </div>
                </td>
                <td>{{ $batch->branch?->name }}</td>
                <td style="min-width: 210px">
                    {{ number_format($batch->remaining_qty, 3) }} {{ $unitName }}
                    @if($latestStockChange = $batch->stockAdjustments->first())
                        <div class="small text-muted mt-2">{{ __('batch_prices.stock_note', ['old' => format_quantity($latestStockChange->old_quantity) . ' ' . $unitName, 'new' => format_quantity($latestStockChange->new_quantity) . ' ' . $unitName]) }}</div>
                        <div class="small mt-1 text-break"><strong>{{ __('batch_prices.reason') }}:</strong> {{ $latestStockChange->reason }}</div>
                    @endif
                </td>
                <td>{{ rtrim(rtrim(number_format($batch->effective_buy_price, 6, '.', ','), '0'), '.') }} {{ business_setting('currency', 'TZS') }} / {{ $unitName }}
                    <div class="small text-muted">{{ __('batch_prices.invoice_price') }}: {{ rtrim(rtrim(number_format($batch->buy_price, 6, '.', ','), '0'), '.') }}</div>
                    @if($latestChange = $batch->priceAdjustments->first())
                        <div class="small text-info mt-2" role="note">
                            {{ __('batch_prices.change_note', [
                                'old' => rtrim(rtrim(number_format($latestChange->old_price, 6, '.', ','), '0'), '.') . ' ' . business_setting('currency', 'TZS'),
                                'new' => rtrim(rtrim(number_format($latestChange->new_price, 6, '.', ','), '0'), '.') . ' ' . business_setting('currency', 'TZS'),
                            ]) }}
                        </div>
                    @endif
                </td>
                <td style="min-width: 200px">
                    <strong>{{ number_format($batch->subtotal, 2) }} {{ business_setting('currency', 'TZS') }}</strong>
                    <div class="small text-muted">{{ __('batch_prices.original_quantity') }}: {{ format_quantity($batch->quantity) }} {{ $unitName }}</div>
                    <div class="small mt-2">{{ __('batch_prices.remaining_value') }}: <strong>{{ number_format($batch->remaining_qty * $batch->effective_buy_price, 2) }} {{ business_setting('currency', 'TZS') }}</strong></div>
                </td>
                <td style="min-width: 240px">
                    @if($batch->remaining_qty > 0)
                    <details @if((int) old('batch_id') === $batch->id && old('adjustment_type') !== 'stock' && $errors->any()) open @endif>
                        <summary class="text-primary">{{ __('batch_prices.edit') }}</summary>
                        <form method="POST" action="{{ route('tenant.purchases.batch-prices.update', $batch->id) }}" class="mt-2">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="batch_id" value="{{ $batch->id }}">
                            <input type="hidden" name="q" value="{{ $search }}">
                            <input type="hidden" name="view" value="{{ $changedOnly ? 'changed' : 'search' }}">
                            <input type="hidden" name="branch_id" value="{{ $branchId }}">
                            <input type="hidden" name="expected_price" value="{{ number_format($batch->effective_buy_price, 6, '.', '') }}">
                            <label for="price-{{ $batch->id }}" class="form-label small">{{ __('batch_prices.new_price') }} ({{ $unitName }})</label>
                            <input id="price-{{ $batch->id }}" name="new_price" type="number" min="0" max="999999999999.999999" step="0.000001" value="{{ (int) old('batch_id') === $batch->id ? old('new_price', $batch->effective_buy_price) : $batch->effective_buy_price }}" class="form-control form-control-sm mb-2" required>
                            <label for="reason-{{ $batch->id }}" class="form-label small">{{ __('batch_prices.reason') }}</label>
                            <textarea id="reason-{{ $batch->id }}" name="reason" maxlength="1000" class="form-control form-control-sm mb-2" required>{{ (int) old('batch_id') === $batch->id ? old('reason') : '' }}</textarea>
                            <button class="btn btn-primary btn-sm">{{ __('batch_prices.save') }}</button>
                        </form>
                    </details>
                    @else
                        <span class="badge bg-secondary">{{ __('batch_prices.no_remaining_stock') }}</span>
                    @endif
                    @if($batch->product?->tracksInventory())
                    <details class="mt-2" @if((int) old('batch_id') === $batch->id && old('adjustment_type') === 'stock' && $errors->any()) open @endif>
                        <summary class="text-primary">{{ __('batch_prices.edit_stock') }}</summary>
                        <p class="small text-muted mt-2">{{ __('batch_prices.stock_help') }}</p>
                        <form method="POST" action="{{ route('tenant.purchases.batch-prices.stock', $batch->id) }}">
                            @csrf
                            @method('PATCH')
                            <input type="hidden" name="adjustment_type" value="stock">
                            <input type="hidden" name="batch_id" value="{{ $batch->id }}">
                            <input type="hidden" name="q" value="{{ $search }}">
                            <input type="hidden" name="view" value="{{ $changedOnly ? 'changed' : 'search' }}">
                            <input type="hidden" name="branch_id" value="{{ $branchId }}">
                            <input type="hidden" name="expected_quantity" value="{{ number_format($batch->remaining_qty, 3, '.', '') }}">
                            <input type="hidden" name="expected_stock_price" value="{{ number_format($batch->effective_buy_price, 6, '.', '') }}">
                            <label for="stock-{{ $batch->id }}" class="form-label small">{{ __('batch_prices.new_quantity') }} ({{ $unitName }})</label>
                            <input id="stock-{{ $batch->id }}" name="new_quantity" type="number" min="0" max="999999999.999" step="{{ $batch->product->acceptsDecimalQuantity() ? '0.001' : '1' }}" value="{{ (int) old('batch_id') === $batch->id && old('adjustment_type') === 'stock' ? old('new_quantity', $batch->remaining_qty) : $batch->remaining_qty }}" class="form-control form-control-sm mb-2" required>
                            <label for="stock-reason-type-{{ $batch->id }}" class="form-label small">{{ __('batch_prices.reason_type') }}</label>
                            <select id="stock-reason-type-{{ $batch->id }}" name="stock_reason_type" class="form-select form-select-sm mb-2" required>
                                <option value="">{{ __('batch_prices.choose_reason_type') }}</option>
                                @foreach(\App\Models\BatchStockAdjustment::REASON_TYPES as $reasonType => $reasonLabel)
                                    <option value="{{ $reasonType }}" @selected((int) old('batch_id') === $batch->id && old('adjustment_type') === 'stock' && old('stock_reason_type') === $reasonType)>{{ __('batch_prices.reason_types.'.$reasonType) }}</option>
                                @endforeach
                            </select>
                            <div class="form-text small mb-2">{{ __('batch_prices.loss_reason_help') }}</div>
                            <label for="stock-reason-{{ $batch->id }}" class="form-label small">{{ __('batch_prices.reason') }}</label>
                            <textarea id="stock-reason-{{ $batch->id }}" name="stock_reason" maxlength="1000" class="form-control form-control-sm mb-2" required>{{ (int) old('batch_id') === $batch->id && old('adjustment_type') === 'stock' ? old('stock_reason') : '' }}</textarea>
                            <button class="btn btn-primary btn-sm">{{ __('batch_prices.stock_save') }}</button>
                        </form>
                    </details>
                    @endif
                    @if($batch->stockAdjustments->isNotEmpty())
                    <details class="mt-2" @if($errors->any() && $batch->stockAdjustments->contains('id', (int) old('reason_adjustment_id'))) open @endif>
                        <summary class="small">{{ __('batch_prices.stock_history') }}</summary>
                        @foreach($batch->stockAdjustments as $change)
                            <div class="small border-top py-2">
                                <strong>{{ __('batch_prices.stock_note', ['old' => format_quantity($change->old_quantity) . ' ' . $unitName, 'new' => format_quantity($change->new_quantity) . ' ' . $unitName]) }}</strong>
                                <div>{{ $change->created_at->format('d/m/Y H:i') }} · {{ $change->creator?->name }}</div>
                                <div>{{ $change->reason }}</div>
                                @include('tenant.purchases.partials.edit-stock-reason')
                            </div>
                        @endforeach
                    </details>
                    @endif
                    @if($batch->priceAdjustments->isNotEmpty())
                    <details class="mt-2">
                        <summary class="small">{{ __('batch_prices.history') }}</summary>
                        @foreach($batch->priceAdjustments as $change)
                            <div class="small border-top py-2">
                                <strong>{{ __('batch_prices.change_note', [
                                    'old' => rtrim(rtrim(number_format($change->old_price, 6, '.', ','), '0'), '.') . ' ' . business_setting('currency', 'TZS'),
                                    'new' => rtrim(rtrim(number_format($change->new_price, 6, '.', ','), '0'), '.') . ' ' . business_setting('currency', 'TZS'),
                                ]) }}</strong>
                                <div>{{ $change->created_at->format('d/m/Y H:i') }} · {{ $change->creator?->name }}</div>
                                <div>{{ __('batch_prices.remaining') }}: {{ $change->remaining_qty }} {{ $unitName }}</div>
                                <div>{{ $change->reason }}</div>
                            </div>
                        @endforeach
                    </details>
                    @endif
                </td>
            </tr>
        @empty
            @if($productsWithoutBatches->isEmpty())
            <tr><td colspan="10" class="text-center text-muted py-5">{{ __($changedOnly ? 'batch_prices.changed_empty' : ($search === '' ? 'batch_prices.start' : 'batch_prices.empty')) }}</td></tr>
            @endif
        @endforelse
        @foreach($productsWithoutBatches as $product)
            <tr>
                <td><strong>{{ $product->name }}</strong><div class="small text-muted">{{ $product->barcode }}</div></td>
                <td colspan="5" class="text-muted">{{ __('batch_prices.no_batch') }}</td>
                <td>{{ number_format($product->available_stock ?? 0, 3) }} {{ $product->unit?->short_name ?: $product->unit?->name }}</td>
                <td>{{ number_format($product->buy_price, 2) }} {{ business_setting('currency', 'TZS') }}</td>
                <td>—</td>
                <td><a href="{{ route('tenant.inventory.history', ['product' => $product->id, 'branch_id' => $branchId ?? $product->branch_id]) }}" class="btn btn-sm btn-outline-primary">{{ __('messages.history') }}</a></td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div></div>
<div class="mt-3">{{ $batches->links() }}</div>
@if($productsWithoutBatches instanceof \Illuminate\Contracts\Pagination\Paginator)
<div class="mt-3">{{ $productsWithoutBatches->links() }}</div>
@endif
@endsection
