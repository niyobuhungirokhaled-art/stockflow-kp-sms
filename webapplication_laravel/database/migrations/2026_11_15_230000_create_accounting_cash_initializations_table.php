<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('accounting_cash_initializations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('offset_account_id');
            $table->unsignedBigInteger('created_by');
            $table->unsignedBigInteger('journal_entry_id')->nullable();
            $table->date('entry_date');
            $table->decimal('ledger_balance', 18, 2);
            $table->decimal('actual_balance', 18, 2);
            $table->string('reason', 500);
            $table->timestamps();
            $table->unique(['business_id', 'branch_id', 'account_id'], 'cash_initialization_scope_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_cash_initializations');
    }
};
