<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'hk_stayover_enabled')) {
                $table->boolean('hk_stayover_enabled')->default(true);
            }
            if (!Schema::hasColumn('settings', 'hk_stayover_start_time')) {
                $table->string('hk_stayover_start_time')->nullable()->default('09:00');
            }
            if (!Schema::hasColumn('settings', 'hk_stayover_end_time')) {
                $table->string('hk_stayover_end_time')->nullable()->default('14:00');
            }
            if (!Schema::hasColumn('settings', 'hk_checkout_cleaning_duration')) {
                $table->integer('hk_checkout_cleaning_duration')->nullable()->default(60);
            }
            if (!Schema::hasColumn('settings', 'hk_inspection_required')) {
                $table->boolean('hk_inspection_required')->default(false);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $columns = [
                'hk_stayover_enabled',
                'hk_stayover_start_time',
                'hk_stayover_end_time',
                'hk_checkout_cleaning_duration',
                'hk_inspection_required',
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('settings', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
