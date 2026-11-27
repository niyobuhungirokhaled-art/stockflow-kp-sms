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
        Schema::table('minibar_checks', function (Blueprint $table) {
            if (!Schema::hasColumn('minibar_checks', 'voided_at')) {
                $table->dateTime('voided_at')->nullable()->after('checked_at');
            }
            if (!Schema::hasColumn('minibar_checks', 'voided_by')) {
                $table->foreignId('voided_by')->nullable()->after('voided_at')->constrained('users')->onDelete('set null');
            }
            if (!Schema::hasColumn('minibar_checks', 'void_reason')) {
                $table->string('void_reason', 255)->nullable()->after('voided_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('minibar_checks', function (Blueprint $table) {
            if (Schema::hasColumn('minibar_checks', 'voided_by')) {
                $table->dropForeign(['voided_by']);
                $table->dropColumn('voided_by');
            }
            if (Schema::hasColumn('minibar_checks', 'voided_at')) {
                $table->dropColumn('voided_at');
            }
            if (Schema::hasColumn('minibar_checks', 'void_reason')) {
                $table->dropColumn('void_reason');
            }
        });
    }
};
