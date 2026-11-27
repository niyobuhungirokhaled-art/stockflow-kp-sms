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
        Schema::create('guest_folio_items', function (Blueprint $table) {
            $table->id();

            // Tenant & Hierarchy Foreign Keys
            $table->foreignId('business_id')->constrained('businesses')->onDelete('restrict');
            $table->foreignId('branch_id')->constrained('branches')->onDelete('restrict');
            $table->foreignId('guest_folio_id')->constrained('guest_folios')->onDelete('restrict');

            // Room Relation (Optional - room specific charges)
            $table->foreignId('room_id')->nullable()->constrained('rooms')->onDelete('set null');

            // Ledger Identification
            $table->string('entry_type', 30);
            $table->string('category', 50);
            $table->text('description');

            // Financial Quantities & Amounts (Precision 15,2 for monetary, 12,3 for quantity)
            $table->decimal('quantity', 12, 3)->default(1.000);
            $table->decimal('unit_price', 15, 2)->default(0.00);
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->decimal('discount_amount', 15, 2)->default(0.00);
            $table->decimal('tax_amount', 15, 2)->default(0.00);
            $table->decimal('total_amount', 15, 2)->default(0.00);

            // Service & Posting Dates
            $table->date('service_date')->nullable();
            $table->timestamp('posted_at')->nullable();

            // Polymorphic Source (Sale, ReservationRoom, RoomServiceRequest, etc.)
            $table->nullableMorphs('source', 'folio_items_source_idx');

            // Deduplication / Idempotency Key per business
            $table->string('posting_key', 150)->nullable();

            // Status
            $table->string('status', 20)->default('posted');

            // Audit & Void Fields
            $table->foreignId('posted_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('voided_by')->nullable()->constrained('users')->onDelete('set null');
            $table->timestamp('voided_at')->nullable();
            $table->text('void_reason')->nullable();

            // Extensible JSON Metadata
            $table->json('metadata')->nullable();

            $table->timestamps();

            // Explicit Composite Indexes
            $table->unique(['business_id', 'posting_key'], 'folio_items_business_posting_key_unique');
            $table->index(['business_id', 'guest_folio_id', 'status'], 'folio_items_business_folio_status_idx');
            $table->index(['guest_folio_id', 'category'], 'folio_items_folio_category_idx');

            $table->index('service_date');
            $table->index('posted_at');
            $table->index('room_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_folio_items');
    }
};
