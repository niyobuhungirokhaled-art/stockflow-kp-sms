@extends('layouts.landing')

@section('title', __('contact.page_title') ?? 'Contact Us — StockFlowKP')

@section('styles')
    <style>
        :root {
            --primary: #1557f6;
            --primary-dark: #0e3dcc;
            --navy: #07133f;
            --muted: #667085;
            --line: #e4e9f2;
            --soft-blue: #eef5ff;
            --orange: #ff7a00;
        }

        /* Base Section Layout */
        .contact-section {
            padding: 80px 0;
            background: radial-gradient(circle at 10% 20%, rgba(21, 87, 246, 0.02), transparent 45%),
                        radial-gradient(circle at 90% 80%, rgba(255, 122, 0, 0.02), transparent 45%),
                        #f8fafc;
            position: relative;
            overflow: hidden;
        }

        .container-custom {
            width: min(100% - 96px, 1140px);
            margin-inline: auto;
            position: relative;
            z-index: 2;
        }

        /* Hero Text Styles */
        .contact-hero {
            text-align: center;
            max-width: 800px;
            margin: 0 auto 60px;
        }

        .contact-tag {
            background: var(--soft-blue);
            color: var(--primary);
            font-size: 0.8rem;
            font-weight: 750;
            text-transform: uppercase;
            letter-spacing: 1.5px;
            padding: 6px 16px;
            border-radius: 99px;
            display: inline-block;
            margin-bottom: 20px;
            border: 1px solid rgba(21, 87, 246, 0.1);
        }

        .contact-title {
            color: var(--navy);
            font-size: clamp(2.2rem, 4.5vw, 3.5rem);
            font-weight: 800;
            letter-spacing: -.03em;
            line-height: 1.15;
            margin-bottom: 20px;
        }

        .contact-subtitle {
            color: var(--muted);
            font-size: 1.15rem;
            line-height: 1.6;
            font-weight: 500;
        }

        /* Grid Layout */
        .contact-grid {
            display: grid;
            grid-template-columns: 0.95fr 1.05fr;
            gap: 50px;
            align-items: start;
            margin-bottom: 60px;
        }

        /* Left Side: Info Card */
        .info-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 40px rgba(7, 19, 63, 0.02);
        }

        .info-title {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 25px;
        }

        .info-item {
            display: flex;
            align-items: flex-start;
            gap: 20px;
            margin-bottom: 30px;
        }

        .info-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: var(--soft-blue);
            color: var(--primary);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.3rem;
            flex-shrink: 0;
        }

        .info-label {
            font-size: 0.85rem;
            text-transform: uppercase;
            font-weight: 750;
            color: var(--muted);
            letter-spacing: 0.5px;
            margin-bottom: 4px;
        }

        .info-val {
            font-size: 1.05rem;
            font-weight: 600;
            color: var(--navy);
            text-decoration: none;
            line-height: 1.4;
        }

        a.info-val:hover {
            color: var(--primary);
        }

        /* Decorative Vector Map representing East Africa regional support centers */
        .contact-map-vector {
            margin-top: 40px;
            border-radius: 16px;
            overflow: hidden;
            border: 1px solid var(--line);
            background: #f8fafc;
            padding: 15px;
        }

        /* Right Side: Form Card */
        .form-card {
            background: #fff;
            border: 1px solid var(--line);
            border-radius: 24px;
            padding: 40px;
            box-shadow: 0 20px 48px -10px rgba(7, 19, 63, 0.05);
        }

        .form-title {
            font-size: 1.6rem;
            font-weight: 800;
            color: var(--navy);
            margin-bottom: 25px;
        }

        .form-group-custom {
            margin-bottom: 22px;
        }

        .form-label-custom {
            font-size: 0.9rem;
            font-weight: 650;
            color: var(--navy);
            margin-bottom: 8px;
            display: block;
        }

        .input-group-custom {
            position: relative;
            display: flex;
            align-items: center;
        }

        .input-icon-custom {
            position: absolute;
            left: 18px;
            color: var(--muted);
            font-size: 1.1rem;
            pointer-events: none;
        }

        .form-control-custom {
            width: 100%;
            padding: 14px 18px 14px 48px;
            border: 1.5px solid var(--line);
            border-radius: 14px;
            font-size: 0.95rem;
            color: var(--navy);
            background: #fff;
            transition: all 0.25s ease;
        }

        .form-control-custom:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(21, 87, 246, 0.1);
        }

        .textarea-custom {
            padding-left: 18px !important;
            min-height: 140px;
            resize: vertical;
        }

        .btn-submit-custom {
            width: 100%;
            padding: 15px;
            border: 0;
            border-radius: 14px;
            background: linear-gradient(135deg, #2349e8, #0876f9);
            color: #fff;
            font-weight: 650;
            font-size: 1rem;
            box-shadow: 0 10px 24px rgba(21, 87, 246, .2);
            transition: all 0.25s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            cursor: pointer;
        }

        .btn-submit-custom:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(21, 87, 246, .28);
        }

        .btn-submit-custom:disabled {
            opacity: 0.6;
            cursor: not-allowed;
        }

        /* Success Preloader Overlay */
        .preloader-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(7, 19, 95, 0.4);
            backdrop-filter: blur(8px);
            z-index: 9999;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }

        .preloader-content {
            max-width: 420px;
            width: 90%;
            padding: 40px;
            background: white;
            border-radius: 24px;
            box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
            text-align: center;
        }

        .spinner-container {
            position: relative;
            display: inline-block;
        }

        .loader-icon {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            font-size: 1.6rem;
            color: var(--primary);
            animation: pulse 1.5s infinite;
        }

        @keyframes pulse {
            0% { opacity: 0.5; transform: translate(-50%, -50%) scale(0.9); }
            50% { opacity: 1; transform: translate(-50%, -50%) scale(1.1); }
            100% { opacity: 0.5; transform: translate(-50%, -50%) scale(0.9); }
        }

        .success-check {
            animation: bounceIn 0.6s cubic-bezier(0.175, 0.885, 0.32, 1.275) forwards;
        }

        @keyframes bounceIn {
            from { transform: scale(0); }
            to { transform: scale(1); }
        }

        /* Responsive Breakpoints */
        @media (max-width: 991px) {
            .contact-grid {
                grid-template-columns: 1fr;
                gap: 40px;
            }
            .container-custom {
                width: min(100% - 48px, 100%);
            }
        }

        @media (max-width: 767px) {
            .contact-section {
                padding: 60px 0;
            }
            .info-card, .form-card {
                padding: 30px 20px;
            }
        }
    </style>
