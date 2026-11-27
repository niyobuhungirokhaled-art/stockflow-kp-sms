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
        if (Schema::hasTable('rooms') && !Schema::hasColumn('rooms', 'has_minibar')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->boolean('has_minibar')->default(false)->after('status');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('rooms') && Schema::hasColumn('rooms', 'has_minibar')) {
            Schema::table('rooms', function (Blueprint $table) {
                $table->dropColumn('has_minibar');
            });
        }
    }
};
