<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Exports\Tenant\ProductStockTemplateExport;
use App\Imports\Tenant\ProductImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;

class InventoryImportController extends Controller
{
    public function show(Request $request)
    {
        $business = auth()->user()->business;
        $branches = $business->branches()->where('status', 'active')->get();
        $selectedBranch = $request->get('branch_id');

        if (!$selectedBranch && $branches->count() === 1) {
            $selectedBranch = $branches->first()->id;
        }

        return view('tenant.inventory.import', compact('branches', 'selectedBranch'));
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:2048',],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        $business = auth()->user()->business;
        abort_unless($business->branches()->where('id', $request->branch_id)->exists(), 403);

        Log::info('InventoryImport: Starting import process', [
            'file_name' => $request->file('file')->getClientOriginalName(),
            'branch_id' => $request->branch_id
        ]);

        try {
            $import = new ProductImport(
                $request->branch_id,
                app(\App\Services\StockFlowKP\PurchaseService::class),
                app(\App\Services\StockFlowKP\StockService::class)
            );

            $this->trackProgress($request, $import);

            Excel::import($import, $request->file('file'));

            Log::info('InventoryImport: Import completed successfully');

            if ($request->expectsJson()) {
                return response()->json([
                    'created' => $import->getCreatedCount(),
                    'updated' => $import->getUpdatedCount(),
                    'skipped' => $import->getSkippedCount(),
                    'redirect' => route('tenant.inventory.index', ['branch_id' => $request->branch_id]),
                ]);
            }

            return redirect()->route('tenant.inventory.index', ['branch_id' => $request->branch_id])
                ->with('success', __('messages.products_imported_successfully') . " Created: {$import->getCreatedCount()}, updated: {$import->getUpdatedCount()}, skipped: {$import->getSkippedCount()}.")
                ->with('import_skipped_rows', $import->getSkippedRows());
        } catch (\Exception $e) {
            Log::error('InventoryImport: Error during import', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Error during import: ' . $e->getMessage()], 422);
            }
            return redirect()->back()
                ->with('error', 'Error during import: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new \App\Exports\Tenant\ProductTemplateExport, 'product_import_template.xlsx');
    }

    public function downloadProductsForUpdate(Request $request)
    {
        $request->validate([
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        $business = auth()->user()->business;
        abort_unless($business->branches()->where('id', $request->branch_id)->exists(), 403);

        return Excel::download(
            new ProductStockTemplateExport($business->id, (int) $request->branch_id),
            'products_update_template_branch_' . $request->branch_id . '_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function downloadCorrectProducts(Request $request)
    {
        $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
        ]);

        $business = auth()->user()->business;
        abort_unless($business->branches()->where('id', $request->branch_id)->exists(), 403);

        return Excel::download(
            new ProductStockTemplateExport($business->id, (int) $request->branch_id, correctOnly: true),
            'correct_products_branch_' . $request->branch_id . '_' . now()->format('Ymd_His') . '.xlsx'
        );
    }

    public function downloadIncorrectProducts(Request $request)
    {
        $validated = $request->validate([
            'branch_id' => ['required', 'integer', 'exists:branches,id'],
            'batch_size' => ['required', 'integer', 'min:1', 'max:1000'],
            'columns' => ['sometimes', 'array', 'min:1', 'max:18'],
            'columns.*' => ['required', 'string', 'distinct', \Illuminate\Validation\Rule::in(array_keys(ProductStockTemplateExport::COLUMNS))],
        ]);

        $business = auth()->user()->business;
        $branchId = (int) $validated['branch_id'];
        abort_unless($business->branches()->where('id', $branchId)->exists(), 403);

        $export = new ProductStockTemplateExport($business->id, $branchId, incorrectOnly: true);
        $ids = $export->query()->pluck('products.id');
        if ($ids->isEmpty()) {
            return back()->with('error', __('inventory_corrections.no_products'));
        }

        $path = tempnam(sys_get_temp_dir(), 'incorrect-products-');
        $zip = new \ZipArchive();
        try {
            if ($zip->open($path, \ZipArchive::OVERWRITE) !== true) {
                throw new \RuntimeException('Could not create the product batch archive.');
            }
            foreach ($ids->chunk((int) $validated['batch_size'])->values() as $index => $batch) {
                $filename = sprintf('incorrect_products_branch_%d_batch_%03d_%d_products.xlsx', $branchId, $index + 1, $batch->count());
                $contents = Excel::raw(
                    new ProductStockTemplateExport($business->id, $branchId, productIds: $batch->all(), columns: $validated['columns'] ?? null, defaultStockCorrect: true),
                    \Maatwebsite\Excel\Excel::XLSX
                );
                if (! $zip->addFromString($filename, $contents)) {
                    throw new \RuntimeException('Could not add a product batch to the archive.');
                }
            }
            if (! $zip->close()) {
                throw new \RuntimeException('Could not finish the product batch archive.');
            }
        } catch (\Throwable $exception) {
            if (is_file($path)) {
                unlink($path);
            }
            throw $exception;
        }

        return response()->download($path, 'incorrect_products_branch_' . $branchId . '_' . now()->format('Ymd_His') . '.zip')
            ->deleteFileAfterSend(true);
    }

    public function updateFromExcel(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        $business = auth()->user()->business;
        abort_unless($business->branches()->where('id', $request->branch_id)->exists(), 403);

        try {
            $import = new ProductImport(
                (int) $request->branch_id,
                app(\App\Services\StockFlowKP\PurchaseService::class),
                app(\App\Services\StockFlowKP\StockService::class)
            );

            $this->trackProgress($request, $import);

            Excel::import($import, $request->file('file'));

            if ($request->expectsJson()) {
                return response()->json([
                    'created' => $import->getCreatedCount(),
                    'updated' => $import->getUpdatedCount(),
                    'skipped' => $import->getSkippedCount(),
                    'redirect' => route('tenant.inventory.index', ['branch_id' => $request->branch_id]),
                ]);
            }

            return redirect()->route('tenant.inventory.index', ['branch_id' => $request->branch_id])
                ->with('success', "Excel processed. Created: {$import->getCreatedCount()}, updated: {$import->getUpdatedCount()}, skipped: {$import->getSkippedCount()}.")
                ->with('import_skipped_rows', $import->getSkippedRows());
        } catch (\Exception $e) {
            Log::error('InventoryImport: Error during product update import', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Error during product update: ' . $e->getMessage()], 422);
            }

            return redirect()->back()
                ->with('error', 'Error during product update: ' . $e->getMessage());
        }
    }

    public function progress(Request $request)
    {
        $validated = $request->validate(['id' => ['required', 'uuid']]);
        $key = $this->progressKey($validated['id']);

        return response()->json(Cache::get($key, [
            'created' => 0,
            'updated' => 0,
            'skipped' => 0,
        ]));
    }

    private function trackProgress(Request $request, ProductImport $import): void
    {
        $id = $request->input('progress_id');
        if (!is_string($id) || !\Illuminate\Support\Str::isUuid($id)) {
            return;
        }

        $key = $this->progressKey($id);
        Cache::put($key, ['created' => 0, 'updated' => 0, 'skipped' => 0], now()->addHour());
        $import->onProgress(static function (array $counts) use ($key): void {
            Cache::put($key, $counts, now()->addHour());
        });
    }

    private function progressKey(string $id): string
    {
        return 'inventory-import:' . auth()->id() . ':' . $id;
    }

    public function apiImport(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        $business = auth()->user()->business;
        abort_unless($business->branches()->where('id', $request->branch_id)->exists(), 403);

        try {
            $import = new ProductImport(
                $request->branch_id,
                app(\App\Services\StockFlowKP\PurchaseService::class),
                app(\App\Services\StockFlowKP\StockService::class)
            );

            Excel::import($import, $request->file('file'));

            return response()->json([
                'success' => true,
                'message' => __('messages.products_imported_successfully'),
                'created' => $import->getCreatedCount(),
                'updated' => $import->getUpdatedCount(),
                'skipped' => $import->getSkippedCount(),
                'skip_reasons' => $import->getSkipReasons(),
                'skipped_rows' => $import->getSkippedRows(),
            ]);
        } catch (\Exception $e) {
            Log::error('API InventoryImport: Error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 422);
        }
    }

    public function apiDownloadProductsForUpdate(Request $request)
    {
        return $this->downloadProductsForUpdate($request);
    }

    public function apiUpdateFromExcel(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        $business = auth()->user()->business;
        abort_unless($business->branches()->where('id', $request->branch_id)->exists(), 403);

        try {
            $import = new ProductImport(
                (int) $request->branch_id,
                app(\App\Services\StockFlowKP\PurchaseService::class),
                app(\App\Services\StockFlowKP\StockService::class)
            );

            Excel::import($import, $request->file('file'));

            return response()->json([
                'success' => true,
                'message' => 'Excel processed successfully.',
                'created' => $import->getCreatedCount(),
                'updated' => $import->getUpdatedCount(),
                'skipped' => $import->getSkippedCount(),
                'skipped_rows' => $import->getSkippedRows(),
            ]);
        } catch (\Exception $e) {
            Log::error('API InventoryImport: Product update error', ['message' => $e->getMessage()]);

            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage(),
            ], 422);
        }
    }
}
