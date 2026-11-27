<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('phone_verification_required')->default(false);
            $table->timestamp('phone_verified_at')->nullable();
        });
        Schema::create('registration_phone_codes', function (Blueprint $table) {
            $table->foreignId('user_id')->primary()->constrained()->cascadeOnDelete();
            $table->string('phone_hash', 64);
            $table->string('code_hash');
            $table->unsignedInteger('attempts')->default(0);
            $table->timestamp('expires_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('registration_phone_codes');
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['phone_verification_required', 'phone_verified_at']);
        });
    }
};
