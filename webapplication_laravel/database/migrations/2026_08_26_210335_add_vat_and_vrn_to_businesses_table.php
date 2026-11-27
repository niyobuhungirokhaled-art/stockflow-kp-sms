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
        Schema::table('businesses', function (Blueprint $table) {
            if (!Schema::hasColumn('businesses', 'vat_number')) {
                $table->string('vat_number')->nullable()->after('address');
            }
            if (!Schema::hasColumn('businesses', 'vrn')) {
                $table->string('vrn')->nullable()->after('vat_number');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('businesses', function (Blueprint $table) {
            $table->dropColumn(['vat_number', 'vrn']);
        });
    }
};
