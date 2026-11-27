@extends('layouts.business')

@section('title', __('messages.add_customer'))

@section('content')

<div class="container-fluid">

    <!-- Header -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1">{{ __('messages.add_customer') }}</h4>
                <p class="text-muted mb-0 small">{{ __('messages.record_customer_desc') }}</p>
            </div>
            <a href="{{ route('tenant.customers.index') }}" class="btn btn-outline-dark btn-sm rounded-pill px-4">
                <i class="fas fa-arrow-left me-1"></i> {{ __('messages.back') }}
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-3">

                    <form action="{{ route('tenant.customers.store') }}" method="POST">
                        @csrf

                        <div class="row g-3">

                            <!-- Name -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">
                                    {{ __('messages.customer_name') }} <span class="text-danger">*</span>
                                </label>
                                <input type="text" name="name"
                                    class="form-control @error('name') is-invalid @enderror"
                                    value="{{ old('name') }}" required>
                                @error('name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Phone -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">
                                    {{ __('messages.customer_phone') }}
                                </label>
                                <input type="text" name="phone"
                                    class="form-control @error('phone') is-invalid @enderror"
                                    value="{{ old('phone') }}">
                                @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Email -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">
                                    {{ __('messages.customer_email') }}
                                </label>
                                <input type="email" name="email"
                                    class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email') }}">
                                @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Branch -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">
                                    {{ __('messages.branch') }} <span class="text-danger">*</span>
                                </label>
                                <select name="branch_id"
                                    class="form-select @error('branch_id') is-invalid @enderror" required>
                                    <option value="">{{ __('messages.select_branch') }}</option>
                                    @foreach($branches as $branch)
                                    <option value="{{ $branch->id }}"
                                        {{ old('branch_id') == $branch->id ? 'selected' : '' }}>
                                        {{ $branch->name }}
                                    </option>
                                    @endforeach
                                </select>
                                @error('branch_id')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Status -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">
                                    {{ __('messages.status') }} <span class="text-danger">*</span>
                                </label>
                                <select name="status"
                                    class="form-select @error('status') is-invalid @enderror" required>
                                    <option value="active"
                                        {{ old('status') == 'active' ? 'selected' : '' }}>
                                        {{ __('messages.active_status') }}
                                    </option>
                                    <option value="inactive"
                                        {{ old('status') == 'inactive' ? 'selected' : '' }}>
                                        {{ __('messages.inactive_status') }}
                                    </option>
                                </select>
                                @error('status')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Address -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">
                                    {{ __('messages.customer_address') }}
                                </label>
                                <textarea name="address"
                                    class="form-control @error('address') is-invalid @enderror"
                                    rows="2">{{ old('address') }}</textarea>
                                @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Button -->
                            <div class="col-12 text-end mt-3">
                                <button type="submit" class="btn btn-primary px-5 rounded-pill">
                                    {{ __('messages.save') }}
                                </button>
                            </div>

                        </div>
                    </form>

                </div>
            </div>
        </div>
    </div>

</div>

@endsection