@endsection

@section('content')
    <!-- Custom Preloader Overlay -->
    <div id="contact-preloader" class="preloader-overlay d-none">
        <div class="preloader-content">
            <div class="spinner-container mb-4">
                <div class="spinner-border text-primary" role="status" style="width: 4.5rem; height: 4.5rem; border-width: 0.3em;">
                    <span class="visually-hidden">Loading...</span>
                </div>
                <i class="bi bi-send loader-icon"></i>
            </div>
            <h3 id="loader-title" class="fw-bold text-dark mb-2">Sending Message...</h3>
            <p id="loader-subtitle" class="text-muted mb-0">Please wait while we connect with our team.</p>
            <div id="success-icon" class="success-check d-none mb-3">
                <i class="bi bi-check-circle-fill text-success" style="font-size: 4.5rem;"></i>
            </div>
        </div>
    </div>

    <main class="contact-section">
        <div class="container-custom">
            
            <!-- Hero Header -->
            <div class="contact-hero">
                <span class="contact-tag">Get in Touch</span>
                <h1 class="contact-title">{{ __('contact.title') ?? 'We\'d Love to Hear From You' }}</h1>
                <p class="contact-subtitle">
                    {{ __('contact.subtitle') ?? 'Have questions about plans, features, or customized solutions? Write to us and we\'ll get back to you shortly.' }}
                </p>
            </div>

            <div class="contact-grid">
                
                @php
                    $sysContact = \App\Models\ContactInfo::getSystemContactInfo();
                    $sysSocials = $sysContact->social_links ?? [];
                @endphp

                <!-- Left Column: Contact info & map illustration -->
                <div class="info-card">
                    <h2 class="info-title">Contact Information</h2>
                    
                    <div class="info-item">
                        <div class="info-icon">
                            <i class="bi bi-envelope"></i>
                        </div>
                        <div>
                            <div class="info-label">{{ __('contact.email') ?? 'Email Address' }}</div>
                            @if($sysContact && $sysContact->primary_email)
                                <div><a href="mailto:{{ $sysContact->primary_email }}" class="info-val">{{ $sysContact->primary_email }}</a></div>
                            @endif
                            @if($sysContact && $sysContact->support_email)
                                <div><a href="mailto:{{ $sysContact->support_email }}" class="info-val text-muted small">{{ $sysContact->support_email }} (Support)</a></div>
                            @endif
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <i class="bi bi-telephone"></i>
                        </div>
                        <div>
                            <div class="info-label">Customer Support & Phone Numbers</div>
                            @if($sysContact && $sysContact->primary_phone)
                                <div><a href="tel:{{ preg_replace('/[^0-9+]/', '', $sysContact->primary_phone) }}" class="info-val">{{ $sysContact->primary_phone }} (Primary)</a></div>
                            @endif
                            @if($sysContact && $sysContact->secondary_phone)
                                <div><a href="tel:{{ preg_replace('/[^0-9+]/', '', $sysContact->secondary_phone) }}" class="info-val text-muted small">{{ $sysContact->secondary_phone }} (Secondary)</a></div>
                            @endif
                            @if($sysContact && $sysContact->third_phone)
                                <div><a href="tel:{{ preg_replace('/[^0-9+]/', '', $sysContact->third_phone) }}" class="info-val text-muted small">{{ $sysContact->third_phone }} (Hotline)</a></div>
                            @endif
                        </div>
                    </div>

                    <div class="info-item">
                        <div class="info-icon">
                            <i class="bi bi-geo-alt"></i>
                        </div>
                        <div>
                            <div class="info-label">Headquarters</div>
                            <div class="info-val">{{ $sysContact->address ?? 'Dar es Salaam, Tanzania' }}</div>
                        </div>
                    </div>

                    @if($sysContact && $sysContact->working_hours)
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="bi bi-clock"></i>
                            </div>
                            <div>
                                <div class="info-label">Business Hours</div>
                                <div class="info-val">{{ $sysContact->working_hours }}</div>
                            </div>
                        </div>
                    @endif

                    @if(!empty($sysSocials))
                        <div class="info-item">
                            <div class="info-icon">
                                <i class="bi bi-share"></i>
                            </div>
                            <div>
                                <div class="info-label">Social Media Handles</div>
                                <div class="d-flex flex-wrap gap-2 mt-1">
                                    @if(!empty($sysSocials['whatsapp']))
                                        <a href="{{ $sysSocials['whatsapp'] }}" target="_blank" class="btn btn-sm btn-outline-success rounded-pill px-2.5 py-1"><i class="bi bi-whatsapp"></i> WhatsApp</a>
                                    @endif
                                    @if(!empty($sysSocials['facebook']))
                                        <a href="{{ $sysSocials['facebook'] }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1"><i class="bi bi-facebook"></i> Facebook</a>
                                    @endif
                                    @if(!empty($sysSocials['instagram']))
                                        <a href="{{ $sysSocials['instagram'] }}" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1"><i class="bi bi-instagram"></i> Instagram</a>
                                    @endif
                                    @if(!empty($sysSocials['x']))
                                        <a href="{{ $sysSocials['x'] }}" target="_blank" class="btn btn-sm btn-outline-dark rounded-pill px-2.5 py-1"><i class="bi bi-twitter-x"></i> X / Twitter</a>
                                    @endif
                                    @if(!empty($sysSocials['linkedin']))
                                        <a href="{{ $sysSocials['linkedin'] }}" target="_blank" class="btn btn-sm btn-outline-info rounded-pill px-2.5 py-1"><i class="bi bi-linkedin"></i> LinkedIn</a>
                                    @endif
                                    @if(!empty($sysSocials['youtube']))
                                        <a href="{{ $sysSocials['youtube'] }}" target="_blank" class="btn btn-sm btn-outline-danger rounded-pill px-2.5 py-1"><i class="bi bi-youtube"></i> YouTube</a>
                                    @endif
                                    @if(!empty($sysSocials['telegram']))
                                        <a href="{{ $sysSocials['telegram'] }}" target="_blank" class="btn btn-sm btn-outline-primary rounded-pill px-2.5 py-1"><i class="bi bi-telegram"></i> Telegram</a>
                                    @endif
                                </div>
                            </div>
                        </div>
                    @endif

                    <div class="contact-map-vector">
                        <svg viewBox="0 0 320 180" width="100%" height="auto">
                            <!-- Background Map grid representation -->
                            <rect x="0" y="0" width="320" height="180" fill="#f8fafc" rx="12"/>
                            <!-- Abstract Map lines -->
                            <path d="M 0,40 L 320,40 M 0,90 L 320,90 M 0,140 L 320,140 M 60,0 L 60,180 M 160,0 L 160,180 M 260,0 L 260,180" stroke="#e2e8f0" stroke-width="1"/>
                            <path d="M 30,50 Q 80,10 130,70 T 230,120 T 300,50" fill="none" stroke="rgba(21, 87, 246, 0.08)" stroke-width="6"/>
                            <!-- Support hot point Dar es Salaam -->
                            <circle cx="210" cy="110" r="16" fill="rgba(21, 87, 246, 0.15)"/>
                            <circle cx="210" cy="110" r="8" fill="rgba(21, 87, 246, 0.3)"/>
                            <circle cx="210" cy="110" r="4" fill="var(--primary)"/>
                            <!-- Location tooltip label -->
                            <rect x="150" y="55" width="120" height="34" rx="8" fill="var(--navy)" filter="drop-shadow(0 4px 10px rgba(7,19,63,0.15))"/>
                            <text x="210" y="76" font-family="'Inter', sans-serif" font-weight="700" font-size="9" fill="#ffffff" text-anchor="middle">Dar es Salaam Center</text>
                            <path d="M 210,89 L 210,95" stroke="var(--navy)" stroke-width="2"/>
                        </svg>
                    </div>
                </div>

                <!-- Right Column: Interactive Form Card -->
                <div class="form-card">
                    <h2 class="form-title">Send Us a Message</h2>

                    <!-- Container for alerts (updated via JS) -->
                    <div id="alert-container">
                        @if(session('success'))
                            <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 16px; background-color: #ecfdf5; color: #065f46; padding: 16px;">
                                <div class="d-flex align-items-center gap-3">
                                    <i class="bi bi-check-circle-fill fs-4"></i>
                                    <div>{{ session('success') }}</div>
                                </div>
                            </div>
                        @endif
                    </div>

                    <form id="contact-form" action="{{ route('contact') }}" method="POST">
                        @csrf
                        <div class="row g-3 mb-4">
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label class="form-label-custom">{{ __('contact.first_name') ?? 'First Name' }}</label>
                                    <div class="input-group-custom">
                                        <i class="bi bi-user input-icon-custom"><i class="bi bi-person"></i></i>
                                        <input type="text" name="first_name" class="form-control-custom" placeholder="John" value="{{ old('first_name') }}" required>
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group-custom">
                                    <label class="form-label-custom">{{ __('contact.last_name') ?? 'Last Name' }}</label>
                                    <div class="input-group-custom">
                                        <i class="bi bi-person input-icon-custom"></i>
                                        <input type="text" name="last_name" class="form-control-custom" placeholder="Doe" value="{{ old('last_name') }}">
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label class="form-label-custom">{{ __('contact.email') ?? 'Email Address' }}</label>
                            <div class="input-group-custom">
                                <i class="bi bi-envelope input-icon-custom"></i>
                                <input type="email" name="email" class="form-control-custom" placeholder="john@example.com" value="{{ old('email') }}" required>
                            </div>
                        </div>

                        <div class="form-group-custom">
                            <label class="form-label-custom">{{ __('contact.message') ?? 'Your Message' }}</label>
                            <textarea name="message" class="form-control-custom textarea-custom" rows="5" placeholder="How can we help you today?" required>{{ old('message') }}</textarea>
                        </div>

                        <button type="submit" class="btn-submit-custom mt-3" id="submit-btn">
                            <i class="bi bi-send-fill"></i> {{ __('contact.send_button') ?? 'Send Message' }}
                        </button>
                    </form>
                </div>

            </div>

        </div>
    </main>
