<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        // Clean up any partial table creation if a previous migration attempt stopped midway
        Schema::dropIfExists('bg_removal_usage_logs');
        Schema::dropIfExists('bg_removal_jobs');
        Schema::dropIfExists('bg_removal_payments');
        Schema::dropIfExists('bg_removal_subscriptions');
        Schema::dropIfExists('bg_removal_plans');

        Schema::create('bg_removal_plans', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->decimal('price_tzs', 12, 2);
            $table->unsignedInteger('image_limit');
            $table->unsignedInteger('duration_days')->default(30);
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('bg_removal_subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained('bg_removal_plans')->restrictOnDelete();
            $table->unsignedBigInteger('last_payment_id')->nullable();
            $table->string('status', 32)->default('active'); // active, expired, suspended, cancelled
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->unsignedInteger('image_limit');
            $table->unsignedInteger('images_reserved')->default(0);
            $table->unsignedInteger('images_used')->default(0);
            $table->boolean('auto_renew')->default(false);
            $table->timestamps();

            $table->index(['business_id', 'status', 'ends_at']);
        });

        Schema::create('bg_removal_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('plan_id')->constrained('bg_removal_plans')->restrictOnDelete();
            $table->foreignId('subscription_id')->nullable()->constrained('bg_removal_subscriptions')->nullOnDelete();
            $table->unsignedInteger('duration_months')->default(1);
            $table->decimal('amount_tzs', 12, 2);
            $table->string('reference')->unique();
            $table->string('payment_channel', 50)->default('mobile_money'); // mobile_money, bank, manual_admin
            $table->string('payer_phone', 32)->nullable();
            $table->string('receipt_path')->nullable();
            $table->string('status', 32)->default('pending'); // pending, paid, rejected, refunded
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->text('admin_notes')->nullable();
            $table->timestamps();

            $table->index(['business_id', 'status']);
        });

        Schema::create('bg_removal_jobs', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('subscription_id')->constrained('bg_removal_subscriptions')->cascadeOnDelete();
            $table->string('original_filename', 512);
            $table->string('original_path')->nullable();
            $table->string('transparent_png_path')->nullable();
            $table->string('white_bg_path')->nullable();
            $table->string('status', 32)->default('queued'); // queued, processing, completed, failed, expired
            $table->string('quota_state', 32)->default('reserved'); // reserved, consumed, released
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->unsignedInteger('processing_time_ms')->nullable();
            $table->text('error_message')->nullable();
            $table->dateTime('expires_at');
            $table->timestamps();

            $table->index(['business_id', 'created_at']);
            $table->index(['status', 'expires_at']);
        });

        Schema::create('bg_removal_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained('businesses')->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained('bg_removal_subscriptions')->cascadeOnDelete();
            $table->foreignId('job_id')->nullable()->constrained('bg_removal_jobs')->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 32); // reserve, consume, release, admin_adjust
            $table->integer('delta')->default(0);
            $table->unsignedInteger('reserved_after')->default(0);
            $table->unsignedInteger('used_after')->default(0);
            $table->string('notes')->nullable();
            $table->timestamps();

            $table->index(['subscription_id', 'created_at']);
        });

        // Seed default AI Background Remover plans so the module works out-of-the-box after migration
        $now = now();
        DB::table('bg_removal_plans')->insert([
            [
                'name' => 'Free Trial',
                'slug' => 'free-trial',
                'description' => 'Ofa ya kuanzia — ondoa background kwenye picha 5 za kwanza bure kabisa.',
                'price_tzs' => 0.00,
                'image_limit' => 5,
                'duration_days' => 3650,
                'is_active' => false,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Starter',
                'slug' => 'starter',
                'description' => 'Kifurushi cha kuanzia kwa biashara ndogo — hadi picha 50 kwa mwezi.',
                'price_tzs' => 5000.00,
                'image_limit' => 50,
                'duration_days' => 30,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Business',
                'slug' => 'business',
                'description' => 'Kifurushi bora kwa biashara zinazokua — hadi picha 250 kwa siku 30.',
                'price_tzs' => 15000.00,
                'image_limit' => 250,
                'duration_days' => 30,
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Pro',
                'slug' => 'pro',
                'description' => 'Kwa maduka makubwa na katalogi kubwa — hadi picha 1,000 kwa siku 30.',
                'price_tzs' => 30000.00,
                'image_limit' => 1000,
                'duration_days' => 30,
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('bg_removal_usage_logs');
        Schema::dropIfExists('bg_removal_jobs');
        Schema::dropIfExists('bg_removal_payments');
        Schema::dropIfExists('bg_removal_subscriptions');
        Schema::dropIfExists('bg_removal_plans');
    }
};

