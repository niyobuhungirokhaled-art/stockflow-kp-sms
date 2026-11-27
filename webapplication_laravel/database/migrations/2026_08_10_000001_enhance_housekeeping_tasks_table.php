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
        Schema::table('housekeeping_tasks', function (Blueprint $table) {
            if (!Schema::hasColumn('housekeeping_tasks', 'reservation_room_id')) {
                $table->foreignId('reservation_room_id')->nullable()->after('room_id')->constrained('reservation_rooms')->nullOnDelete();
            }
            if (!Schema::hasColumn('housekeeping_tasks', 'check_in_id')) {
                $table->foreignId('check_in_id')->nullable()->after('reservation_room_id')->constrained('check_ins')->nullOnDelete();
            }
            if (!Schema::hasColumn('housekeeping_tasks', 'task_date')) {
                $table->date('task_date')->nullable()->after('task_type')->index();
            }
            if (!Schema::hasColumn('housekeeping_tasks', 'scheduled_for')) {
                $table->timestamp('scheduled_for')->nullable()->after('status');
            }
            if (!Schema::hasColumn('housekeeping_tasks', 'due_at')) {
                $table->timestamp('due_at')->nullable()->after('scheduled_for');
            }
            if (!Schema::hasColumn('housekeeping_tasks', 'inspection_required')) {
                $table->boolean('inspection_required')->default(false)->after('due_at');
            }
            if (!Schema::hasColumn('housekeeping_tasks', 'inspected_by')) {
                $table->foreignId('inspected_by')->nullable()->after('inspection_required')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('housekeeping_tasks', 'inspected_at')) {
                $table->timestamp('inspected_at')->nullable()->after('inspected_by');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('housekeeping_tasks', function (Blueprint $table) {
            $columns = [
                'reservation_room_id',
                'check_in_id',
                'task_date',
                'scheduled_for',
                'due_at',
                'inspection_required',
                'inspected_by',
                'inspected_at',
            ];
            foreach ($columns as $column) {
                if (Schema::hasColumn('housekeeping_tasks', $column)) {
                    $table->dropColumn($column);
                }
            }
        });
    }
};
