<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Imports\Tenant\SaleImport;
use App\Exports\Tenant\SaleTemplateExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Support\Facades\Log;
use App\Services\StockFlowKP\StockService;

class SaleImportController extends Controller
{
    public function show(Request $request)
    {
        $business = auth()->user()->business;
        $branches = $business->branches()->where('status', 'active')->get();
        $selectedBranch = $request->get('branch_id') ?? session('active_branch_id');

        if (!$selectedBranch && $branches->count() === 1) {
            $selectedBranch = $branches->first()->id;
        }

        return view('tenant.sales.import', compact('branches', 'selectedBranch'));
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:5120'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        try {
            $importer = new \App\Imports\Tenant\SaleImport($request->branch_id);
            Excel::import($importer, $request->file('file'));

            return redirect()->route('tenant.sales.index')
                ->with('success', __('messages.sales_imported_successfully', ['count' => $importer->getRowCount()]));
        } catch (\Exception $e) {
            Log::error('SaleImport: Error during import', ['message' => $e->getMessage()]);
            return redirect()->back()->with('error', 'Error: ' . $e->getMessage());
        }
    }

    public function apiImport(Request $request)
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
            'branch_id' => ['required', 'exists:branches,id'],
        ]);

        try {
            $importer = new \App\Imports\Tenant\SaleImport($request->branch_id);
            Excel::import($importer, $request->file('file'));

            return response()->json([
                'success' => true,
                'message' => __('messages.sales_imported_successfully', ['count' => $importer->getRowCount()])
            ]);
        } catch (\Exception $e) {
            Log::error('API SaleImport: Error', ['message' => $e->getMessage()]);
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 422);
        }
    }

    public function downloadTemplate()
    {
        return Excel::download(new SaleTemplateExport, 'sales_import_template.xlsx');
    }
}
