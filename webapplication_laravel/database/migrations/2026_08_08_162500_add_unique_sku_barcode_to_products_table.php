<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Backfill any empty/null SKUs on existing products
        $emptySkuProducts = DB::table('products')->whereNull('sku')->orWhere('sku', '')->get();
        foreach ($emptySkuProducts as $product) {
            do {
                $sku = 'SKU-' . strtoupper(Str::random(8));
            } while (DB::table('products')->where('sku', $sku)->exists());

            DB::table('products')->where('id', $product->id)->update(['sku' => $sku]);
        }

        // Backfill any empty/null Barcodes on existing products
        $emptyBarcodeProducts = DB::table('products')->whereNull('barcode')->orWhere('barcode', '')->get();
        foreach ($emptyBarcodeProducts as $product) {
            do {
                $barcode = '89' . random_int(1000000000, 9999999999);
            } while (DB::table('products')->where('barcode', $barcode)->exists());

            DB::table('products')->where('id', $product->id)->update(['barcode' => $barcode]);
        }

        Schema::table('products', function (Blueprint $table) {
            try {
                $table->unique('sku', 'products_sku_unique');
            } catch (\Throwable $e) {}

            try {
                $table->unique('barcode', 'products_barcode_unique');
            } catch (\Throwable $e) {}
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            try {
                $table->dropUnique('products_sku_unique');
            } catch (\Throwable $e) {}
            try {
                $table->dropUnique('products_barcode_unique');
            } catch (\Throwable $e) {}
        });
    }
};
