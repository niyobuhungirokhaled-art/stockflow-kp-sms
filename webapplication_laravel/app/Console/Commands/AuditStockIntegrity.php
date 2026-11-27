<?php

namespace App\Console\Commands;

use App\Services\StockFlowKP\StockIntegrityService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Console\Output\OutputInterface;

class AuditStockIntegrity extends Command
{
    protected $signature = 'stock:audit {--business=} {--branch=}';
    protected $description = 'Report stock, batch and history inconsistencies without changing records';

    public function handle(StockIntegrityService $service): int
    {
        $branches = DB::table('branches')->pluck('name', 'id');
        $scopes = DB::table('product_stocks')->select('business_id', 'branch_id', 'product_id')
            ->union(DB::table('stock_movements')->select('business_id', 'branch_id', 'product_id'))
            ->union(DB::table('purchase_items')->select('business_id', 'branch_id', 'product_id'));
        $query = DB::query()->fromSub($scopes, 'scopes')
            ->when($this->option('business'), fn ($q, $id) => $q->where('business_id', $id))
            ->when($this->option('branch'), fn ($q, $id) => $q->where('branch_id', $id))
            ->orderBy('business_id')->orderBy('branch_id')->orderBy('product_id');
        $count = 0;
        foreach ($query->cursor() as $scope) {
            if (!$scope->business_id || !$scope->product_id || !$scope->branch_id) {
                $count++;
                $result = (array) $scope + ['issues' => ['missing_stock_scope'],
                    'branch_name' => $branches->get((string) $scope->branch_id, 'Unknown')];
                $this->line(json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), null, OutputInterface::VERBOSITY_NORMAL);
                Log::warning('Stock integrity check requires review', $result);
                continue;
            }
            $result = $service->inspect($scope->business_id, $scope->product_id, $scope->branch_id);
            if (!$result['issues']) {
                continue;
            }
            $count++;
            $result['branch_name'] = $branches->get((string) $scope->branch_id, 'Unknown');
            $this->line(json_encode($result, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), null, OutputInterface::VERBOSITY_NORMAL);
            Log::warning('Stock integrity check requires review', $result);
        }
        $this->info($count.' stock records require review. No data changed.', OutputInterface::VERBOSITY_NORMAL);
        return $count ? self::FAILURE : self::SUCCESS;
    }
}
