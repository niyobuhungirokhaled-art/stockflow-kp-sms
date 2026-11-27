@extends('layouts.business')

@section('title', 'Edit Guest Profile')

@section('content')

<div class="container-fluid">

    <!-- Header -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-3 d-flex justify-content-between align-items-center">
            <div>
                <h4 class="mb-1">Edit Guest Profile: {{ $guest->full_name }}</h4>
                <p class="text-muted mb-0 small">Update guest details, ID verification, and notes.</p>
            </div>
            <a href="{{ route('tenant.guests.index') }}" class="btn btn-outline-dark btn-sm rounded-pill px-4">
                <i class="bi bi-arrow-left me-1"></i> Back
            </a>
        </div>
    </div>

    <!-- Form -->
    <div class="row">
        <div class="col-12">
            <div class="card border-0 shadow-sm">
                <div class="card-body p-4">

                    <form action="{{ route('tenant.guests.update', $guest->id) }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">

                            <!-- Full Name -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Full Name <span class="text-danger">*</span></label>
                                <input type="text" name="full_name" class="form-control @error('full_name') is-invalid @enderror" value="{{ old('full_name', $guest->full_name) }}" required placeholder="e.g. John Doe">
                                @error('full_name')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Phone -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Phone Number <span class="text-danger">*</span></label>
                                <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $guest->phone) }}" required placeholder="e.g. +255 712 345 678">
                                @error('phone')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Email -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Email Address</label>
                                <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $guest->email) }}" placeholder="e.g. guest@example.com">
                                @error('email')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Gender -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Gender</label>
                                <select name="gender" class="form-select @error('gender') is-invalid @enderror">
                                    <option value="">Select Gender</option>
                                    <option value="male" {{ old('gender', $guest->gender) == 'male' ? 'selected' : '' }}>Male</option>
                                    <option value="female" {{ old('gender', $guest->gender) == 'female' ? 'selected' : '' }}>Female</option>
                                    <option value="other" {{ old('gender', $guest->gender) == 'other' ? 'selected' : '' }}>Other</option>
                                </select>
                                @error('gender')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Nationality -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Nationality</label>
                                <input type="text" name="nationality" class="form-control @error('nationality') is-invalid @enderror" value="{{ old('nationality', $guest->nationality) }}" placeholder="e.g. Tanzanian">
                                @error('nationality')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- ID Type -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Identity ID Type</label>
                                <select name="id_type" class="form-select @error('id_type') is-invalid @enderror">
                                    <option value="">Select ID Type</option>
                                    <option value="national_id" {{ old('id_type', $guest->id_type) == 'national_id' ? 'selected' : '' }}>National ID / NIDA</option>
                                    <option value="passport" {{ old('id_type', $guest->id_type) == 'passport' ? 'selected' : '' }}>Passport</option>
                                    <option value="driving_license" {{ old('id_type', $guest->id_type) == 'driving_license' ? 'selected' : '' }}>Driving License</option>
                                </select>
                                @error('id_type')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- ID Number -->
                            <div class="col-md-4">
                                <label class="form-label small text-muted text-uppercase fw-bold">Identity ID Number</label>
                                <input type="text" name="id_number" class="form-control @error('id_number') is-invalid @enderror" value="{{ old('id_number', $guest->id_number) }}" placeholder="e.g. 19900101-xxxxx-xxxxx-xx">
                                @error('id_number')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Address -->
                            <div class="col-md-8">
                                <label class="form-label small text-muted text-uppercase fw-bold">Home Address</label>
                                <input type="text" name="address" class="form-control @error('address') is-invalid @enderror" value="{{ old('address', $guest->address) }}" placeholder="e.g. Dar es Salaam, Tanzania">
                                @error('address')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Notes -->
                            <div class="col-md-12">
                                <label class="form-label small text-muted text-uppercase fw-bold">Notes / Extra Info</label>
                                <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="3" placeholder="Enter guest details, dietary requests, allergies, etc.">{{ old('notes', $guest->notes) }}</textarea>
                                @error('notes')
                                <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <!-- Button -->
                            <div class="col-12 text-end mt-4">
                                <button type="submit" class="btn btn-primary px-5 rounded-pill" style="background-color: #1264f4; border-color: #1264f4;">
                                    Update Guest Profile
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
