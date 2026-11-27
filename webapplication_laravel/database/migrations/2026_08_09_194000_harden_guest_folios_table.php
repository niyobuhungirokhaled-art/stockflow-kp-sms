<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('guest_folios', function (Blueprint $table) {
            // 1. Drop global unique index on folio_number
            $table->dropUnique('guest_folios_folio_number_unique');

            // 2. Add multi-tenant composite unique index on business_id + folio_number
            $table->unique(['business_id', 'folio_number'], 'guest_folios_business_folio_unique');

            // 3. Drop existing cascading foreign keys for business_id and branch_id
            $table->dropForeign('guest_folios_business_id_foreign');
            $table->dropForeign('guest_folios_branch_id_foreign');

            // 4. Re-create foreign keys with RESTRICT to protect financial history
            $table->foreign('business_id')
                ->references('id')
                ->on('businesses')
                ->onDelete('restrict');

            $table->foreign('branch_id')
                ->references('id')
                ->on('branches')
                ->onDelete('restrict');
        });

        // 5. Remove hardcoded TZS default from currency column
        DB::statement("ALTER TABLE guest_folios MODIFY currency VARCHAR(10) NOT NULL");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('guest_folios', function (Blueprint $table) {
            $table->dropUnique('guest_folios_business_folio_unique');
            $table->unique('folio_number', 'guest_folios_folio_number_unique');

            $table->dropForeign(['business_id']);
            $table->dropForeign(['branch_id']);

            $table->foreign('business_id')
                ->references('id')
                ->on('businesses')
                ->onDelete('cascade');

            $table->foreign('branch_id')
                ->references('id')
                ->on('branches')
                ->onDelete('cascade');
        });

        DB::statement("ALTER TABLE guest_folios MODIFY currency VARCHAR(10) NOT NULL DEFAULT 'TZS'");
    }
};
