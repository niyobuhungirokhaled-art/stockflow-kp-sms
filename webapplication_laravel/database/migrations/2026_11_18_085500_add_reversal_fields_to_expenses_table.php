<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            if (! Schema::hasColumn('expenses', 'reversed_at')) {
                $table->timestamp('reversed_at')->nullable()->after('stock_movement_id');
            }
            if (! Schema::hasColumn('expenses', 'reversed_by')) {
                $table->unsignedBigInteger('reversed_by')->nullable()->after('reversed_at');
            }
            if (! Schema::hasColumn('expenses', 'reversal_reason')) {
                $table->text('reversal_reason')->nullable()->after('reversed_by');
            }
            if (! Schema::hasColumn('expenses', 'reversal_entry_id')) {
                $table->unsignedBigInteger('reversal_entry_id')->nullable()->after('reversal_reason');
            }
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            foreach (['reversal_entry_id', 'reversal_reason', 'reversed_by', 'reversed_at'] as $column) {
                if (Schema::hasColumn('expenses', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
