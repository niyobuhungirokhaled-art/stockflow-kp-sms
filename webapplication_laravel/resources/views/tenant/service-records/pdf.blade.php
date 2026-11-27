<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>{{ __('messages.technical_report') }} - #{{ $service_record->record_no }}</title>
    <style>
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #333;
            font-size: 14px;
            line-height: 1.6;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 20px;
            margin-bottom: 30px;
        }
        .header h1 {
            margin: 0;
            color: #0f172a;
            font-size: 24px;
            text-transform: uppercase;
        }
        .header p {
            margin: 5px 0 0;
            color: #64748b;
        }
        .info-table {
            width: 100%;
            margin-bottom: 30px;
        }
        .info-table td {
            padding: 5px 0;
            vertical-align: top;
        }
        .info-label {
            font-weight: bold;
            color: #475569;
            width: 150px;
        }
        .section-title {
            background-color: #f1f5f9;
            padding: 10px 15px;
            font-weight: bold;
            color: #0f172a;
            border-left: 4px solid #4f46e5;
            margin-bottom: 15px;
            text-transform: uppercase;
            font-size: 13px;
            letter-spacing: 1px;
        }
        .section-content {
            padding: 0 15px 20px;
        }
        .grid {
            width: 100%;
        }
        .grid td {
            width: 50%;
            vertical-align: top;
            padding-right: 20px;
        }
        .text-emerald { color: #059669; }
        .text-amber { color: #d97706; }
        .footer {
            margin-top: 50px;
            text-align: center;
            font-size: 12px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 20px;
        }
    </style>
</head>
<body>

    <div class="header">
        <h1>{{ $business->name ?? 'Business Name' }}</h1>
        <p>{{ __('messages.technical_report') }}</p>
    </div>

    <table class="info-table">
        <tr>
            <td class="info-label">Record No:</td>
            <td>#{{ $service_record->record_no }}</td>
            <td class="info-label">Service:</td>
            <td>{{ $service_record->service->name ?? 'N/A' }}</td>
        </tr>
        <tr>
            <td class="info-label">Customer:</td>
            <td>{{ $service_record->customer->name ?? 'Guest' }}</td>
            <td class="info-label">Technician:</td>
            <td>{{ $service_record->technician->name ?? 'System' }}</td>
        </tr>
        <tr>
            <td class="info-label">Started At:</td>
            <td>{{ $service_record->started_at ? \Carbon\Carbon::parse($service_record->started_at)->format('d M Y, h:i A') : 'N/A' }}</td>
            <td class="info-label">Completed At:</td>
            <td>{{ $service_record->completed_at ? \Carbon\Carbon::parse($service_record->completed_at)->format('d M Y, h:i A') : 'N/A' }}</td>
        </tr>
        <tr>
            <td class="info-label">Duration:</td>
            <td>{{ $service_record->formatted_duration }}</td>
            <td class="info-label">Status:</td>
            <td>
                @if($service_record->isVerified())
                    <span class="text-emerald">Verified by {{ $service_record->verifier->name ?? 'System' }}</span>
                @else
                    <span class="text-amber">Unverified</span>
                @endif
            </td>
        </tr>
    </table>

    <div class="section-title">Work Done</div>
    <div class="section-content">
        {{ $service_record->work_done ?: 'N/A' }}
    </div>

    <table class="grid">
        <tr>
            <td>
                <div class="section-title">Condition Before</div>
                <div class="section-content">
                    {{ $service_record->before_condition ?: 'N/A' }}
                </div>
            </td>
            <td>
                <div class="section-title">Condition After</div>
                <div class="section-content">
                    {{ $service_record->after_condition ?: 'N/A' }}
                </div>
            </td>
        </tr>
        <tr>
            <td>
                <div class="section-title">Findings</div>
                <div class="section-content">
                    {{ $service_record->findings ?: 'N/A' }}
                </div>
            </td>
            <td>
                <div class="section-title">Recommendations</div>
                <div class="section-content">
                    {{ $service_record->recommendations ?: 'N/A' }}
                </div>
            </td>
        </tr>
    </table>

    @if($service_record->note)
    <div class="section-title">Additional Notes</div>
    <div class="section-content">
        {{ $service_record->note }}
    </div>
    @endif

    <div class="footer">
        Generated on {{ now()->format('d M Y, h:i A') }} • {{ config('app.name') }}
    </div>

</body>
</html>
