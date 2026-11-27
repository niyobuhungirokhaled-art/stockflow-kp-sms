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
        if (Schema::hasTable('room_minibar_stocks') && !Schema::hasColumn('room_minibar_stocks', 'reorder_level')) {
            Schema::table('room_minibar_stocks', function (Blueprint $table) {
                $table->integer('reorder_level')->default(1)->after('par_level');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('room_minibar_stocks') && Schema::hasColumn('room_minibar_stocks', 'reorder_level')) {
            Schema::table('room_minibar_stocks', function (Blueprint $table) {
                $table->dropColumn('reorder_level');
            });
        }
    }
};
