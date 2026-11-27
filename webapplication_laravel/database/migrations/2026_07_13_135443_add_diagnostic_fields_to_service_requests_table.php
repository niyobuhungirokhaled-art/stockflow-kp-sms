<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->text('problem_description')->nullable()->after('problem');
            $table->text('diagnosis')->nullable()->after('problem_description');
            $table->text('customer_notes')->nullable()->after('diagnosis');
            $table->text('internal_notes')->nullable()->after('customer_notes');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('service_requests', function (Blueprint $table) {
            $table->dropColumn(['problem_description', 'diagnosis', 'customer_notes', 'internal_notes']);
        });
    }
};
