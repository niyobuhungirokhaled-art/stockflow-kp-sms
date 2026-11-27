<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->foreignId('accounting_account_id')->nullable()->constrained('accounting_accounts')->restrictOnDelete();
            $table->foreignId('payment_account_id')->nullable()->constrained('accounting_accounts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropConstrainedForeignId('accounting_account_id');
            $table->dropConstrainedForeignId('payment_account_id');
        });
    }
};
