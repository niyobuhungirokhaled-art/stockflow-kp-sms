<?php

namespace App\Imports\Tenant;

use App\Models\Category;
use App\Models\InventoryLocation;
use App\Models\Product;
use App\Models\ProductStock;
use App\Models\Unit;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\SkipsEmptyRows;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;

class HotelIngredientImport implements OnEachRow, WithHeadingRow, SkipsEmptyRows
{
    protected $business_id;
    protected $branch_id;
    protected $importedCount = 0;

    public function __construct($branch_id = null)
    {
        $user = Auth::user();
        $this->business_id = $user->business_id;
        $this->branch_id = $branch_id ?? session('branch_id') ?? $user->branch_id;
    }

    public function onRow(Row $row)
    {
        $data = $row->toArray();

        // Support multiple heading aliases
        $name = trim($data['ingredient_name'] ?? $data['name'] ?? $data['item_name'] ?? '');
        if (empty($name)) {
            return;
        }

        $sku = trim($data['sku'] ?? $data['code'] ?? '');
        if (empty($sku)) {
            $sku = 'ING-' . strtoupper(substr(md5(uniqid($name, true)), 0, 6));
        } else {
            $sku = strtoupper($sku);
        }

        // Category lookup or auto-creation
        $categoryName = trim($data['category'] ?? $data['category_name'] ?? '');
        $categoryId = null;
        if (!empty($categoryName)) {
            $category = Category::firstOrCreate([
                'business_id' => $this->business_id,
                'name'        => $categoryName,
            ], [
                'status'      => 'active',
            ]);
            $categoryId = $category->id;
        }

        // Unit lookup or auto-creation
        $unitName = trim($data['unit'] ?? $data['unit_name'] ?? '');
        $unitId = null;
        if (!empty($unitName)) {
            $unit = Unit::firstOrCreate([
                'business_id' => $this->business_id,
                'name'        => $unitName,
            ], [
                'short_name'  => Str::limit(strtoupper($unitName), 10, ''),
            ]);
            $unitId = $unit->id;
        }

        $productType = strtolower(trim($data['product_type'] ?? $data['type'] ?? 'ingredient'));
        if (!in_array($productType, [Product::TYPE_INGREDIENT, Product::TYPE_BOTH])) {
            $productType = Product::TYPE_INGREDIENT;
        }

        // Price is OPTIONAL. Default to 0.00 if omitted or not provided
        $buyPrice = isset($data['buy_price']) && is_numeric($data['buy_price']) ? (float)$data['buy_price'] : 0.00;
        $alertLevel = isset($data['stock_alert_level']) && is_numeric($data['stock_alert_level']) ? (float)$data['stock_alert_level'] : 5.00;
        $description = trim($data['description'] ?? $data['notes'] ?? '');

        // Check if product with SKU or Name already exists for business
        $product = Product::where('business_id', $this->business_id)
            ->where(function ($q) use ($sku, $name) {
                $q->where('sku', $sku)->orWhere('name', $name);
            })
            ->first();

        if ($product) {
            $product->update([
                'category_id'       => $categoryId ?? $product->category_id,
                'unit_id'           => $unitId ?? $product->unit_id,
                'product_type'      => $productType,
                'buy_price'         => $buyPrice > 0 ? $buyPrice : $product->buy_price,
                'stock_alert_level' => $alertLevel,
                'description'       => !empty($description) ? $description : $product->description,
            ]);
        } else {
            $product = Product::create([
                'business_id'       => $this->business_id,
                'branch_id'         => $this->branch_id,
                'name'              => $name,
                'sku'               => $sku,
                'category_id'       => $categoryId,
                'unit_id'           => $unitId,
                'product_type'      => $productType,
                'buy_price'         => $buyPrice,
                'sell_price'        => 0.00,
                'stock_alert_level' => $alertLevel,
                'description'       => !empty($description) ? $description : null,
                'is_service'        => false,
                'track_inventory'   => true,
                'status'            => 'active',
            ]);
        }

        // Ensure default stock record exists for location
        if ($this->branch_id) {
            $location = InventoryLocation::forBusiness($this->business_id)->forBranch($this->branch_id)->active()->first();
            if ($location) {
                ProductStock::firstOrCreate([
                    'business_id'           => $this->business_id,
                    'branch_id'             => $this->branch_id,
                    'inventory_location_id' => $location->id,
                    'product_id'            => $product->id,
                ], [
                    'quantity'          => 0,
                    'reserved_quantity' => 0,
                    'average_cost'      => $buyPrice,
                ]);
            }
        }

        $this->importedCount++;
    }

    public function getImportedCount(): int
    {
        return $this->importedCount;
    }
}
