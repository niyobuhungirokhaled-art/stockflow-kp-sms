<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voice_calls', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('conversation_id')->constrained('conversations')->onDelete('cascade');
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('room_id');
            $table->unsignedBigInteger('check_in_id');
            
            $table->string('caller_type'); // 'guest' or 'staff'
            $table->unsignedBigInteger('caller_id')->nullable(); // user_id
            $table->string('caller_guest_session_id')->nullable();

            $table->string('receiver_type'); // 'guest' or 'staff'
            $table->unsignedBigInteger('receiver_id')->nullable(); // user_id
            $table->string('receiver_guest_session_id')->nullable();

            $table->string('livekit_room_name');
            $table->string('status'); // initiated, ringing, accepted, connecting, connected, declined, cancelled, missed, busy, failed, ended
            
            $table->timestamp('initiated_at')->nullable();
            $table->timestamp('ringing_at')->nullable();
            $table->timestamp('answered_at')->nullable();
            $table->timestamp('connecting_at')->nullable();
            $table->timestamp('connected_at')->nullable();
            $table->timestamp('ended_at')->nullable();

            $table->integer('duration_seconds')->default(0);
            
            $table->string('ended_by_type')->nullable(); // 'guest', 'staff', 'system'
            $table->unsignedBigInteger('ended_by_id')->nullable();
            $table->string('ended_by_guest_session_id')->nullable();
            
            $table->string('failure_reason')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voice_calls');
    }
};
