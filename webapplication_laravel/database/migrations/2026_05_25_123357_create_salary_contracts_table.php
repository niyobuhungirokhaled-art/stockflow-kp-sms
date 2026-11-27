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
        Schema::create('salary_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->decimal('base_salary', 12, 2)->default(0.00);
            $table->decimal('allowances', 12, 2)->default(0.00); // Mfano: Nauli, Chakula
            $table->decimal('deductions', 12, 2)->default(0.00); // Mfano: Akiba, faini
            $table->string('payment_cycle')->default('monthly'); // au weekly
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('salary_contracts');
    }
};
