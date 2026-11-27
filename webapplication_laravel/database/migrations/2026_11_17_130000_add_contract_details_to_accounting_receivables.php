<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('accounting_receivables', function (Blueprint $table) {
            $table->string('contract_number', 120)->nullable();
            $table->string('debtor_address', 255)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('accounting_receivables', function (Blueprint $table) {
            $table->dropColumn(['contract_number', 'debtor_address']);
        });
    }
};
