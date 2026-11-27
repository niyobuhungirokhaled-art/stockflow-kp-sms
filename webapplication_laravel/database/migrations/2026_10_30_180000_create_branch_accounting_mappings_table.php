<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_branch_mappings', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('branch_id');
            $table->string('mapping_key', 60);
            $table->unsignedBigInteger('account_id');
            $table->unsignedBigInteger('updated_by')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'branch_id', 'mapping_key'], 'uq_acc_branch_mapping');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_branch_mappings');
    }
};
