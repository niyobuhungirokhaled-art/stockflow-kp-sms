<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_statuses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('message_id')
                ->constrained('messages')
                ->cascadeOnDelete();

            $table->foreignId('user_id')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->uuid('guest_session_id')
                ->nullable();

            $table->enum('status', [
                'sent',
                'delivered',
                'read',
            ])->default('sent');

            $table->timestamp('delivered_at')
                ->nullable();

            $table->timestamp('read_at')
                ->nullable();

            $table->timestamps();

            $table->index([
                'message_id',
                'status',
            ]);

            $table->index('guest_session_id');

            $table->unique([
                'message_id',
                'user_id',
            ]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_statuses');
    }
};