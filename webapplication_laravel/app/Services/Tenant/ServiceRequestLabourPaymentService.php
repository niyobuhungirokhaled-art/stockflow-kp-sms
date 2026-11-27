<?php

namespace App\Services\Tenant;

use App\Models\{Expense, ServiceRequest, User};
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ServiceRequestLabourPaymentService
{
    public function canRecord(User $user, ServiceRequest $request): bool
    {
        return (int) $request->business_id === (int) $user->business_id
            && ($user->isBusinessOwner() || ($user->hasPermission('manage_expenses')
                && (int) $request->branch_id === (int) $user->branch_id));
    }

    public function record(User $user, ServiceRequest $request, array $data): Expense
    {
        abort_unless($this->canRecord($user, $request), 403);

        return DB::transaction(function () use ($user, $request, $data) {
            $locked = $request->newQuery()->whereKey($request->id)->lockForUpdate()->firstOrFail();
            $locked->ensureEditable();
            abort_unless($this->canRecord($user, $locked), 403);

            // The expense is the payment record, so expense edits and deletions stay in sync.
            // Replaying a form must not create a second expense.
            $existing = Expense::where('payment_token', $data['payment_token'])->first();
            if ($existing) {
                if ((int) $existing->business_id !== (int) $locked->business_id
                    || (int) $existing->service_request_id !== (int) $locked->id
                    || (int) $existing->staff_id !== (int) $data['staff_id']
                    || $existing->amount !== number_format((float) $data['amount'], 2, '.', '')
                    || $existing->expense_date->toDateString() !== $data['expense_date']
                    || ($existing->note ?? '') !== ($data['note'] ?? '')) {
                    throw ValidationException::withMessages(['amount' => __('labour_payments.retry')]);
                }
                return $existing;
            }

            $staff = $locked->technicians()->where('users.business_id', $locked->business_id)
                ->where('users.id', $data['staff_id'])->first();
            if (!$staff) {
                throw ValidationException::withMessages(['staff_id' => __('labour_payments.invalid_staff')]);
            }

            return Expense::create([
                'business_id' => $locked->business_id,
                'branch_id' => $locked->branch_id,
                'service_request_id' => $locked->id,
                'staff_id' => $staff->id,
                'payment_token' => $data['payment_token'],
                'title' => mb_substr("Labour: {$staff->name} — {$locked->request_number}", 0, 255),
                'category' => 'Labour Payment',
                'amount' => $data['amount'],
                'expense_date' => $data['expense_date'],
                'note' => $data['note'] ?? null,
                'created_by' => $user->id,
            ]);
        });
    }
}
