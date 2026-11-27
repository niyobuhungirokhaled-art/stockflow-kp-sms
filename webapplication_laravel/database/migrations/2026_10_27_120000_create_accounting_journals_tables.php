<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();
            $table->unsignedBigInteger('fiscal_year_id');
            $table->unsignedBigInteger('period_id');
            $table->string('entry_number', 40);
            $table->date('entry_date');
            $table->string('entry_type', 30)->default('manual');
            $table->string('reference', 120)->nullable();
            $table->string('sync_key', 120)->nullable();
            $table->text('description');
            $table->string('status', 15)->default('posted');
            $table->decimal('total_debit', 18, 2)->default(0);
            $table->decimal('total_credit', 18, 2)->default(0);
            $table->unsignedBigInteger('reversed_entry_id')->nullable();
            $table->text('reversal_reason')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reversed_at')->nullable();
            $table->timestamps();

            $table->unique(['business_id', 'entry_number'], 'journal_entry_business_number_unique');
            $table->unique(['business_id', 'sync_key'], 'journal_entry_business_sync_key_unique');
            $table->unique(['id', 'business_id'], 'journal_entry_id_business_unique');
            $table->index(['business_id', 'entry_date', 'status'], 'journal_entry_business_date_status_idx');

            $table->foreign(['fiscal_year_id', 'business_id'], 'journal_entry_year_business_fk')
                ->references(['id', 'business_id'])->on('accounting_fiscal_years')->restrictOnDelete();
            $table->foreign(['period_id', 'fiscal_year_id', 'business_id'], 'journal_entry_period_year_business_fk')
                ->references(['id', 'fiscal_year_id', 'business_id'])->on('accounting_periods')->restrictOnDelete();
        });

        Schema::create('accounting_journal_lines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('journal_entry_id');
            $table->unsignedBigInteger('account_id');
            $table->unsignedSmallInteger('line_number')->default(1);
            $table->string('description', 255)->nullable();
            $table->decimal('debit', 18, 2)->default(0);
            $table->decimal('credit', 18, 2)->default(0);
            $table->timestamps();

            $table->index(['business_id', 'account_id'], 'journal_line_business_account_idx');
            $table->index(['journal_entry_id', 'line_number'], 'journal_line_entry_number_idx');

            $table->foreign(['journal_entry_id', 'business_id'], 'journal_line_entry_business_fk')
                ->references(['id', 'business_id'])->on('accounting_journal_entries')->cascadeOnDelete();
            $table->foreign(['account_id', 'business_id'], 'journal_line_account_business_fk')
                ->references(['id', 'business_id'])->on('accounting_accounts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_journal_lines');
        Schema::dropIfExists('accounting_journal_entries');
    }
};

