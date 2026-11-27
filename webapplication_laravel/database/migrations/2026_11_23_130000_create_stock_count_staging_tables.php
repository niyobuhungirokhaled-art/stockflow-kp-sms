<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_count_projects', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->foreignId('business_id')->constrained()->restrictOnDelete();
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->string('status')->default('active');
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->timestamps();
            $t->index(['business_id', 'branch_id', 'status']);
        });
        Schema::create('stock_count_project_members', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('stock_count_projects')->restrictOnDelete();
            $t->foreignId('team_member_id')->constrained('stock_count_team_members')->restrictOnDelete();
            $t->string('role')->default('counter');
            $t->boolean('can_create_products')->default(true);
            $t->boolean('can_edit_products')->default(true);
            $t->boolean('can_count')->default(true);
            $t->timestamps();
            $t->unique(['project_id', 'team_member_id'], 'count_project_member_unique');
        });
        Schema::create('stock_count_zones', function (Blueprint $t) {
            $t->id();
            $t->foreignId('project_id')->constrained('stock_count_projects')->restrictOnDelete();
            $t->string('name');
            $t->timestamps();
            $t->unique(['project_id', 'name']);
        });
        Schema::create('stock_count_temp_products', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('project_id')->constrained('stock_count_projects')->restrictOnDelete();
            $t->foreignId('stockflow_product_id')->nullable()->constrained('products')->restrictOnDelete();
            $t->string('name');
            $t->string('normalized_name')->index();
            $t->string('barcode')->nullable()->index();
            $t->string('sku')->nullable()->index();
            $t->string('brand')->nullable();
            $t->string('category')->nullable();
            $t->string('unit', 50);
            $t->string('image_path', 500)->nullable();
            $t->decimal('purchase_price', 15, 2)->nullable();
            $t->decimal('selling_price', 15, 2)->nullable();
            $t->enum('status', ['pending', 'matched', 'approved', 'rejected'])->default('pending')->index();
            $t->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $t->foreignId('matched_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('matched_at')->nullable();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->restrictOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->char('submission_hash', 64);
            $t->timestamps();
            $t->index(['project_id', 'status']);
        });
        Schema::create('stock_count_product_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('temp_product_id')->constrained('stock_count_temp_products')->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('action');
            $t->json('before')->nullable();
            $t->json('after');
            $t->text('reason')->nullable();
            $t->timestamps();
        });
        Schema::create('stock_count_entries', function (Blueprint $t) {
            $t->id();
            $t->uuid('uuid')->unique();
            $t->foreignId('project_id')->constrained('stock_count_projects')->restrictOnDelete();
            $t->foreignId('temp_product_id')->nullable()->constrained('stock_count_temp_products')->restrictOnDelete();
            $t->foreignId('official_product_id')->nullable()->constrained('products')->restrictOnDelete();
            $t->foreignId('user_id')->constrained()->restrictOnDelete();
            $t->string('device_id', 100);
            $t->foreignId('zone_id')->nullable()->constrained('stock_count_zones')->restrictOnDelete();
            $t->decimal('quantity', 15, 3);
            $t->timestamp('counted_at');
            $t->char('submission_hash', 64);
            $t->timestamps();
            $t->index(['project_id', 'temp_product_id', 'zone_id'], 'count_temp_zone_index');
            $t->index(['project_id', 'official_product_id', 'zone_id'], 'count_official_zone_index');
        });
        $check = '((temp_product_id IS NOT NULL AND official_product_id IS NULL) OR (temp_product_id IS NULL AND official_product_id IS NOT NULL))';
        if (DB::getDriverName() === 'sqlite') {
            foreach (['INSERT', 'UPDATE'] as $event) {
                $newCheck = str_replace(['temp_product_id', 'official_product_id'], ['NEW.temp_product_id', 'NEW.official_product_id'], $check);
                DB::statement("CREATE TRIGGER count_entry_source_{$event} BEFORE {$event} ON stock_count_entries WHEN NOT {$newCheck} BEGIN SELECT RAISE(ABORT, 'Exactly one product source is required'); END");
            }
        } else {
            DB::statement("ALTER TABLE stock_count_entries ADD CONSTRAINT count_entry_one_source CHECK {$check}");
        }
    }

    public function down(): void
    {
        foreach (['stock_count_entries', 'stock_count_product_events', 'stock_count_temp_products', 'stock_count_zones', 'stock_count_project_members', 'stock_count_projects'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
