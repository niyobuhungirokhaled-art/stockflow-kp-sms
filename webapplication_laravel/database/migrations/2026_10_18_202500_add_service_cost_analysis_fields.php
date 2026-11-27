<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('services') && !Schema::hasColumn('services', 'price')) {
            Schema::table('services', function (Blueprint $table) {
                $table->decimal('price', 15, 2)->default(0)->after('slug');
            });
            DB::table('services')->update(['price' => DB::raw('COALESCE(cost, 0)')]);
        }

        if (Schema::hasTable('service_requests')) {
            Schema::table('service_requests', function (Blueprint $table) {
                if (!Schema::hasColumn('service_requests', 'service_price')) {
                    $table->decimal('service_price', 15, 2)->nullable()->after('complexity_multiplier');
                }
                if (!Schema::hasColumn('service_requests', 'labour_cost')) {
                    $table->decimal('labour_cost', 15, 2)->nullable()->after('service_price');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('service_requests')) {
            Schema::table('service_requests', function (Blueprint $table) {
                $cols = [];
                if (Schema::hasColumn('service_requests', 'service_price')) {
                    $cols[] = 'service_price';
                }
                if (Schema::hasColumn('service_requests', 'labour_cost')) {
                    $cols[] = 'labour_cost';
                }
                if (!empty($cols)) {
                    $table->dropColumn($cols);
                }
            });
        }
    }
};

