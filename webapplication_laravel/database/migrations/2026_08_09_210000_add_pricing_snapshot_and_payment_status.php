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
            if (!Schema::hasColumn('reservationshotel', 'room_rate')) {
                $table->decimal('room_rate', 15, 2)->default(0.00)->after('special_requests');
            }
            if (!Schema::hasColumn('reservationshotel', 'number_of_nights')) {
                $table->integer('number_of_nights')->default(1)->after('room_rate');
            }
            if (!Schema::hasColumn('reservationshotel', 'room_subtotal')) {
                $table->decimal('room_subtotal', 15, 2)->default(0.00)->after('number_of_nights');
            }
            if (!Schema::hasColumn('reservationshotel', 'currency')) {
                $table->string('currency', 10)->default('TZS')->after('room_subtotal');
            }
        });

        Schema::table('guest_folios', function (Blueprint $table) {
            if (!Schema::hasColumn('guest_folios', 'payment_status')) {
                $table->string('payment_status', 20)->default('unpaid')->after('status');
                $table->index('payment_status');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('reservationshotel', function (Blueprint $table) {
            $table->dropColumn(['room_rate', 'number_of_nights', 'room_subtotal', 'currency']);
        });

        Schema::table('guest_folios', function (Blueprint $table) {
            $table->dropIndex(['payment_status']);
            $table->dropColumn(['payment_status']);
        });
    }
};
