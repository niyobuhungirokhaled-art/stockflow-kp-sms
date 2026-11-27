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
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                if (!Schema::hasColumn('products', 'product_type')) {
                    $table->string('product_type', 50)->default('sellable')->after('is_service');
                }
                if (!Schema::hasColumn('products', 'track_inventory')) {
                    $table->boolean('track_inventory')->default(true)->after('product_type');
                }
                $table->index(['business_id', 'product_type']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('products')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex(['business_id', 'product_type']);
                $table->dropColumn(['product_type', 'track_inventory']);
            });
        }
    }
};
