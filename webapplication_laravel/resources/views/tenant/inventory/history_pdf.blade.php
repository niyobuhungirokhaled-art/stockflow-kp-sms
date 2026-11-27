<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ __('messages.stock_history') }} - {{ $product->name }}</title>
    <style>
        body {
            font-family: 'Helvetica', 'Arial', sans-serif;
            color: #1e293b;
            line-height: 1.4;
            font-size: 11px;
            margin: 0;
            padding: 0;
        }

        .header {
            text-align: center;
            border-bottom: 2px solid #1264f4;
            padding-bottom: 12px;
            margin-bottom: 16px;
        }

        .business-name {
            font-size: 18px;
            font-weight: bold;
            color: #1264f4;
            margin-bottom: 2px;
        }

        .report-title {
            font-size: 13px;
            font-weight: bold;
            color: #334155;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .metadata {
            font-size: 10px;
            color: #64748b;
            margin-top: 4px;
        }

        .product-card {
            background-color: #f8fafc;
            border: 1px solid #e2e8f0;
            border-radius: 6px;
            padding: 10px 14px;
            margin-bottom: 16px;
        }

        .product-card table {
            width: 100%;
            border-collapse: collapse;
            margin: 0;
        }

        .product-card td {
            padding: 3px 6px;
            border: none;
            font-size: 10px;
        }

        .product-card .label {
            color: #64748b;
            font-weight: 600;
        }

        .product-card .value {
            color: #0f172a;
            font-weight: bold;
        }

        .summary-cards {
            width: 100%;
            border-collapse: separate;
            border-spacing: 8px 0;
            margin-bottom: 16px;
        }

        .summary-card {
            padding: 8px 12px;
            text-align: center;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            background-color: #ffffff;
        }

        .summary-label {
            font-size: 9px;
            text-transform: uppercase;
            color: #64748b;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .summary-value {
            font-size: 13px;
            font-weight: bold;
        }

        .text-success { color: #16a34a; }
        .text-danger { color: #dc2626; }
        .text-primary { color: #2563eb; }

        table.movements-table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }

        table.movements-table th {
            background-color: #f1f5f9;
            color: #475569;
            font-weight: bold;
            text-align: left;
            padding: 6px 8px;
            border-bottom: 2px solid #cbd5e1;
            font-size: 9px;
            text-transform: uppercase;
        }

        table.movements-table td {
            padding: 6px 8px;
            border-bottom: 1px solid #e2e8f0;
            font-size: 10px;
        }

        .text-end { text-align: right; }
        .text-center { text-align: center; }
        .fw-bold { font-weight: bold; }

        .badge {
            padding: 2px 6px;
            border-radius: 4px;
            font-size: 8px;
            font-weight: bold;
            text-transform: uppercase;
            display: inline-block;
        }

        .badge-sale { background-color: #fee2e2; color: #ef3340; }
        .badge-purchase { background-color: #dcfce7; color: #15803d; }
        .badge-opening { background-color: #e0f2fe; color: #0369a1; }
        .badge-adjustment { background-color: #fef3c7; color: #b45309; }
        .badge-return { background-color: #faf5ff; color: #6b21a8; }
        .badge-transfer-in { background-color: #e0f2fe; color: #0284c7; }
        .badge-transfer-out { background-color: #fff7ed; color: #c2410c; }

        .footer {
            position: fixed;
            bottom: 20px;
            left: 0;
            right: 0;
            text-align: center;
            font-size: 9px;
            color: #94a3b8;
            border-top: 1px solid #e2e8f0;
            padding-top: 8px;
        }
    </style>
</head>
<body>
    <div class="header">
        <div class="business-name">{{ $business->name }}</div>
        <div class="report-title">{{ __('messages.stock_history_report') ?? 'Stock History Report' }}</div>
        <div class="metadata">
            {{ __('messages.branch') }}: <strong>{{ $selectedBranch ? $selectedBranch->name : __('messages.all_branches') }}</strong> | 
            @if($startDate || $endDate)
                {{ __('messages.period') }}: <strong>{{ $startDate ?? '...' }}</strong> {{ __('messages.to') }} <strong>{{ $endDate ?? '...' }}</strong> | 
            @endif
            {{ __('messages.generated_at') ?? 'Generated' }}: {{ date('Y-m-d H:i') }}
        </div>
    </div>

    <div class="product-card">
        <table>
            <tr>
                <td class="label" style="width: 15%;">{{ __('messages.product') }}:</td>
                <td class="value" style="width: 35%;">{{ $product->name }}</td>
                <td class="label" style="width: 15%;">{{ __('messages.sku') }}:</td>
                <td class="value" style="width: 35%;">{{ $product->sku ?? 'N/A' }}</td>
            </tr>
            <tr>
                <td class="label">{{ __('messages.category') }}:</td>
                <td class="value">{{ $product->category->name ?? 'N/A' }}</td>
                <td class="label">{{ __('messages.unit') }}:</td>
                <td class="value">{{ $product->unit->name ?? 'N/A' }} ({{ $product->unit->short_name ?? 'pcs' }})</td>
            </tr>
            <tr>
                <td class="label">{{ __('messages.sell_price') }}:</td>
                <td class="value">{{ business_setting('currency', 'TZS') }} {{ number_format($product->sell_price, 2) }} / {{ ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs') }}</td>
                <td class="label">{{ __('messages.buy_price') }}:</td>
                <td class="value">{{ business_setting('currency', 'TZS') }} {{ number_format($product->buy_price, 2) }} / {{ ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs') }}</td>
            </tr>
        </table>
        <div class="metadata">@include('tenant.inventory.partials.unit-note') Current product prices are shown above.</div>
    </div>

    <table class="summary-cards">
        <tr>
            <td class="summary-card" style="width: 33.33%;">
                <div class="summary-label">{{ __('messages.total_stock_added') ?? 'Total Stock Added (+)' }}</div>
                <div class="summary-value text-success">@include('tenant.inventory.partials.quantity', ['quantity' => $totalIn, 'prefix' => '+', 'pdf' => true])</div>
            </td>
            <td class="summary-card" style="width: 33.33%;">
                <div class="summary-label">{{ __('messages.total_stock_reduced') ?? 'Total Stock Reduced (-)' }}</div>
                <div class="summary-value text-danger">@include('tenant.inventory.partials.quantity', ['quantity' => $totalOut, 'prefix' => '-', 'pdf' => true])</div>
            </td>
            <td class="summary-card" style="width: 33.33%;">
                <div class="summary-label">{{ __('messages.net_stock_movement') ?? 'Net Movement' }}</div>
                <div class="summary-value {{ $netMovement >= 0 ? 'text-primary' : 'text-danger' }}">
                    @include('tenant.inventory.partials.quantity', ['quantity' => $netMovement, 'prefix' => $netMovement >= 0 ? '+' : '', 'pdf' => true])
                </div>
            </td>
        </tr>
    </table>

    @php
        $currency = business_setting('currency', 'TZS');
        $unitLabel = ($product->unit->short_name ?? null) ?: ($product->unit->name ?? 'pcs');
        $batches = $batches ?? collect();
    @endphp

    <table class="movements-table">
        <thead>
            <tr>
                <th style="width: 14%;">{{ __('messages.date') }} & {{ __('messages.time') }}</th>
                <th style="width: 11%;">{{ __('messages.branch') }}</th>
                <th class="text-center" style="width: 11%;">{{ __('messages.type') ?? 'Type' }}</th>
                <th class="text-center" style="width: 9%;">{{ __('messages.quantity') }}</th>
                <th class="text-center" style="width: 9%;">{{ __('messages.before') ?? 'Before' }}</th>
                <th class="text-center" style="width: 9%;">{{ __('messages.after') ?? 'After' }}</th>
                <th style="width: 13%;">{{ __('messages.reference') }}</th>
                <th style="width: 14%;">Batch & Buy Price</th>
                <th style="width: 10%;">Sold / Recorded By</th>
            </tr>
        </thead>
        <tbody>
            @forelse($movements as $movement)
            @php
                $isPositive = in_array($movement->type, ['purchase', 'adjustment_add', 'opening_stock', 'return_in', 'sale_return', 'add', 'transfer_in', 'transfer_cancel']);
                $typeClass = $isPositive ? 'purchase' : 'sale';
                if ($movement->type === 'opening_stock') $typeClass = 'opening';
                if (str_contains($movement->type, 'adjustment')) $typeClass = 'adjustment';
                if (str_contains($movement->type, 'return')) $typeClass = 'return';
                if ($movement->type === 'transfer_in' || $movement->type === 'transfer_cancel') $typeClass = 'transfer-in';
                if ($movement->type === 'transfer_out') $typeClass = 'transfer-out';

                $typeLabel = str_replace('_', ' ', ucfirst($movement->type));

                $actorUser = ($movement->reference instanceof \App\Models\Sale ? $movement->reference->creator : null)
                    ?? $movement->creator
                    ?? ($movement->reference instanceof \App\Models\SaleReturn ? $movement->reference->returnedBy : null);
                $actorName = $actorUser?->name ?: (trim(($actorUser?->first_name ?? '') . ' ' . ($actorUser?->last_name ?? '')) ?: 'System');

                $batchTextParts = [];
                if ($movement->relationLoaded('allocations') && $movement->allocations->isNotEmpty()) {
                    foreach ($movement->allocations as $alloc) {
                        $pi = $alloc->purchaseItem;
                        $purNo = $pi?->purchase?->purchase_no ?? ('Batch #' . $alloc->purchase_item_id);
                        $bCost = (float) ($alloc->unit_cost ?: ($pi?->effective_buy_price ?? $pi?->buy_price ?? $movement->unit_cost ?? 0));
                        $batchTextParts[] = $purNo . ' (' . $currency . ' ' . number_format($bCost, 2) . ')';
                    }
                } elseif ($movement->reference instanceof \App\Models\Purchase) {
                    $pi = ($movement->reference->items ?? collect())->firstWhere('product_id', $product->id)
                        ?? $batches->firstWhere('purchase_id', $movement->reference_id);
                    $bCost = (float) ($pi?->effective_buy_price ?? $pi?->buy_price ?? $movement->unit_cost ?? $product->buy_price ?? 0);
                    $purNo = $movement->reference->purchase_no ?? ('Purchase #' . $movement->reference_id);
                    $batchTextParts[] = $purNo . ' (' . $currency . ' ' . number_format($bCost, 2) . ')';
                } else {
                    $bCost = (float) ($movement->unit_cost ?: ($product->buy_price ?? 0));
                    if ($bCost > 0) {
                        $batchTextParts[] = $currency . ' ' . number_format($bCost, 2);
                    }
                }
            @endphp
            <tr>
                <td>{{ $movement->created_at->format('Y-m-d H:i') }}</td>
                <td>{{ $movement->branch->name ?? '-' }}</td>
                <td class="text-center">
                    <span class="badge badge-{{ $typeClass }}">{{ $typeLabel }}</span>
                </td>
                <td class="text-center fw-bold {{ $isPositive ? 'text-success' : 'text-danger' }}">
                    @include('tenant.inventory.partials.quantity', ['quantity' => $movement->quantity, 'prefix' => $isPositive ? '+' : '-', 'pdf' => true])
                </td>
                <td class="text-center">@include('tenant.inventory.partials.quantity', ['quantity' => $movement->before_quantity, 'pdf' => true])</td>
                <td class="text-center fw-bold">@include('tenant.inventory.partials.quantity', ['quantity' => $movement->after_quantity, 'pdf' => true])</td>
                <td>
                    @if($movement->reference instanceof \App\Models\Purchase)
                        {{ $movement->reference->purchase_no ?? ('Purchase #' . $movement->reference_id) }}
                    @elseif($movement->reference instanceof \App\Models\Sale)
                        Sale {{ $movement->reference->sale_no }}
                    @else
                        {{ $movement->note ?? '-' }}
                    @endif
                </td>
                <td>{{ !empty($batchTextParts) ? implode(', ', $batchTextParts) : '-' }}</td>
                <td>{{ $actorName }}</td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="text-center" style="padding: 20px;">
                    {{ __('messages.no_data_found') ?? 'No stock movements recorded.' }}
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    <div class="footer">
        {{ $business->name }} - {{ __('messages.stock_history_report') ?? 'Product Stock History Report' }} | 
        {{ __('messages.generated_by') ?? 'Generated by' }}: {{ auth()->user()->name ?? trim((auth()->user()->first_name ?? '') . ' ' . (auth()->user()->last_name ?? '')) }}
    </div>
</body>
</html>
