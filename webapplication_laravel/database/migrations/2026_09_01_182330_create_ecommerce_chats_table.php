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
        if (!Schema::hasTable('ecommerce_chats')) {
            Schema::create('ecommerce_chats', function (Blueprint $table) {
                $table->id();
                $table->uuid('uuid')->unique();
                $table->foreignId('business_id')->constrained()->cascadeOnDelete();
                $table->foreignId('branch_id')->nullable()->constrained()->cascadeOnDelete();
                
                $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
                $table->string('guest_session_id')->nullable();
                
                $table->enum('status', ['active', 'closed'])->default('active');
                
                $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
                
                $table->timestamp('last_message_at')->nullable();
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ecommerce_chats');
    }
};
