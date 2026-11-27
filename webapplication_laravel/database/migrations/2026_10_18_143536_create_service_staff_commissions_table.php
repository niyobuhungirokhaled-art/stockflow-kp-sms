<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Table mpya kabisa - haigusi sales wala sale_items!
        Schema::create('service_staff_commissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained('branches')->nullOnDelete();

            // Tunaunganisha kwa pembeni na sale_id na sale_item_id
            $table->foreignId('sale_id')->constrained('sales')->cascadeOnDelete();
            $table->foreignId('sale_item_id')->constrained('sale_items')->cascadeOnDelete();
            $table->foreignId('service_id')->constrained('services')->cascadeOnDelete();

            // Mfanyakazi aliyefanya kazi
            $table->foreignId('staff_id')->constrained('users')->cascadeOnDelete();

            // Mahesabu ya kazi na posho yake
            $table->decimal('service_amount', 12, 2)->default(0.00);
            $table->enum('commission_type', ['none', 'percentage', 'fixed'])->default('none');
            $table->decimal('commission_rate', 10, 2)->default(0.00);
            $table->decimal('commission_amount', 12, 2)->default(0.00);

            // Hali ya malipo ya posho (kama tajiri ameshamlipa kijana au bado)
            $table->enum('payout_status', ['unpaid', 'paid'])->default('unpaid');
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('service_staff_commissions');
    }
};
