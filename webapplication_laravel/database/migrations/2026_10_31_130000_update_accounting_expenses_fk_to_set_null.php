<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['accounting_account_id']);
            $table->dropForeign(['payment_account_id']);

            $table->foreign('accounting_account_id')
                ->references('id')->on('accounting_accounts')->nullOnDelete();
            $table->foreign('payment_account_id')
                ->references('id')->on('accounting_accounts')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table) {
            $table->dropForeign(['accounting_account_id']);
            $table->dropForeign(['payment_account_id']);

            $table->foreign('accounting_account_id')
                ->references('id')->on('accounting_accounts')->restrictOnDelete();
            $table->foreign('payment_account_id')
                ->references('id')->on('accounting_accounts')->restrictOnDelete();
        });
    }
};
