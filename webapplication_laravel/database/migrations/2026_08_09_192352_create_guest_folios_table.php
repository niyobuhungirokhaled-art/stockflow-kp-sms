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
        Schema::create('guest_folios', function (Blueprint $table) {
            $table->id();

            // Tenant fields
            $table->foreignId('business_id')->constrained()->onDelete('cascade');
            $table->foreignId('branch_id')->constrained()->onDelete('cascade');

            // Unique Folio Identifier
            $table->string('folio_number')->unique();

            // Associated Entities
            $table->foreignId('guest_id')->constrained('guests')->onDelete('restrict');
            $table->foreignId('reservation_id')->nullable()->constrained('reservationshotel')->onDelete('set null');
            $table->foreignId('check_in_id')->nullable()->constrained('check_ins')->onDelete('set null');

            // Currency & Status
            $table->string('currency', 10)->default('TZS');
            $table->string('status', 20)->default('open');

            // Timestamps
            $table->timestamp('opened_at')->useCurrent();
            $table->dateTime('closed_at')->nullable();

            // Financial Fields (monetary precision 15,2)
            $table->decimal('subtotal', 15, 2)->default(0.00);
            $table->decimal('discount_total', 15, 2)->default(0.00);
            $table->decimal('tax_total', 15, 2)->default(0.00);
            $table->decimal('charges_total', 15, 2)->default(0.00);
            $table->decimal('payments_total', 15, 2)->default(0.00);
            $table->decimal('balance_due', 15, 2)->default(0.00);

            // Audit & Notes
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->onDelete('set null');
            $table->foreignId('closed_by')->nullable()->constrained('users')->onDelete('set null');

            $table->timestamps();

            // Indexes
            $table->index('business_id');
            $table->index('branch_id');
            $table->index('guest_id');
            $table->index('reservation_id');
            $table->index('check_in_id');
            $table->index('status');
            $table->index('opened_at');

            // Enforce one primary folio per check-in for a business
            $table->unique(['business_id', 'check_in_id']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('guest_folios');
    }
};
