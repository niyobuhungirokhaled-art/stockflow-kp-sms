<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public $withinTransaction = false;

    public function up(): void
    {
        $this->nullablePostingColumns(true);
        Schema::table('accounting_receivables', function (Blueprint $table) {
            $table->boolean('affects_accounting')->default(true);
        });
    }

    public function down(): void
    {
        if (DB::table('accounting_receivables')->whereNull('journal_entry_id')->exists()) {
            throw new RuntimeException('Cannot remove record-only support while unposted receivables exist.');
        }
        $this->nullablePostingColumns(false);
        Schema::table('accounting_receivables', fn (Blueprint $table) => $table->dropColumn('affects_accounting'));
    }

    private function nullablePostingColumns(bool $nullable): void
    {
        if (DB::getDriverName() !== 'sqlite') {
            Schema::table('accounting_receivables', function (Blueprint $table) use ($nullable) {
                $table->unsignedBigInteger('receivable_account_id')->nullable($nullable)->change();
                $table->unsignedBigInteger('journal_entry_id')->nullable($nullable)->change();
            });

            return;
        }

        // SQLite cannot alter nullability directly; preserve the table, data and indexes.
        $sql = DB::selectOne("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = 'accounting_receivables'")->sql;
        foreach (['receivable_account_id', 'journal_entry_id'] as $column) {
            $sql = preg_replace('/("'.$column.'"\s+integer)(\s+not null)?/i', '$1'.($nullable ? '' : ' not null'), $sql);
        }
        $sql = str_replace('"accounting_receivables"', '"receivables_posting_rebuild"', $sql);
        $indexes = DB::select("SELECT sql FROM sqlite_master WHERE type = 'index' AND tbl_name = 'accounting_receivables' AND sql IS NOT NULL");
        Schema::disableForeignKeyConstraints();
        try {
            DB::transaction(function () use ($sql, $indexes) {
                DB::statement($sql);
                DB::statement('INSERT INTO receivables_posting_rebuild SELECT * FROM accounting_receivables');
                DB::statement('DROP TABLE accounting_receivables');
                DB::statement('ALTER TABLE receivables_posting_rebuild RENAME TO accounting_receivables');
                foreach ($indexes as $index) {
                    DB::statement($index->sql);
                }
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
};
