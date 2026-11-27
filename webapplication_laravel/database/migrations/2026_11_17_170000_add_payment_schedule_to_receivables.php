<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_receivables', fn (Blueprint $table) => $table->json('payment_schedule')->nullable());
    }

    public function down(): void
    {
        Schema::table('accounting_receivables', fn (Blueprint $table) => $table->dropColumn('payment_schedule'));
    }
};
