<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><title>{{ $businessName }}</title></head>
<body style="font-family: Arial, sans-serif; color: #172b4d; line-height: 1.6;">
    <h2>{{ $businessName }}</h2>
    <div>{!! nl2br(e($messageBody)) !!}</div>
</body>
</html>
