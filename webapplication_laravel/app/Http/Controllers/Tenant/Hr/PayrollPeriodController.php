<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Controller;
use App\Models\PayrollPeriod;
use App\Models\PayrollRun;
use App\Services\Tenant\Hr\PayrollAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PayrollPeriodController extends Controller
{
    public function store(Request $request, PayrollAccess $access)
    {
        abort_unless($access->canCreate($request->user()), 403);
        $validated = $request->validate([
            'year' => ['required', 'integer', 'between:2000,2100'],
            'month' => [
                'required', 'integer', 'between:1,12',
                Rule::unique('payroll_periods', 'month')->where(fn ($query) => $query
                    ->where('business_id', $request->user()->business_id)
                    ->where('year', $request->input('year'))),
            ],
        ]);
        $start = now()->setDate((int) $validated['year'], (int) $validated['month'], 1);

        DB::transaction(function () use ($request, $validated, $start) {
            DB::table('businesses')->where('id', $request->user()->business_id)->lockForUpdate()->first();
            PayrollPeriod::create([
                'business_id' => $request->user()->business_id,
                'year' => $validated['year'],
                'month' => $validated['month'],
                'start_date' => $start->toDateString(),
                'end_date' => $start->copy()->endOfMonth()->toDateString(),
                'status' => 'open',
            ]);
        }, attempts: 3);

        return back()->with('success', __('hr.payroll_period_created'));
    }

    public function close(Request $request, PayrollPeriod $period, PayrollAccess $access)
    {
        abort_unless($access->canCreate($request->user()), 403);
        DB::transaction(function () use ($request, $period) {
            $period = PayrollPeriod::forBusiness((int) $request->user()->business_id)
                ->whereKey($period->id)
                ->lockForUpdate()
                ->firstOrFail();
            if ($period->status !== 'open') {
                throw ValidationException::withMessages([
                    'period' => __('hr.payroll_period_not_open'),
                ]);
            }
            if ($period->runs()->whereNotIn('status', [PayrollRun::PAID, PayrollRun::CANCELLED])->exists()) {
                throw ValidationException::withMessages([
                    'period' => __('hr.payroll_period_has_open_runs'),
                ]);
            }
            $period->update(['status' => 'closed']);
        }, attempts: 3);

        return back()->with('success', __('hr.payroll_period_closed'));
    }
}
