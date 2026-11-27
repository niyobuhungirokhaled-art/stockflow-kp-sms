<?php

namespace App\Console\Commands;

use App\Services\Tenant\Accounting\PurchaseSyncAudit;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class AuditPurchaseSync extends Command
{
    protected $signature = 'accounting:audit-purchase-sync {business? : Business ID} {--reference= : Locate the business from a purchase-sync journal reference}';

    protected $description = 'Read-only purchase/accounting reconciliation report; never changes journal or purchase data';

    public function handle(PurchaseSyncAudit $audit): int
    {
        try {
            if (DB::connection()->getDriverName() === 'mysql') {
                DB::statement('SET TRANSACTION READ ONLY');
            }
            DB::beginTransaction();
            try {
                $businessId = (int) $this->argument('business');
                if ($businessId <= 0 && $this->option('reference')) {
                    $businesses = DB::table('accounting_journal_entries')
                        ->where('reference', $this->option('reference'))
                        ->where('sync_key', 'like', 'sync:purchases:%')
                        ->distinct()->pluck('business_id');
                    if ($businesses->count() !== 1) {
                        throw new \InvalidArgumentException('Reference must identify exactly one business; supply the business ID.');
                    }
                    $businessId = (int) $businesses->first();
                }
                if ($businessId <= 0) {
                    throw new \InvalidArgumentException('A positive business ID or unique purchase-sync reference is required.');
                }
                $report = $audit->report($businessId);
            } finally {
                DB::rollBack();
            }
            $this->line(json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
