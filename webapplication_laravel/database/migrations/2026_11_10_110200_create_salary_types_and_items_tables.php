<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employee_salaries', function (Blueprint $table) {
            $table->unique(['id', 'business_id'], 'employee_salaries_id_business_unique');
        });

        Schema::create('salary_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name', 100);
            $table->enum('kind', ['addition', 'deduction']);
            $table->boolean('is_active')->default(true);
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['id', 'business_id'], 'salary_types_id_business_unique');
            $table->index(['business_id', 'branch_id', 'is_active'], 'salary_types_scope_active_idx');
        });

        Schema::create('employee_salary_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('salary_id');
            $table->unsignedBigInteger('salary_type_id');
            $table->string('type_name', 100);
            $table->enum('type_kind', ['addition', 'deduction']);
            $table->decimal('amount', 18, 2);
            $table->timestamps();

            $table->foreign(['salary_id', 'business_id'], 'salary_items_salary_business_fk')
                ->references(['id', 'business_id'])
                ->on('employee_salaries')
                ->restrictOnDelete();
            $table->foreign(['salary_type_id', 'business_id'], 'salary_items_type_business_fk')
                ->references(['id', 'business_id'])
                ->on('salary_types')
                ->restrictOnDelete();
            $table->unique(['salary_id', 'salary_type_id'], 'salary_items_salary_type_unique');
            $table->index(['business_id', 'salary_id'], 'salary_items_business_salary_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_salary_items');
        Schema::dropIfExists('salary_types');

        Schema::table('employee_salaries', function (Blueprint $table) {
            $table->dropUnique('employee_salaries_id_business_unique');
        });
    }
};
