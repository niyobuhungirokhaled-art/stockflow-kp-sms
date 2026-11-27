<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\FinanceTransaction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class FinanceTransactionController extends Controller
{
    public function index(Request $request): View
    {
        $query = FinanceTransaction::query()->with('creator')->latest('transaction_date')->latest();

        if ($request->filled('type')) {
            $query->where('type', $request->type);
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('from')) {
            $query->whereDate('transaction_date', '>=', $request->from);
        }

        if ($request->filled('to')) {
            $query->whereDate('transaction_date', '<=', $request->to);
        }

        $transactions = $query->paginate(15)->withQueryString();

        $summaryQuery = FinanceTransaction::query();
        if ($request->filled('status')) {
            $summaryQuery->where('status', $request->status);
        }
        if ($request->filled('from')) {
            $summaryQuery->whereDate('transaction_date', '>=', $request->from);
        }
        if ($request->filled('to')) {
            $summaryQuery->whereDate('transaction_date', '<=', $request->to);
        }

        $incomeTotal = (clone $summaryQuery)->where('type', 'income')->sum('amount');
        $expenseTotal = (clone $summaryQuery)->where('type', 'expense')->sum('amount');
        $balance = $incomeTotal - $expenseTotal;
        $branchNames = $this->branchNames($transactions->pluck('branch_id')->filter()->unique());

        return view('superadmin.finance-transactions.index', compact(
            'transactions',
            'incomeTotal',
            'expenseTotal',
            'balance',
            'branchNames'
        ));
    }

    public function create(): View
    {
        return view('superadmin.finance-transactions.create', [
            'branches' => $this->branchesForSelect(),
            'types' => $this->types(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validateTransaction($request);
        $validated['created_by'] = auth()->id();

        FinanceTransaction::create($validated);

        return redirect()->route('superadmin.finance.index')
            ->with('success', 'Finance transaction created successfully.');
    }

    public function edit(FinanceTransaction $financeTransaction): View
    {
        return view('superadmin.finance-transactions.edit', [
            'transaction' => $financeTransaction,
            'branches' => $this->branchesForSelect(),
            'types' => $this->types(),
            'statuses' => $this->statuses(),
        ]);
    }

    public function update(Request $request, FinanceTransaction $financeTransaction): RedirectResponse
    {
        $financeTransaction->update($this->validateTransaction($request));

        return redirect()->route('superadmin.finance.index')
            ->with('success', 'Finance transaction updated successfully.');
    }

    public function destroy(FinanceTransaction $financeTransaction): RedirectResponse
    {
        $financeTransaction->delete();

        return redirect()->route('superadmin.finance.index')
            ->with('success', 'Finance transaction deleted successfully.');
    }

    public function validateTransaction(Request $request): array
    {
        return $request->validate([
            'type' => 'required|in:income,expense',
            'category' => 'required|string|max:255',
            'description' => 'nullable|string',
            'amount' => 'required|numeric|min:0',
            'transaction_date' => 'required|date',
            'branch_id' => 'nullable|integer|exists:branches,id',
            'payment_method' => 'nullable|string|max:50',
            'status' => 'required|in:paid,pending',
        ]);
    }

    private function branchesForSelect()
    {
        return DB::table('branches')
            ->select('id', 'name')
            ->orderBy('name')
            ->get();
    }

    private function branchNames($branchIds): array
    {
        if ($branchIds->isEmpty()) {
            return [];
        }

        return DB::table('branches')
            ->whereIn('id', $branchIds)
            ->pluck('name', 'id')
            ->all();
    }

    private function types(): array
    {
        return [
            'income' => 'Income',
            'expense' => 'Expense',
        ];
    }

    private function statuses(): array
    {
        return [
            'paid' => 'Paid',
            'pending' => 'Pending',
        ];
    }
}
