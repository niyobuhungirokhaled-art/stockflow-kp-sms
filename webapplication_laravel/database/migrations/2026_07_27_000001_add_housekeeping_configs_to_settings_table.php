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
            $table->string('hk_start_time')->nullable()->default('08:00');
            $table->string('hk_end_time')->nullable()->default('16:00');
            $table->integer('hk_default_duration')->nullable()->default(30);
            $table->boolean('hk_auto_daily_task')->default(true);
            $table->boolean('hk_auto_dirty_checkout')->default(true);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'hk_start_time',
                'hk_end_time',
                'hk_default_duration',
                'hk_auto_daily_task',
                'hk_auto_dirty_checkout',
            ]);
        });
    }
};
