<?php

namespace App\Console\Commands;

use App\Services\Tenant\Accounting\InventoryLedgerAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class AuditInventoryLedger extends Command
{
    protected $signature = 'accounting:audit-stock-ledger {business : Business ID}';
    protected $description = 'Read-only comparison of inventory ledger, FIFO layers, imports and unposted opening stock';

    public function handle(InventoryLedgerAudit $audit): int
    {
        try {
            if ((int) $this->argument('business') <= 0) throw new \InvalidArgumentException('A positive business ID is required.');
            if (DB::connection()->getDriverName() === 'mysql') DB::statement('SET TRANSACTION READ ONLY');
            DB::beginTransaction();
            try {
                $plan = $audit->plan((int) $this->argument('business'));
            } finally {
                DB::rollBack();
            }
            $this->line(json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $exception) {
            $this->error($exception->getMessage());
            return self::FAILURE;
        }
    }
}
