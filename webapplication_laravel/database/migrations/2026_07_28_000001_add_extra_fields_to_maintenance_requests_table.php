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
        Schema::table('maintenance_requests', function (Blueprint $table) {
            if (!Schema::hasColumn('maintenance_requests', 'reported_by')) {
                $table->foreignId('reported_by')->nullable()->after('room_id')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('maintenance_requests', 'image_path')) {
                $table->string('image_path')->nullable()->after('problem_description');
            }
            if (!Schema::hasColumn('maintenance_requests', 'resolution_notes')) {
                $table->text('resolution_notes')->nullable()->after('actual_cost');
            }
            if (!Schema::hasColumn('maintenance_requests', 'scheduled_date')) {
                $table->timestamp('scheduled_date')->nullable()->after('resolution_notes');
            }
            if (!Schema::hasColumn('maintenance_requests', 'completed_at')) {
                $table->timestamp('completed_at')->nullable()->after('scheduled_date');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('maintenance_requests', function (Blueprint $table) {
            $table->dropForeign(['reported_by']);
            $table->dropColumn([
                'reported_by',
                'image_path',
                'resolution_notes',
                'scheduled_date',
                'completed_at',
            ]);
        });
    }
};
