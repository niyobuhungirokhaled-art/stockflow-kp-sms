<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('bulk_product_image_imports', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->unsignedBigInteger('business_id')->index();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('scanning');
            $table->string('match_by')->default('auto');
            $table->boolean('overwrite')->default(false);
            $table->string('archive_path')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('expires_at');
            $table->timestamps();
        });
        Schema::create('product_gallery_images', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('path');
            $table->unique(['product_id', 'position']);
            $table->timestamps();
        });
        Schema::create('bulk_product_image_import_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('import_id')->constrained('bulk_product_image_imports')->cascadeOnDelete();
            $table->string('filename', 1024);
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('product_name')->nullable();
            $table->unsignedInteger('position')->default(1);
            $table->string('source_path')->nullable();
            $table->string('previous_path')->nullable();
            $table->string('status');
            $table->string('reason')->nullable();
            $table->index(['import_id', 'status']);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('bulk_product_image_import_items');
        Schema::dropIfExists('product_gallery_images');
        Schema::dropIfExists('bulk_product_image_imports');
    }
};
