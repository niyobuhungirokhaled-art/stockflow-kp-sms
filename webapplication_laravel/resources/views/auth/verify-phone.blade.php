@extends('layouts.landing')

@section('content')
<main class="container py-5" style="max-width: 620px; min-height: 60vh;">
    <div class="card shadow-sm p-4 p-md-5 mt-4">
        <h1 class="h3 mb-3">Verify your phone number</h1>
        <p>Request a verification code by SMS for <strong>{{ auth()->user()->phone }}</strong>, then enter it below.</p>
        @if (session('status')) <div class="alert alert-success">{{ session('status') }}</div> @endif
        @error('code') <div class="alert alert-danger">{{ $message }}</div> @enderror
        <form method="POST" action="{{ route('phone-verification.send') }}" class="mb-3">
            @csrf
            <button type="submit" class="btn btn-outline-primary">Send or resend SMS code</button>
        </form>
        <form method="POST" action="{{ route('phone-verification.verify') }}">
            @csrf
            <label for="code" class="form-label">Six-digit code</label>
            <input id="code" name="code" class="form-control mb-3" inputmode="numeric" autocomplete="one-time-code" pattern="[0-9]{6}" maxlength="6" required>
            <button type="submit" class="btn btn-primary">Verify phone number</button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="btn btn-link p-0">Log out</button>
        </form>
    </div>
</main>
@endsection
