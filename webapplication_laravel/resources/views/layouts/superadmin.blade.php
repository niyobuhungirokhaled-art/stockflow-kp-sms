<!doctype html>
<html lang="en" dir="ltr">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>{{ config('app.name', 'StockFlowKP') }} | @yield('title', 'Super Admin')</title>

    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}" />
    <link rel="icon" type="image/png" href="{{ asset('favicon.png') }}" />
    @include('layouts.partials.pwa-head')
 
    <!-- CDNs -->
    <link rel="stylesheet" href="{{ asset('assets2/css/core/libs.min.css') }}" />
    <link rel="stylesheet" href="{{ asset('assets2/css/hope-ui.min.css?v=2.0.0') }}" />
    <link rel="stylesheet" href="{{ asset('assets2/css/custom.min.css?v=2.0.0') }}" />
    <link rel="stylesheet" href="{{ asset('assets2/css/dark.min.css') }}" />

    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Inter', sans-serif !important;
        }
    </style>

    @stack('styles')
</head>

<body class="">

    <div id="loading">
        <div class="loader simple-loader">
            <div class="loader-body"></div>
        </div>
    </div>
    @include('layouts.partials.superadmin.sidebar')
    <main class="main-content">
        @include('layouts.partials.navigation-notice')
        <div class="position-relative iq-banner">
            @include('layouts.partials.superadmin.navbar')
            @include('layouts.partials.superadmin.header')
        </div>
        <div class="container-fluid content-inner mt-2 py-0">
            @yield('content')
        </div>

        @include('layouts.partials.superadmin.footer')
    </main>
    <script src="{{ asset('assets2/js/core/libs.min.js') }}"></script>
    <script src="{{ asset('assets2/js/core/external.min.js') }}"></script>
    <script src="{{ asset('assets2/js/charts/widgetcharts.js') }}"></script>
    <script src="{{ asset('assets2/js/charts/vectore-chart.js') }}"></script>
    <script src="{{ asset('assets2/js/charts/dashboard.js') }}"></script>
    <script src="{{ asset('assets2/js/plugins/fslightbox.js') }}"></script>
    <script src="{{ asset('assets2/js/plugins/setting.js') }}"></script>
    <script src="{{ asset('assets2/js/plugins/slider-tabs.js') }}"></script>
    <script src="{{ asset('assets2/js/plugins/form-wizard.js') }}"></script>
    <script src="{{ asset('assets2/vendor/aos/dist/aos.js') }}"></script>
    <script src="{{ asset('assets2/js/hope-ui.js') }}" defer></script>

    @stack('scripts')
    @include('layouts.partials.pwa-scripts')
</body>

</html>
