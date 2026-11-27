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
        Schema::create('service_request_user', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['service_request_id', 'user_id']);
        });

        Schema::create('service_request_tools', function (Blueprint $table) {
            $table->id();
            $table->foreignId('service_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_tool_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity_used')->default(1);
            $table->boolean('is_returned')->default(false);
            $table->string('return_condition')->nullable();
            $table->timestamps();

            $table->unique(['service_request_id', 'branch_tool_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('service_request_tools');
        Schema::dropIfExists('service_request_user');
    }
};
