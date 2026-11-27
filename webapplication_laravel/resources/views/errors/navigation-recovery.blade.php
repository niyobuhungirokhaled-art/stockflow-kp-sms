<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ __('navigation_recovery.title') }} | StockFlow KP</title>
    <style>
        body { margin: 0; padding: 24px; box-sizing: border-box; min-height: 100vh; display: grid; place-items: center; background: #f8fafc; color: #0f172a; font-family: system-ui, sans-serif; }
        main { max-width: 460px; padding: 32px; border: 1px solid #e2e8f0; border-radius: 18px; background: white; }
        h1 { font-size: 24px; } p { color: #64748b; line-height: 1.6; } a { display: inline-block; margin-top: 12px; padding: 12px 20px; background: #059669; color: white; border-radius: 10px; text-decoration: none; }
    </style>
</head>
<body><main>
    <strong>StockFlow KP</strong>
    <h1>{{ __('navigation_recovery.title') }}</h1>
    <p>{{ $message }}</p>
    <a href="{{ url('/') }}">{{ __('navigation_recovery.home') }}</a>
</main></body>
</html>
