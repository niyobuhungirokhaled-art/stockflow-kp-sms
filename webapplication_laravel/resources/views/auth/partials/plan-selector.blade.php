<div class="modern-input-group mb-4">
    <select name="plan_id" class="modern-input @error('plan_id') is-invalid @enderror" required>
        <option value="" disabled selected></option>
        @foreach($plans as $plan)
        <option value="{{ $plan->id }}">{{ $plan->name }} ({{ number_format($plan->price, 0) }}{{ $plan->price > 0 ? ' /mo' : '' }})</option>
        @endforeach
    </select>
    <label class="floating-label">{{ __('auth.plan_label') }}</label>
</div>