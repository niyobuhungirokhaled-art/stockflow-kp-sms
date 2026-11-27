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
        Schema::create('room_guest_information', function (Blueprint $table) {
            $table->id();

            $table->foreignId('room_id')
                ->constrained('rooms')
                ->cascadeOnDelete();

            // WiFi
            $table->string('wifi_name')->nullable();
            $table->string('wifi_password')->nullable();

            // PDF / Guest Manual
            $table->string('guide_title')->nullable();
            $table->text('guide_description')->nullable();
            $table->string('guide_pdf')->nullable();

            // Instructions
            $table->text('check_in_instructions')->nullable();
            $table->text('check_out_instructions')->nullable();
            $table->text('house_rules')->nullable();
            $table->text('emergency_instructions')->nullable();

            // Equipment usage
            $table->text('tv_instructions')->nullable();
            $table->text('ac_instructions')->nullable();
            $table->text('safe_box_instructions')->nullable();
            $table->text('telephone_instructions')->nullable();
            $table->text('hot_water_instructions')->nullable();

            // Contacts
            $table->string('reception_phone')->nullable();
            $table->string('room_service_phone')->nullable();
            $table->string('housekeeping_phone')->nullable();
            $table->string('emergency_phone')->nullable();

            // Hotel information
            $table->text('breakfast_information')->nullable();
            $table->text('restaurant_information')->nullable();
            $table->text('laundry_information')->nullable();
            $table->text('parking_information')->nullable();

            $table->text('notes')->nullable();

            $table->boolean('is_active')->default(true);

            $table->timestamps();

            $table->unique('room_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('room_guest_information');
    }
};
