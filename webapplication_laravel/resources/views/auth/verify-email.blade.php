@extends('layouts.landing')

@section('content')
<main class="container py-5" style="max-width: 620px; min-height: 60vh;">
    <div class="card shadow-sm p-4 p-md-5 mt-4">
        <h1 class="h3 mb-3">Verify your email address</h1>
        <p>We sent a verification link to <strong>{{ auth()->user()->email }}</strong>. Open the link to continue to your account.</p>
        <p class="text-muted">Check your spam folder if you cannot find the email.</p>
        @if (session('status') === 'verification-link-sent')
            <div class="alert alert-success">A new verification link has been sent.</div>
        @endif
        @if (session('mail_error'))
            <div class="alert alert-danger">We could not send the email. Please try again or contact support.</div>
        @endif
        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit" class="btn btn-primary">Resend verification email</button>
        </form>
        <form method="POST" action="{{ route('logout') }}" class="mt-3">
            @csrf
            <button type="submit" class="btn btn-link p-0">Log out</button>
        </form>
    </div>
</main>
@endsection
