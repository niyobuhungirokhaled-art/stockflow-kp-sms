<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('expenses', 'is_prepaid')) {
            Schema::table('expenses', function (Blueprint $table) {
                $table->boolean('is_prepaid')->default(false);
                $table->date('service_starts_on')->nullable();
                $table->date('service_ends_on')->nullable();
                $table->unsignedBigInteger('prepaid_account_id')->nullable();
            });
        }
        if (! Schema::hasTable('prepaid_expense_allocations')) {
            Schema::create('prepaid_expense_allocations', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id');
                $table->foreignId('expense_id')->constrained('expenses')->restrictOnDelete();
                $table->date('starts_on');
                $table->date('ends_on');
                $table->date('recognition_date');
                $table->decimal('amount', 18, 2);
                $table->unsignedBigInteger('journal_entry_id')->nullable();
                $table->unsignedBigInteger('reversal_entry_id')->nullable();
                $table->timestamps();
                $table->unique(['expense_id', 'starts_on']);
            });
        }
        if (! Schema::hasIndex('prepaid_expense_allocations', 'prepaid_allocations_due')) {
            Schema::table('prepaid_expense_allocations', fn (Blueprint $table) => $table->index(['recognition_date', 'journal_entry_id'], 'prepaid_allocations_due'));
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prepaid_expense_allocations');
        Schema::table('expenses', fn (Blueprint $table) => $table->dropColumn([
            'is_prepaid', 'service_starts_on', 'service_ends_on', 'prepaid_account_id',
        ]));
    }
};
