<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->string('logo')->nullable()->after('name');
            $table->text('description')->nullable()->after('address');

            $table->string('website')->nullable()->after('email');
            $table->string('whatsapp_number', 50)->nullable()->after('phone');

            $table->time('opening_time')->nullable();
            $table->time('closing_time')->nullable();

            $table->string('city')->nullable();
            $table->string('country')->default('Tanzania');

            $table->json('social_links')->nullable();
            $table->json('additional_information')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('branches', function (Blueprint $table) {
            $table->dropColumn([
                'logo',
                'description',
                'website',
                'whatsapp_number',
                'opening_time',
                'closing_time',
                'city',
                'country',
                'social_links',
                'additional_information',
            ]);
        });
    }
};
