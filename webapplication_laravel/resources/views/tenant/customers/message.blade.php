@extends('layouts.business')

@section('title', __('customer_messages.title'))

@section('content')
<div class="mx-auto" style="max-width: 640px;">
    <a class="small text-decoration-none" href="{{ route('tenant.customers.index', ['branch_id' => $customer->branch_id]) }}"><i class="bi bi-arrow-left me-1" aria-hidden="true"></i>{{ __('messages.customers') }}</a>
    <h3 class="fw-bold mt-3 mb-1">{{ __('customer_messages.title') }}</h3>
    <p class="text-muted mb-4">{{ $customer->name }}</p>
    <div class="card shadow-sm">
        <div class="card-body p-4">
            @if($smsAvailable || $emailAvailable)
                <form method="POST" action="{{ route('tenant.customers.message.store', $customer) }}" id="customerMessageForm">
                    @csrf
                    <input type="hidden" name="token" value="{{ $token }}">
                    <div class="mb-3">
                        <label for="messageChannel" class="form-label">{{ __('customer_messages.channel') }}</label>
                        <select name="channel" id="messageChannel" class="form-select" required>
                            @if($smsAvailable)<option value="sms" @selected(old('channel', 'sms') === 'sms')>SMS — {{ $customer->phone }}</option>@endif
                            @if($emailAvailable)<option value="email" @selected(old('channel', $smsAvailable ? 'sms' : 'email') === 'email')>Email — {{ $customer->email }}</option>@endif
                        </select>
                        @error('channel')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <div class="mb-3">
                        <label for="customerMessage" class="form-label">{{ __('customer_messages.message') }}</label>
                        <textarea name="message" id="customerMessage" class="form-control" rows="6" maxlength="1600" required placeholder="{{ __('customer_messages.placeholder') }}">{{ old('message') }}</textarea>
                        @error('message')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        @error('token')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                    </div>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-send me-1" aria-hidden="true"></i>{{ __('customer_messages.send') }}</button>
                </form>
            @else
                <p class="text-muted">{{ __('customer_messages.no_contact') }}</p>
                <a class="btn btn-outline-primary" href="{{ route('tenant.customers.edit', $customer) }}">{{ __('messages.edit') }}</a>
            @endif
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
document.getElementById('customerMessageForm')?.addEventListener('submit', function () {
    this.querySelector('button[type="submit"]').disabled = true;
});
</script>
@endpush
