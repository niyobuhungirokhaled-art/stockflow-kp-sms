<div class="iq-navbar-header position-relative overflow-hidden" style="height: 240px; border-radius: 0 0 24px 24px;">
    <div class="container-fluid iq-container h-100">
        <div class="row align-items-center h-100">
            <div class="col-md-12">
                <div class="flex-wrap d-flex justify-content-between align-items-center">
                    <!-- Bonge la Muonekano wa Kisasa wa Maandishi (Glassmorphism Effect) -->
                    <div class="py-3 px-4 rounded-3" style="position: relative; z-index: 2; background: rgba(255, 255, 255, 0.1); backdrop-filter: blur(8px); border: 1px solid rgba(255, 255, 255, 0.15); box-shadow: 0 8px 32px 0 rgba(0, 0, 0, 0.2);">
                        <span class="text-warning text-uppercase fw-semibold tracking-wider small mb-1 d-block" style="letter-spacing: 1.5px;">
                            @php
                                $hour = date('H');
                                if ($hour < 12) { $greet = 'Habari za Asubuhi'; }
                                elseif ($hour < 17) { $greet = 'Habari za Mchana'; }
                                else { $greet = 'Habari za Jioni'; }
                            @endphp
                            {{ $greet }} 👋
                        </span>
                        <h1 class="text-white mb-1 fw-black" style="letter-spacing: -1.5px; text-shadow: 0 4px 12px rgba(0,0,0,0.4); font-size: calc(1.8rem + 1vw);">
                            {{ __('messages.home') }}, <span class="text-warning fw-bold" style="background: linear-gradient(45deg, #ffc107, #ff9800); -webkit-background-clip: text; -webkit-text-fill-color: transparent;">{{ auth()->user()->name ?? 'User' }}</span>!
                        </h1>
                        <p class="text-white-50 mb-0 small fw-light">
                            <i class="line-height::1 bi bi-calendar3 me-1"></i> Leo ni {{ date('l, d M Y') }} | Karibu kwenye mfumo wako.
                        </p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Picha za Nyuma zikiwa zimeboreshwa na giza la kisasa (Gradient Overlay) -->
    <div class="iq-header-img position-absolute top-0 start-0 w-100 h-100">
        <div class="iq-header-img-overlay" style="position: absolute; top: 0; left: 0; width: 100%; height: 100%; background: linear-gradient(135deg, rgba(15, 23, 42, 0.85) 0%, rgba(30, 41, 59, 0.4) 100%); z-index: 1;"></div>
        <img src="{{ asset('assets/images/dashboard/top-header.png') }}" alt="header" class="theme-color-default-img img-fluid w-100 h-100 object-cover animated-scaleX">
        <img src="{{ asset('assets/images/dashboard/top-header1.png') }}" alt="header" class="theme-color-purple-img img-fluid w-100 h-100 object-cover animated-scaleX">
        <img src="{{ asset('assets/images/dashboard/top-header2.png') }}" alt="header" class="theme-color-blue-img img-fluid w-100 h-100 object-cover animated-scaleX">
        <img src="{{ asset('assets/images/dashboard/top-header3.png') }}" alt="header" class="theme-color-green-img img-fluid w-100 h-100 object-cover animated-scaleX">
        <img src="{{ asset('assets/images/dashboard/top-header4.png') }}" alt="header" class="theme-color-yellow-img img-fluid w-100 h-100 object-cover animated-scaleX">
        <img src="{{ asset('assets/images/dashboard/top-header5.png') }}" alt="header" class="theme-color-pink-img img-fluid w-100 h-100 object-cover animated-scaleX">
    </div>
</div>