<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AccountingFiscalYear;
use App\Models\AccountingPeriod;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\AccountingCalendarService;
use Illuminate\Http\Request;

class AccountingCalendarController extends Controller
{
    public function index(Request $request, AccountingAccess $access)
    {
        $years = AccountingFiscalYear::where('business_id', $request->user()->business_id)
            ->withCount(['periods', 'periods as closed_periods_count' => fn ($query) => $query->where('status', 'closed')])
            ->orderByDesc('starts_on')->paginate(10);

        return view('tenant.accounting.years.index', ['years' => $years, 'canManage' => $access->canManageCalendar($request->user())]);
    }

    public function create()
    {
        return view('tenant.accounting.years.create');
    }

    public function store(Request $request, AccountingCalendarService $calendar)
    {
        $year = $calendar->create($request->user(), $request->all());

        return redirect()->route('tenant.accounting.years.show', $year)->with('success', __('accounting.year_created'));
    }

    public function show(Request $request, AccountingFiscalYear $fiscalYear, AccountingAccess $access)
    {
        $this->authorizeYear($request, $fiscalYear);

        return view('tenant.accounting.years.show', [
            'year' => $fiscalYear->load('periods'),
            'events' => $fiscalYear->events()->with(['actor', 'period'])->paginate(15)->fragment('calendar-history'),
            'canClose' => $access->canCloseCalendar($request->user()),
            'canReopen' => $access->canReopenCalendar($request->user()),
        ]);
    }

    public function closeYear(Request $request, AccountingFiscalYear $fiscalYear, AccountingCalendarService $calendar)
    {
        return $this->transition($request, $fiscalYear, null, 'closed', $calendar);
    }

    public function reopenYear(Request $request, AccountingFiscalYear $fiscalYear, AccountingCalendarService $calendar)
    {
        return $this->transition($request, $fiscalYear, null, 'open', $calendar);
    }

    public function closePeriod(Request $request, AccountingFiscalYear $fiscalYear, AccountingPeriod $period, AccountingCalendarService $calendar)
    {
        return $this->transition($request, $fiscalYear, $period, 'closed', $calendar);
    }

    public function reopenPeriod(Request $request, AccountingFiscalYear $fiscalYear, AccountingPeriod $period, AccountingCalendarService $calendar)
    {
        return $this->transition($request, $fiscalYear, $period, 'open', $calendar);
    }

    private function transition(Request $request, AccountingFiscalYear $year, ?AccountingPeriod $period, string $target, AccountingCalendarService $calendar)
    {
        $this->authorizeYear($request, $year);
        abort_if($period && ((int) $period->business_id !== (int) $year->business_id || (int) $period->fiscal_year_id !== (int) $year->id), 404);
        $calendar->transition($request->user(), $year->id, $period?->id, $target, $request->all());

        return redirect()->route('tenant.accounting.years.show', $year)->with('success', __('accounting.calendar_updated'));
    }

    private function authorizeYear(Request $request, AccountingFiscalYear $year): void
    {
        abort_unless((int) $request->user()->business_id === (int) $year->business_id, 404);
    }
}
