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
        Schema::table('orders', function (Blueprint $table) {
            if (!Schema::hasColumn('orders', 'delivery_method')) {
                $table->string('delivery_method')->default('pickup')->after('payment_method');
                $table->decimal('delivery_fee', 10, 2)->default(0)->after('delivery_method');
                $table->decimal('delivery_latitude', 10, 8)->nullable()->after('delivery_fee');
                $table->decimal('delivery_longitude', 11, 8)->nullable()->after('delivery_latitude');
                $table->string('transaction_id')->nullable()->after('delivery_longitude');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn([
                'delivery_method',
                'delivery_fee',
                'delivery_latitude',
                'delivery_longitude',
                'transaction_id'
            ]);
        });
    }
};
