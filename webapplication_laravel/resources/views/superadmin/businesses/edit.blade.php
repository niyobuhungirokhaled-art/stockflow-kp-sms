@extends('layouts.superadmin')

@section('title', 'Edit Business')

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card">
            <div class="card-header d-flex justify-content-between">
                <div class="header-title">
                    <h4 class="card-title">Edit Business: {{ $business->name }}</h4>
                </div>
                <a href="{{ route('superadmin.businesses') }}" class="btn btn-sm btn-primary">Back to List</a>
            </div>
            <div class="card-body">
                @if(session('success'))
                    <div class="alert alert-success" role="status">{{ session('success') }}</div>
                @endif
                <form action="{{ route('superadmin.businesses.update', $business->id) }}" method="POST">
                    @csrf
                    @method('PUT')
                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Business Name</label>
                            <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $business->name) }}" required>
                            @error('name') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Business Code</label>
                            <input type="text" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $business->code) }}" required>
                            @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Email</label>
                            <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $business->email) }}" required>
                            @error('email') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Phone</label>
                            <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $business->phone) }}">
                            @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-12 mb-3">
                            <label class="form-label">Address</label>
                            <textarea name="address" class="form-control @error('address') is-invalid @enderror" rows="3">{{ old('address', $business->address) }}</textarea>
                            @error('address') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">SaaS Plan</label>
                            <select name="plan_id" class="form-select @error('plan_id') is-invalid @enderror" required>
                                <option value="">Select Plan</option>
                                @foreach($plans as $plan)
                                <option value="{{ $plan->id }}" {{ old('plan_id', $business->plan_id) == $plan->id ? 'selected' : '' }}>
                                    {{ $plan->name }} (TSH {{ number_format($plan->price) }})
                                </option>
                                @endforeach
                            </select>
                            @error('plan_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label">Status</label>
                            <select name="status" class="form-select @error('status') is-invalid @enderror" required>
                                <option value="active" {{ old('status', $business->status) == 'active' ? 'selected' : '' }}>Active</option>
                                <option value="suspended" {{ old('status', $business->status) == 'suspended' ? 'selected' : '' }}>Suspended</option>
                            </select>
                            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="mt-4">
                        <button type="submit" class="btn btn-primary">Update Business</button>
                    </div>
                </form>
                <hr class="my-4">
                <h5>Business owner password</h5>
                @if($business->owner)
                    <p>Set a new password for {{ $business->owner->name }} ({{ $business->owner->email }}).</p>
                    <form action="{{ route('superadmin.businesses.owner-password', $business->id) }}" method="POST">
                        @csrf
                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="owner_password" class="form-label">New password</label>
                                <input id="owner_password" type="password" name="owner_password" class="form-control @error('owner_password') is-invalid @enderror" minlength="8" autocomplete="new-password" required>
                                @error('owner_password') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="owner_password_confirmation" class="form-label">Confirm password</label>
                                <input id="owner_password_confirmation" type="password" name="owner_password_confirmation" class="form-control" minlength="8" autocomplete="new-password" required>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-outline-primary">Set owner password</button>
                    </form>
                @else
                    <p>No business owner account is linked to this business.</p>
                @endif
                <hr class="my-4">
                <h5>Phone verification</h5>
                <p>{{ $pendingPhoneVerificationCount }} user(s) are waiting for phone verification. Bypassing lets them continue without verifying their phone number.</p>
                <form action="{{ route('superadmin.businesses.bypass-phone-verification', $business->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning" {{ $pendingPhoneVerificationCount === 0 ? 'disabled' : '' }}>Bypass phone verification</button>
                </form>
                <hr class="my-4">
                <h5>Email verification</h5>
                <p>{{ $pendingEmailVerificationCount }} user(s) are waiting for email verification. Bypassing lets them sign in without verifying their email address.</p>
                <form action="{{ route('superadmin.businesses.bypass-email-verification', $business->id) }}" method="POST">
                    @csrf
                    <button type="submit" class="btn btn-outline-warning" {{ $pendingEmailVerificationCount === 0 ? 'disabled' : '' }}>Bypass email verification</button>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
