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
        Schema::table('branch_tools', function (Blueprint $table) {
          
            $table->string('unit')->default('pcs')->after('type');
            $table->decimal('cost_price', 15, 2)->default(0.00)->after('unit');
        });
    }

    public function down(): void
    {
        Schema::table('branch_tools', function (Blueprint $table) {
            $table->dropColumn(['unit', 'cost_price']);
        });
    }
};
