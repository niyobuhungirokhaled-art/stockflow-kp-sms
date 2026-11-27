<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\Tenant\Accounting\InventoryBalanceReconciliation;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReconcileInventoryBalance extends Command
{
    protected $signature = 'accounting:align-inventory {business} {branch} {--apply} {--actor=} {--expected-hash=} {--reason=}';
    protected $description = 'Preview or explicitly post current inventory alignment to account 1190, including unverified stock';

    public function handle(InventoryBalanceReconciliation $service): int
    {
        try {
            $business = (int) $this->argument('business');
            $branch = (int) $this->argument('branch');
            if ($business <= 0 || $branch <= 0) {
                throw new \InvalidArgumentException('Positive business and branch IDs are required.');
            }
            if (! $this->option('apply')) {
                if (DB::connection()->getDriverName() === 'mysql') {
                    DB::statement('SET TRANSACTION READ ONLY');
                }
                DB::beginTransaction();
                try {
                    $result = $service->plan($business, $branch);
                } finally {
                    DB::rollBack();
                }
            } else {
                if (! $this->option('actor') || ! $this->option('expected-hash') || ! $this->option('reason')) {
                    throw new \InvalidArgumentException('Apply requires --actor, --expected-hash and --reason.');
                }
                $actor = User::where('business_id', $business)->findOrFail((int) $this->option('actor'));
                $entry = $service->apply($actor, $branch, $this->option('expected-hash'), $this->option('reason'));
                $result = ['journal_id' => $entry?->id, 'journal' => $entry?->entry_number, 'posted' => $entry !== null];
            }
            $this->line(json_encode($result, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
            return self::SUCCESS;
        } catch (\Throwable $error) {
            $this->error($error->getMessage());
            return self::FAILURE;
        }
    }
}
