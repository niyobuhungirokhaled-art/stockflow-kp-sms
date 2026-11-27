@extends('layouts.business')
@section('title', __('serial_tracking.setup'))
@section('content')
<div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3">
    <div><h4 class="mb-1">{{ __('serial_tracking.setup') }}</h4><span class="text-muted">{{ $product->name }} · {{ $product->sku }}</span></div>
    <a href="{{ route('tenant.inventory.index', ['branch_id' => $branchId]) }}" class="btn btn-sm btn-outline-secondary">{{ __('messages.back_to_inventory') }}</a>
</div>
<p class="small text-muted">{{ __('serial_tracking.setup_help') }}</p>
@if($errors->any())<div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>@endif
<form method="POST" action="{{ route('tenant.products.serial-setup.store', $product) }}">
    @csrf
    @forelse($batches as $batch)
        <div class="card mb-3">
            <div class="card-body">
                <div class="d-flex flex-wrap justify-content-between gap-2 mb-3">
                    <div><strong>{{ __('serial_tracking.batch') }} #{{ $batch->id }}</strong><span class="d-block small text-muted">{{ $batch->branch?->name }} · {{ $batch->purchase?->purchase_no ?? '—' }} · {{ $batch->purchase?->purchase_date?->format('d M Y') ?? $batch->created_at?->format('d M Y') }}</span></div>
                    <div class="text-end"><strong>{{ format_quantity((float) $batch->remaining_qty) }} {{ __('serial_tracking.devices_remaining') }}</strong><span class="d-block small text-muted">{{ __('messages.buy_price') }}: {{ number_format($batch->effective_buy_price, 2) }}</span></div>
                </div>
                <input type="hidden" name="batches[{{ $batch->id }}][expected_quantity]" value="{{ $batch->remaining_qty }}">
                <div class="small text-muted mb-3">{{ __('serial_tracking.table_help') }}</div>
                <div class="table-responsive">
                    <table class="table table-bordered align-middle mb-0">
                        <thead><tr>
                            <th>#</th><th>{{ __('serial_tracking.product_id') }}</th><th>{{ __('messages.product') }}</th>
                            <th>{{ __('serial_tracking.primary_identifier') }}</th><th>{{ __('serial_tracking.additional_identifiers') }}</th>
                        </tr></thead>
                        <tbody>
                            @for($deviceIndex = 0; $deviceIndex < (int) $batch->remaining_qty; $deviceIndex++)
                                <tr>
                                    <td>{{ $deviceIndex + 1 }}</td>
                                    <td class="text-nowrap">#{{ $product->id }}</td>
                                    <td class="text-nowrap">{{ $product->name }}</td>
                                    <td style="min-width: 220px;">
                                        <input type="text" name="batches[{{ $batch->id }}][devices][{{ $deviceIndex }}][identifier]" class="form-control form-control-sm" maxlength="100" required autocomplete="off"
                                            data-device-primary aria-label="{{ __('serial_tracking.primary_identifier') }} {{ $deviceIndex + 1 }}"
                                            value="{{ old('batches.'.$batch->id.'.devices.'.$deviceIndex.'.identifier') }}" placeholder="IMEI / SN / Device ID">
                                        @error('batches.'.$batch->id.'.devices.'.$deviceIndex.'.identifier')<div class="small text-danger">{{ $message }}</div>@enderror
                                    </td>
                                    <td style="min-width: 250px;">
                                        <input type="text" name="batches[{{ $batch->id }}][devices][{{ $deviceIndex }}][additional_identifiers]" class="form-control form-control-sm" maxlength="1000" autocomplete="off"
                                            aria-label="{{ __('serial_tracking.additional_identifiers') }} {{ $deviceIndex + 1 }}"
                                            value="{{ old('batches.'.$batch->id.'.devices.'.$deviceIndex.'.additional_identifiers') }}" placeholder="IMEI2, Serial, MAC...">
                                    </td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
                @error('batches.'.$batch->id.'.devices')<div class="small text-danger mt-2">{{ $message }}</div>@enderror
            </div>
        </div>
    @empty
        <div class="alert alert-info">{{ __('serial_tracking.no_remaining_batches') }}</div>
    @endforelse
    @if($batches->isNotEmpty())
        <button class="btn btn-primary" type="submit">{{ __('serial_tracking.save_setup') }}</button>
    @endif
</form>
@endsection

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const fields = Array.from(document.querySelectorAll('[data-device-primary]'));
        fields.forEach((field, index) => field.addEventListener('keydown', event => {
            if (event.key === 'Enter') {
                event.preventDefault();
                const next = fields[index + 1];
                if (next) next.focus();
            }
        }));
    });
</script>
@endpush
