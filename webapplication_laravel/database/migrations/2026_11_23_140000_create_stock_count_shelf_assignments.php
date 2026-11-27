<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_count_shelf_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('zone_id')->constrained('stock_count_zones')->cascadeOnDelete();
            $table->foreignId('project_member_id')->constrained('stock_count_project_members')->cascadeOnDelete();
            $table->unique(['zone_id', 'project_member_id'], 'count_shelf_member_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_count_shelf_assignments');
    }
};
