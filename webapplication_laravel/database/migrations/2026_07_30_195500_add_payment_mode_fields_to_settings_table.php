<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            if (!Schema::hasColumn('settings', 'lipa_namba')) {
                $table->string('lipa_namba')->nullable()->after('receipt_footer');
            }
            if (!Schema::hasColumn('settings', 'lipa_name')) {
                $table->string('lipa_name')->nullable()->after('lipa_namba');
            }
            if (!Schema::hasColumn('settings', 'lipa_operator')) {
                $table->string('lipa_operator')->nullable()->after('lipa_name');
            }
            if (!Schema::hasColumn('settings', 'bank_account_number')) {
                $table->string('bank_account_number')->nullable()->after('lipa_operator');
            }
            if (!Schema::hasColumn('settings', 'bank_name')) {
                $table->string('bank_name')->nullable()->after('bank_account_number');
            }
            if (!Schema::hasColumn('settings', 'bank_account_name')) {
                $table->string('bank_account_name')->nullable()->after('bank_name');
            }
            if (!Schema::hasColumn('settings', 'payment_instructions')) {
                $table->text('payment_instructions')->nullable()->after('bank_account_name');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('settings', function (Blueprint $table) {
            $table->dropColumn([
                'lipa_namba',
                'lipa_name',
                'lipa_operator',
                'bank_account_number',
                'bank_name',
                'bank_account_name',
                'payment_instructions',
            ]);
        });
    }
};
