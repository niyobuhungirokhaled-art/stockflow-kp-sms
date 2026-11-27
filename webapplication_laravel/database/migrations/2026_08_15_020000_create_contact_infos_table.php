<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_infos', function (Blueprint $table) {
            $table->id();

            // Multi-tenant support (null = System / SuperAdmin Global Contact Info)
            $table->foreignId('business_id')
                ->nullable()
                ->constrained('businesses')
                ->cascadeOnDelete();

            // Basic information
            $table->string('company_name')->nullable();

            // Phone numbers
            $table->string('primary_phone')->nullable();
            $table->string('secondary_phone')->nullable();
            $table->string('third_phone')->nullable();

            // Emails
            $table->string('primary_email')->nullable();
            $table->string('secondary_email')->nullable();
            $table->string('support_email')->nullable();

            // Website
            $table->string('website')->nullable();

            // Physical/contact address
            $table->text('address')->nullable();

            // Social media links (JSON)
            $table->json('social_links')->nullable();

            // Optional support hours
            $table->string('working_hours')->nullable();

            // Status
            $table->boolean('is_active')->default(true);

            // Audit
            $table->foreignId('created_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->foreignId('updated_by')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->timestamps();

            $table->index(['business_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_infos');
    }
};
