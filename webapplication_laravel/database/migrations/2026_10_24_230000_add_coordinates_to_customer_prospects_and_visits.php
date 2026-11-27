<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        foreach (['customer_prospects', 'customer_visits'] as $name) {
            Schema::table($name, function (Blueprint $table) {
                $table->decimal('latitude', 10, 7)->nullable();
                $table->decimal('longitude', 10, 7)->nullable();
            });
        }
    }

    public function down(): void
    {
        foreach (['customer_prospects', 'customer_visits'] as $name) {
            Schema::table($name, fn (Blueprint $table) => $table->dropColumn(['latitude', 'longitude']));
        }
    }
};
