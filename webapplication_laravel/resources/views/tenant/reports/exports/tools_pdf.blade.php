<!DOCTYPE html>
<html>

<head>
    <meta charset="utf-8">
    <title>Branch Tools Report</title>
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

        .badge-consumable {
            background-color: #e0f2fe;
            color: #0369a1;
        }

        .badge-non-consumable {
            background-color: #f3e8ff;
            color: #6b21a8;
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
        @php
            $businessBranches = auth()->user()->business->branches;
            $hasSingleBranch = $businessBranches->count() == 1;
            $isBranchFiltered = isset($filters['branch_name']) && $filters['branch_name'] !== 'All Branches';
            $shouldShowBranchColumn = !$hasSingleBranch && !$isBranchFiltered;
            
            $displayBranchName = 'All Branches';
            if ($hasSingleBranch) {
                $displayBranchName = $businessBranches->first()->name;
            } elseif ($isBranchFiltered) {
                $displayBranchName = $filters['branch_name'];
            }
        @endphp
        <div class="business-name">{{ auth()->user()->business->name }}</div>
        <div class="report-title">{{ $report_title ?? 'Branch Tools Inventory Overview' }}</div>
        @if($displayBranchName !== 'All Branches')
            <div style="font-size: 14px; font-weight: bold; color: #333; margin-top: 5px; text-transform: uppercase;">Branch: {{ $displayBranchName }}</div>
        @endif
        <div class="metadata">
            @if($displayBranchName === 'All Branches')
            Branch: All Branches |
            @endif
            Type: {{ ucfirst($filters['type'] ?? 'All Types') }} |
            Generated: {{ date('Y-m-d H:i') }}
        </div>
    </div>

    <table>
        <thead>
            <tr>
                @if($shouldShowBranchColumn)
                <th>Branch</th>
                @endif
                <th>Tool Name</th>
                <th>Code</th>
                <th class="text-center">Type</th>
                <th class="text-center">Unit</th>
                <th class="text-end">Cost Price</th>
                <th class="text-center">Stock</th>
                <th class="text-center">Condition</th>
            </tr>
        </thead>
        <tbody>
            @foreach($tools as $tool)
            <tr>
                @if($shouldShowBranchColumn)
                <td>{{ $tool->branch->name ?? 'N/A' }}</td>
                @endif
                <td class="fw-bold">{{ $tool->name }}</td>
                <td><code>{{ $tool->code }}</code></td>
                <td class="text-center">
                    @if($tool->type === 'consumable')
                        <span class="badge badge-consumable">Consumable</span>
                    @else
                        <span class="badge badge-non-consumable">Non-Consumable</span>
                    @endif
                </td>
                <td class="text-center">{{ $tool->unit }}</td>
                <td class="text-end">{{ number_format($tool->cost_price, 2) }} {{ business_setting('currency', 'TZS') }}</td>
                <td class="text-center fw-bold">
                    {{ $tool->stock_quantity }}
                </td>
                <td class="text-center">
                    {{ $tool->type === 'non-consumable' ? ucfirst($tool->condition) : 'N/A' }}
                </td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Processed by: {{ auth()->user()->name }}
    </div>
</body>

</html>
