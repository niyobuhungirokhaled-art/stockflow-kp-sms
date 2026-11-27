<?php

use App\Services\Tenant\Hr\EmployeeLoanAccess;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employee_loan_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('employee_loan_id');
            $table->unsignedBigInteger('payment_account_id');
            $table->unsignedBigInteger('created_by');
            $table->uuid('request_id');
            $table->decimal('amount', 18, 2);
            $table->date('payment_date');
            $table->string('reference', 120)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'request_id'], 'employee_loan_payment_request_unique');
            $table->index(['business_id', 'employee_loan_id', 'payment_date'], 'employee_loan_payment_date_idx');
            $table->foreign(['employee_loan_id', 'business_id'], 'loan_payment_loan_business_fk')
                ->references(['id', 'business_id'])->on('employee_loans')->restrictOnDelete();
            $table->foreign(['payment_account_id', 'business_id'], 'loan_payment_account_business_fk')
                ->references(['id', 'business_id'])->on('accounting_accounts')->restrictOnDelete();
            $table->foreign(['created_by', 'business_id'], 'loan_payment_actor_business_fk')
                ->references(['id', 'business_id'])->on('users')->restrictOnDelete();
        });
        app(EmployeeLoanAccess::class)->ensurePermissionsExist();
    }

    public function down(): void
    {
        Schema::dropIfExists('employee_loan_payments');
    }
};
