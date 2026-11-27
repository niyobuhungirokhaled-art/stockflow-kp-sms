@extends('layouts.business')

@section('title', __('messages.my_profile') ?? 'My Profile & Login Credentials')

@section('content')
<div class="container-fluid px-3 px-md-4 py-3">

    <!-- Page Header -->
    <div class="d-flex align-items-center justify-content-between mb-4 flex-wrap gap-3">
        <div>
            <h3 class="fw-bold mb-1 text-dark" style="font-size: 24px; letter-spacing: -0.5px;">
                <i class="bi bi-person-badge text-primary me-2"></i>{{ __('messages.my_profile') ?? 'My Profile & Login Credentials' }}
            </h3>
            <p class="text-muted mb-0 small">
                {{ __('messages.update_credentials_desc') ?? 'Manage your account details, login email address, phone number, and change your password.' }}
            </p>
        </div>
    </div>

    <!-- Alert Notifications -->
    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4 d-flex align-items-center gap-2" role="alert" style="background-color: #e8faf5; color: #08a66c;">
            <i class="bi bi-check-circle-fill fs-5"></i>
            <div>{{ session('success') }}</div>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    @if($errors->any())
        <div class="alert alert-danger alert-dismissible fade show rounded-4 border-0 shadow-sm mb-4" role="alert" style="background-color: #fdf2f2; color: #ef3340;">
            <div class="d-flex align-items-center gap-2 mb-1 fw-bold">
                <i class="bi bi-exclamation-triangle-fill fs-5"></i>
                <span>Please fix the following errors:</span>
            </div>
            <ul class="mb-0 ps-4 small">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4">
        <!-- Main Form Column -->
        <div class="col-lg-8">
            <!-- Profile Information & Login Credentials Card -->
            <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: #fff; border: 1px solid #f0f2f5 !important;">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 16px;">
                        <i class="bi bi-person-lines-fill text-primary"></i> {{ __('messages.personal_info') ?? 'Personal Details & Login Info' }}
                    </h5>
                    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-1 small fw-semibold">Login Credentials</span>
                </div>
                <div class="card-body p-4">
                    @php
                        $updateUrl = route('tenant.profile.update');
                    @endphp
                    <form action="{{ $updateUrl }}" method="POST" enctype="multipart/form-data">
                        @csrf
                        @method('PUT')

                        <!-- Profile Photo Section -->
                        <div class="d-flex align-items-center gap-4 mb-4 pb-3 border-bottom flex-wrap">
                            <div class="position-relative">
                                <img id="profileAvatarPreview" 
                                     src="{{ $user->avatar_url }}" 
                                     alt="{{ $user->name }}" 
                                     class="rounded-circle border shadow-sm object-fit-cover" 
                                     style="width: 90px; height: 90px; border: 3px solid #1264f4 !important;">
                            </div>
                            <div class="flex-grow-1">
                                <label for="profile_image" class="form-label fw-bold text-dark mb-1" style="font-size: 13.5px;">
                                    <i class="bi bi-camera me-1 text-primary"></i> Profile Photo
                                </label>
                                <input type="file" name="profile_image" id="profile_image" class="form-control form-control-sm rounded-pill" accept="image/*" onchange="previewProfilePhoto(this)">
                                <div class="form-text small text-muted">Allowed formats: JPG, PNG, WEBP, GIF (Max: 2MB).</div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <!-- Full Name -->
                            <div class="col-md-6">
                                <label for="name" class="form-label fw-bold text-dark small">{{ __('messages.name') ?? 'Full Name' }} <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-person text-muted"></i></span>
                                    <input type="text" name="name" id="name" class="form-control border-start-0" value="{{ old('name', $user->name) }}" required placeholder="Enter full name">
                                </div>
                            </div>

                            <!-- Login Email Address -->
                            <div class="col-md-6">
                                <label for="email" class="form-label fw-bold text-dark small">{{ __('messages.login_email') ?? 'Login Email Address' }} <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-envelope text-primary"></i></span>
                                    <input type="email" name="email" id="email" class="form-control border-start-0 fw-semibold" value="{{ old('email', $user->email) }}" required placeholder="user@example.com">
                                </div>
                                <div class="form-text small text-muted">Used to sign in to your account.</div>
                            </div>

                            <!-- Phone Number -->
                            <div class="col-md-6">
                                <label for="phone" class="form-label fw-bold text-dark small">{{ __('messages.phone_number') ?? 'Phone Number' }}</label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-telephone text-muted"></i></span>
                                    <input type="text" name="phone" id="phone" class="form-control border-start-0" value="{{ old('phone', $user->phone) }}" placeholder="+255 700 000 000">
                                </div>
                            </div>

                            <!-- Account Role (Disabled) -->
                            <div class="col-md-6">
                                <label class="form-label fw-bold text-dark small">Account Role</label>
                                <input type="text" class="form-control form-control-sm bg-light" value="{{ ucfirst(str_replace('_', ' ', $user->role)) }}" disabled readonly>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top text-end">
                            <button type="submit" class="btn btn-primary rounded-pill px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2" style="background-color: #1264f4; border-color: #1264f4; font-size: 13.5px;">
                                <i class="bi bi-check-circle"></i> Save Profile Changes
                            </button>
                        </div>
                    </form>
                </div>
            </div>

            <!-- Security & Password Credentials Card -->
            <div class="card border-0 shadow-sm rounded-4" style="background: #fff; border: 1px solid #f0f2f5 !important;">
                <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
                    <h5 class="fw-bold mb-0 text-dark d-flex align-items-center gap-2" style="font-size: 16px;">
                        <i class="bi bi-shield-lock text-danger"></i> {{ __('messages.change_password') ?? 'Change Security Password' }}
                    </h5>
                    <span class="badge bg-danger-subtle text-danger rounded-pill px-3 py-1 small fw-semibold">Security Credential</span>
                </div>
                <div class="card-body p-4">
                    @php
                        $passwordUrl = route('tenant.profile.password.update');
                    @endphp
                    <form action="{{ $passwordUrl }}" method="POST">
                        @csrf
                        @method('PUT')

                        <div class="row g-3">
                            <!-- Current Password -->
                            <div class="col-12">
                                <label for="current_password" class="form-label fw-bold text-dark small">{{ __('messages.current_password') ?? 'Current Password' }} <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-key text-muted"></i></span>
                                    <input type="password" name="current_password" id="current_password" class="form-control border-start-0" required placeholder="Enter current password">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePasswordVisibility('current_password', this)"><i class="bi bi-eye"></i></button>
                                </div>
                            </div>

                            <!-- New Password -->
                            <div class="col-md-6">
                                <label for="password" class="form-label fw-bold text-dark small">{{ __('messages.new_password') ?? 'New Password' }} <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock text-danger"></i></span>
                                    <input type="password" name="password" id="password" class="form-control border-start-0" required minlength="6" placeholder="At least 6 characters">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePasswordVisibility('password', this)"><i class="bi bi-eye"></i></button>
                                </div>
                            </div>

                            <!-- Confirm New Password -->
                            <div class="col-md-6">
                                <label for="password_confirmation" class="form-label fw-bold text-dark small">{{ __('messages.confirm_password') ?? 'Confirm New Password' }} <span class="text-danger">*</span></label>
                                <div class="input-group input-group-sm">
                                    <span class="input-group-text bg-light border-end-0"><i class="bi bi-lock-fill text-danger"></i></span>
                                    <input type="password" name="password_confirmation" id="password_confirmation" class="form-control border-start-0" required minlength="6" placeholder="Repeat new password">
                                    <button type="button" class="btn btn-outline-secondary" onclick="togglePasswordVisibility('password_confirmation', this)"><i class="bi bi-eye"></i></button>
                                </div>
                            </div>
                        </div>

                        <div class="mt-4 pt-3 border-top text-end">
                            <button type="submit" class="btn btn-danger rounded-pill px-4 py-2 fw-semibold d-inline-flex align-items-center gap-2" style="font-size: 13.5px; background-color: #ef3340; border-color: #ef3340;">
                                <i class="bi bi-shield-check"></i> Update Password
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>

        <!-- Sidebar / Account Summary Column -->
        <div class="col-lg-4">
            <div class="card border-0 shadow-sm rounded-4 mb-4" style="background: #fff; border: 1px solid #f0f2f5 !important;">
                <div class="card-body p-4 text-center">
                    <img src="{{ $user->avatar_url }}" alt="{{ $user->name }}" class="rounded-circle border shadow-sm mb-3 object-fit-cover" style="width: 100px; height: 100px; border: 4px solid #f0f2f5 !important;">
                    <h5 class="fw-bold mb-1 text-dark">{{ $user->name }}</h5>
                    <p class="text-muted small mb-3">{{ $user->email }}</p>
                    <span class="badge bg-primary px-3 py-2 rounded-pill fw-semibold" style="font-size: 12px; letter-spacing: 0.3px;">
                        {{ ucfirst(str_replace('_', ' ', $user->role)) }}
                    </span>
                </div>
                <div class="card-footer bg-light border-top-0 p-4 rounded-bottom-4">
                    <div class="d-flex justify-content-between align-items-center mb-2 text-secondary small">
                        <span><i class="bi bi-building me-1 text-primary"></i> Business:</span>
                        <strong class="text-dark">{{ $user->business->name ?? 'N/A' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center mb-2 text-secondary small">
                        <span><i class="bi bi-geo-alt me-1 text-primary"></i> Branch:</span>
                        <strong class="text-dark">{{ $user->branch->name ?? 'Main Branch' }}</strong>
                    </div>
                    <div class="d-flex justify-content-between align-items-center text-secondary small">
                        <span><i class="bi bi-calendar3 me-1 text-primary"></i> Joined:</span>
                        <strong class="text-dark">{{ $user->created_at ? $user->created_at->format('d M Y') : 'N/A' }}</strong>
                    </div>
                </div>
            </div>

            <!-- Quick Security Tip Card -->
            <div class="card border-0 shadow-sm rounded-4 p-4 text-white" style="background: linear-gradient(135deg, #1264f4 0%, #0d47a1 100%);">
                <div class="d-flex align-items-center gap-3 mb-2">
                    <i class="bi bi-shield-lock-fill fs-2 text-white"></i>
                    <h6 class="fw-bold mb-0 text-white">Account Security Tip</h6>
                </div>
                <p class="small mb-0 opacity-90" style="line-height: 1.5;">
                    Keep your login email and password secure. Updating your credentials here immediately changes how you sign in to StockFlow KP across web and mobile.
                </p>
            </div>
        </div>
    </div>
</div>

<script>
    function previewProfilePhoto(input) {
        if (input.files && input.files[0]) {
            const reader = new FileReader();
            reader.onload = function(e) {
                document.getElementById('profileAvatarPreview').src = e.target.result;
            }
            reader.readAsDataURL(input.files[0]);
        }
    }

    function togglePasswordVisibility(fieldId, btn) {
        const input = document.getElementById(fieldId);
        const icon = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('bi-eye');
            icon.classList.add('bi-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('bi-eye-slash');
            icon.classList.add('bi-eye');
        }
    }
</script>
@endsection
