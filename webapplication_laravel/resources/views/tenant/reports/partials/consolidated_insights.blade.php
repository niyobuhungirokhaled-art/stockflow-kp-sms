@php
    $currency = business_setting('currency', 'TZS');
    $insightMoney = fn ($value) => $currency.' '.number_format((float) $value, 0);
    $branchNames = $branches->pluck('name', 'id');
    $totalTransactions = array_sum(array_column($branchMetrics, 'sales_count'));
    $grossProfitTotal = $grandSummary['total_sales'] - $grandSummary['cogs'];
    $prevGrossProfit = ($insights['previous']['revenue'] ?? 0) - ($insights['previous']['cogs'] ?? 0);
    $comparisonRows = [
        ['Revenue', $grandSummary['total_sales'], $insights['previous']['revenue'] ?? 0, true, false],
        ['Gross Profit', $grossProfitTotal, $prevGrossProfit, true, false],
        ['Net Profit', $grandSummary['net_profit'], $insights['previous']['profit'] ?? 0, true, false],
        ['Operating Expenses (OPEX)', $grandSummary['operating_expenses'] ?? 0, $insights['previous']['opex'] ?? 0, true, true],
        ['Stock Losses / Shrinkage', $grandSummary['adjustment_losses'] ?? 0, $insights['previous']['losses'] ?? 0, true, true],
        ['Sales Orders', $totalTransactions, $insights['previous']['transactions'] ?? 0, false, false],
    ];
    $paymentMatrix = $insights['paymentMatrix'] ?? [];
    $paymentTotals = $insights['paymentTotals'] ?? [
        'cash' => 0, 'mobile_money' => 0, 'bank_card' => 0, 'other' => 0,
        'total_collected' => 0, 'period_credit' => 0, 'outstanding_receivables' => 0,
    ];
    $turnoverMap = $insights['turnover'] ?? [];
    $targetsMap = $insights['targets'] ?? [];
    $deadSummary = $insights['deadStockSummary'] ?? [
        '60_89_count' => 0, '60_89_value' => 0, '90_plus_count' => 0, '90_plus_value' => 0, 'total_value' => 0, 'by_branch' => [],
    ];
    $overallStockToSales = $grandSummary['total_sales'] > 0
        ? round($grandSummary['stock_value'] / $grandSummary['total_sales'], 2)
        : null;
    $overallDailyCogs = ($insights['days'] ?? 1) > 0 ? ($grandSummary['cogs'] / ($insights['days'] ?? 1)) : 0;
    $overallCoverDays = $overallDailyCogs > 0 ? round($grandSummary['stock_value'] / $overallDailyCogs, 1) : null;
@endphp

