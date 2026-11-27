<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('phone_password_resets', function (Blueprint $table) {
            $table->json('account_candidates')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('phone_password_resets', function (Blueprint $table) {
            $table->dropColumn('account_candidates');
        });
    }
};
