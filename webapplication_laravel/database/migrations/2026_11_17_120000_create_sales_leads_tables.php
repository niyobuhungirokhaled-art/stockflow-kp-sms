<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_leads', function (Blueprint $t) {
            $t->id();
            $t->foreignId('business_id')->constrained()->cascadeOnDelete();
            $t->foreignId('branch_id')->constrained()->restrictOnDelete();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('customer_name', 150);
            $t->string('phone', 30);
            $t->string('email', 150)->nullable();
            $t->string('source', 30)->default('walk_in');
            $t->string('status', 20)->default('new');
            $t->decimal('estimated_value', 18, 2)->default(0);
            $t->text('notes')->nullable();
            $t->foreignId('sale_id')->nullable()->constrained()->nullOnDelete();
            $t->dateTime('converted_at')->nullable();
            $t->timestamps();
            $t->index(['business_id', 'branch_id', 'status']);
            $t->index(['business_id', 'assigned_to']);
        });
        Schema::create('sales_lead_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_lead_id')->constrained('sales_leads')->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('product_name');
            $t->decimal('quantity', 18, 3);
            $t->decimal('price', 18, 2);
        });
        Schema::create('sales_lead_activities', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_lead_id')->constrained('sales_leads')->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 30);
            $t->text('body');
            $t->timestamps();
        });
        Schema::create('sales_lead_follow_ups', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sales_lead_id')->constrained('sales_leads')->cascadeOnDelete();
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('type', 30);
            $t->dateTime('scheduled_at')->index();
            $t->text('notes')->nullable();
            $t->dateTime('completed_at')->nullable();
            $t->dateTime('reminded_at')->nullable();
            $t->timestamps();
            $t->index(['completed_at', 'reminded_at', 'scheduled_at'], 'lead_follow_up_due_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_lead_follow_ups');
        Schema::dropIfExists('sales_lead_activities');
        Schema::dropIfExists('sales_lead_items');
        Schema::dropIfExists('sales_leads');
    }
};
