<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('employee_loans')) {
            return;
        }

        Schema::table('employee_loans', function (Blueprint $table) {
            if (! Schema::hasColumn('employee_loans', 'interest_rate')) {
                $table->decimal('interest_rate', 8, 2)->default(0)->after('principal_amount');
            }
            if (! Schema::hasColumn('employee_loans', 'interest_amount')) {
                $table->decimal('interest_amount', 18, 2)->default(0)->after('interest_rate');
            }
            if (! Schema::hasColumn('employee_loans', 'total_payable')) {
                $table->decimal('total_payable', 18, 2)->default(0)->after('interest_amount');
            }
            if (! Schema::hasColumn('employee_loans', 'interest_account_id')) {
                $table->unsignedBigInteger('interest_account_id')->nullable()->after('receivable_account_id');
            }
        });

        DB::table('employee_loans')
            ->where('total_payable', 0)
            ->update(['total_payable' => DB::raw('principal_amount + interest_amount')]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('employee_loans')) {
            return;
        }

        Schema::table('employee_loans', function (Blueprint $table) {
            foreach (['interest_account_id', 'total_payable', 'interest_amount', 'interest_rate'] as $col) {
                if (Schema::hasColumn('employee_loans', $col)) {
                    $table->dropColumn($col);
                }
            }
        });
    }
};
