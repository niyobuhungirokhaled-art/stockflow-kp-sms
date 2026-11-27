<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('historical_sale_imports', function (Blueprint $table) {
            $table->id();
            $table->uuid('token')->unique();
            $table->unsignedBigInteger('business_id')->index();
            $table->unsignedBigInteger('branch_id');
            $table->unsignedBigInteger('created_by');
            $table->string('file_name');
            $table->string('file_hash', 64);
            $table->string('status')->default('preview');
            $table->json('invoices');
            $table->json('errors');
            $table->json('summary');
            $table->timestamp('expires_at');
            $table->timestamp('confirmed_at')->nullable();
            $table->timestamps();
        });
        Schema::table('sales', function (Blueprint $table) {
            $table->foreignId('historical_import_id')->nullable()->constrained('historical_sale_imports')->restrictOnDelete();
        });
        Schema::create('historical_sale_import_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('historical_sale_import_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->string('source_key', 64);
            $table->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
            $table->unique(['business_id', 'branch_id', 'source_key'], 'historical_source_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historical_sale_import_entries');
        Schema::table('sales', fn (Blueprint $table) => $table->dropConstrainedForeignId('historical_import_id'));
        Schema::dropIfExists('historical_sale_imports');
    }
};
