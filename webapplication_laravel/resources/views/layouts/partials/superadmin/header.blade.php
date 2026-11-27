<div class="iq-navbar-header p-4 mb-3" style="background: linear-gradient(135deg, #008080 0%, #004d4d 100%); color: #ffffff; min-height: 140px; border-bottom-left-radius: 20px; border-bottom-right-radius: 20px; box-shadow: 0 4px 15px rgba(0,0,0,0.1);">
    <div class="container-fluid">
        <div class="row align-items-center">
            <div class="col-md-7 col-lg-8">
                <h2 class="fw-bold text-white mb-1">
                    <i class="fas fa-crown text-warning me-2"></i>@yield('header_title', 'Hello Super Admin!')
                </h2>
                <p class="mb-0 text-white-50 fs-6">
                    @yield('header_subtitle', 'Manage the StockFlowKP platform, businesses, plans, and permissions.')
                </p>
            </div>
            <div class="col-md-5 col-lg-4 text-md-end d-none d-md-block">
                @hasSection('header_actions')
                    @yield('header_actions')
                @else
                    <span class="badge bg-white text-dark px-3 py-2 rounded-pill shadow-sm fw-bold">
                        <i class="fas fa-shield-alt text-teal me-1" style="color: #008080;"></i> Super Admin Portal
                    </span>
                @endif
            </div>
        </div>
    </div>
</div>