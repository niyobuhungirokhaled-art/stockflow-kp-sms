<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Tenant\Accounting\InventoryAccountingReconciliation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Throwable;

class ReconcileInventoryAccounting extends Command
{
    protected $signature = 'accounting:reconcile-inventory {business : Business ID} {--apply : Post the reviewed corrections} {--actor= : User ID responsible for posting} {--expected-hash= : Hash from the reviewed dry-run} {--reason= : Audit explanation}';

    protected $description = 'Preview perpetual inventory corrections; apply only an unchanged reviewed plan, preserving original journals';

    public function handle(InventoryAccountingReconciliation $reconciliation): int
    {
        try {
            $businessId = (int) $this->argument('business');
            if ($businessId <= 0) {
                throw new \InvalidArgumentException('A positive business ID is required.');
            }
            if (! $this->option('apply')) {
                // Enforce read-only at the database level for MySQL previews.
                if (DB::connection()->getDriverName() === 'mysql') {
                    DB::statement('SET TRANSACTION READ ONLY');
                }
                DB::beginTransaction();
                try {
                    $plan = $reconciliation->plan($businessId);
                } finally {
                    DB::rollBack();
                }
                $this->line(json_encode($plan, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

                return self::SUCCESS;
            }
            if (! $this->option('actor') || ! $this->option('expected-hash') || ! $this->option('reason')) {
                throw new \InvalidArgumentException('--apply requires --actor, --expected-hash and --reason. Run the dry-run first.');
            }
            $actor = User::where('business_id', $businessId)->findOrFail((int) $this->option('actor'));
            $entries = $reconciliation->apply($actor, (string) $this->option('expected-hash'), (string) $this->option('reason'));
            $this->info('Posted '.count($entries).' corrections: '.implode(', ', $entries));

            return self::SUCCESS;
        } catch (Throwable $exception) {
            $this->error($exception->getMessage());

            return self::FAILURE;
        }
    }
}
