<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasIndex('branches', 'branches_id_business_unique')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->unique(['id', 'business_id'], 'branches_id_business_unique');
            });
        }

        Schema::create('payroll_periods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('month');
            $table->date('start_date');
            $table->date('end_date');
            $table->string('status', 12)->default('open');
            $table->timestamps();

            $table->unique(['business_id', 'year', 'month'], 'payroll_period_business_month_unique');
            $table->unique(['id', 'business_id'], 'payroll_period_id_business_unique');
            $table->index(['business_id', 'status', 'start_date'], 'payroll_period_business_status_idx');
        });

        Schema::create('payroll_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('payroll_period_id');
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->string('run_number', 40);
            $table->string('description', 255)->nullable();
            $table->string('status', 24)->default('draft');
            $table->unsignedInteger('employee_count')->default(0);
            $table->decimal('total_basic_salary', 18, 2)->default(0);
            $table->decimal('total_allowances', 18, 2)->default(0);
            $table->decimal('total_gross', 18, 2)->default(0);
            $table->decimal('total_deductions', 18, 2)->default(0);
            $table->decimal('total_net', 18, 2)->default(0);
            $table->decimal('total_employer_contributions', 18, 2)->default(0);
            $table->json('calculation_errors')->nullable();
            $table->timestamp('calculated_at')->nullable();
            $table->unsignedBigInteger('approved_by')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->unsignedBigInteger('created_by');
            $table->timestamps();

            $table->unique(['business_id', 'run_number'], 'payroll_run_business_number_unique');
            $table->unique(['id', 'business_id'], 'payroll_run_id_business_unique');
            $table->foreign(['payroll_period_id', 'business_id'], 'payroll_run_period_business_fk')
                ->references(['id', 'business_id'])->on('payroll_periods')->restrictOnDelete();
            $table->foreign(['branch_id', 'business_id'], 'payroll_run_branch_business_fk')
                ->references(['id', 'business_id'])->on('branches')->restrictOnDelete();
            $table->foreign(['approved_by', 'business_id'], 'payroll_run_approver_business_fk')
                ->references(['id', 'business_id'])->on('users')->restrictOnDelete();
            $table->foreign(['created_by', 'business_id'], 'payroll_run_creator_business_fk')
                ->references(['id', 'business_id'])->on('users')->restrictOnDelete();
            $table->index(['business_id', 'status', 'created_at'], 'payroll_run_business_status_idx');
            $table->index(['business_id', 'payroll_period_id', 'branch_id'], 'payroll_run_period_branch_idx');
        });

        Schema::create('payroll_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('payroll_period_id');
            $table->unsignedBigInteger('payroll_run_id');
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('employee_salary_id')->nullable();
            $table->unsignedBigInteger('branch_id')->nullable();
            $table->decimal('basic_salary', 18, 2);
            $table->decimal('total_allowances', 18, 2);
            $table->decimal('gross_salary', 18, 2);
            $table->decimal('taxable_income', 18, 2);
            $table->decimal('total_deductions', 18, 2);
            $table->decimal('net_salary', 18, 2);
            $table->decimal('employer_contributions', 18, 2);
            $table->string('status', 24)->default('calculated');
            $table->timestamps();

            $table->unique(['payroll_run_id', 'user_id'], 'payroll_item_run_user_unique');
            $table->unique(['id', 'business_id'], 'payroll_item_id_business_unique');
            $table->foreign(['payroll_run_id', 'business_id'], 'payroll_item_run_business_fk')
                ->references(['id', 'business_id'])->on('payroll_runs')->restrictOnDelete();
            $table->foreign(['payroll_period_id', 'business_id'], 'payroll_item_period_business_fk')
                ->references(['id', 'business_id'])->on('payroll_periods')->restrictOnDelete();
            $table->foreign(['user_id', 'business_id'], 'payroll_item_user_business_fk')
                ->references(['id', 'business_id'])->on('users')->restrictOnDelete();
            $table->foreign(['employee_salary_id', 'business_id'], 'payroll_item_salary_business_fk')
                ->references(['id', 'business_id'])->on('employee_salaries')->restrictOnDelete();
            $table->foreign(['branch_id', 'business_id'], 'payroll_item_branch_business_fk')
                ->references(['id', 'business_id'])->on('branches')->restrictOnDelete();
            $table->index(['business_id', 'payroll_period_id', 'user_id'], 'payroll_item_business_period_user_idx');
            $table->index(['business_id', 'branch_id', 'status'], 'payroll_item_business_branch_status_idx');
        });

        Schema::create('payroll_item_components', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('payroll_item_id');
            $table->string('code', 80);
            $table->string('name', 150);
            $table->string('type', 32);
            $table->decimal('amount', 18, 2);
            $table->json('calculation_details')->nullable();
            $table->timestamps();

            $table->foreign(['payroll_item_id', 'business_id'], 'payroll_component_item_business_fk')
                ->references(['id', 'business_id'])->on('payroll_items')->restrictOnDelete();
            $table->index(['business_id', 'payroll_item_id', 'type'], 'payroll_component_item_type_idx');
        });

        Schema::create('payroll_approvals', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('payroll_run_id');
            $table->string('action', 24);
            $table->unsignedBigInteger('acted_by');
            $table->text('comments')->nullable();
            $table->timestamp('acted_at');

            $table->foreign(['payroll_run_id', 'business_id'], 'payroll_approval_run_business_fk')
                ->references(['id', 'business_id'])->on('payroll_runs')->restrictOnDelete();
            $table->foreign(['acted_by', 'business_id'], 'payroll_approval_actor_business_fk')
                ->references(['id', 'business_id'])->on('users')->restrictOnDelete();
            $table->index(['business_id', 'payroll_run_id', 'acted_at'], 'payroll_approval_run_date_idx');
        });

        Schema::create('payroll_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->foreignId('branch_id')->nullable();
            $table->string('code', 80);
            $table->string('name', 150);
            $table->string('component_type', 32);
            $table->string('calculation_method', 16);
            $table->string('calculation_basis', 24);
            $table->decimal('rate', 12, 6)->nullable();
            $table->decimal('fixed_amount', 18, 2)->nullable();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->boolean('is_statutory')->default(true);
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();

            $table->foreign(['branch_id', 'business_id'], 'payroll_rule_branch_business_fk')
                ->references(['id', 'business_id'])->on('branches')->restrictOnDelete();
            $table->foreign(['created_by', 'business_id'], 'payroll_rule_creator_business_fk')
                ->references(['id', 'business_id'])->on('users')->restrictOnDelete();
            $table->index(['business_id', 'branch_id', 'is_active', 'effective_from', 'effective_to'], 'payroll_rule_effective_scope_idx');
        });

        Schema::create('payroll_payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('payroll_item_id');
            $table->decimal('amount', 18, 2);
            $table->date('payment_date');
            $table->string('payment_method', 40);
            $table->string('reference', 120)->nullable();
            $table->unsignedBigInteger('recorded_by');
            $table->timestamps();

            $table->foreign(['payroll_item_id', 'business_id'], 'payroll_payment_item_business_fk')
                ->references(['id', 'business_id'])->on('payroll_items')->restrictOnDelete();
            $table->foreign(['recorded_by', 'business_id'], 'payroll_payment_recorder_business_fk')
                ->references(['id', 'business_id'])->on('users')->restrictOnDelete();
            $table->index(['business_id', 'payment_date'], 'payroll_payment_business_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_payments');
        Schema::dropIfExists('payroll_rules');
        Schema::dropIfExists('payroll_approvals');
        Schema::dropIfExists('payroll_item_components');
        Schema::dropIfExists('payroll_items');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('payroll_periods');

        if (Schema::hasIndex('branches', 'branches_id_business_unique')) {
            Schema::table('branches', function (Blueprint $table) {
                $table->dropUnique('branches_id_business_unique');
            });
        }
    }
};
