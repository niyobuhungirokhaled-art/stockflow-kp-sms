@php
    $navBusiness = auth()->user()?->business;
@endphp
<nav class="nav navbar navbar-expand-lg navbar-light iq-navbar">
    <div class="container-fluid navbar-inner">
        <a href="{{ route('tenant.dashboard') }}" class="navbar-brand">
            <div class="logo-main">
                <div class="logo-normal">
                    @if($navBusiness && $navBusiness->logo_url)
                        <img src="{{ $navBusiness->logo_url }}" alt="{{ $navBusiness->name }}" style="max-height: 38px; max-width: 38px; object-fit: contain; border-radius: 8px;">
                    @else
                        <svg class="text-primary icon-30" viewBox="0 0 30 30" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <rect x="-0.757324" y="19.2427" width="28" height="4" rx="2" transform="rotate(-45 -0.757324 19.2427)" fill="currentColor" />
                            <rect x="7.72803" y="27.728" width="28" height="4" rx="2" transform="rotate(-45 7.72803 27.728)" fill="currentColor" />
                            <rect x="10.5366" y="16.3945" width="16" height="4" rx="2" transform="rotate(45 10.5366 16.3945)" fill="currentColor" />
                            <rect x="10.5562" y="-0.556152" width="28" height="4" rx="2" transform="rotate(45 10.5562 -0.556152)" fill="currentColor" />
                        </svg>
                    @endif
                </div>
            </div>
            <h4 class="logo-title text-truncate" style="max-width: 140px;">{{ $navBusiness?->name ?? 'StockFlowKP' }}</h4>
        </a>

        <div class="sidebar-toggle" data-toggle="sidebar" data-active="true">
            <i class="icon">
                <svg width="20px" class="icon-20" viewBox="0 0 24 24">
                    <path fill="currentColor" d="M4,11V13H16L10.5,18.5L11.92,19.92L19.84,12L11.92,4.08L10.5,5.5L16,11H4Z" />
                </svg>
            </i>
        </div>

        <div class="input-group search-input w-25 d-none d-md-flex">
            <span class="input-group-text" id="search-input">
                <svg class="icon-18" width="18" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="11.7669" cy="11.7666" r="8.98856" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></circle>
                    <path d="M18.0186 18.4851L21.5426 22" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"></path>
                </svg>
            </span>
            <input type="search" class="form-control" placeholder="Search...">
        </div>

        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarSupportedContent" aria-controls="navbarSupportedContent" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon">
                <span class="mt-2 navbar-toggler-bar bar1"></span>
                <span class="navbar-toggler-bar bar2"></span>
                <span class="navbar-toggler-bar bar3"></span>
            </span>
        </button>

        <div class="collapse navbar-collapse" id="navbarSupportedContent">
            <ul class="mb-2 navbar-nav ms-auto align-items-center navbar-list mb-lg-0">
                @if (auth()->user() && !auth()->user()->isSuperAdmin() && auth()->user()->business)
                @php
                $sub = auth()->user()->business->activeSubscription;
                // Smart branch resolution: check user's assigned branch first, then fallback to business's first active branch
                $branch = auth()->user()->branch ?? auth()->user()->business->branches()->where('status', 'active')->first();
                @endphp

                @if ($branch)
                <li class="nav-item d-none d-lg-block me-3">
                    <button class="btn btn-outline-success rounded-pill fw-bold btn-sm animate-bounce" onclick="copyShopLink('{{ $branch->id }}')" title="Share your online storefront link!">
                        <i class="fa-solid fa-share-nodes me-1"></i> Share Shop Link
                    </button>
                </li>
                @endif

                @if ($sub && $sub->status === 'active')
                <li class="nav-item d-none d-lg-block me-3">
                    <div class="d-flex align-items-center bg-soft-primary px-3 py-1 rounded-pill border border-primary border-opacity-25">
                        <span class="badge rounded-pill bg-primary me-2">{{ $sub->plan->name ?? 'Plan' }}</span>
                        <div class="text-primary fw-bold small">
                            @php
                            $days = now()->diffInDays($sub->end_date, false);
                            @endphp
                            <i class="fa-solid fa-clock me-1"></i>{{ $days > 0 ? $days : 0 }} {{ Str::plural('Day', $days) }} Left
                        </div>
                    </div>
                </li>
                @endif
                @endif

                <li class="nav-item dropdown">
                    <a href="#" class="nav-link" id="notification-drop" data-bs-toggle="dropdown">
                        <svg class="icon-24" width="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                            <path d="M19.7695 11.6453C19.039 10.7923 18.7071 10.0531 18.7071 8.79716V8.37013C18.7071 6.73354 18.3304 5.67907 17.5115 4.62459C16.2493 2.98699 14.1244 2 12.0442 2H11.9558C9.91935 2 7.86106 2.94167 6.577 4.5128C5.71333 5.58842 5.29293 6.68822 5.29293 8.37013V8.79716C5.29293 10.0531 4.98284 10.7923 4.23049 11.6453C3.67691 12.2738 3.5 13.0815 3.5 13.9557C3.5 14.8309 3.78723 15.6598 4.36367 16.3336C5.11602 17.1413 6.17846 17.6569 7.26375 17.7466C8.83505 17.9258 10.4063 17.9933 12.0005 17.9933C13.5937 17.9933 15.165 17.8805 16.7372 17.7466C17.8215 17.6569 18.884 17.1413 19.6363 16.3336C20.2118 15.6598 20.5 14.8309 20.5 13.9557C20.5 13.0815 20.3231 12.2738 19.7695 11.6453Z" fill="currentColor"></path>
                            <path opacity="0.4" d="M14.0088 19.2283C13.5088 19.1215 10.4627 19.1215 9.96275 19.2283C9.53539 19.327 9.07324 19.5566 9.07324 20.0602C9.09809 20.5406 9.37935 20.9646 9.76895 21.2335L9.76795 21.2345C10.2718 21.6273 10.8632 21.877 11.4824 21.9667C11.8123 22.012 12.1482 22.01 12.4901 21.9667C13.1083 21.877 13.6997 21.6273 14.2036 21.2345L14.2026 21.2335C14.5922 20.9646 14.8734 20.5406 14.8983 20.0602C14.8983 19.5566 14.4361 19.327 14.0088 19.2283Z" fill="currentColor"></path>
                        </svg>
                        <span class="bg-danger dots"></span>
                    </a>
                    <div class="p-0 sub-drop dropdown-menu dropdown-menu-end" aria-labelledby="notification-drop">
                        <div class="m-0 shadow-none card">
                            <div class="py-3 card-header d-flex justify-content-between bg-primary">
                                <div class="header-title">
                                    <h5 class="mb-0 text-white">All Notifications</h5>
                                </div>
                            </div>
                            <div class="p-0 card-body">
                            </div>
                        </div>
                    </div>
                </li>

                <li class="nav-item dropdown">
                    <a href="#" class="nav-link" id="language-drop" data-bs-toggle="dropdown">
                        <svg width="20" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" class="icon-20">
                            <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z" fill="currentColor" />
                        </svg>
                        <span class="item-name d-none d-md-inline ms-1">{{ __('messages.language') }}</span>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li><a class="dropdown-item" href="{{ route('lang.switch', 'en') }}">🇬🇧 English</a></li>
                        <li><a class="dropdown-item" href="{{ route('lang.switch', 'sw') }}">🇹🇿 Swahili</a></li>
                        <li><a class="dropdown-item" href="{{ route('lang.switch', 'fr') }}">🇫🇷 French</a></li>
                        <li><a class="dropdown-item" href="{{ route('lang.switch', 'rn') }}">🇧🇮 Kirundi</a></li>
                        <li><a class="dropdown-item" href="{{ route('lang.switch', 'ar') }}">🇸🇦 Arabic</a></li>
                        <li><a class="dropdown-item" href="{{ route('lang.switch', 'pt') }}">🇵🇹 Portuguese</a></li>
                        <li><a class="dropdown-item" href="{{ route('lang.switch', 'ha') }}">🇳🇬 Hausa</a></li>
                    </ul>
                </li>

                <li class="nav-item dropdown">
                    <a class="py-0 nav-link d-flex align-items-center" href="#" id="navbarDropdown" data-bs-toggle="dropdown">
                        <img src="{{ auth()->user()->profile_image ? asset('storage/profiles/' . auth()->user()->profile_image) : asset('assets/images/avatars/01.png') }}" alt="User" class="img-fluid avatar avatar-50 avatar-rounded">
                        <div class="caption ms-3 d-none d-md-block">
                            <h6 class="mb-0 caption-title">{{ auth()->user()->name }}</h6>
                            <p class="mb-0 caption-sub-title">{{ ucfirst(str_replace('_', ' ', auth()->user()->role)) }}</p>
                        </div>
                    </a>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <a class="dropdown-item" href="{{ route('tenant.profile.edit') }}">
                                <i class="bi bi-person me-2"></i>{{ __('messages.profile') }}
                            </a>
                        </li>
                        <li>
                            <hr class="dropdown-divider">
                        </li>
                <li>
                    <a class="dropdown-item" href="#" onclick="event.preventDefault(); document.getElementById('logout-form').submit();">
                        {{ __('messages.logout') }}
                    </a>
                </li>
            </ul>
            <form id="logout-form" action="{{ route('logout') }}" method="POST" style="display: none;">@csrf</form>
            </li>
            </ul>
        </div>
    </div>
