<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversation_users', function (Blueprint $table) {
            $table->id();

            $table->foreignId('conversation_id')
                ->constrained('conversations')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->enum('participant_type', [
                'guest',
                'staff',
                'bot',
                'system',
            ]);

            $table->uuid('guest_session_id')
                ->nullable();

            $table->string('display_name')
                ->nullable();

            $table->timestamp('joined_at')
                ->nullable();

            $table->timestamp('left_at')
                ->nullable();

            $table->boolean('is_active')
                ->default(true);

            $table->timestamps();

            $table->index([
                'conversation_id',
                'participant_type',
            ]);

            $table->index([
                'conversation_id',
                'is_active',
            ]);

            $table->index('guest_session_id');

            $table->unique([
                'conversation_id',
                'user_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversation_users');
    }
};
