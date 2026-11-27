<?php

namespace App\Http\Controllers\Tenant\Hr;

use App\Http\Controllers\Controller;
use App\Models\PayrollItem;
use App\Models\PayrollRun;
use App\Services\Tenant\Hr\PayrollAccess;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class PayrollPayslipController extends Controller
{
    public function show(Request $request, PayrollItem $payrollItem, PayrollAccess $access)
    {
        $actor = $request->user();
        $item = PayrollItem::where('business_id', $actor->business_id)
            ->with(['employee.branch', 'branch', 'components', 'payments', 'run.period', 'run.business'])
            ->whereKey($payrollItem->id)
            ->firstOrFail();
        $isSelf = (int) $item->user_id === (int) $actor->id;
        $canManagePayslips = $access->canViewPayslips($actor);
        abort_unless($isSelf || $canManagePayslips, 403);
        abort_unless($item->run && $item->status !== 'blocked', 404);
        if (! $canManagePayslips) {
            abort_unless(! in_array($item->run->status, [
                PayrollRun::DRAFT,
                PayrollRun::CALCULATED,
                PayrollRun::PENDING_APPROVAL,
                PayrollRun::CANCELLED,
            ], true), 404);
        }
        abort_unless($isSelf || $access->canAccessBranch($actor, $item->branch_id), 404);

        $business = $item->run->business ?? $actor->business;

        if ($request->query('format') === 'pdf' || $request->boolean('pdf') || $request->boolean('download')) {
            $pdf = Pdf::loadView('tenant.hr.payroll.payslip_pdf', [
                'item' => $item,
                'business' => $business,
            ])->setPaper('a4', 'portrait');

            $filename = sprintf(
                'payslip-%s-%s.pdf',
                $item->run->run_number,
                str($item->employee->name ?? 'employee')->slug()
            );

            return $request->boolean('download')
                ? $pdf->download($filename)
                : $pdf->stream($filename);
        }

        return view('tenant.hr.payroll.payslip', [
            'item' => $item,
            'business' => $business,
        ]);
    }
}
