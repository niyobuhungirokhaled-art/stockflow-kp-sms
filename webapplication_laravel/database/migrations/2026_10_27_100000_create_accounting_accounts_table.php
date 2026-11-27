<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('parent_id')->nullable();
            $table->string('code', 20);
            $table->string('name', 150);
            $table->string('type', 20);
            $table->string('normal_balance', 6);
            $table->boolean('is_group')->default(false);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_system')->default(false);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'code']);
            $table->unique(['id', 'business_id']);
            $table->index(['business_id', 'parent_id']);
            // A parent must belong to the same business, including direct SQL writes.
            $table->foreign(['parent_id', 'business_id'], 'accounting_accounts_parent_business_fk')
                ->references(['id', 'business_id'])->on('accounting_accounts')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_accounts');
    }
};
