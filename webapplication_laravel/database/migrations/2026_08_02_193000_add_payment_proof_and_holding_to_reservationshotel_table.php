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
        Schema::table('reservationshotel', function (Blueprint $table) {
            if (!Schema::hasColumn('reservationshotel', 'payment_proof_image')) {
                $table->string('payment_proof_image')->nullable()->after('payment_status');
            }
            if (!Schema::hasColumn('reservationshotel', 'transaction_reference')) {
                $table->string('transaction_reference')->nullable()->after('payment_proof_image');
            }
            if (!Schema::hasColumn('reservationshotel', 'payment_option')) {
                $table->string('payment_option')->default('full')->after('transaction_reference');
            }
            if (!Schema::hasColumn('reservationshotel', 'holding_amount')) {
                $table->decimal('holding_amount', 15, 2)->default(0)->after('payment_option');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservationshotel', function (Blueprint $table) {
            $table->dropColumn(['payment_proof_image', 'transaction_reference', 'payment_option', 'holding_amount']);
        });
    }
};
