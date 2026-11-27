<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('accounting_fiscal_years', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_id')->constrained()->cascadeOnDelete();
            $table->string('name', 100);
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 10)->default('open');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['business_id', 'name'], 'fiscal_year_business_name_unique');
            $table->unique(['id', 'business_id'], 'fiscal_year_id_business_unique');
            $table->index(['business_id', 'starts_on', 'ends_on'], 'fiscal_year_date_index');
        });
        Schema::create('accounting_periods', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('fiscal_year_id');
            $table->unsignedSmallInteger('period_number');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 10)->default('open');
            $table->foreignId('closed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('closed_at')->nullable();
            $table->timestamps();
            $table->unique(['fiscal_year_id', 'period_number'], 'period_year_number_unique');
            $table->unique(['id', 'fiscal_year_id', 'business_id'], 'period_id_year_business_unique');
            $table->foreign(['fiscal_year_id', 'business_id'], 'period_year_business_fk')
                ->references(['id', 'business_id'])->on('accounting_fiscal_years')->cascadeOnDelete();
        });
        Schema::create('accounting_calendar_events', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('business_id');
            $table->unsignedBigInteger('fiscal_year_id');
            $table->unsignedBigInteger('period_id')->nullable();
            $table->string('action', 20);
            $table->string('from_status', 10)->nullable();
            $table->string('to_status', 10);
            $table->text('reason')->nullable();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at');
            $table->foreign(['fiscal_year_id', 'business_id'], 'calendar_event_year_business_fk')
                ->references(['id', 'business_id'])->on('accounting_fiscal_years')->cascadeOnDelete();
            $table->foreign(['period_id', 'fiscal_year_id', 'business_id'], 'calendar_event_period_business_fk')
                ->references(['id', 'fiscal_year_id', 'business_id'])->on('accounting_periods')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('accounting_calendar_events');
        Schema::dropIfExists('accounting_periods');
        Schema::dropIfExists('accounting_fiscal_years');
    }
};
