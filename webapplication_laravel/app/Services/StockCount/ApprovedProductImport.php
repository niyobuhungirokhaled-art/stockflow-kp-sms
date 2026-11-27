<?php

namespace App\Services\StockCount;

use App\Models\Business;
use App\Models\Category;
use App\Models\Product;
use App\Models\StockCountProductEvent;
use App\Models\StockCountProject;
use App\Models\StockCountTempProduct;
use App\Models\Unit;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/** Explicit catalog-only integration. Not called by approval or exposed by an API. */
class ApprovedProductImport
{
    public function __construct(private ProjectAccess $access, private ProductMatching $matching) {}

    public function import(User $actor, StockCountTempProduct $product, int $unitId, ?int $categoryId = null): Product
    {
        $this->access->supervisor($actor, $product->project, true);
        try {
            return DB::transaction(function () use ($actor, $product, $unitId, $categoryId) {
                $project = StockCountProject::whereKey($product->project_id)->lockForUpdate()->firstOrFail();
                $this->access->supervisor($actor, $project, true);
                $temp = $project->tempProducts()->whereKey($product->id)->lockForUpdate()->firstOrFail();
                abort_unless($temp->status === 'approved', 409, 'Only approved products may be imported.');
                if ($temp->stockflow_product_id) {
                    return $this->access->official($project, $temp->stockflow_product_id);
                }
                // All calls to this service serialize catalog creation for the client.
                Business::whereKey($project->business_id)->lockForUpdate()->firstOrFail();
                abort_if((bool) $this->matching->candidates($project, $temp), 409, 'Catalog candidates now exist; explicitly review them before import.');
                $unit = Unit::where('business_id', $project->business_id)->findOrFail($unitId);
                abort_unless(in_array(StockCountTempProduct::normalizeName($temp->unit), [StockCountTempProduct::normalizeName($unit->name), StockCountTempProduct::normalizeName($unit->short_name)], true), 422, 'Selected unit does not match the staged unit.');
                if ($categoryId) {
                    Category::where('business_id', $project->business_id)->findOrFail($categoryId);
                }
                abort_if($temp->purchase_price === null || $temp->selling_price === null, 422, 'Catalog import requires reviewed purchase and selling prices.');
                $official = Product::create([
                    'business_id' => $project->business_id, 'branch_id' => $project->branch_id,
                    'unit_id' => $unitId, 'category_id' => $categoryId, 'name' => $temp->name,
                    'slug' => Str::slug($temp->name), 'barcode' => $temp->barcode, 'sku' => $temp->sku,
                    'buy_price' => $temp->purchase_price, 'sell_price' => $temp->selling_price,
                    'status' => 'active', 'is_service' => false,
                ]);
                $before = $temp->toArray();
                $temp->update(['stockflow_product_id' => $official->id]);
                StockCountProductEvent::create(['temp_product_id' => $temp->id, 'user_id' => $actor->id,
                    'action' => 'catalog_imported', 'before' => $before, 'after' => $temp->fresh()->toArray()]);

                // Deliberately no ProductStock, batch, journal, or movement writes.
                return $official;
            }, 3);
        } catch (UniqueConstraintViolationException $exception) {
            abort(409, 'Catalog identifier conflict. Review barcode/SKU before import.');
        }
    }
}