@endsection

@section('scripts')
<script>
    document.getElementById('contact-form').addEventListener('submit', function(e) {
        e.preventDefault();

        const form = this;
        const preloader = document.getElementById('contact-preloader');
        const submitBtn = document.getElementById('submit-btn');
        const loaderTitle = document.getElementById('loader-title');
        const loaderSubtitle = document.getElementById('loader-subtitle');
        const spinnerContainer = preloader.querySelector('.spinner-container');
        const successIcon = document.getElementById('success-icon');
        const alertContainer = document.getElementById('alert-container');

        // Show Preloader
        preloader.classList.remove('d-none');
        submitBtn.disabled = true;

        const formData = new FormData(form);

        fetch(form.action, {
                method: 'POST',
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest',
                    'Accept': 'application/json'
                }
            })
            .then(response => {
                if (!response.ok) throw response;
                return response.json();
            })
            .then(data => {
                // Success Logic
                spinnerContainer.classList.add('d-none');
                successIcon.classList.remove('d-none');
                loaderTitle.innerText = "Sent Successfully!";
                loaderSubtitle.innerText = data.message || "Thank you for reaching out to us.";

                // Clean form
                form.reset();

                // Hide after 2.5 seconds
                setTimeout(() => {
                    preloader.classList.add('d-none');
                    submitBtn.disabled = false;

                    // Show inline success alert
                    alertContainer.innerHTML = `
                        <div class="alert alert-success border-0 shadow-sm mb-4" style="border-radius: 16px; background-color: #ecfdf5; color: #065f46; padding: 16px;">
                            <div class="d-flex align-items-center gap-3">
                                <i class="bi bi-check-circle-fill fs-4"></i>
                                <div>${data.message || 'Message sent successfully!'}</div>
                            </div>
                        </div>
                    `;

                    // Reset loader state for next time
                    setTimeout(() => {
                        spinnerContainer.classList.remove('d-none');
                        successIcon.classList.add('d-none');
                        loaderTitle.innerText = "Sending Message...";
                        loaderSubtitle.innerText = "Please wait while we connect with our team.";
                    }, 500);
                }, 2500);
            })
            .catch(error => {
                console.error('Error:', error);
                preloader.classList.add('d-none');
                submitBtn.disabled = false;

                alertContainer.innerHTML = `
                    <div class="alert alert-danger border-0 shadow-sm mb-4" style="border-radius: 16px; background-color: #fef2f2; color: #991b1b; padding: 16px;">
                        <div class="d-flex align-items-center gap-3">
                            <i class="bi bi-exclamation-triangle-fill fs-4"></i>
                            <div>Something went wrong. Please check your inputs and try again.</div>
                        </div>
                    </div>
                `;
            });
    });
</script>
@endsection