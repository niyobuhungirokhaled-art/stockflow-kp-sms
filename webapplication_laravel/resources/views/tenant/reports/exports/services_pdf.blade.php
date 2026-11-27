<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Services Report</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #333;
            line-height: 1.4;
            font-size: 11px;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #3a57e8;
            padding-bottom: 15px;
            margin-bottom: 20px;
        }

        .business-name {
            font-size: 18px;
            font-weight: bold;
            color: #3a57e8;
            margin-bottom: 3px;
        }

        .report-title {
            font-size: 14px;
            color: #666;
            text-transform: uppercase;
            letter-spacing: 1px;
        }

        .metadata {
            font-size: 10px;
            color: #888;
            margin-top: 5px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        th {
            background-color: #f8f9fa;
            font-weight: bold;
            text-align: left;
            padding: 8px 10px;
            border-bottom: 2px solid #000;
            font-size: 10px;
        }

        td {
            padding: 8px 10px;
            border-bottom: 1px solid #eee;
        }

        .text-end {
            text-align: right;
        }

        .text-center {
            text-align: center;
        }

        .fw-bold {
            font-weight: bold;
        }

        .badge {
            padding: 3px 8px;
            border-radius: 10px;
            font-size: 9px;
            font-weight: bold;
            text-transform: uppercase;
        }

        .badge-active {
            background-color: #dcfce7;
            color: #15803d;
        }

        .badge-inactive {
            background-color: #fee2e2;
            color: #b91c1c;
        }

        .footer {
            position: fixed;
            bottom: 30px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 9px;
            color: #aaa;
            border-top: 1px solid #eee;
            padding-top: 10px;
        }
    </style>
</head>

<body>
    <div class="header">
        <div class="business-name">{{ auth()->user()->business->name }}</div>
        <div class="report-title">Services Performance Report</div>
        <div class="metadata">
            Generated: {{ date('Y-m-d H:i') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Service Name</th>
                <th>Customer</th>
                <th>Branch</th>
                <th class="text-end">Revenue</th>
            </tr>
        </thead>
        <tbody>
            @foreach($records as $record)
            <tr>
                <td>{{ $record->requested_date->format('Y-m-d') }}</td>
                <td class="fw-bold">{{ $record->service->name ?? 'N/A' }}</td>
                <td>{{ $record->customer->name ?? 'Guest' }}</td>
                <td>{{ $record->branch->name ?? 'All Branches' }}</td>
                <td class="text-end fw-bold">{{ number_format($record->total_billed_amount, 2) }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Processed by: {{ auth()->user()->name }}
    </div>
</body>

</html>