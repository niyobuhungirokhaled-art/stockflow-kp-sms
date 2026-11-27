<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('accounting_account_mappings')) {
            Schema::create('accounting_account_mappings', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('business_id');
                $table->string('mapping_key', 60);
                $table->unsignedBigInteger('account_id');
                $table->unsignedBigInteger('updated_by')->nullable();
                $table->timestamps();

                $table->unique(['business_id', 'mapping_key'], 'uq_acc_mapping_biz_key');
                $table->index(['business_id', 'account_id'], 'idx_acc_mapping_biz_acc');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_account_mappings');
    }
};

