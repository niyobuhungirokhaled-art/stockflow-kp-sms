<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            // Null preserves the unknown ownership of historical payments.
            $table->string('funding_scope', 20)->nullable();
            $table->foreignId('funding_account_id')->nullable()->constrained('accounting_accounts')->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('funding_account_id');
            $table->dropColumn('funding_scope');
        });
    }
};
