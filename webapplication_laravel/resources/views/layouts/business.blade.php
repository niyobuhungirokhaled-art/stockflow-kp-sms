<!doctype html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('messages.dashboard')) | {{ config('app.name', 'StockFlow KP') }}</title>

    @php
        $bizFavicon = auth()->user()?->business?->logo_url;
    @endphp
    @if(!empty($bizFavicon))
        <link rel="shortcut icon" href="{{ $bizFavicon }}" />
        <link rel="icon" href="{{ $bizFavicon }}" />
    @else
        <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" />
        <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    @endif
    @include('layouts.partials.pwa-head')

    <script>
        // Apply theme immediately to prevent flashing of light theme
        (function() {
            const savedTheme = localStorage.getItem('sf-theme') || 'light';
            document.documentElement.setAttribute('data-bs-theme', savedTheme);
        })();
    </script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/remixicon@3.5.0/fonts/remixicon.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/select2-bootstrap-5-theme@1.3.0/dist/select2-bootstrap-5-theme.min.css" />
    @livewireStyles

    @include('layouts.partials.business.styles')
    @stack('styles')
    <style>
        html :not(#sf-square-ui-override):not(#sf-square-ui-override):not(#sf-square-ui-override),
        html :not(#sf-square-ui-override):not(#sf-square-ui-override):not(#sf-square-ui-override)::before,
        html :not(#sf-square-ui-override):not(#sf-square-ui-override):not(#sf-square-ui-override)::after {
            border-radius: 0 !important;
        }
    </style>
</head>
<body>

<div class="sf-shell">
    @include('layouts.partials.business.sidebar')

    @include('layouts.partials.business.topbar')

    <main class="sf-main">
        <div class="sf-content">
            <!-- Pinned Top Reverb Notifications Container -->
            <div id="reverb-top-pinned-notifications" class="mb-3"></div>

            @if(session('success'))
                <div class="alert alert-success alert-dismissible fade show" role="alert">
                    <i class="bi bi-check-circle me-2"></i>{{ session('success') }}
                    @if(session()->has('import_skipped_rows'))
                        @if(count(session('import_skipped_rows', [])))
                            <div class="mt-2 fw-semibold">Skipped row details:</div>
                            <ul class="mb-0 mt-1">
                                @foreach(session('import_skipped_rows', []) as $skippedRow)
                                    <li>
                                        Row {{ $skippedRow['row'] ?? '?' }}
                                        @if(!empty($skippedRow['product_id'])) (Product ID: {{ $skippedRow['product_id'] }}) @endif
                                        @if(!empty($skippedRow['name'])) - {{ $skippedRow['name'] }} @endif
                                        : {{ $skippedRow['reason'] }}
                                    </li>
                                @endforeach
                            </ul>
                        @else
                            <div class="mt-2">No rows were skipped.</div>
                        @endif
                    @endif
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif
            @if(session('error'))
                <div class="alert alert-danger alert-dismissible fade show" role="alert">
                    <i class="bi bi-exclamation-circle me-2"></i>{{ session('error') }}
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            @endif

            @include('layouts.partials.navigation-notice')
            @yield('content')
        </div>
    </main>
</div>

<div id="reverb-toast-container" class="toast-container position-fixed top-0 end-0 p-3" style="z-index: 9999;"></div>

@include('layouts.partials.business.payment-proof-modal')
@include('layouts.partials.business.chatbot-fab')
@include('layouts.partials.business.reverb-scripts')
<script src="{{ asset('js/table-dropdowns.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>

@livewireScripts
@stack('scripts')
@include('layouts.partials.pwa-scripts')
</body>
</html>
