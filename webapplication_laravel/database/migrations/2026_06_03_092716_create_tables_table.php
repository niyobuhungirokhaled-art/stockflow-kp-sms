<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained()->cascadeOnDelete();
            
            $table->string('table_number');
            $table->integer('capacity')->default(4);
            
            // X & Y kwa ajili ya ramani ya Flutter (Drag & Drop)
            $table->float('x_position')->default(0);
            $table->float('y_position')->default(0);
            
            $table->string('qr_code_token')->unique()->nullable();
            $table->enum('status', ['available', 'occupied', 'reserved'])->default('available');
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tables');
    }
};
