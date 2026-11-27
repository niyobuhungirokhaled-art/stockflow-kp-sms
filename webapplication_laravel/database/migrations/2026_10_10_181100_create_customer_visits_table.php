<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('customer_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('customer_prospect_id')->constrained('customer_prospects')->cascadeOnDelete();
            $table->foreignId('visited_by')->nullable()->constrained('users')->nullOnDelete();
            $table->date('visit_date');
            $table->text('feedback')->nullable();
            $table->string('feedback_sentiment', 20)->default('neutral');
            $table->string('interest_level', 20)->default('medium');
            $table->string('outcome', 30)->default('follow_up');
            $table->text('next_action')->nullable();
            $table->date('follow_up_date')->nullable();
            $table->timestamps();

            $table->index(['visit_date', 'outcome']);
            $table->index(['follow_up_date', 'outcome']);
            $table->index('feedback_sentiment');
            $table->index('interest_level');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('customer_visits');
    }
};
