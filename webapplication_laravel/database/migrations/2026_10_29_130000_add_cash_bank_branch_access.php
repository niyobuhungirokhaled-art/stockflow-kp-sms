<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cash_bank_accounts', function (Blueprint $table) {
            $table->foreignId('owner_branch_id')->nullable()->constrained('branches')->restrictOnDelete();
            $table->boolean('sharing_configured')->default(false);
        });
        Schema::create('cash_bank_account_branches', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id')->index();
            $table->foreignId('cash_bank_account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            $table->unique(['cash_bank_account_id', 'branch_id'], 'cash_bank_branch_access_unique');
        });
        Schema::table('payments', function (Blueprint $table) {
            $table->foreignId('funding_branch_id')->nullable()->constrained('branches')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', fn (Blueprint $table) => $table->dropConstrainedForeignId('funding_branch_id'));
        Schema::dropIfExists('cash_bank_account_branches');
        Schema::table('cash_bank_accounts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('owner_branch_id');
            $table->dropColumn('sharing_configured');
        });
    }
};
