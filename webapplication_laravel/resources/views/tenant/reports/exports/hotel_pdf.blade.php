<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Hotel & Guest Lounge Financial & Operational Report</title>
    <style>
        @page {
            margin: 12mm 15mm;
        }
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #1e293b;
            line-height: 1.4;
            font-size: 10px;
            background-color: #ffffff;
        }
        .header-table {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 10px;
            margin-bottom: 15px;
        }
        .business-name {
            font-size: 20px;
            font-weight: bold;
            color: #0f172a;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .report-title {
            font-size: 13px;
            color: #e11d48;
            font-weight: bold;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-top: 3px;
        }
        .meta-info {
            font-size: 9px;
            color: #64748b;
            text-align: right;
        }
        .kpi-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px;
            margin-bottom: 15px;
        }
        .kpi-card {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            padding: 10px;
            vertical-align: top;
        }
        .kpi-card-title {
            font-size: 8.5px;
            font-weight: bold;
            color: #64748b;
            text-transform: uppercase;
            margin-bottom: 4px;
        }
        .kpi-card-value {
            font-size: 15px;
            font-weight: bold;
            color: #0f172a;
            margin-bottom: 6px;
        }
        .kpi-card-sub {
            font-size: 8px;
            color: #475569;
            border-top: 1px solid #e2e8f0;
            padding-top: 4px;
        }
        .section-title {
            font-size: 12px;
            font-weight: bold;
            color: #0f172a;
            margin-top: 15px;
            margin-bottom: 8px;
            border-left: 4px solid #e11d48;
            padding-left: 8px;
            text-transform: uppercase;
        }
        .data-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }
        .data-table th {
            background-color: #f1f5f9;
            color: #0f172a;
            font-size: 8.5px;
            font-weight: bold;
            text-transform: uppercase;
            padding: 7px 8px;
            border-top: 1px solid #cbd5e1;
            border-bottom: 2px solid #0f172a;
            text-align: left;
        }
        .data-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 9px;
            vertical-align: middle;
        }
        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }
        .text-success { color: #16a34a; }
        .text-danger { color: #dc2626; }
        .text-primary { color: #2563eb; }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
        }
        .badge-success { background-color: #dcfce7; color: #166534; }
        .badge-danger { background-color: #ffe4e6; color: #9f1239; }
        .badge-info { background-color: #e0f2fe; color: #075985; }
        .badge-secondary { background-color: #f1f5f9; color: #475569; }
        .footer-table {
            width: 100%;
            margin-top: 20px;
            border-top: 1px solid #cbd5e1;
            padding-top: 8px;
            font-size: 8px;
            color: #94a3b8;
        }
    </style>
</head>
<body>

    <!-- Header Banner -->
    <table class="header-table">
        <tr>
            <td style="border: none; padding: 0;">
                <div class="business-name">{{ $business->name ?? 'Hotel Management' }}</div>
                <div class="report-title">Hotel & Guest Lounge Financial Report</div>
            </td>
            <td style="border: none; padding: 0;" class="meta-info">
                <div><strong>Period:</strong> {{ ucfirst(str_replace('_', ' ', $dateRange)) }}</div>
                @if($startDate && $endDate)
                    <div><strong>Date:</strong> {{ $startDate->format('d M Y') }} - {{ $endDate->format('d M Y') }}</div>
                @endif
                <div><strong>Generated:</strong> {{ now()->format('d M Y, H:i') }}</div>
            </td>
        </tr>
    </table>

    <!-- Executive Summary KPI Cards -->
    <table class="kpi-table">
        <tr>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-card-title">Total Hotel Revenue</div>
                <div class="kpi-card-value text-primary">{{ $currency }} {{ number_format($totalHotelRevenue ?? $totalReservationRevenue, 2) }}</div>
                <div class="kpi-card-sub">
                    Rooms: <strong>{{ $currency }} {{ number_format($totalReservationRevenue, 2) }}</strong><br>
                    Folio Extras: <strong>+{{ $currency }} {{ number_format($folioExtraRevenue ?? 0, 2) }}</strong>
                </div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-card-title">Production Ingredient Usage</div>
                <div class="kpi-card-value" style="color: #d97706;">{{ $currency }} {{ number_format($productionUsageCost ?? $totalIngredientUsageCost ?? 0, 2) }}</div>
                <div class="kpi-card-sub">
                    Usage Cost: <strong>{{ $currency }} {{ number_format($productionUsageCost ?? 0, 2) }}</strong><br>
                    Food COGS: <strong>{{ $currency }} {{ number_format($foodCogs ?? 0, 2) }}</strong><br>
                    Finished Inv: <strong>{{ $currency }} {{ number_format($finishedFoodInventory ?? 0, 2) }}</strong><br>
                    Purchases: {{ $currency }} {{ number_format($totalIngredientPurchaseCost ?? 0, 2) }}
                </div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-card-title">Total Expenses (P&L)</div>
                <div class="kpi-card-value text-danger">{{ $currency }} {{ number_format($totalOperatingExpenses ?? $totalMaintenanceCost, 2) }}</div>
                <div class="kpi-card-sub">
                    Maintenance: {{ $currency }} {{ number_format($totalMaintenanceCost, 2) }}<br>
                    Food COGS: {{ $currency }} {{ number_format($foodCogs ?? 0, 2) }}<br>
                    Food Spoilage: {{ $currency }} {{ number_format($foodSpoilageCost ?? 0, 2) }}
                </div>
            </td>
            <td class="kpi-card" style="width: 25%;">
                <div class="kpi-card-title">Net Hotel Profit (P&L)</div>
                <div class="kpi-card-value {{ $netHotelProfit >= 0 ? 'text-success' : 'text-danger' }}">
                    {{ $currency }} {{ number_format($netHotelProfit, 2) }}
                </div>
                <div class="kpi-card-sub">
                    Margin: <strong>{{ $profitMargin }}%</strong> | <strong>{{ $netHotelProfit >= 0 ? 'Surplus' : 'Deficit' }}</strong>
                </div>
            </td>
        </tr>
    </table>

    <!-- Section 1: Detailed Reservation Ledger -->
    <div class="section-title">1. Room Reservation Ledger ({{ $totalReservationsCount }} Bookings)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 12%;">Booking #</th>
                <th style="width: 22%;">Guest Name</th>
                <th style="width: 15%;">Rooms</th>
                <th style="width: 18%;">Check-In / Out</th>
                <th style="width: 12%;" class="text-end">Total Amount</th>
                <th style="width: 10%;" class="text-end">Paid Amount</th>
                <th style="width: 6%;" class="text-center">Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse($reservations as $index => $res)
                <tr>
                    <td class="text-center fw-bold">{{ sprintf('%02d', $index + 1) }}</td>
                    <td class="fw-bold text-primary">#{{ $res->booking_number }}</td>
                    <td>
                        <div class="fw-bold">{{ $res->guest->full_name ?? 'N/A' }}</div>
                        <div style="font-size: 8px; color: #64748b;">{{ $res->guest->phone ?? '' }}</div>
                    </td>
                    <td>
                        @foreach($res->rooms as $r)
                            <span class="badge badge-secondary">Room {{ $r->room_number }}</span>
                        @endforeach
                    </td>
                    <td>{{ \Carbon\Carbon::parse($res->check_in_date)->format('d M Y') }} - {{ \Carbon\Carbon::parse($res->check_out_date)->format('d M Y') }}</td>
                    <td class="text-end fw-bold">{{ $currency }} {{ number_format($res->total_amount, 2) }}</td>
                    <td class="text-end fw-bold text-success">{{ $currency }} {{ number_format($res->paid_amount, 2) }}</td>
                    <td class="text-center">
                        @if($res->status === 'checked_in')
                            <span class="badge badge-info">Checked In</span>
                        @elseif($res->status === 'confirmed')
                            <span class="badge badge-success">Confirmed</span>
                        @else
                            <span class="badge badge-secondary">{{ ucfirst($res->status) }}</span>
                        @endif
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 15px; color: #64748b;">No room reservations recorded for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Section 2: Detailed Guest Folio Charges Ledger -->
    <div class="section-title" style="border-left-color: #10b981;">2. Guest Folio Charges & Extras Ledger ({{ $folioItems->count() }} Items)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 4%;">#</th>
                <th style="width: 14%;">Date / Time</th>
                <th style="width: 10%;">Folio #</th>
                <th style="width: 18%;">Guest</th>
                <th style="width: 10%;">Room</th>
                <th style="width: 14%;">Category</th>
                <th style="width: 20%;">Description</th>
                <th style="width: 10%;" class="text-end">Amount</th>
            </tr>
        </thead>
        <tbody>
            @forelse($folioItems as $index => $item)
                <tr>
                    <td class="text-center">{{ sprintf('%02d', $index + 1) }}</td>
                    <td>{{ $item->created_at->format('d M Y, H:i') }}</td>
                    <td class="fw-bold">#{{ $item->folio->folio_number ?? 'N/A' }}</td>
                    <td>{{ $item->folio->guest->full_name ?? 'N/A' }}</td>
                    <td>{{ $item->room ? 'Room ' . $item->room->room_number : '—' }}</td>
                    <td><span class="badge badge-info">{{ str_replace('_', ' ', $item->category) }}</span></td>
                    <td>{{ $item->description }}</td>
                    <td class="text-end fw-bold">{{ $currency }} {{ number_format($item->total_amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="text-center" style="padding: 15px; color: #64748b;">No Guest Folio transactions recorded for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Section 3: Detailed Maintenance Expense Ledger -->
    <div class="section-title">3. Maintenance & Facility Repair Ledger ({{ $totalMaintenanceCount }} Issues)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 15%;">Location / Room</th>
                <th style="width: 12%;">Category</th>
                <th style="width: 10%;">Priority</th>
                <th style="width: 33%;">Problem Description</th>
                <th style="width: 15%;">Assigned Technician</th>
                <th style="width: 10%;" class="text-end">Cost</th>
            </tr>
        </thead>
        <tbody>
            @forelse($maintenanceRequests as $index => $mt)
                <tr>
                    <td class="text-center fw-bold">{{ sprintf('%02d', $index + 1) }}</td>
                    <td class="fw-bold">
                        @if($mt->room)
                            Room {{ $mt->room->room_number }}
                        @else
                            {{ $mt->area ?: 'Facility Area' }}
                        @endif
                    </td>
                    <td><span class="badge badge-secondary">{{ ucfirst($mt->category) }}</span></td>
                    <td>
                        @if($mt->priority === 'emergency' || $mt->priority === 'high')
                            <span class="badge badge-danger">{{ strtoupper($mt->priority) }}</span>
                        @else
                            <span class="badge badge-secondary">{{ strtoupper($mt->priority) }}</span>
                        @endif
                    </td>
                    <td>{{ $mt->problem_description }}</td>
                    <td>{{ $mt->assignedStaff->name ?? 'Unassigned' }}</td>
                    <td class="text-end fw-bold">
                        @php
                            $act = (float) $mt->actual_cost;
                            $est = (float) $mt->estimated_cost;
                            $c = ($act > 0) ? $act : $est;
                        @endphp
                        {{ $currency }} {{ number_format($c, 2) }}
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="text-center" style="padding: 15px; color: #64748b;">No maintenance expenses recorded for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Section 4: Kitchen Ingredients & Raw Materials Usage Ledger -->
    <div class="section-title" style="border-left-color: #d97706;">4. Kitchen Ingredients & Raw Materials Usage Ledger ({{ $ingredientUsages->count() }} Items Consumed)</div>
    <table class="data-table">
        <thead>
            <tr>
                <th style="width: 5%;">#</th>
                <th style="width: 20%;">Usage Date</th>
                <th style="width: 30%;">Ingredient Name</th>
                <th style="width: 15%;">Qty Consumed</th>
                <th style="width: 15%;">Unit Cost</th>
                <th style="width: 15%;" class="text-end">Total Cost</th>
            </tr>
        </thead>
        <tbody>
            @forelse($ingredientUsages as $index => $usage)
                <tr>
                    <td class="text-center fw-bold">{{ sprintf('%02d', $index + 1) }}</td>
                    <td>{{ $usage->created_at->format('d M Y, H:i') }}</td>
                    <td class="fw-bold">{{ $usage->ingredientProduct->name ?? 'N/A' }}</td>
                    <td>{{ number_format($usage->actual_qty, 2) }} {{ $usage->ingredientProduct->unit->short_name ?? $usage->ingredientProduct->unit->name ?? 'Units' }}</td>
                    <td>{{ $currency }} {{ number_format($usage->unit_cost_snapshot > 0 ? $usage->unit_cost_snapshot : ($usage->actual_qty > 0 ? $usage->total_cost / $usage->actual_qty : 0), 2) }}</td>
                    <td class="text-end fw-bold text-danger">{{ $currency }} {{ number_format($usage->total_cost, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="6" class="text-center" style="padding: 15px; color: #64748b;">No raw kitchen ingredients consumption recorded for this period.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="footer-table">
        <tr>
            <td>StockFlow KP - Hotel & Guest Lounge Management System</td>
            <td class="text-end">Page 1 of 1</td>
        </tr>
    </table>

</body>
</html>
