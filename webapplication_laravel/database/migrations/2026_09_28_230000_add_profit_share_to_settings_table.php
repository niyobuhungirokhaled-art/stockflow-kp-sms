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
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                if (!Schema::hasColumn('settings', 'profit_share_enabled')) {
                    $table->boolean('profit_share_enabled')->default(false);
                }
                if (!Schema::hasColumn('settings', 'profit_share_percentage')) {
                    $table->decimal('profit_share_percentage', 5, 2)->default(0.00);
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            Schema::table('settings', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('settings', 'profit_share_enabled')) {
                    $columns[] = 'profit_share_enabled';
                }
                if (Schema::hasColumn('settings', 'profit_share_percentage')) {
                    $columns[] = 'profit_share_percentage';
                }
                if (!empty($columns)) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
