<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unique(['id', 'business_id'], 'users_id_business_unique');
        });

        Schema::create('employee_salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id');
            $table->decimal('basic_salary', 18, 2);
            $table->decimal('house_allowance', 18, 2)->default(0);
            $table->decimal('transport_allowance', 18, 2)->default(0);
            $table->decimal('other_allowance', 18, 2)->default(0);
            $table->enum('payment_frequency', ['monthly', 'weekly', 'daily']);
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->enum('status', ['active', 'inactive'])->default('active');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->foreign(['user_id', 'business_id'], 'employee_salaries_user_business_fk')
                ->references(['id', 'business_id'])
                ->on('users')
                ->restrictOnDelete();
            $table->index(['business_id', 'effective_from', 'effective_to'], 'employee_salaries_business_dates_idx');
            $table->index(['business_id', 'user_id', 'status'], 'employee_salaries_employee_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_salaries');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_id_business_unique');
        });
    }
};
