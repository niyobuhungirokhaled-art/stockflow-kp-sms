<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();

            $table->foreignId('conversation_id')
                ->constrained('conversations')
                ->cascadeOnDelete();

            $table->enum('sender_type', [
                'guest',
                'staff',
                'bot',
                'system',
            ]);

            $table->foreignId('sender_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->uuid('guest_session_id')
                ->nullable();

            $table->enum('message_type', [
                'text',
                'image',
                'file',
                'audio',
                'voice_note',
                'system',
                'call',
            ])->default('text');

            $table->text('message')->nullable();

            $table->foreignId('reply_to_id')
                ->nullable()
                ->constrained('messages')
                ->nullOnDelete();

            $table->boolean('is_edited')
                ->default(false);

            $table->timestamp('edited_at')
                ->nullable();

            $table->timestamp('deleted_at')
                ->nullable();

            $table->json('metadata')
                ->nullable();

            $table->timestamps();

            $table->index([
                'conversation_id',
                'created_at',
            ]);

            $table->index([
                'conversation_id',
                'sender_type',
            ]);

            $table->index('guest_session_id');

            $table->index('message_type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