<!-- SECTION 1: FINANCIAL BREAKDOWN & PERIOD-OVER-PERIOD COMPARISON -->
<div class="row g-4 mb-4">
    <!-- Financial Structure (COGS, OPEX, Stock Losses, Net Profit) -->
    <div class="col-12 col-xl-7" id="section-financial-breakdown">
        <div class="sf-card h-100">
            <div class="p-4 pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
                <div>
                    <h2 class="h6 fw-bold mb-0 text-dark">Financial Structure &amp; Cost Analysis</h2>
                    <p class="small text-secondary mb-0">Cost of Goods Sold (COGS), Operating Overhead (OPEX), and Stock Shrinkage per branch.</p>
                </div>
                @if(auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('view_reports'))
                    <div class="d-flex gap-2">
                        <a href="{{ route('tenant.reports.consolidated.export-excel', $filters) }}" class="btn btn-sm sf-btn-action fw-medium rounded-2">
                            <i class="bi bi-file-earmark-excel text-success me-1"></i>Excel
                        </a>
                        <a href="{{ route('tenant.reports.consolidated.export-pdf', $filters) }}" class="btn btn-sm sf-btn-action fw-medium rounded-2">
                            <i class="bi bi-file-earmark-pdf text-danger me-1"></i>PDF
                        </a>
                    </div>
                @endif
            </div>
            <div class="table-responsive">
                <table class="table sf-table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Branch</th>
                            <th class="text-end">COGS</th>
                            <th class="text-end">Gross Profit</th>
                            <th class="text-end">OPEX</th>
                            <th class="text-end">Stock Losses</th>
                            <th class="text-end pe-4">Net Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($branchMetrics as $branch)
                            @php $branchGross = $branch['total_sales'] - $branch['cogs']; @endphp
                            <tr>
                                <td class="ps-4 fw-semibold text-dark">{{ $branch['name'] }}</td>
                                <td class="text-end text-nowrap text-secondary">{{ $insightMoney($branch['cogs']) }}</td>
                                <td class="text-end text-nowrap fw-medium text-dark">{{ $insightMoney($branchGross) }}</td>
                                <td class="text-end text-nowrap text-secondary">{{ $insightMoney($branch['operating_expenses']) }}</td>
                                <td class="text-end text-nowrap {{ $branch['adjustment_losses'] > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">{{ $insightMoney($branch['adjustment_losses']) }}</td>
                                <td class="text-end pe-4 text-nowrap fw-semibold {{ $branch['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $insightMoney($branch['net_profit']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                    <tfoot>
                        <tr>
                            <td class="ps-4">Consolidated Total</td>
                            <td class="text-end text-nowrap text-secondary">{{ $insightMoney($grandSummary['cogs']) }}</td>
                            <td class="text-end text-nowrap text-dark">{{ $insightMoney($grossProfitTotal) }}</td>
                            <td class="text-end text-nowrap text-secondary">{{ $insightMoney($grandSummary['operating_expenses']) }}</td>
                            <td class="text-end text-nowrap text-danger">{{ $insightMoney($grandSummary['adjustment_losses']) }}</td>
                            <td class="text-end pe-4 text-nowrap {{ $grandSummary['net_profit'] >= 0 ? 'text-success' : 'text-danger' }}">{{ $insightMoney($grandSummary['net_profit']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <!-- Period-over-Period Comparison -->
    <div class="col-12 col-xl-5">
        <div class="sf-card h-100">
            <div class="p-4 pb-3 border-bottom">
                <h2 class="h6 fw-bold mb-0 text-dark">Period-over-Period Performance</h2>
                <p class="small text-secondary mb-0">
                    Comparing current period vs previous cycle ({{ $insights['previousStart']->format('d M') }} &ndash; {{ $insights['previousEnd']->format('d M Y') }}).
                </p>
            </div>
            <div class="table-responsive">
                <table class="table sf-table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Metric</th>
                            <th class="text-end">Previous</th>
                            <th class="text-end">Current</th>
                            <th class="text-end pe-4">Change</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($comparisonRows as [$label, $current, $previous, $isCurrency, $invertColor])
                            @php
                                $delta = \App\Services\Tenant\Reports\ConsolidatedInsightsService::change((float) $current, (float) $previous);
                                $isPositiveGood = !$invertColor;
                                $badgeClass = $delta === null
                                    ? 'sf-delta-neutral'
                                    : (($delta >= 0 && $isPositiveGood) || ($delta <= 0 && !$isPositiveGood)
                                        ? 'sf-delta-up'
                                        : 'sf-delta-down');
                            @endphp
                            <tr>
                                <td class="ps-4 fw-medium text-dark">{{ $label }}</td>
                                <td class="text-end text-muted text-nowrap">{{ $isCurrency ? $insightMoney($previous) : number_format($previous, 0) }}</td>
                                <td class="text-end fw-semibold text-dark text-nowrap">{{ $isCurrency ? $insightMoney($current) : number_format($current, 0) }}</td>
                                <td class="text-end pe-4 text-nowrap">
                                    <span class="sf-delta-badge {{ $badgeClass }}">
                                        @if($delta === null)
                                            &mdash;
                                        @else
                                            {{ $delta > 0 ? '+' : '' }}{{ $delta }}%
                                        @endif
                                    </span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- SECTION 2: TARGET VS ACTUAL BENCHMARKS -->
<div class="sf-card p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0 text-dark">Branch Sales Target vs Actual Performance</h2>
            <p class="small text-secondary mb-0">Performance against internal revenue target (+10% baseline vs previous period).</p>
        </div>
    </div>
    <div class="row g-3">
        @foreach($branchMetrics as $branch)
            @php
                $t = $targetsMap[$branch['id']] ?? [
                    'actual' => $branch['total_sales'],
                    'target' => max(1, $branch['total_sales']),
                    'achievement_percent' => 100.0,
                    'growth_percent' => null,
                ];
                $pct = (float) ($t['achievement_percent'] ?? 0);
                $barWidth = max(2, min(100, $pct));
                $barColor = $pct >= 100 ? 'bg-success' : ($pct >= 70 ? 'bg-primary' : ($pct >= 40 ? 'bg-warning' : 'bg-danger'));
                $growth = $t['growth_percent'] ?? null;
            @endphp
            <div class="col-12 col-md-6">
                <div class="border rounded-3 p-3 sf-inner-box h-100">
                    <div class="d-flex justify-content-between align-items-center mb-1">
                        <div class="fw-semibold text-dark">{{ $branch['name'] }}</div>
                        <div class="d-flex align-items-center gap-2">
                            @if($growth !== null)
                                <span class="sf-delta-badge {{ $growth >= 0 ? 'sf-delta-up' : 'sf-delta-down' }}">
                                    {{ $growth > 0 ? '+' : '' }}{{ $growth }}% vs prev
                                </span>
                            @endif
                            <span class="sf-delta-badge {{ $pct >= 100 ? 'sf-delta-up' : 'sf-delta-neutral' }}">
                                {{ number_format($pct, 1) }}% of Target
                            </span>
                        </div>
                    </div>
                    <div class="d-flex justify-content-between small text-secondary mb-2" style="font-size: 11.5px;">
                        <span>Actual: <strong class="text-dark">{{ $insightMoney($t['actual']) }}</strong></span>
                        <span>Target: <strong class="text-dark">{{ $insightMoney($t['target']) }}</strong></span>
                    </div>
                    <div class="progress" style="height: 7px; background-color: var(--cd-progress-track);">
                        <div class="progress-bar {{ $barColor }} rounded-pill" style="width: {{ $barWidth }}%"></div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- SECTION 3: CASH FLOW, PAYMENT MODES & RECEIVABLES -->
<div class="sf-card mb-4" id="section-payment-modes">
    <div class="p-4 pb-3 border-bottom">
        <h2 class="h6 fw-bold mb-0 text-dark">Payment Methods &amp; Accounts Receivable</h2>
        <p class="small text-secondary mb-0">Total cash collections, digital payments, and outstanding credit balances across branches.</p>
    </div>

    <!-- Payment Mode Summary Boxes -->
    <div class="p-4 pb-0">
        <div class="row g-3 mb-3">
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 sf-inner-box">
                    <div class="small text-secondary fw-medium">Cash Collections</div>
                    <div class="h6 fw-bold text-dark mb-0 mt-1">{{ $insightMoney($paymentTotals['cash']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 sf-inner-box">
                    <div class="small text-secondary fw-medium">Mobile Money (M-Pesa / Tigo / Airtel)</div>
                    <div class="h6 fw-bold text-dark mb-0 mt-1">{{ $insightMoney($paymentTotals['mobile_money']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 sf-inner-box">
                    <div class="small text-secondary fw-medium">Bank &amp; POS Card</div>
                    <div class="h6 fw-bold text-dark mb-0 mt-1">{{ $insightMoney($paymentTotals['bank_card'] + $paymentTotals['other']) }}</div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="border rounded-3 p-3 sf-inner-box">
                    <div class="small text-danger fw-medium">Outstanding Receivables (Credit)</div>
                    <div class="h6 fw-bold text-danger mb-0 mt-1">{{ $insightMoney($paymentTotals['outstanding_receivables']) }}</div>
                    <div class="small text-secondary" style="font-size: 11px;">Period Credit: {{ $insightMoney($paymentTotals['period_credit']) }}</div>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive">
        <table class="table sf-table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Branch</th>
                    <th class="text-end">Cash</th>
                    <th class="text-end">Mobile Money</th>
                    <th class="text-end">Bank / Card</th>
                    <th class="text-end">Total Collected</th>
                    <th class="text-end">Period Credit</th>
                    <th class="text-end pe-4">Total Outstanding Debt</th>
                </tr>
            </thead>
            <tbody>
                @foreach($branches as $branch)
                    @php
                        $pm = $paymentMatrix[$branch->id] ?? [
                            'cash' => 0, 'mobile_money' => 0, 'bank_card' => 0, 'other' => 0,
                            'total_collected' => 0, 'period_credit' => 0, 'outstanding_receivables' => 0,
                        ];
                    @endphp
                    <tr>
                        <td class="ps-4 fw-semibold text-dark">{{ $branch->name }}</td>
                        <td class="text-end text-nowrap text-secondary">{{ $insightMoney($pm['cash']) }}</td>
                        <td class="text-end text-nowrap text-secondary">{{ $insightMoney($pm['mobile_money']) }}</td>
                        <td class="text-end text-nowrap text-secondary">{{ $insightMoney($pm['bank_card'] + $pm['other']) }}</td>
                        <td class="text-end text-nowrap fw-semibold text-dark">{{ $insightMoney($pm['total_collected']) }}</td>
                        <td class="text-end text-nowrap text-secondary">{{ $insightMoney($pm['period_credit']) }}</td>
                        <td class="text-end pe-4 text-nowrap fw-semibold {{ $pm['outstanding_receivables'] > 0 ? 'text-danger' : 'text-muted' }}">
                            {{ $insightMoney($pm['outstanding_receivables']) }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
            <tfoot>
                <tr>
                    <td class="ps-4">Consolidated Total</td>
                    <td class="text-end text-nowrap text-secondary">{{ $insightMoney($paymentTotals['cash']) }}</td>
                    <td class="text-end text-nowrap text-secondary">{{ $insightMoney($paymentTotals['mobile_money']) }}</td>
                    <td class="text-end text-nowrap text-secondary">{{ $insightMoney($paymentTotals['bank_card'] + $paymentTotals['other']) }}</td>
                    <td class="text-end text-nowrap text-dark">{{ $insightMoney($paymentTotals['total_collected']) }}</td>
                    <td class="text-end text-nowrap text-secondary">{{ $insightMoney($paymentTotals['period_credit']) }}</td>
                    <td class="text-end pe-4 text-nowrap text-danger">{{ $insightMoney($paymentTotals['outstanding_receivables']) }}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<!-- SECTION 4: INVENTORY TURNOVER, DIO & STOCK-TO-SALES -->
<div class="sf-card p-4 mb-4" id="section-inventory-turnover">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
        <div>
            <h2 class="h6 fw-bold mb-0 text-dark">Inventory Turnover &amp; Stock-to-Sales Velocity</h2>
            <p class="small text-secondary mb-0">Measurement of inventory cover days, turnover speed, and capital allocation per branch.</p>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <span class="sf-delta-badge sf-delta-neutral">
                Overall Cover: <strong>{{ $overallCoverDays !== null ? number_format($overallCoverDays, 1).' days' : 'N/A' }}</strong>
            </span>
            <span class="sf-delta-badge sf-delta-neutral">
                Stock-to-Sales: <strong>{{ $overallStockToSales !== null ? $overallStockToSales.'x' : '&mdash;' }}</strong>
            </span>
        </div>
    </div>

    <div class="row g-3">
        @foreach($branchMetrics as $branch)
            @php
                $bId = $branch['id'];
                $tn = $turnoverMap[$bId] ?? [
                    'cover_days' => $insights['cover'][$bId] ?? null,
                    'stock_to_sales_ratio' => null,
                    'turnover_rate' => 0,
                    'status' => 'balanced',
                ];
                $deadBranch = $deadSummary['by_branch'][$bId] ?? ['count_60_89' => 0, 'count_90_plus' => 0, 'total_value' => 0];
                $statusBadge = $tn['status'] === 'overstocked'
                    ? ['sf-delta-down', 'High Stock Cover (Transfer Out)']
                    : ($tn['status'] === 'fast_moving'
                        ? ['sf-delta-up', 'Fast Moving (Monitor Restock)']
                        : ['sf-delta-neutral', 'Balanced Velocity']);
            @endphp
            <div class="col-12 col-md-6">
                <div class="border rounded-3 p-3 sf-inner-box h-100">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-2">
                        <span class="fw-semibold text-dark">{{ $branch['name'] }}</span>
                        <span class="sf-delta-badge {{ $statusBadge[0] }}">{{ $statusBadge[1] }}</span>
                    </div>
                    <div class="row g-2 small">
                        <div class="col-6 col-sm-3">
                            <div class="text-secondary" style="font-size: 11px;">Stock Cover (DIO)</div>
                            <div class="fw-bold text-dark fs-6">{{ $tn['cover_days'] === null ? 'N/A' : number_format($tn['cover_days'], 0).'d' }}</div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="text-secondary" style="font-size: 11px;">Stock-to-Sales</div>
                            <div class="fw-bold text-dark fs-6">{{ $tn['stock_to_sales_ratio'] !== null ? $tn['stock_to_sales_ratio'].'x' : 'N/A' }}</div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="text-secondary" style="font-size: 11px;">Turnover Velocity</div>
                            <div class="fw-bold text-dark fs-6">{{ number_format($tn['turnover_rate'] ?? 0, 2) }}x</div>
                        </div>
                        <div class="col-6 col-sm-3">
                            <div class="text-secondary" style="font-size: 11px;">Stagnant (60d+)</div>
                            <div class="fw-bold text-danger fs-6">{{ $insightMoney($deadBranch['total_value'] ?? 0) }}</div>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach
    </div>
</div>

<!-- SECTION 5: INTERNAL STOCK TRANSFERS & SLOW STOCK (60+ DAYS) -->
<div class="row g-4 mb-4">
    <!-- Smart Stock Transfer Opportunities -->
    <div class="col-12 col-xl-6" id="section-smart-transfers">
        <div class="sf-card h-100">
            <div class="p-4 pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
                <div>
                    <h2 class="h6 fw-bold mb-0 text-dark">Internal Stock Transfer Opportunities</h2>
                    <p class="small text-secondary mb-0">Balance surplus inventory with low-stock branches before buying new stock.</p>
                </div>
                <span class="sf-delta-badge sf-delta-neutral">{{ count($insights['suggestions']) }} Suggestions</span>
            </div>
            <div class="table-responsive">
                <table class="table sf-table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Product</th>
                            <th>Surplus Branch</th>
                            <th>Target Branch</th>
                            <th class="text-center">Qty</th>
                            <th class="pe-4 text-end">Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(array_slice($insights['suggestions'], 0, 15) as $row)
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold text-dark">{{ $row['name'] }}</div>
                                    @if(!empty($row['estimated_value']))
                                        <div class="small text-muted" style="font-size: 11px;">Val: {{ $insightMoney($row['estimated_value']) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-medium text-dark">{{ $row['from'] }}</div>
                                    @if(isset($row['from_available']))
                                        <div class="small text-muted" style="font-size: 11px;">Avail: {{ number_format($row['from_available'], 0) }}</div>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-medium text-danger">{{ $row['to'] }}</div>
                                    @if(isset($row['to_available']))
                                        <div class="small text-danger" style="font-size: 11px;">Stock: {{ number_format($row['to_available'], 0) }}</div>
                                    @endif
                                </td>
                                <td class="text-center">
                                    <span class="sf-delta-badge sf-delta-neutral fw-bold">{{ number_format($row['quantity'], 0) }}</span>
                                </td>
                                <td class="pe-4 text-end">
                                    @if(auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('create_stock_transfer'))
                                        <a class="btn btn-sm sf-btn-action py-0.5 px-2 rounded-2 small" href="{{ route('tenant.stock-transfers.create', ['from_branch_id' => $row['from_id'], 'to_branch_id' => $row['to_id']]) }}">
                                            Transfer &rarr;
                                        </a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">No immediate transfer suggestions for current inventory levels.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(count($insights['suggestions']) > 15)
                <div class="p-3 border-top small text-secondary">
                    Showing top 15 transfer suggestions. Export Excel for complete list.
                </div>
            @endif
        </div>
    </div>

    <!-- Slow-Moving & Stagnant Stock (60+ Days) -->
    <div class="col-12 col-xl-6" id="section-slow-stock">
        <div class="sf-card h-100">
            <div class="p-4 pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
                <div>
                    <h2 class="h6 fw-bold mb-0 text-dark">Slow-Moving &amp; Stagnant Inventory</h2>
                    <p class="small text-secondary mb-0">Items with no sales for 60+ days across active branches.</p>
                </div>
                <span class="sf-delta-badge sf-delta-down">Tied Capital: {{ $insightMoney($deadSummary['total_value'] ?? 0) }}</span>
            </div>
            <div class="px-4 py-2 sf-inner-strip border-bottom d-flex gap-3 small" style="font-size: 11.5px;">
                <span class="text-secondary">60&ndash;89 Days: <strong class="text-dark">{{ $deadSummary['60_89_count'] ?? 0 }} items ({{ $insightMoney($deadSummary['60_89_value'] ?? 0) }})</strong></span>
                <span class="text-secondary">90+ Days: <strong class="text-danger">{{ $deadSummary['90_plus_count'] ?? 0 }} items ({{ $insightMoney($deadSummary['90_plus_value'] ?? 0) }})</strong></span>
            </div>
            <div class="table-responsive">
                <table class="table sf-table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Branch</th>
                            <th>Product</th>
                            <th class="text-end">Units</th>
                            <th class="text-end">Valuation</th>
                            <th class="pe-4 text-center">Idle Days</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse(array_slice($insights['slow'], 0, 15) as $row)
                            <tr>
                                <td class="ps-4 text-secondary">{{ $row['branch'] }}</td>
                                <td class="fw-medium text-dark">{{ $row['name'] }}</td>
                                <td class="text-end">{{ number_format($row['quantity'], 0) }}</td>
                                <td class="text-end text-nowrap fw-semibold text-dark">{{ $insightMoney($row['stock_value'] ?? 0) }}</td>
                                <td class="pe-4 text-center">
                                    <span class="sf-delta-badge {{ $row['days'] >= 90 ? 'sf-delta-down' : 'sf-delta-neutral' }}">
                                        {{ $row['days'] }}d
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">No slow-moving inventory detected above 60 days.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if(count($insights['slow']) > 15)
                <div class="p-3 border-top small text-secondary">
                    Showing top 15 idle items. Export Excel for complete inventory breakdown.
                </div>
            @endif
        </div>
    </div>
</div>

<!-- SECTION 6: INTER-BRANCH IN-TRANSIT RECONCILIATION -->
<div class="sf-card mb-4" id="section-in-transit">
    <div class="p-4 pb-3 d-flex justify-content-between align-items-center flex-wrap gap-2 border-bottom">
        <div>
            <h2 class="h6 fw-bold mb-0 text-dark">
                Inter-Branch Stock in Transit
                <span class="text-secondary fw-normal">({{ $insightMoney($insights['transit']->sum('value')) }})</span>
            </h2>
            <p class="small text-secondary mb-0">Active transfers dispatched between branches awaiting receiving confirmation.</p>
        </div>
        <span class="sf-delta-badge sf-delta-neutral">
            Transfers excluded from revenue
        </span>
    </div>
    <div class="table-responsive">
        <table class="table sf-table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Transfer #</th>
                    <th>Route (From &rarr; To)</th>
                    <th>Status</th>
                    <th class="text-end">Pending Units</th>
                    <th class="text-end pe-4">Value in Transit</th>
                </tr>
            </thead>
            <tbody>
                @forelse($insights['transit'] as $transfer)
                    <tr>
                        <td class="ps-4 fw-semibold text-dark">{{ $transfer->transfer_number }}</td>
                        <td>{{ $branchNames[$transfer->from_branch_id] ?? '&mdash;' }} <i class="bi bi-arrow-right mx-1 text-muted"></i> {{ $branchNames[$transfer->to_branch_id] ?? '&mdash;' }}</td>
                        <td><span class="sf-delta-badge sf-delta-neutral text-uppercase">{{ $transfer->status ?? 'in_transit' }}</span></td>
                        <td class="text-end">{{ number_format((float) ($transfer->units_in_transit ?? 0), 0) }}</td>
                        <td class="text-end pe-4 fw-semibold text-dark">{{ $insightMoney($transfer->value) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="text-muted text-center py-3">No pending stock transfers currently in transit between branches.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<!-- SECTION 7: TOP PRODUCTS & TOP CUSTOMERS -->
<div class="row g-4 mb-4" id="section-top-performers">
    <!-- Top 5 Products per Branch -->
    <div class="col-12 col-xl-6">
        <div class="sf-card h-100">
            <div class="p-4 pb-3 border-bottom">
                <h2 class="h6 fw-bold mb-0 text-dark">Top Selling Products by Branch</h2>
                <p class="small text-secondary mb-0">Highest grossing products during the period.</p>
            </div>
            <div class="table-responsive">
                <table class="table sf-table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Branch</th>
                            <th>Product</th>
                            <th class="text-end">Units Sold</th>
                            <th class="text-end">Revenue</th>
                            <th class="text-end pe-4">Gross Profit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php $hasTopProducts = false; @endphp
                        @foreach($branches as $branch)
                            @foreach($insights['topProducts'][$branch->id] ?? [] as $idx => $product)
                                @php
                                    $hasTopProducts = true;
                                    $prodProfit = (float) $product->revenue - (float) ($product->cogs ?? 0);
                                @endphp
                                <tr>
                                    <td class="ps-4 text-secondary">{{ $branch->name }}</td>
                                    <td class="fw-medium text-dark">{{ $product->name }}</td>
                                    <td class="text-end">{{ number_format((float) $product->quantity, 0) }}</td>
                                    <td class="text-end text-nowrap fw-semibold text-dark">{{ $insightMoney($product->revenue) }}</td>
                                    <td class="text-end pe-4 text-nowrap text-success fw-medium">{{ $insightMoney($prodProfit) }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                        @if(!$hasTopProducts)
                            <tr><td colspan="5" class="text-center text-muted py-3">No sales transactions recorded in this period.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Top Customers & Profit Contribution -->
    <div class="col-12 col-xl-6">
        <div class="sf-card h-100">
            <div class="p-4 pb-3 border-bottom">
                <h2 class="h6 fw-bold mb-0 text-dark">Top Customers by Revenue</h2>
                <p class="small text-secondary mb-0">Key customers ranked by invoice value and gross margin contribution.</p>
            </div>
            <div class="table-responsive">
                <table class="table sf-table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Customer</th>
                            <th class="text-end">Revenue</th>
                            <th class="text-end">Gross Profit</th>
                            <th class="text-center">Margin</th>
                            <th class="text-center pe-4">Share</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($insights['customers'] as $customer)
                            @php
                                $custProfit = (float) $customer->revenue - (float) $customer->cogs;
                                $custMargin = $customer->revenue > 0 ? ($custProfit / $customer->revenue) * 100 : null;
                                $custShare = $insights['invoiceRevenue'] > 0 ? ($customer->revenue / $insights['invoiceRevenue']) * 100 : null;
                            @endphp
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-semibold text-dark">{{ $customer->name }}</div>
                                    @if(!empty($customer->orders_count))
                                        <div class="small text-muted" style="font-size: 11px;">{{ $customer->orders_count }} orders</div>
                                    @endif
                                </td>
                                <td class="text-end text-nowrap fw-semibold text-dark">{{ $insightMoney($customer->revenue) }}</td>
                                <td class="text-end text-nowrap {{ $custProfit >= 0 ? 'text-success fw-medium' : 'text-danger' }}">{{ $insightMoney($custProfit) }}</td>
                                <td class="text-center">
                                    @if($custMargin !== null)
                                        <span class="sf-delta-badge {{ $custMargin >= 15 ? 'sf-delta-up' : 'sf-delta-neutral' }}">
                                            {{ number_format($custMargin, 1) }}%
                                        </span>
                                    @else
                                        &mdash;
                                    @endif
                                </td>
                                <td class="text-center pe-4">{{ $custShare !== null ? number_format($custShare, 1).'%' : '&mdash;' }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">No customer accounts associated with sales in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
