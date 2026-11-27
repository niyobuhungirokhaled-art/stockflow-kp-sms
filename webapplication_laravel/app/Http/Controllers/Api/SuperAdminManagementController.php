<?php

namespace App\Http\Controllers\Api;

use App\Models\{CustomerProspect, CustomerVisit, FinanceTransaction};
use App\Http\Controllers\SuperAdmin\{CustomerProspectController, CustomerVisitController, FinanceTransactionController};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class SuperAdminManagementController extends SuperAdminDashboardController
{
    private function model(string $resource): string
    {
        return match ($resource) {
            'customer-prospects' => CustomerProspect::class,
            'customer-visits' => CustomerVisit::class,
            'finance-transactions' => FinanceTransaction::class,
            default => abort(404),
        };
    }

    public function index(Request $request, string $resource)
    {
        $request->validate([
            'search' => 'nullable|string|max:100',
            'type' => 'nullable|in:income,expense',
            'status' => 'nullable|string|max:30',
            'from' => 'nullable|date',
            'to' => ['nullable', 'date', ...($request->filled('from') ? ['after_or_equal:from'] : [])],
            'prospect' => 'nullable|integer|exists:customer_prospects,id',
        ]);
        $query = ($this->model($resource))::query();
        if ($request->filled('status') && $resource !== 'customer-visits') {
            $query->where('status', $request->status);
        }
        if ($resource === 'customer-prospects') {
            $query->withCount('visits')->with('latestVisit.visitor:id,name');
            if ($request->filled('search')) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->where(fn ($q) => $q->where('shop_name', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)->orWhere('owner_phone', 'like', $term));
            }
        } elseif ($resource === 'customer-visits') {
            $query->with(['prospect:id,shop_name,customer_name,owner_phone,latitude,longitude', 'visitor:id,name']);
            if ($request->filled('prospect')) $query->where('customer_prospect_id', $request->prospect);
            if ($request->filled('search')) {
                $term = '%'.$request->string('search')->trim().'%';
                $query->whereHas('prospect', fn ($q) => $q->where('shop_name', 'like', $term)->orWhere('customer_name', 'like', $term));
            }
            $query->latest('visit_date');
        } else {
            $query->with('creator:id,name');
            if ($request->filled('search')) $query->where('category', 'like', '%'.$request->search.'%');
            $query->latest('transaction_date');
        }
        $dateField = $resource === 'customer-visits' ? 'visit_date' : ($resource === 'finance-transactions' ? 'transaction_date' : 'created_at');
        if ($request->filled('from')) $query->whereDate($dateField, '>=', $request->from);
        if ($request->filled('to')) $query->whereDate($dateField, '<=', $request->to);
        $summary = null;
        if ($resource === 'finance-transactions') {
            // Totals share the search/date/status filters; type only changes the list.
            $income = (float) (clone $query)->reorder()->where('type', 'income')->sum('amount');
            $expense = (float) (clone $query)->reorder()->where('type', 'expense')->sum('amount');
            $summary = ['income' => $income, 'expense' => $expense, 'balance' => round($income - $expense, 2)];
            if ($request->filled('type')) $query->where('type', $request->type);
        }
        $result = $query->latest('id')->paginate(20)->toArray();
        if ($summary !== null) $result['summary'] = $summary;
        return response()->json($result);
    }

    private function validated(Request $request, string $resource): array
    {
        // Use the web forms' validation so both clients accept the same records.
        return match ($resource) {
            'customer-prospects' => app(CustomerProspectController::class)->validateProspect($request),
            'customer-visits' => app(CustomerVisitController::class)->validateVisit($request),
            'finance-transactions' => app(FinanceTransactionController::class)->validateTransaction($request),
            default => abort(404),
        };
    }

    public function store(Request $request, string $resource)
    {
        $model = $this->model($resource);
        $data = $this->validated($request, $resource);
        $data[$resource === 'customer-visits' ? 'visited_by' : 'created_by'] = $request->user()->id;
        $record = DB::transaction(function () use ($model, $data) {
            $record = $model::create($data);
            if ($record instanceof CustomerVisit) app(CustomerVisitController::class)->syncProspectStatus($record);
            return $record;
        });
        return response()->json(['data' => $record], 201);
    }

    public function update(Request $request, string $resource, int $id)
    {
        $model = $this->model($resource);
        $data = $this->validated($request, $resource);
        $record = DB::transaction(function () use ($model, $id, $data) {
            $record = $model::lockForUpdate()->findOrFail($id);
            $previousProspect = $record instanceof CustomerVisit ? $record->prospect : null;
            $record->update($data);
            if ($record instanceof CustomerVisit) {
                $visits = app(CustomerVisitController::class);
                if ($previousProspect && $previousProspect->id !== $record->customer_prospect_id) {
                    $visits->recalculateProspectStatus($previousProspect);
                }
                $visits->syncProspectStatus($record->fresh('prospect'));
            }
            return $record;
        });
        return response()->json(['data' => $record]);
    }

    public function destroy(string $resource, int $id)
    {
        $model = $this->model($resource);
        DB::transaction(function () use ($model, $id) {
            $record = $model::lockForUpdate()->findOrFail($id);
            $prospect = $record instanceof CustomerVisit ? $record->prospect : null;
            // Explicitly remove visits as well on installations without FK enforcement.
            if ($record instanceof CustomerProspect) $record->visits()->delete();
            $record->delete();
            if ($prospect) app(CustomerVisitController::class)->recalculateProspectStatus($prospect);
        });
        return response()->json(['message' => 'Record deleted.']);
    }
}
