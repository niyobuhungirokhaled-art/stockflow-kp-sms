<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Imports\Tenant\SaleImport;
use App\Exports\Tenant\SaleTemplateExport;
use App\Models\HistoricalSaleImport;
use App\Services\Tenant\HistoricalSaleImportService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Maatwebsite\Excel\Facades\Excel;

class SaleImportController extends Controller
{
    public function __construct(private HistoricalSaleImportService $service) {}

    public function show(Request $request)
    {
        $user = $request->user();
        $this->service->authorize($user);
        $branches = $user->business->branches()->where('status', 'active')
            ->when(!$user->isBusinessOwner() && $user->branch_id, fn ($query) => $query->whereKey($user->branch_id))->get();
        $selectedBranch = $request->input('branch_id') ?: session('branch_id') ?: session('active_branch_id') ?: $user->branch_id;
        if (!$branches->contains('id', $selectedBranch)) {
            $selectedBranch = $branches->first()?->id;
        }
        $imports = HistoricalSaleImport::with(['branch', 'creator'])->where('business_id', $user->business_id)
            ->where('created_by', $user->id)->latest()->paginate(10);
        return view('tenant.sales.import', compact('branches', 'selectedBranch', 'imports'));
    }

    private function prepare(Request $request, int $maxKb = 5120): HistoricalSaleImport
    {
        $this->service->authorize($request->user());
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:'.$maxKb],
            'branch_id' => ['required', 'integer'],
        ]);
        $this->service->authorize($request->user(), (int) $request->branch_id);
        try {
            $reader = new SaleImport;
            Excel::import($reader, $request->file('file'));
            return $this->service->preview(
                $request->user(), (int) $request->branch_id, $request->file('file')->getClientOriginalName(),
                hash_file('sha256', $request->file('file')->getRealPath()), $reader->rows
            );
        } catch (ValidationException $e) {
            throw $e;
        } catch (\Throwable $e) {
            Log::error('Historical sale preview failed', ['message' => $e->getMessage()]);
            throw ValidationException::withMessages(['file' => __('sale_import.read_error')]);
        }
    }

    public function import(Request $request)
    {
        $import = $this->prepare($request);
        return redirect()->route('tenant.sales.import.preview', $import->token);
    }

    public function preview(Request $request, string $token)
    {
        $import = $this->service->find($request->user(), $token)->load(['branch', 'creator']);
        return view('tenant.sales.import-preview', compact('import'));
    }

    public function confirm(Request $request, string $token)
    {
        $import = $this->service->confirm($request->user(), $token);
        return redirect()->route('tenant.sales.import.preview', $import->token)
            ->with('success', __('sale_import.imported', ['count' => $import->summary['imported'], 'skipped' => $import->summary['skipped']]));
    }

    public function apiImport(Request $request)
    {
        if ($request->filled('preview_token')) {
            $request->validate(['preview_token' => ['required', 'uuid']]);
            $import = $this->service->confirm($request->user(), $request->preview_token);
        } else {
            $import = $this->prepare($request, 10240);
        }
        return response()->json([
            'success' => true, 'status' => $import->status, 'requires_confirmation' => $import->status !== 'confirmed',
            'preview_token' => $import->token, 'summary' => $import->summary, 'errors' => $import->errors,
            'invoices' => $import->invoices,
        ]);
    }

    public function downloadTemplate(Request $request)
    {
        $this->service->authorize($request->user());
        return Excel::download(new SaleTemplateExport, 'sales_import_template.xlsx');
    }
}
