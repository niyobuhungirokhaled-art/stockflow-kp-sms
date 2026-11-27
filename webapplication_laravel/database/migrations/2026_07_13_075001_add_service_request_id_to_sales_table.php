<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('service_request_id')
                ->nullable()
                ->after('customer_id')
                ->constrained('service_requests')
                ->nullOnDelete();

            $table->index([
                'service_request_id',
                'sale_status',
            ]);
        });
    }

    public function down(): void
    {
        Schema::table('sales', function (Blueprint $table) {
            $table->dropIndex([
                'service_request_id',
                'sale_status',
            ]);

            $table->dropConstrainedForeignId(
                'service_request_id'
            );
        });
    }
};
