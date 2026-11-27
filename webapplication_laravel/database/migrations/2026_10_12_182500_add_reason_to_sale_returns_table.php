<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('sale_returns') && !Schema::hasColumn('sale_returns', 'reason')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                $table->string('reason', 100)->default('other')->after('refund_method');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('sale_returns') && Schema::hasColumn('sale_returns', 'reason')) {
            Schema::table('sale_returns', function (Blueprint $table) {
                $table->dropColumn('reason');
            });
        }
    }
};
