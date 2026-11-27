<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('reservationshotel', function (Blueprint $table) {
            $table->uuid('client_request_id')->nullable()->unique();
            $table->char('request_fingerprint', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reservationshotel', function (Blueprint $table) {
            $table->dropUnique(['client_request_id']);
            $table->dropColumn(['client_request_id', 'request_fingerprint']);
        });
    }
};