</nav>

<script>
    function copyShopLink(branchId) {
        const hotelAppBase = @json(env('HOTEL_MANAGEMENT_URL', 'https://hospitality.stockflow.world'));
        const url = `${hotelAppBase.replace(/\/$/, '')}/?branch_id=${branchId}`;
        
        try {
            // Create a temporary textarea to perform the copy operation in non-secure HTTP contexts
            const tempInput = document.createElement("textarea");
            tempInput.value = url;
            
            // Style the element out of sight
            tempInput.style.position = "fixed";
            tempInput.style.top = "0";
            tempInput.style.left = "0";
            tempInput.style.width = "2em";
            tempInput.style.height = "2em";
            tempInput.style.padding = "0";
            tempInput.style.border = "none";
            tempInput.style.outline = "none";
            tempInput.style.boxShadow = "none";
            tempInput.style.background = "transparent";
            
            document.body.appendChild(tempInput);
            tempInput.select();
            tempInput.setSelectionRange(0, 99999); // Mobile compatibility
            
            const success = document.execCommand("copy");
            document.body.removeChild(tempInput);
            
            if (success) {
                alert("Shop link copied to clipboard successfully! Share this link with your customers:\n\n" + url);
            } else {
                throw new Error("execCommand copy unsuccessful");
            }
        } catch (err) {
            console.error('Copy failed, using prompt fallback: ', err);
            window.prompt("Please copy your shop link manually from here:", url);
        }
    }
</script>