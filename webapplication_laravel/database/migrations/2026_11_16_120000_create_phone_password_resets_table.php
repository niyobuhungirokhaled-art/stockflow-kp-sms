<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('phone_password_resets', function (Blueprint $table) {
            $table->string('id', 64)->primary();
            $table->string('phone_hash', 64)->unique();
            $table->unsignedBigInteger('user_id')->index();
            $table->string('session_hash', 64);
            $table->string('password_fingerprint', 64);
            $table->string('otp_hash')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('verified_at')->nullable();
            // Expiry is supplied by the application; avoid implicit TIMESTAMP defaults.
            $table->dateTime('expires_at')->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('phone_password_resets');
    }
};
