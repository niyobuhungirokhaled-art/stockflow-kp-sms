<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                if (! Schema::hasColumn('users', 'joining_date')) {
                    $table->date('joining_date')->nullable()->after('status');
                }
                if (! Schema::hasColumn('users', 'termination_date')) {
                    $table->date('termination_date')->nullable()->after('joining_date');
                }
            });
        }

        if (Schema::hasTable('employee_salaries')) {
            Schema::table('employee_salaries', function (Blueprint $table) {
                if (! Schema::hasColumn('employee_salaries', 'prorate_initial_period')) {
                    $table->boolean('prorate_initial_period')->default(false)->after('effective_to');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('users')) {
            Schema::table('users', function (Blueprint $table) {
                $columns = array_filter(
                    ['joining_date', 'termination_date'],
                    fn (string $column) => Schema::hasColumn('users', $column)
                );
                if ($columns !== []) {
                    $table->dropColumn($columns);
                }
            });
        }

        if (Schema::hasTable('employee_salaries') && Schema::hasColumn('employee_salaries', 'prorate_initial_period')) {
            Schema::table('employee_salaries', function (Blueprint $table) {
                $table->dropColumn('prorate_initial_period');
            });
        }
    }
};
