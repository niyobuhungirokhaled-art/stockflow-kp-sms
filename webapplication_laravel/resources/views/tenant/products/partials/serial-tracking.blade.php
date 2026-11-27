@if(auth()->user()->business->supportsSerialTracking() || (isset($product) && $product->track_serials))
<div class="col-12 my-3">
    <input type="hidden" name="track_serials" value="0">
    <div class="form-check">
        <input type="checkbox" name="track_serials" value="1" id="track_serials" class="form-check-input" @checked(old('track_serials', $product->track_serials ?? false))>
        <label for="track_serials" class="form-check-label fw-semibold">{{ __('serial_tracking.enable') }}</label>
    </div>
    <p class="small text-muted mt-1 mb-2">{{ __('serial_tracking.help') }}</p>
    @error('track_serials')<div class="text-danger small">{{ $message }}</div>@enderror
    @unless(isset($product))
        <label for="opening_serial_entries" class="form-label small">{{ __('serial_tracking.entries') }} ({{ __('product_units.initial_stock') }})</label>
        <textarea id="opening_serial_entries" name="serial_entries" class="form-control" rows="3" placeholder="IMEI1, IMEI2">{{ old('serial_entries') }}</textarea>
        @error('serial_entries')<div class="text-danger small">{{ $message }}</div>@enderror
    @endunless
</div>
@endif
