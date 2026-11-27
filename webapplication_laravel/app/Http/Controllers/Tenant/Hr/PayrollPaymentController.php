<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Controller;
use App\Models\PayrollItem;
use App\Models\PayrollPayment;
use App\Models\PayrollRun;
use App\Services\Tenant\Hr\PayrollAccess;
use App\Services\Tenant\Hr\PayrollWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PayrollPaymentController extends Controller
{
    public function store(
        Request $request,
        PayrollRun $payrollRun,
        PayrollItem $payrollItem,
        PayrollAccess $access,
        PayrollWorkflowService $workflow
    ) {
        abort_unless($access->canPay($request->user()), 403);
        $run = PayrollRun::forBusiness((int) $request->user()->business_id)
            ->whereKey($payrollRun->id)
            ->firstOrFail();
        abort_unless($access->canAccessBranch($request->user(), $run->branch_id), 404);
        $validated = $request->validate([
            'amount' => ['required', 'regex:/^\d{1,16}(?:\.\d{1,2})?$/'],
            'payment_date' => ['required', 'date_format:Y-m-d'],
            'payment_method' => ['required', Rule::in(PayrollPayment::METHODS)],
            'payment_account_id' => [
                'nullable', 'integer',
                Rule::exists('accounting_accounts', 'id')->where('business_id', $request->user()->business_id),
            ],
            'debit_account_id' => [
                'nullable', 'integer',
                Rule::exists('accounting_accounts', 'id')->where('business_id', $request->user()->business_id),
            ],
            'reference' => ['nullable', 'string', 'max:120'],
        ]);

        $workflow->recordPayment(
            $request->user(),
            $run,
            $payrollItem,
            $validated['amount'],
            $validated['payment_date'],
            $validated['payment_method'],
            $validated['reference'] ?? null,
            isset($validated['payment_account_id']) ? (int) $validated['payment_account_id'] : null,
            isset($validated['debit_account_id']) ? (int) $validated['debit_account_id'] : null
        );

        return back()->with('success', __('hr.payroll_payment_recorded'));
    }
}
