<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Expense;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;

class ExpenseController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = auth()->user();
        $businessId = $user->business_id;

        try {
            $query = Expense::where('business_id', $businessId)
                ->with(['branch', 'creator']);

            if (!$user->isBusinessOwner()) {
                $query->where('branch_id', $user->branch_id);
            } elseif ($request->has('branch_id')) {
                // Ensure branch belongs to this business
                $branchExists = \App\Models\Branch::where('id', $request->branch_id)
                    ->where('business_id', $businessId)
                    ->exists();
                if (!$branchExists) {
                    return response()->json(['status' => 'error', 'message' => 'Unauthorized branch'], 403);
                }
                $query->where('branch_id', $request->branch_id);
            }

            if ($request->has('date_from')) {
                $query->whereDate('expense_date', '>=', $request->date_from);
            }
            if ($request->has('date_to')) {
                $query->whereDate('expense_date', '<=', $request->date_to);
            }

            $expenses = $query->latest('expense_date')->get();

            return response()->json([
                'status' => 'success',
                'data' => $expenses
            ]);
        } catch (\Exception $e) {
            Log::error('Expense list error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function store(Request $request): JsonResponse
    {
        $user = auth()->user();

        $validator = Validator::make($request->all(), [
            'branch_id' => 'required|exists:branches,id',
            'title' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'expense_date' => 'required|date',
            'category' => 'nullable|string|max:100',
            'note' => 'nullable|string',
            'pay_later' => ['prohibited'],
            'due_date' => ['prohibited'],
            'payee' => ['prohibited'],
            'is_prepaid' => ['prohibited'],
            'service_starts_on' => ['prohibited'],
            'service_ends_on' => ['prohibited'],
            'prepaid_account_id' => ['prohibited'],
            'expense_type' => ['sometimes', \Illuminate\Validation\Rule::in(['payment'])],
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 'error', 'errors' => $validator->errors()], 422);
        }

        try {
            $data = $validator->validated();
            $data['business_id'] = $user->business_id;
            $data['created_by'] = $user->id;

            // Enforcement for staff
            if ($user->isBusinessOwner()) {
                // Validate that the branch belongs to the business
                $branchExists = \App\Models\Branch::where('id', $request->branch_id)
                    ->where('business_id', $user->business_id)
                    ->exists();
                if (!$branchExists) {
                    return response()->json(['status' => 'error', 'message' => 'Unauthorized branch'], 403);
                }
            } else {
                $data['branch_id'] = $user->branch_id;
            }

            $expense = Expense::create($data);

            return response()->json([
                'status' => 'success',
                'message' => 'Expense recorded successfully',
                'data' => $expense
            ]);
        } catch (\Exception $e) {
            Log::error('Expense store error: ' . $e->getMessage());
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }

    public function destroy(Expense $expense): JsonResponse
    {
        $user = auth()->user();
        if ($expense->business_id !== $user->business_id) {
            return response()->json(['status' => 'error', 'message' => 'Unauthorized'], 403);
        }

        try {
            if ($expense->expense_type === 'stock' || $expense->is_prepaid || $expense->pay_later) {
                abort_unless($user->isBusinessOwner() || $user->hasPermission('manage_expenses') || $user->hasPermission('delete_expenses'), 403);
                app(\App\Services\StockFlowKP\StockExpenseService::class)->delete($user, $expense);
            } else {
                $expense->delete();
            }
            return response()->json(['status' => 'success', 'message' => 'Expense deleted successfully']);
        } catch (\Illuminate\Validation\ValidationException $e) {
            return response()->json(['status' => 'error', 'errors' => $e->errors()], 422);
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], $e->getStatusCode());
        } catch (\Exception $e) {
            return response()->json(['status' => 'error', 'message' => $e->getMessage()], 500);
        }
    }
}
