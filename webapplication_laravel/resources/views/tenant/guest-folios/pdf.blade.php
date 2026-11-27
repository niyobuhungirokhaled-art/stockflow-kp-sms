<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Guest Folio - {{ $guestFolio->folio_number }}</title>
    <style>
        @page {
            margin: 14px 20px;
        }
        body {
            font-family: 'Helvetica Neue', Helvetica, Arial, sans-serif;
            color: #1e293b;
            font-size: 9.5px;
            line-height: 1.25;
            margin: 0;
            padding: 0;
        }
        .w-100 { width: 100%; }
        .text-center { text-align: center; }
        .text-end { text-align: right; }
        .text-start { text-align: left; }
        .fw-bold { font-weight: bold; }
        .text-muted { color: #64748b; }
        .text-primary { color: #1e40af; }
        .text-success { color: #15803d; }
        .text-danger { color: #b91c1c; }
        .text-warning { color: #b45309; }
        
        .header-table {
            width: 100%;
            border-bottom: 2px solid #1e40af;
            padding-bottom: 6px;
            margin-bottom: 8px;
        }
        .header-table td {
            vertical-align: middle;
        }
        .company-title {
            font-size: 16px;
            font-weight: bold;
            color: #0f172a;
            margin: 0;
            text-transform: uppercase;
        }
        .folio-title {
            font-size: 15px;
            font-weight: bold;
            color: #1e40af;
            text-align: right;
            margin: 0;
        }
        
        .details-table {
            width: 100%;
            margin-bottom: 8px;
            border-spacing: 0;
        }
        .details-table td {
            vertical-align: top;
            width: 50%;
        }
        .card-box {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 6px 8px;
            margin-right: 4px;
        }
        .card-box-right {
            background-color: #f8fafc;
            border: 1px solid #cbd5e1;
            border-radius: 5px;
            padding: 6px 8px;
            margin-left: 4px;
        }
        
        .card-title {
            font-size: 10px;
            font-weight: bold;
            color: #0f172a;
            border-bottom: 1px solid #cbd5e1;
            padding-bottom: 3px;
            margin-bottom: 4px;
            text-transform: uppercase;
        }
        .info-row {
            margin-bottom: 2px;
        }
        .info-label {
            color: #64748b;
            font-weight: bold;
            display: inline-block;
            width: 85px;
        }
        
        .summary-table {
            width: 100%;
            margin-bottom: 8px;
            border-collapse: collapse;
        }
        .summary-table td {
            padding: 5px 4px;
            border: 1px solid #cbd5e1;
            text-align: center;
            background-color: #f1f5f9;
            font-size: 9px;
        }
        .summary-box-primary {
            background-color: #1e40af !important;
            color: #ffffff !important;
        }
        .summary-box-success {
            background-color: #15803d !important;
            color: #ffffff !important;
        }
        
        .section-header {
            font-weight: bold;
            color: #1e40af;
            font-size: 10px;
            margin-bottom: 4px;
            text-transform: uppercase;
        }
        
        .ledger-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 8px;
        }
        .ledger-table th {
            background-color: #1e293b;
            color: #ffffff;
            font-size: 9px;
            text-transform: uppercase;
            padding: 4px 6px;
            text-align: left;
            border: 1px solid #1e293b;
        }
        .ledger-table td {
            padding: 4px 6px;
            border-bottom: 1px solid #e2e8f0;
            border-left: 1px solid #f1f5f9;
            border-right: 1px solid #f1f5f9;
            font-size: 9px;
        }
        .ledger-table tr:nth-child(even) {
            background-color: #f8fafc;
        }
        .product-tag {
            background-color: #dbeafe;
            color: #1e40af;
            padding: 1px 4px;
            border-radius: 2px;
            font-size: 8.5px;
            font-weight: bold;
            display: inline-block;
            margin-top: 1px;
        }
        .void-row {
            text-decoration: line-through;
            color: #94a3b8;
        }
        
        .footer-signatures {
            margin-top: 12px;
            width: 100%;
        }
        .footer-signatures td {
            width: 50%;
            vertical-align: bottom;
            padding-top: 20px;
        }
        .signature-line {
            border-top: 1px solid #64748b;
            width: 75%;
            text-align: center;
            padding-top: 3px;
            font-size: 9px;
            color: #475569;
        }
    </style>
</head>
<body>

    <!-- Header Section -->
    <table class="header-table">
        <tr>
            <td>
                <div class="company-title">{{ $guestFolio->business->name ?? 'Hotel Management' }}</div>
                <div class="text-muted">
                    {{ $guestFolio->branch->name ?? '' }} 
                    @if($guestFolio->business?->phone) | Phone: {{ $guestFolio->business->phone }} @endif
                    @if($guestFolio->business?->email) | Email: {{ $guestFolio->business->email }} @endif
                </div>
            </td>
            <td class="text-end">
                <div class="folio-title">GUEST FOLIO</div>
                <div class="fw-bold" style="font-size: 11px;">#{{ $guestFolio->folio_number }}</div>
                <div class="text-muted">Status: <strong style="color: {{ $guestFolio->status === 'open' ? '#15803d' : '#475569' }}">{{ strtoupper($guestFolio->status) }}</strong></div>
            </td>
        </tr>
    </table>

    <!-- Info Cards Section -->
    <table class="details-table">
        <tr>
            <td>
                <div class="card-box">
                    <div class="card-title">Guest Profile</div>
                    <div class="info-row"><span class="info-label">Guest Name:</span> <strong>{{ $guestFolio->guest->full_name ?? 'Walk-in Guest' }}</strong></div>
                    <div class="info-row"><span class="info-label">Phone:</span> {{ $guestFolio->guest->phone ?? 'N/A' }}</div>
                    <div class="info-row"><span class="info-label">Email:</span> {{ $guestFolio->guest->email ?? 'N/A' }}</div>
                    @if($guestFolio->guest?->id_number)
                        <div class="info-row"><span class="info-label">ID/Passport:</span> {{ $guestFolio->guest->id_type ?? 'ID' }}: {{ $guestFolio->guest->id_number }}</div>
                    @endif
                </div>
            </td>
            <td>
                <div class="card-box-right">
                    <div class="card-title">Stay & Room Info</div>
                    <div class="info-row">
                        <span class="info-label">Assigned Room:</span> 
                        <strong>{{ $guestFolio->checkIn?->room?->room_number ? 'Room ' . $guestFolio->checkIn->room->room_number : 'Unassigned' }}</strong>
                        @if($guestFolio->checkIn?->room?->roomType?->name) ({{ $guestFolio->checkIn->room->roomType->name }}) @endif
                    </div>
                    <div class="info-row"><span class="info-label">Booking Ref:</span> #{{ $guestFolio->reservation->booking_number ?? 'N/A' }}</div>
                    <div class="info-row"><span class="info-label">Check-In ID:</span> #{{ $guestFolio->check_in_id ?? 'N/A' }}</div>
                    <div class="info-row"><span class="info-label">Opened Date:</span> {{ $guestFolio->opened_at?->format('d M Y, H:i') ?? 'N/A' }}</div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Financial Summary Cards -->
    <table class="summary-table">
        <tr>
            <td>
                <div class="text-muted" style="font-size: 8px;">SUBTOTAL</div>
                <div class="fw-bold">{{ number_format($guestFolio->subtotal, 2) }} {{ $guestFolio->currency }}</div>
            </td>
            <td>
                <div class="text-muted" style="font-size: 8px;">DISCOUNTS</div>
                <div class="fw-bold text-warning">-{{ number_format($guestFolio->discount_total, 2) }}</div>
            </td>
            <td>
                <div class="text-muted" style="font-size: 8px;">TAXES</div>
                <div class="fw-bold">{{ number_format($guestFolio->tax_total, 2) }}</div>
            </td>
            <td>
                <div class="text-muted" style="font-size: 8px;">TOTAL CHARGES</div>
                <div class="fw-bold text-primary">{{ number_format($guestFolio->charges_total, 2) }}</div>
            </td>
            <td>
                <div class="text-muted" style="font-size: 8px;">TOTAL PAYMENTS</div>
                <div class="fw-bold text-success">{{ number_format($guestFolio->payments_total, 2) }}</div>
            </td>
            <td class="{{ $guestFolio->balance_due <= 0 ? 'summary-box-success' : 'summary-box-primary' }}">
                <div style="font-size: 8px; opacity: 0.9;">BALANCE DUE</div>
                <div class="fw-bold" style="font-size: 11px;">{{ number_format($guestFolio->balance_due, 2) }} {{ $guestFolio->currency }}</div>
            </td>
        </tr>
    </table>

    <!-- Ledger Items Table -->
    <div class="section-header">Folio Ledger Items</div>
    <table class="ledger-table">
        <thead>
            <tr>
                <th style="width: 20px;">#</th>
                <th style="width: 80px;">Date & Time</th>
                <th style="width: 75px;">Category</th>
                <th style="width: 45px;">Type</th>
                <th>Description / Product Details</th>
                <th style="width: 40px;">Room</th>
                <th style="width: 25px;" class="text-center">Qty</th>
                <th style="width: 60px;" class="text-end">Unit Price</th>
                <th style="width: 70px;" class="text-end">Total Amount ({{ $guestFolio->currency }})</th>
            </tr>
        </thead>
        <tbody>
            @forelse($guestFolio->items->reject(fn($i) => $i->isVoided()) as $item)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $item->posted_at?->format('d M Y, H:i') ?? $item->created_at->format('d M Y, H:i') }}</td>
                    <td>{{ str_replace('_', ' ', strtoupper($item->category)) }}</td>
                    <td>
                        <strong>{{ strtoupper($item->entry_type) }}</strong>
                    </td>
                    <td>
                        <div class="fw-bold">{{ $item->description }}</div>
                        @if($item->item_products_summary)
                            <div class="product-tag">Item: {{ $item->item_products_summary }}</div>
                        @endif
                    </td>
                    <td>{{ $item->room?->room_number ? 'Rm ' . $item->room->room_number : '—' }}</td>
                    <td class="text-center">{{ number_format($item->quantity, 0) }}</td>
                    <td class="text-end">{{ number_format($item->unit_price, 2) }}</td>
                    <td class="text-end fw-bold">{{ $item->decreasesBalance() ? '-' : '' }}{{ number_format($item->total_amount, 2) }}</td>
                </tr>
            @empty
                <tr>
                    <td colspan="9" class="text-center text-muted" style="padding: 10px;">No active ledger entries recorded.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <!-- Payment Allocations Table if present -->
    @php
        $activePayments = $guestFolio->paymentAllocations->reject(fn($p) => $p->isVoided());
    @endphp
    @if($activePayments->count() > 0)
        <div class="section-header" style="color: #15803d; margin-top: 6px;">Payment Receipts History</div>
        <table class="ledger-table">
            <thead>
                <tr>
                    <th style="width: 20px;">#</th>
                    <th style="width: 90px;">Payment Date</th>
                    <th style="width: 80px;">Method</th>
                    <th>Reference / Notes</th>
                    <th style="width: 80px;" class="text-end">Amount Paid ({{ $guestFolio->currency }})</th>
                </tr>
            </thead>
            <tbody>
                @foreach($activePayments as $payment)
                    <tr>
                        <td>{{ $loop->iteration }}</td>
                        <td>{{ $payment->payment_date?->format('d M Y, H:i') ?? $payment->created_at->format('d M Y, H:i') }}</td>
                        <td><strong>{{ str_replace('_', ' ', strtoupper($payment->payment_method)) }}</strong></td>
                        <td>{{ $payment->reference_number ? 'Ref: ' . $payment->reference_number : ($payment->notes ?? 'Payment Receipt') }}</td>
                        <td class="text-end fw-bold text-success">{{ number_format($payment->amount, 2) }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    <!-- Footer / Signatures -->
    <table class="footer-signatures">
        <tr>
            <td>
                <div class="signature-line">Guest Signature</div>
            </td>
            <td class="text-end">
                <div class="signature-line" style="margin-left: auto;">Authorized Staff Signature</div>
            </td>
        </tr>
    </table>

    <div class="text-center text-muted" style="margin-top: 10px; font-size: 8.5px; border-top: 1px solid #e2e8f0; padding-top: 4px;">
        Thank you for staying with {{ $guestFolio->business->name ?? 'us' }}! Printed on {{ now()->format('d M Y, h:i A') }}
    </div>

</body>
</html>
