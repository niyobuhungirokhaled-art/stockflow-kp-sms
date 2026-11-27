<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use App\Models\Branch;
use Illuminate\Http\Request;

class ExpenseController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses')) {
            abort(403, 'Unauthorized access.');
        }
        $business = $user->business;
        $query = Expense::where('business_id', $business->id)
            ->with(['branch', 'creator']);

        if (!$user->isBusinessOwner()) {
            $query->where('branch_id', $user->branch_id);
        } elseif ($request->filled('branch_id')) {
            $query->where('branch_id', $request->branch_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('expense_date', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('expense_date', '<=', $request->date_to);
        }

        if ($request->filled('category')) {
            $query->where('category', $request->category);
        }

        $expenses = $query->latest('expense_date')->paginate(15);
        $branches = $business->branches;

        // Get unique categories for filter
        $categories = Expense::where('business_id', $business->id)
            ->whereNotNull('category')
            ->distinct()
            ->pluck('category');

        return view('tenant.expenses.index', compact('expenses', 'branches', 'categories'));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses')) {
            abort(403, 'Unauthorized access.');
        }
        if (!$user->isBusinessOwner()) {
            $branches = $user->business->branches()->where('id', $user->branch_id)->get();
        } else {
            $branches = $user->business->branches;
        }
        return view('tenant.expenses.create', compact('branches'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses')) {
            abort(403, 'Unauthorized access.');
        }

        // Enforce seller's branch if not a business owner
        if (!$user->isBusinessOwner()) {
            $request->merge(['branch_id' => $user->branch_id]);
        }

        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'category' => 'nullable|string|max:100',
            'note' => 'nullable|string',
        ]);

        $validated['business_id'] = $user->business_id;
        $validated['created_by'] = auth()->id();

        Expense::create($validated);

        return redirect()->route('tenant.expenses.index')->with('success', 'Expense recorded successfully.');
    }

    public function edit(Expense $expense)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses')) {
            abort(403, 'Unauthorized access.');
        }
        $this->authorizeBusiness($expense);
        $branches = auth()->user()->business->branches;
        return view('tenant.expenses.edit', compact('expense', 'branches'));
    }

    public function update(Request $request, Expense $expense)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses')) {
            abort(403, 'Unauthorized access.');
        }
        $this->authorizeBusiness($expense);

        $validated = $request->validate([
            'branch_id' => 'required|exists:branches,id',
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'category' => 'nullable|string|max:100',
            'note' => 'nullable|string',
        ]);

        $expense->update($validated);

        return redirect()->route('tenant.expenses.index')->with('success', 'Expense updated successfully.');
    }

    public function destroy(Expense $expense)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('manage_expenses')) {
            abort(403, 'Unauthorized access.');
        }
        $this->authorizeBusiness($expense);
        $expense->delete();

        return redirect()->route('tenant.expenses.index')->with('success', 'Expense deleted successfully.');
    }

    protected function authorizeBusiness($model)
    {
        if ($model->business_id !== auth()->user()->business_id) {
            abort(403);
        }
    }
}
