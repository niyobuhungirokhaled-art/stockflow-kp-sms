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
        Schema::create('housekeeping_cleaning_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->nullable()->constrained()->onDelete('cascade');
            $table->foreignId('room_id')->constrained('rooms')->onDelete('cascade');
            $table->foreignId('housekeeping_task_id')->nullable()->constrained('housekeeping_tasks')->onDelete('set null');
            $table->foreignId('cleaned_by')->nullable()->constrained('users')->onDelete('set null');
            $table->string('cleaning_type')->default('cleaning'); // cleaning, deep_clean, inspection, turndown, quick_clean
            $table->string('previous_room_status')->nullable(); // dirty, occupied, maintenance, etc.
            $table->timestamp('cleaned_at')->useCurrent();
            $table->text('remarks')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('housekeeping_cleaning_logs');
    }
};
