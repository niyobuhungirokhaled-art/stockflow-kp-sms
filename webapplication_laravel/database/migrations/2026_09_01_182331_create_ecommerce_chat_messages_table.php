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
        if (!Schema::hasTable('ecommerce_chat_messages')) {
            Schema::create('ecommerce_chat_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('ecommerce_chat_id')->constrained()->cascadeOnDelete();
                
                $table->enum('sender_type', ['customer', 'staff', 'system']);
                $table->unsignedBigInteger('sender_id')->nullable();
                
                $table->text('message')->nullable();
                $table->string('attachment_url')->nullable();
                
                $table->boolean('is_read_by_staff')->default(false);
                $table->boolean('is_read_by_customer')->default(false);
                
                $table->timestamps();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ecommerce_chat_messages');
    }
};
