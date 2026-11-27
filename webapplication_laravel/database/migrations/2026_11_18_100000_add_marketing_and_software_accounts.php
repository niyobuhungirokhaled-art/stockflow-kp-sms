<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('accounting_accounts')) return;

        $businessIds = DB::table('accounting_accounts')->distinct()->pluck('business_id');
        foreach ($businessIds as $businessId) {
            $accounts = DB::table('accounting_accounts')->where('business_id', $businessId)->get()->keyBy('code');
            $operating = $accounts->get('5200');
            if (! $operating || $operating->type !== 'expense' || ! $operating->is_group || ! $operating->is_active) continue;

            foreach ([
                ['5290', 'Selling and Distribution Expenses', '5200', true],
                ['5291', 'Marketing and Advertising Expenses', '5290', false],
                ['5300', 'Software Operations and Subscriptions', '5200', false],
            ] as [$code, $name, $parentCode, $isGroup]) {
                $parent = $accounts->get($parentCode);
                if (! $parent || $parent->type !== 'expense' || ! $parent->is_group || ! $parent->is_active) continue;
                $existing = $accounts->get($code);
                if ($existing) {
                    // Do not attach defaults to an unrelated account using the same code.
                    if ($existing->name !== $name || $existing->type !== 'expense' || (bool) $existing->is_group !== $isGroup || $existing->parent_id != $parent->id) $accounts->forget($code);
                    continue;
                }
                $id = DB::table('accounting_accounts')->insertGetId([
                    'business_id' => $businessId, 'parent_id' => $parent->id, 'code' => $code,
                    'name' => $name, 'type' => 'expense', 'normal_balance' => 'debit',
                    'is_group' => $isGroup, 'is_active' => true, 'is_system' => false,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $accounts->put($code, DB::table('accounting_accounts')->where('id', $id)->first());
            }
        }
    }

    public function down(): void
    {
        // Preserve accounts that may have acquired transactions or customizations.
    }
};
