<?php

use App\Models\Permission;
use App\Models\Plan;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        $permissions = [
            'view_journal_entries' => 'View Journal Entries',
            'manage_journal_entries' => 'Create & Sync Journal Entries',
            'reverse_journal_entries' => 'Reverse Journal Entries',
            'view_general_ledger' => 'View General Ledger',
            'view_financial_statements' => 'View Enterprise Financial Statements (Trial Balance & Balance Sheet)',
        ];

        foreach ($permissions as $name => $label) {
            Permission::updateOrCreate(
                ['name' => $name],
                ['label' => $label, 'module' => 'Finance', 'is_active' => true]
            );
        }

        $ids = Permission::whereIn('name', array_keys($permissions))->pluck('id');
        Plan::whereRaw('LOWER(name) = ?', ['enterprise'])
            ->each(fn ($plan) => $plan->permissions()->syncWithoutDetaching($ids));
    }

    public function down(): void
    {
        Permission::whereIn('name', [
            'view_journal_entries',
            'manage_journal_entries',
            'reverse_journal_entries',
            'view_general_ledger',
            'view_financial_statements',
        ])->each(fn ($permission) => $permission->plans()->detach());
    }
};

