<!doctype html>
<html lang="sw">
<head>
    <meta charset="utf-8">
    <title>Purchases — Mwongozo / User Guide</title>
    <style>
        @page { margin: 38px 42px; }
        body { font-family: 'DejaVu Sans', sans-serif; font-size: 11px; line-height: 1.65; color: #28364b; }
        .brand { color: #1760c2; font-weight: bold; font-size: 11px; letter-spacing: 1px; }
        h1 { font-size: 23px; line-height: 1.25; color: #15304f; margin: 12px 0; }
        h2 { font-size: 13px; color: #15304f; margin: 0 0 5px; }
        p { margin: 0 0 8px; }
        .intro { color: #5a6d83; margin-bottom: 20px; }
        .step { margin-bottom: 17px; page-break-inside: avoid; }
        .note { padding: 12px; background: #edf4ff; border-left: 3px solid #1760c2; margin-top: 15px; font-size: 10px; page-break-inside: avoid; }
    </style>
</head>
<body>
    @foreach(['sw' => 'Kiswahili', 'en' => 'English'] as $language => $languageName)
    <section lang="{{ $language }}" @if(!$loop->first) style="page-break-before: always;" @endif>
    <div class="brand">{{ config('app.name', 'StockFlow KP') }} · {{ $languageName }}</div>
    <h1>{{ __('purchase_guide.title', [], $language) }}</h1>
    <p class="intro">{{ __('purchase_guide.intro', [], $language) }}</p>
    @foreach(['create', 'draft', 'payment', 'price', 'stock', 'history'] as $step)
        <div class="step">
            <h2>{{ __('purchase_guide.' . $step . '_title', [], $language) }}</h2>
            <p>{{ __('purchase_guide.' . $step . '_body', [], $language) }}</p>
        </div>
    @endforeach
    <div class="note">{{ __('purchase_guide.preserved', [], $language) }}</div>
    </section>
    @endforeach
</body>
</html>
