<?php

namespace App\Services\Tenant\Reports;

use App\Models\Sale;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ConsolidatedInsightsService
{
    private function sales(int $businessId, array $branchIds)
    {
        return Sale::withoutProforma()->where('sales.business_id', $businessId)
            ->whereIn('sales.branch_id', $branchIds)
            ->where(fn ($q) => $q->whereNull('sales.sale_status')->orWhere('sales.sale_status', '!=', 'cancelled'));
    }

    public static function categorizePaymentMethod(?string $method): string
    {
        $m = strtolower(trim((string) $method));
        if ($m === '' || str_contains($m, 'cash') || str_contains($m, 'taslim')) {
            return 'cash';
        }
        if (
            str_contains($m, 'mpesa') ||
            str_contains($m, 'm-pesa') ||
            str_contains($m, 'm_pesa') ||
            str_contains($m, 'tigo') ||
            str_contains($m, 'mixx') ||
            str_contains($m, 'yas') ||
            str_contains($m, 'airtel') ||
            str_contains($m, 'halo') ||
            str_contains($m, 'mobile') ||
            str_contains($m, 'lipa') ||
            str_contains($m, 'azampesa') ||
            str_contains($m, 'azam') ||
            str_contains($m, 'selcom')
        ) {
            return 'mobile_money';
        }
        if (
            str_contains($m, 'bank') ||
            str_contains($m, 'card') ||
            str_contains($m, 'pos') ||
            str_contains($m, 'visa') ||
            str_contains($m, 'master') ||
            str_contains($m, 'cheque') ||
            str_contains($m, 'check') ||
            str_contains($m, 'crdb') ||
            str_contains($m, 'nmb') ||
            str_contains($m, 'nbc') ||
            str_contains($m, 'transfer')
        ) {
            return 'bank_card';
        }
        return 'other';
    }

    public function build(int $businessId, $branches, array $metrics, Carbon $start, Carbon $end): array
    {
        $ids = $branches->pluck('id')->all();
        $names = $branches->pluck('name', 'id');
        $branchById = $branches->keyBy('id');
        $days = max(1, $start->copy()->startOfDay()->diffInDays(min($end, now())->copy()->endOfDay()) + 1);
        $previousEnd = $start->copy()->subDay()->endOfDay();
        $previousStart = $start->day === 1 && $end->isSameMonth($start) && $end->isLastOfMonth()
            ? $start->copy()->subMonthNoOverflow()->startOfMonth()
            : $previousEnd->copy()->subDays($start->diffInDays($end))->startOfDay();
        $previous = [
            'revenue' => 0.0,
            'profit' => 0.0,
            'transactions' => 0,
            'expenses' => 0.0,
            'opex' => 0.0,
            'losses' => 0.0,
            'cogs' => 0.0,
        ];
        $branchPrevious = [];
        $profitService = app(ProfitReportService::class);
        foreach ($ids as $id) {
            $summary = $profitService->getProfitSummary([
                'branch_id' => $id,
                'date_range' => 'custom',
                'from_date' => $previousStart->toDateString(),
                'to_date' => $previousEnd->toDateString(),
            ]);
            $prevBranchTx = $this->sales($businessId, [$id])->whereBetween('sales.sale_date', [$previousStart, $previousEnd])->count();
            $previous['revenue'] += $summary['revenue'];
            $previous['profit'] += $summary['net_profit'];
            $previous['opex'] += $summary['expenses'];
            $previous['losses'] += $summary['adjustment_losses'];
            $previous['expenses'] += ($summary['expenses'] + $summary['adjustment_losses']);
            $previous['cogs'] += $summary['cogs'];
            $branchPrevious[$id] = [
                'revenue' => (float) $summary['revenue'],
                'profit' => (float) $summary['net_profit'],
                'transactions' => (int) $prevBranchTx,
                'opex' => (float) $summary['expenses'],
                'losses' => (float) $summary['adjustment_losses'],
                'cogs' => (float) $summary['cogs'],
            ];
        }
        $previous['transactions'] = array_sum(array_column($branchPrevious, 'transactions'));

        // Receipt dates, not invoice dates: includes debt collections and negative refund payments.
        $payments = DB::table('payments as p')->join('sales', 'sales.id', '=', 'p.payable_id')
            ->whereIn('p.payable_type', [Sale::class, 'sale'])
            ->where('p.business_id', $businessId)->where('sales.business_id', $businessId)
            ->whereIn('sales.branch_id', $ids)->whereIn('p.branch_id', $ids)
            ->whereBetween('p.paid_at', [$start, $end]);
        app(SalesReportService::class)->excludeProformas($payments);
        $payments->where(fn ($q) => $q->whereNull('sales.sale_status')->orWhere('sales.sale_status', '!=', 'cancelled'));
        $receipts = $payments->selectRaw('p.branch_id, p.method, SUM(p.amount) as amount')->groupBy('p.branch_id', 'p.method')->get();
        $outstanding = $this->sales($businessId, $ids)->where('sales.sale_date', '<=', $end)
            ->selectRaw('sales.branch_id, SUM(CASE WHEN sales.due_amount > 0 THEN sales.due_amount ELSE 0 END) as amount')->groupBy('sales.branch_id')->pluck('amount', 'branch_id');

        // Categorized payment matrix per branch
        $metricsById = collect($metrics)->keyBy('id');
        $paymentMatrix = [];
        $paymentTotals = [
            'cash' => 0.0,
            'mobile_money' => 0.0,
            'bank_card' => 0.0,
            'other' => 0.0,
            'total_collected' => 0.0,
            'period_credit' => 0.0,
            'outstanding_receivables' => 0.0,
        ];
        foreach ($ids as $id) {
            $periodCredit = (float) ($metricsById[$id]['due_sales'] ?? 0);
            $outDebt = (float) ($outstanding[$id] ?? 0);
            $paymentMatrix[$id] = [
                'branch_id' => $id,
                'branch' => $names[$id] ?? '',
                'cash' => 0.0,
                'mobile_money' => 0.0,
                'bank_card' => 0.0,
                'other' => 0.0,
                'total_collected' => 0.0,
                'period_credit' => $periodCredit,
                'outstanding_receivables' => $outDebt,
            ];
            $paymentTotals['period_credit'] += $periodCredit;
            $paymentTotals['outstanding_receivables'] += $outDebt;
        }
        foreach ($receipts as $r) {
            $bId = $r->branch_id;
            if (!isset($paymentMatrix[$bId])) {
                continue;
            }
            $cat = self::categorizePaymentMethod($r->method);
            $amt = (float) $r->amount;
            $paymentMatrix[$bId][$cat] += $amt;
            $paymentMatrix[$bId]['total_collected'] += $amt;
            $paymentTotals[$cat] += $amt;
            $paymentTotals['total_collected'] += $amt;
        }

        $returned = DB::table('sale_return_items as ri')->join('sale_returns as r', 'r.id', '=', 'ri.sale_return_id')
            ->where('r.business_id', $businessId)->selectRaw('ri.sale_item_id, SUM(ri.quantity * ri.unit_cost) as cost, SUM(ri.quantity) as qty')->groupBy('ri.sale_item_id');
        $lineTotals = DB::table('sale_items as li')->join('sales as ls', 'ls.id', '=', 'li.sale_id')->where('ls.business_id', $businessId)
            ->selectRaw('li.sale_id, SUM(li.subtotal) as line_total')->groupBy('li.sale_id');
        $lines = $this->sales($businessId, $ids)->join('sale_items as si', 'si.sale_id', '=', 'sales.id')
            ->leftJoinSub($returned, 'returns', fn ($q) => $q->on('returns.sale_item_id', '=', 'si.id'))
            ->joinSub($lineTotals, 'line_totals', fn ($q) => $q->on('line_totals.sale_id', '=', 'sales.id'));
        $cost = 'CASE WHEN si.total_cost > COALESCE(returns.cost, 0) THEN si.total_cost - COALESCE(returns.cost, 0) ELSE 0 END';
        $revenue = '(sales.total - COALESCE(sales.tax, 0)) * si.subtotal / NULLIF(line_totals.line_total, 0)';
        $periodLines = (clone $lines)->whereBetween('sales.sale_date', [$start, $end]);
        $productCogs = (clone $periodLines)->whereNotNull('si.product_id')->selectRaw('sales.branch_id, SUM('.$cost.') as cost')->groupBy('sales.branch_id')->pluck('cost', 'branch_id');
        $products = (clone $periodLines)->join('products', 'products.id', '=', 'si.product_id')->where('products.business_id', $businessId)
            ->selectRaw('sales.branch_id, si.product_id, products.name, SUM(CASE WHEN si.quantity > COALESCE(returns.qty, 0) THEN si.quantity - COALESCE(returns.qty, 0) ELSE 0 END) as quantity, SUM('.$revenue.') as revenue, SUM('.$cost.') as cogs')
            ->groupBy('sales.branch_id', 'si.product_id', 'products.name')->orderByDesc('revenue')->get();
        $topProducts = $products->groupBy('branch_id')->map(fn ($rows) => $rows->take(5)->values());
        $invoiceRevenue = (float) (clone $periodLines)->sum(DB::raw($revenue));
        $customers = (clone $periodLines)->join('customers', 'customers.id', '=', 'sales.customer_id')->where('customers.business_id', $businessId)
            ->selectRaw('sales.customer_id, customers.name, COUNT(DISTINCT sales.id) as orders_count, SUM('.$revenue.') as revenue, SUM('.$cost.') as cogs')
            ->groupBy('sales.customer_id', 'customers.name')->orderByDesc('revenue')->limit(10)->get();
        $lastSales = (clone $lines)->where('sales.sale_date', '<=', now())
            ->whereRaw('si.quantity > COALESCE(returns.qty, 0)')->selectRaw('sales.branch_id, si.product_id, MAX(sales.sale_date) as last_sale')
            ->groupBy('sales.branch_id', 'si.product_id')->get()->keyBy(fn ($row) => $row->branch_id.':'.$row->product_id);

        $stockRows = [];
        $slow = [];
        $cover = [];
        $turnover = [];
        $targets = [];
        $deadStockSummary = [
            '60_89_count' => 0,
            '60_89_value' => 0.0,
            '90_plus_count' => 0,
            '90_plus_value' => 0.0,
            'total_value' => 0.0,
            'by_branch' => [],
        ];

        $avgBranchRevenue = count($metrics) > 0 ? array_sum(array_column($metrics, 'total_sales')) / count($metrics) : 0.0;

        foreach ($metrics as $metric) {
            $id = $metric['id'];
            $cogs = (float) ($productCogs[$id] ?? $metric['cogs'] ?? 0);
            $dailyCogs = $cogs > 0 ? ($cogs / $days) : 0;
            $coverDays = $dailyCogs > 0 ? round($metric['stock_value'] / $dailyCogs, 1) : null;
            $cover[$id] = $coverDays;
            $stockToSalesRatio = $metric['total_sales'] > 0 ? round($metric['stock_value'] / $metric['total_sales'], 2) : null;
            $turnoverRate = $metric['stock_value'] > 0 ? round($cogs / $metric['stock_value'], 2) : 0.0;
            $turnover[$id] = [
                'branch_id' => $id,
                'branch' => $names[$id] ?? $metric['name'],
                'stock_value' => (float) $metric['stock_value'],
                'revenue' => (float) $metric['total_sales'],
                'cogs' => $cogs,
                'cover_days' => $coverDays,
                'stock_to_sales_ratio' => $stockToSalesRatio,
                'turnover_rate' => $turnoverRate,
                'status' => $stockToSalesRatio === null
                    ? ($metric['stock_value'] > 0 ? 'overstocked' : 'balanced')
                    : ($stockToSalesRatio > 10 ? 'overstocked' : ($stockToSalesRatio < 1.5 ? 'fast_moving' : 'balanced')),
            ];

            // Target vs Actual calculation per branch
            $branchModel = $branchById->get($id);
            $additionalInfo = is_array($branchModel?->additional_information) ? $branchModel->additional_information : [];
            $configuredMonthlyTarget = (float) ($additionalInfo['monthly_target'] ?? $additionalInfo['sales_target'] ?? 0);
            $prevRev = (float) ($branchPrevious[$id]['revenue'] ?? 0);
            if ($configuredMonthlyTarget > 0) {
                $targetAmount = round($configuredMonthlyTarget * ($days / 30), 0);
                $targetSource = 'configured';
            } elseif ($prevRev > 0) {
                $targetAmount = round($prevRev * 1.10, 0);
                $targetSource = 'growth_benchmark';
            } else {
                $targetAmount = round(max($metric['total_sales'], $avgBranchRevenue) * 1.10, 0);
                $targetSource = 'branch_benchmark';
            }
            $achievementPct = $targetAmount > 0 ? round(($metric['total_sales'] / $targetAmount) * 100, 1) : 0.0;
            $targets[$id] = [
                'branch_id' => $id,
                'branch' => $names[$id] ?? $metric['name'],
                'actual' => (float) $metric['total_sales'],
                'target' => $targetAmount,
                'achievement_percent' => $achievementPct,
                'previous_revenue' => $prevRev,
                'growth_percent' => self::change((float) $metric['total_sales'], $prevRev),
                'source' => $targetSource,
            ];

            $deadStockSummary['by_branch'][$id] = [
                'branch_id' => $id,
                'branch' => $names[$id] ?? $metric['name'],
                'count_60_89' => 0,
                'value_60_89' => 0.0,
                'count_90_plus' => 0,
                'value_90_plus' => 0.0,
                'total_value' => 0.0,
            ];

            $activePriceQuery = InventoryValueService::activeBatchPrice($businessId, $id);
            $inventory = InventoryValueService::branchProducts($businessId, $id)
                ->select([
                    'products.id',
                    'products.name',
                    'products.sku',
                    'products.barcode',
                    'products.buy_price',
                    'products.created_at',
                    'products.stock_alert_level',
                    DB::raw('COALESCE(ps.available_stock, 0) as quantity'),
                ])
                ->addSelect(['active_batch_buy_price' => $activePriceQuery])
                ->get();

            foreach ($inventory as $product) {
                $last = $lastSales->get($id.':'.$product->id)?->last_sale;
                $since = Carbon::parse($last ?: $product->created_at);
                $age = max(0, (int) $since->diffInDays(now(), false));
                $unitCost = (float) ($product->active_batch_buy_price ?? $product->buy_price ?? 0);
                $qty = (float) $product->quantity;
                $stockVal = round($qty * $unitCost, 2);

                $normBarcode = strtolower(trim((string) $product->barcode));
                $normSku = strtolower(trim((string) $product->sku));
                $normName = strtolower(preg_replace('/\s+/', ' ', trim((string) $product->name)));
                $matchKey = $normBarcode !== ''
                    ? 'bc:'.$normBarcode
                    : ($normSku !== '' ? 'sku:'.$normSku : 'nm:'.$normName);

                $row = [
                    'branch_id' => $id,
                    'branch' => $names[$id],
                    'product_id' => $product->id,
                    'match_key' => $matchKey,
                    'name' => $product->name,
                    'sku' => $product->sku,
                    'barcode' => $product->barcode,
                    'quantity' => $qty,
                    'minimum' => (float) $product->stock_alert_level,
                    'unit_cost' => $unitCost,
                    'stock_value' => $stockVal,
                    'days' => $age,
                    'last_sale' => $last,
                ];
                $stockRows[] = $row;
                if ($qty > 0 && $age >= 60) {
                    $slow[] = $row;
                    if ($age >= 90) {
                        $deadStockSummary['90_plus_count']++;
                        $deadStockSummary['90_plus_value'] += $stockVal;
                        $deadStockSummary['by_branch'][$id]['count_90_plus']++;
                        $deadStockSummary['by_branch'][$id]['value_90_plus'] += $stockVal;
                    } else {
                        $deadStockSummary['60_89_count']++;
                        $deadStockSummary['60_89_value'] += $stockVal;
                        $deadStockSummary['by_branch'][$id]['count_60_89']++;
                        $deadStockSummary['by_branch'][$id]['value_60_89'] += $stockVal;
                    }
                    $deadStockSummary['total_value'] += $stockVal;
                    $deadStockSummary['by_branch'][$id]['total_value'] += $stockVal;
                }
            }
        }
        usort($slow, fn ($a, $b) => ($b['stock_value'] <=> $a['stock_value']) ?: ($b['days'] <=> $a['days']));

        // Smart Transfer Suggestions: match by shared product_id OR matching barcode/SKU/normalized product name across branches
        $suggestions = [];
        $seenSuggestions = [];
        $groupedByProductId = collect($stockRows)->groupBy('product_id');
        $groupedByMatchKey = collect($stockRows)->groupBy('match_key');

        foreach ($stockRows as $receiver) {
            if ($receiver['quantity'] > $receiver['minimum']) {
                continue;
            }
            $candidates = collect($groupedByProductId->get($receiver['product_id'], []))
                ->merge($groupedByMatchKey->get($receiver['match_key'], []))
                ->unique(fn ($item) => $item['branch_id'].':'.$item['product_id']);

            foreach ($candidates as $donor) {
                $minKeep = max(1, $donor['minimum']);
                $surplus = $donor['quantity'] - $minKeep;
                if ($donor['branch_id'] === $receiver['branch_id'] || $surplus <= 0) {
                    continue;
                }
                $uniqKey = $donor['branch_id'].':'.$receiver['branch_id'].':'.$receiver['match_key'];
                if (isset($seenSuggestions[$uniqKey])) {
                    continue;
                }
                $seenSuggestions[$uniqKey] = true;
                $needed = max(1, ($receiver['minimum'] > 0 ? ($receiver['minimum'] * 2) : 5) - $receiver['quantity']);
                $transferQty = min($surplus, $needed);
                $suggestions[] = [
                    'name' => $receiver['name'],
                    'product_id' => $donor['product_id'],
                    'receiver_product_id' => $receiver['product_id'],
                    'from_id' => $donor['branch_id'],
                    'from' => $donor['branch'],
                    'from_available' => $donor['quantity'],
                    'to' => $receiver['branch'],
                    'to_id' => $receiver['branch_id'],
                    'to_available' => $receiver['quantity'],
                    'to_minimum' => $receiver['minimum'],
                    'quantity' => $transferQty,
                    'estimated_value' => round($transferQty * ($donor['unit_cost'] ?: $receiver['unit_cost']), 2),
                ];
            }
        }
        usort($suggestions, fn ($a, $b) => ($a['to_available'] <=> $b['to_available']) ?: ($b['estimated_value'] <=> $a['estimated_value']));

        $transit = DB::table('stock_transfer_items as ti')->join('stock_transfers as t', 't.id', '=', 'ti.stock_transfer_id')
            ->where('t.business_id', $businessId)->whereIn('t.status', ['in_transit', 'pending', 'dispatched'])
            ->whereIn('t.from_branch_id', $ids)->whereIn('t.to_branch_id', $ids)
            ->selectRaw('t.id, t.transfer_number, t.status, t.dispatched_at, t.created_at, t.from_branch_id, t.to_branch_id, SUM(ti.quantity_sent - COALESCE(ti.quantity_received, 0)) as units_in_transit, SUM((ti.quantity_sent - COALESCE(ti.quantity_received, 0)) * ti.unit_cost) as value')
            ->groupBy('t.id', 't.transfer_number', 't.status', 't.dispatched_at', 't.created_at', 't.from_branch_id', 't.to_branch_id')->get();

        // Multi-Branch Revenue, Profit & Orders Timeline & Trend Chart
        $salesByDateBranch = (clone $lines)
            ->whereBetween('sales.sale_date', [$start, $end])
            ->selectRaw('sales.branch_id, DATE(sales.sale_date) as day_date, SUM('.$revenue.') as revenue, SUM('.$cost.') as cogs, COUNT(DISTINCT sales.id) as orders_count')
            ->groupBy('sales.branch_id', DB::raw('DATE(sales.sale_date)'))
            ->get();

        $trendLabels = [];
        $trendDateKeys = [];
        $curDate = $start->copy()->startOfDay();
        $chartEndDate = min($end->copy()->endOfDay(), now()->endOfDay());
        while ($curDate <= $chartEndDate) {
            $trendDateKeys[] = $curDate->toDateString();
            $trendLabels[] = $curDate->format('d M');
            $curDate->addDay();
        }
        if (empty($trendDateKeys)) {
            $trendDateKeys[] = now()->toDateString();
            $trendLabels[] = now()->format('d M');
        }

        $trendSeries = [];
        $profitSeries = [];
        $ordersSeries = [];
        $totalDaily = array_fill(0, count($trendDateKeys), 0.0);
        $totalDailyProfit = array_fill(0, count($trendDateKeys), 0.0);
        $totalDailyOrders = array_fill(0, count($trendDateKeys), 0);

        foreach ($branches as $branch) {
            $bId = $branch->id;
            $branchRows = $salesByDateBranch->where('branch_id', $bId)->keyBy('day_date');
            $seriesRev = [];
            $seriesProfit = [];
            $seriesOrders = [];
            foreach ($trendDateKeys as $idx => $dateKey) {
                $row = $branchRows->get($dateKey);
                $r = $row ? round((float) $row->revenue, 2) : 0.0;
                $c = $row ? round((float) $row->cogs, 2) : 0.0;
                $p = round($r - $c, 2);
                $o = $row ? (int) $row->orders_count : 0;

                $seriesRev[] = $r;
                $seriesProfit[] = $p;
                $seriesOrders[] = $o;

                $totalDaily[$idx] += $r;
                $totalDailyProfit[$idx] += $p;
                $totalDailyOrders[$idx] += $o;
            }
            $trendSeries[] = [
                'id' => $bId,
                'name' => $branch->name,
                'data' => $seriesRev,
            ];
            $profitSeries[] = [
                'id' => $bId,
                'name' => $branch->name,
                'data' => $seriesProfit,
            ];
            $ordersSeries[] = [
                'id' => $bId,
                'name' => $branch->name,
                'data' => $seriesOrders,
            ];
        }

        $trendChart = [
            'labels' => $trendLabels,
            'series' => $trendSeries,
            'profitSeries' => $profitSeries,
            'ordersSeries' => $ordersSeries,
            'totalDaily' => $totalDaily,
            'totalDailyProfit' => $totalDailyProfit,
            'totalDailyOrders' => $totalDailyOrders,
        ];

        // Overall stock and inventory health score
        $grandStockVal = array_sum(array_column($metrics, 'stock_value'));
        $grandTotalRev = array_sum(array_column($metrics, 'total_sales'));
        $grandTotalCogs = array_sum(array_column($metrics, 'cogs'));
        $dailyGrandCogs = $days > 0 ? ($grandTotalCogs / $days) : 0;
        $overallCoverDays = $dailyGrandCogs > 0 ? round($grandStockVal / $dailyGrandCogs, 1) : null;
        $deadVal = (float) $deadStockSummary['total_value'];
        $slowVal = (float) $deadStockSummary['60_89_value'];
        $dead90Val = (float) $deadStockSummary['90_plus_value'];
        $fastVal = max(0, $grandStockVal - $deadVal);

        $deadRatio = $grandStockVal > 0 ? ($deadVal / $grandStockVal) * 100 : 0;
        $healthScore = 100;
        if ($overallCoverDays !== null && $overallCoverDays > 180) {
            $healthScore -= min(25, (int)(($overallCoverDays - 180) / 10));
        }
        $healthScore -= min(35, (int)($deadRatio * 0.7));
        $grandLowStock = array_sum(array_column($metrics, 'low_stock_count'));
        if ($grandLowStock > 5) {
            $healthScore -= min(15, ($grandLowStock - 5) * 2);
        }
        $healthScore = max(35, min(98, $healthScore));
        $healthGrade = $healthScore >= 90 ? 'A+' : ($healthScore >= 80 ? 'A' : ($healthScore >= 70 ? 'B' : ($healthScore >= 55 ? 'C' : 'D')));

        $inventoryHealth = [
            'score' => $healthScore,
            'grade' => $healthGrade,
            'total_value' => $grandStockVal,
            'fast_moving_value' => $fastVal,
            'slow_moving_value' => $slowVal,
            'dead_stock_value' => $dead90Val,
            'fast_percent' => $grandStockVal > 0 ? round(($fastVal / $grandStockVal) * 100, 1) : 0,
            'slow_percent' => $grandStockVal > 0 ? round(($slowVal / $grandStockVal) * 100, 1) : 0,
            'dead_percent' => $grandStockVal > 0 ? round(($dead90Val / $grandStockVal) * 100, 1) : 0,
            'cover_days' => $overallCoverDays,
        ];

        // Executive Actionable Highlights
        $currency = business_setting('currency', 'TZS');
        $smartRecommendations = [];
        if ($overallCoverDays !== null && $overallCoverDays > 120) {
            $smartRecommendations[] = [
                'type' => 'inventory',
                'severity' => 'warning',
                'icon' => 'bi-boxes',
                'badge' => 'High Stock Holding',
                'title' => 'Current inventory cover is ' . number_format($overallCoverDays, 0) . ' days',
                'description' => 'Inventory is high relative to current sales velocity (' . $currency . ' ' . number_format($deadVal, 0) . ' tied up in 60+ day stock). Review slow-moving inventory and pause purchase re-orders on slow lines.',
                'action_label' => 'View Slow Stock',
                'action_target' => '#section-slow-stock',
            ];
        }

        $grandNetProfit = array_sum(array_column($metrics, 'net_profit'));
        $grandMargin = $grandTotalRev > 0 ? round(($grandNetProfit / $grandTotalRev) * 100, 1) : 0;
        if ($grandMargin >= 20) {
            $smartRecommendations[] = [
                'type' => 'profit',
                'severity' => 'success',
                'icon' => 'bi-graph-up-arrow',
                'badge' => 'Strong Profit Margin',
                'title' => 'Net profit margin is ' . $grandMargin . '%',
                'description' => 'Healthy bottom-line performance across active branches. Compare with historical months to ensure sustainable cost efficiency.',
                'action_label' => 'View P&L Breakdown',
                'action_target' => '#section-financial-breakdown',
            ];
        } elseif ($grandMargin < 10 && $grandTotalRev > 0) {
            $smartRecommendations[] = [
                'type' => 'profit',
                'severity' => 'danger',
                'icon' => 'bi-exclamation-octagon',
                'badge' => 'Margin Under Pressure',
                'title' => 'Net profit margin is compressed at ' . $grandMargin . '%',
                'description' => 'Operating expenses and cost of goods sold are taking up a large portion of revenue. Audit operating costs and supplier purchase prices.',
                'action_label' => 'Audit Expenses',
                'action_target' => '#section-financial-breakdown',
            ];
        }

        if (count($suggestions) > 0) {
            $smartRecommendations[] = [
                'type' => 'transfer',
                'severity' => 'primary',
                'icon' => 'bi-arrow-left-right',
                'badge' => count($suggestions) . ' Transfer Suggestions',
                'title' => count($suggestions) . ' low or out-of-stock items can be balanced internally',
                'description' => 'Avoid unnecessary purchase capital outlay. Transfer available surplus from partner branches directly to where customer demand is active.',
                'action_label' => 'Review Transfers',
                'action_target' => '#section-smart-transfers',
            ];
        } elseif ($grandLowStock > 0) {
            $smartRecommendations[] = [
                'type' => 'alert',
                'severity' => 'warning',
                'icon' => 'bi-bell',
                'badge' => $grandLowStock . ' Stock Alerts',
                'title' => $grandLowStock . ' items have reached low stock alert level',
                'description' => 'Restock critical inventory items before they become completely depleted to prevent missed customer sales.',
                'action_label' => 'Restock Items',
                'action_target' => '#section-smart-transfers',
            ];
        }

        $outDebt = (float) $paymentTotals['outstanding_receivables'];
        if ($outDebt > 0) {
            $debtShare = $grandTotalRev > 0 ? round(($outDebt / $grandTotalRev) * 100, 1) : 0;
            if ($debtShare > 20) {
                $smartRecommendations[] = [
                    'type' => 'cash_flow',
                    'severity' => 'info',
                    'icon' => 'bi-cash-coin',
                    'badge' => 'Receivables Risk',
                    'title' => 'Outstanding receivables equal ' . $debtShare . '% of period revenue',
                    'description' => $currency . ' ' . number_format($outDebt, 0) . ' is pending collection from credit customers. Follow up with debt collections to maintain liquid cash flow.',
                    'action_label' => 'Track Debtors',
                    'action_target' => '#section-payment-modes',
                ];
            }
        }

        return compact(
            'previous',
            'branchPrevious',
            'previousStart',
            'previousEnd',
            'receipts',
            'outstanding',
            'paymentMatrix',
            'paymentTotals',
            'topProducts',
            'customers',
            'cover',
            'turnover',
            'targets',
            'slow',
            'deadStockSummary',
            'suggestions',
            'transit',
            'invoiceRevenue',
            'days',
            'trendChart',
            'inventoryHealth',
            'smartRecommendations'
        );
    }

    public static function change(float $current, float $previous): ?float
    {
        return $previous != 0 ? round(($current - $previous) / abs($previous) * 100, 1) : null;
    }
}
