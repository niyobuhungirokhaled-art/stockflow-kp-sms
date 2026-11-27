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
        Schema::table('service_records', function (Blueprint $table) {
            if (Schema::hasColumn('service_records', 'qty')) {
                $table->dropForeign(['service_id']);
                $table->dropForeign(['customer_id']);
                $table->dropIndex('service_records_service_id_service_date_index');
                $table->dropIndex('service_records_customer_id_payment_status_index');
                
                $table->dropColumn([
                    'qty', 'unit_price', 'discount', 'tax', 'total', 
                    'paid_amount', 'due_amount', 'payment_status', 'service_date'
                ]);

                $table->foreign('service_id')->references('id')->on('services')->cascadeOnDelete();
                $table->foreign('customer_id')->references('id')->on('customers')->nullOnDelete();
            }

            if (!Schema::hasColumn('service_records', 'started_at')) {
                $table->dateTime('started_at')->nullable()->after('record_no');
                $table->dateTime('completed_at')->nullable()->after('started_at');
                $table->integer('actual_duration')->nullable()->comment('Duration in minutes')->after('completed_at');
                
                $table->text('before_condition')->nullable()->after('actual_duration');
                $table->text('work_done')->nullable()->after('before_condition');
                $table->text('findings')->nullable()->after('work_done');
                $table->text('recommendations')->nullable()->after('findings');
                $table->text('after_condition')->nullable()->after('recommendations');
                
                $table->date('next_service_date')->nullable()->after('after_condition');
                
                $table->foreignId('technician_id')->nullable()->after('next_service_date')->constrained('users')->nullOnDelete();
                $table->foreignId('verified_by')->nullable()->after('technician_id')->constrained('users')->nullOnDelete();
                $table->dateTime('verified_at')->nullable()->after('verified_by');

                $table->index(['service_request_id', 'status']);
                $table->index(['technician_id', 'started_at']);
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_records', function (Blueprint $table) {
            $table->dropIndex(['service_request_id', 'status']);
            $table->dropIndex(['technician_id', 'started_at']);

            $table->date('service_date')->nullable();
            $table->decimal('qty', 15, 2)->default(1);
            $table->decimal('unit_price', 15, 2)->default(0);
            $table->decimal('discount', 15, 2)->default(0);
            $table->decimal('tax', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->decimal('paid_amount', 15, 2)->default(0);
            $table->decimal('due_amount', 15, 2)->default(0);
            $table->string('payment_status')->default('pending');

            $table->dropForeign(['technician_id']);
            $table->dropForeign(['verified_by']);

            $table->dropColumn([
                'started_at', 'completed_at', 'actual_duration',
                'before_condition', 'work_done', 'findings', 'recommendations',
                'after_condition', 'next_service_date', 'technician_id', 
                'verified_by', 'verified_at'
            ]);

            $table->index(['service_id', 'service_date']);
            $table->index(['customer_id', 'payment_status']);
        });
    }
};
