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
        Schema::create('guest_folio_payment_allocations', function (Blueprint $table) {
            $table->id();

            // Tenant fields
            $table->foreignId('business_id')->constrained()->onDelete('restrict');
            $table->foreignId('branch_id')->constrained()->onDelete('restrict');

            // Associated Guest Folio
            $table->foreignId('guest_folio_id')->constrained('guest_folios')->onDelete('restrict');

            // Payment Details
            $table->string('payment_method', 30); // cash, card, mobile_money, bank_transfer, deposit, other
            $table->decimal('amount', 15, 2);
            $table->string('currency', 10); // Derived from GuestFolio.currency, NOT NULL

            // External References
            $table->string('reference_number', 100)->nullable();
            $table->string('external_transaction_id', 100)->nullable();

            // Dates & Status
            $table->dateTime('payment_date');
            $table->string('status', 20)->default('posted'); // posted, voided

            // Source & Idempotency
            $table->string('source_type', 100)->nullable();
            $table->unsignedBigInteger('source_id')->nullable();
            $table->string('allocation_key', 150)->nullable();

            // Notes & Metadata
            $table->text('notes')->nullable();
            $table->json('metadata')->nullable();

            // Audit
            $table->foreignId('received_by')->nullable()->constrained('users')->onDelete('set null');
            $table->dateTime('voided_at')->nullable();
            $table->foreignId('voided_by')->nullable()->constrained('users')->onDelete('set null');
            $table->text('void_reason')->nullable();

            $table->timestamps();

            // Indexes
            $table->index('business_id');
            $table->index('branch_id');
            $table->index('guest_folio_id');
            $table->index('payment_method');
            $table->index('status');
            $table->index('payment_date');

            // DB-Level Unique Constraints for Deduplication (MySQL permits multiple NULL values)
            $table->unique(['business_id', 'allocation_key'], 'uniq_business_allocation_key');
            $table->unique(['business_id', 'payment_method', 'reference_number'], 'uniq_business_method_ref');
            $table->unique(['business_id', 'external_transaction_id'], 'uniq_business_ext_txn_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_folio_payment_allocations');
    }
};
