@extends('layouts.superadmin')

@section('title', 'System Contact & Social Media Information')

@section('content')
<div class="row">
    <div class="col-12">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
                <i class="fas fa-check-circle me-2"></i>{{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        @if($errors->any())
            <div class="alert alert-danger alert-dismissible fade show border-0 rounded-3 shadow-sm mb-4" role="alert">
                <i class="fas fa-exclamation-triangle me-2"></i>
                <ul class="mb-0 small fw-bold">
                    @foreach($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
            </div>
        @endif

        <div class="card border-0 shadow-sm rounded-3">
            <div class="card-header bg-white py-3 border-bottom d-flex align-items-center justify-content-between">
                <div>
                    <h4 class="card-title fw-bold text-dark mb-0 d-flex align-items-center gap-2">
                        <i class="fas fa-address-book text-primary"></i> System Contact & Support Information
                    </h4>
                    <p class="text-muted small mb-0">Configure company contact phone numbers, support emails, physical address & social media links for the entire platform.</p>
                </div>
            </div>

            <div class="card-body p-4">
                <form action="{{ route('superadmin.contact-info.update') }}" method="POST">
                    @csrf
                    @method('PUT')

                    @php
                        $social = $contactInfo->social_links ?? [];
                    @endphp

                    <!-- 1. Company Information -->
                    <div class="mb-4">
                        <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">
                            <i class="fas fa-building me-2"></i>Company & Business Information
                        </h5>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark">Company Name</label>
                                <input type="text" name="company_name" class="form-control" placeholder="e.g. StockFlowKP Inc." value="{{ old('company_name', $contactInfo->company_name) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark">Website URL</label>
                                <input type="url" name="website" class="form-control" placeholder="https://stockflowkp.com" value="{{ old('website', $contactInfo->website) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark">Working / Support Hours</label>
                                <input type="text" name="working_hours" class="form-control" placeholder="e.g. Mon - Sat: 8:00 AM - 6:00 PM" value="{{ old('working_hours', $contactInfo->working_hours) }}">
                            </div>

                            <div class="col-md-6">
                                <label class="form-label fw-semibold text-dark">Physical Address / Location</label>
                                <input type="text" name="address" class="form-control" placeholder="e.g. Dar es Salaam, Tanzania" value="{{ old('address', $contactInfo->address) }}">
                            </div>

                            <div class="col-md-12">
                                <label class="form-label fw-semibold text-dark"><i class="fab fa-youtube text-danger me-1"></i> StockFlow Watch Demo Link (YouTube Video or Tutorial URL)</label>
                                <input type="url" name="demo_link" class="form-control" placeholder="https://www.youtube.com/watch?v=..." value="{{ old('demo_link', $contactInfo->demo_link) }}">
                                <span class="form-text text-muted">This video link will open when users click 'Watch Demo' on the StockFlow mobile app and website.</span>
                            </div>
                        </div>
                    </div>

                    <!-- 2. Phone Numbers -->
                    <div class="mb-4">
                        <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">
                            <i class="fas fa-phone-alt me-2"></i>Phone Numbers
                        </h5>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark">Primary Phone <span class="text-danger">*</span></label>
                                <input type="text" name="primary_phone" class="form-control" placeholder="+255 712 345 678" value="{{ old('primary_phone', $contactInfo->primary_phone) }}" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark">Secondary Phone</label>
                                <input type="text" name="secondary_phone" class="form-control" placeholder="+255 789 012 345" value="{{ old('secondary_phone', $contactInfo->secondary_phone) }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark">Third Phone</label>
                                <input type="text" name="third_phone" class="form-control" placeholder="+255 654 321 098" value="{{ old('third_phone', $contactInfo->third_phone) }}">
                            </div>
                        </div>
                    </div>

                    <!-- 3. Emails -->
                    <div class="mb-4">
                        <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">
                            <i class="fas fa-envelope me-2"></i>Email Addresses
                        </h5>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark">Primary Email <span class="text-danger">*</span></label>
                                <input type="email" name="primary_email" class="form-control" placeholder="info@stockflowkp.com" value="{{ old('primary_email', $contactInfo->primary_email) }}" required>
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark">Secondary Email</label>
                                <input type="email" name="secondary_email" class="form-control" placeholder="sales@stockflowkp.com" value="{{ old('secondary_email', $contactInfo->secondary_email) }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark">Support Email</label>
                                <input type="email" name="support_email" class="form-control" placeholder="support@stockflowkp.com" value="{{ old('support_email', $contactInfo->support_email) }}">
                            </div>
                        </div>
                    </div>

                    <!-- 4. Social Media Links -->
                    <div class="mb-4">
                        <h5 class="fw-bold text-primary mb-3 border-bottom pb-2">
                            <i class="fas fa-share-alt me-2"></i>Social Media Handles & Links
                        </h5>
                        <div class="row g-3">
                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark"><i class="fab fa-facebook text-primary me-1"></i> Facebook URL</label>
                                <input type="url" name="facebook" class="form-control" placeholder="https://facebook.com/stockflowkp" value="{{ old('facebook', $social['facebook'] ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark"><i class="fab fa-instagram text-danger me-1"></i> Instagram URL</label>
                                <input type="url" name="instagram" class="form-control" placeholder="https://instagram.com/stockflowkp" value="{{ old('instagram', $social['instagram'] ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark"><i class="fab fa-linkedin text-info me-1"></i> LinkedIn URL</label>
                                <input type="url" name="linkedin" class="form-control" placeholder="https://linkedin.com/company/stockflowkp" value="{{ old('linkedin', $social['linkedin'] ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark"><i class="fab fa-youtube text-danger me-1"></i> YouTube Channel</label>
                                <input type="url" name="youtube" class="form-control" placeholder="https://youtube.com/@stockflowkp" value="{{ old('youtube', $social['youtube'] ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark"><i class="fab fa-tiktok text-dark me-1"></i> TikTok Profile</label>
                                <input type="url" name="tiktok" class="form-control" placeholder="https://tiktok.com/@stockflowkp" value="{{ old('tiktok', $social['tiktok'] ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark"><i class="fab fa-x-twitter text-dark me-1"></i> X / Twitter URL</label>
                                <input type="url" name="x" class="form-control" placeholder="https://x.com/stockflowkp" value="{{ old('x', $social['x'] ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark"><i class="fab fa-whatsapp text-success me-1"></i> WhatsApp Link / Number</label>
                                <input type="url" name="whatsapp" class="form-control" placeholder="https://wa.me/255712345678" value="{{ old('whatsapp', $social['whatsapp'] ?? '') }}">
                            </div>

                            <div class="col-md-4">
                                <label class="form-label fw-semibold text-dark"><i class="fab fa-telegram text-primary me-1"></i> Telegram Link</label>
                                <input type="url" name="telegram" class="form-control" placeholder="https://t.me/stockflowkp" value="{{ old('telegram', $social['telegram'] ?? '') }}">
                            </div>
                        </div>
                    </div>

                    <!-- Submit Button -->
                    <div class="d-flex justify-content-end gap-2 border-top pt-3">
                        <button type="submit" class="btn btn-primary px-5 py-2.5 fw-bold rounded-pill shadow-sm">
                            <i class="fas fa-save me-2"></i>Save Contact & Social Information
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
