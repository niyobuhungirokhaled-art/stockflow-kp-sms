<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Imports\Tenant\ProductImport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;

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

        Log::info('InventoryImport: Starting import process', [
            'file_name' => $request->file('file')->getClientOriginalName(),
            'branch_id' => $request->branch_id
        ]);

        try {
            Excel::import(new ProductImport($request->branch_id, app(\App\Services\StockFlowKP\PurchaseService::class), app(\App\Services\StockFlowKP\StockService::class)), $request->file('file'));

            Log::info('InventoryImport: Import completed successfully');

            return redirect()->route('tenant.inventory.index')
                ->with('success', __('messages.products_imported_successfully'));
        } catch (\Exception $e) {
            Log::error('InventoryImport: Error during import', [
                'message' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return redirect()->back()
                ->with('error', 'Error during import: ' . $e->getMessage());
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new \App\Exports\Tenant\ProductTemplateExport, 'product_import_template.xlsx');
    }

    public function apiImport(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        try {
            Excel::import(new ProductImport(
                $request->branch_id,
                app(\App\Services\StockFlowKP\PurchaseService::class),
                app(\App\Services\StockFlowKP\StockService::class)
            ), $request->file('file'));

            return response()->json([
                'success' => true,
                'message' => __('messages.products_imported_successfully')
            ]);
        } catch (\Exception $e) {
            Log::error('API InventoryImport: Error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 422);
        }
    }
}
