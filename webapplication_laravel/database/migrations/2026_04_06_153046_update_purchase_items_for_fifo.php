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
        if (!Schema::hasColumn('purchase_items', 'remaining_qty')) {
            Schema::table('purchase_items', function (Blueprint $table) {
                $table->decimal('remaining_qty', 15, 2)->after('quantity')->nullable();
                $table->foreignId('business_id')->nullable()->after('product_id')->constrained()->onDelete('cascade');
                $table->foreignId('branch_id')->nullable()->after('business_id')->constrained()->onDelete('set null');

                $table->index(['product_id', 'remaining_qty'], 'purchase_items_prod_rem_qty_idx');
                $table->index(['business_id', 'branch_id'], 'purchase_items_biz_branch_idx');
            });
        }


        DB::statement("
            UPDATE purchase_items 
            JOIN purchases ON purchases.id = purchase_items.purchase_id
            SET 
                purchase_items.remaining_qty = purchase_items.quantity,
                purchase_items.business_id = purchases.business_id,
                purchase_items.branch_id = purchases.branch_id
            WHERE purchase_items.remaining_qty IS NULL OR purchase_items.business_id IS NULL
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropForeign(['business_id']);
            $table->dropForeign(['branch_id']);
            $table->dropIndex('purchase_items_prod_rem_qty_idx');
            $table->dropIndex('purchase_items_biz_branch_idx');
            $table->dropColumn(['remaining_qty', 'business_id', 'branch_id']);
        });
    }
};
