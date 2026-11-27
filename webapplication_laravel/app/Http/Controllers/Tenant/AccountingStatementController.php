<?php

namespace App\Http\Controllers\Tenant;

use App\Exports\Tenant\GeneralLedgerExport;
use App\Http\Controllers\Controller;
use App\Models\AccountingPeriod;
use App\Models\AccountingJournalEntry;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Models\Branch;
use App\Services\Tenant\Accounting\AccountingReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AccountingStatementController extends Controller
{
    public function ledger(Request $request, AccountingReportService $reports)
    {
        $businessId = (int) $request->user()->business_id;
        $filters = $this->resolveFilters($request);
        $isBankStatement = $request->routeIs('tenant.accounting.ledger.bank-statement');
        $filters['bank_only'] = $isBankStatement;
        $data = $reports->generalLedger($businessId, $filters);

        if ($request->boolean('export') || $request->input('format') === 'excel') {
            return $this->ledgerExcel($request, $data);
        }

        $periods = AccountingPeriod::where('business_id', $businessId)
            ->with('fiscalYear')
            ->orderByDesc('starts_on')
            ->get();

        $branches = $this->resolveBranches($request->user(), $businessId);

        return view('tenant.accounting.ledger.index', $data + [
            'periods' => $periods,
            'branches' => $branches,
            'isBankStatement' => $isBankStatement,
            'deletableEntryIds' => AccountingJournalEntry::where('business_id', $businessId)
                ->whereIn('id', $data['rows']->pluck('journal_entry_id')->unique())
                ->get()->filter(fn ($entry) => app(AccountingJournalService::class)
                    ->canDeleteLedgerTransaction($request->user(), $entry))->modelKeys(),
        ]);
    }

    public function destroyTransaction(Request $request, AccountingJournalEntry $journalEntry, AccountingJournalService $journals)
    {
        abort_unless((int) $journalEntry->business_id === (int) $request->user()->business_id, 404);
        $journals->deleteLedgerTransaction($request->user(), $journalEntry->id, $request->all());

        return redirect()->back()->with('success', __('accounting.ledger_transaction_deleted'));
    }

    public function ledgerExcel(Request $request, ?array $ledgerData = null, ?AccountingReportService $reports = null)
    {
        $businessId = (int) $request->user()->business_id;
        if ($ledgerData === null) {
            $reports = $reports ?? app(AccountingReportService::class);
            $ledgerData = $reports->generalLedger($businessId, $this->resolveFilters($request));
        }

        $branch = ! empty($ledgerData['branchId'])
            ? Branch::where('business_id', $businessId)->find($ledgerData['branchId'])
            : null;

        $currency = function_exists('business_setting') ? business_setting('currency', 'TZS') : 'TZS';
        $account = $ledgerData['selectedAccount'] ?? null;
        $accountCode = $account ? $account->code : 'ledger';
        $dateSuffix = $ledgerData['toDate'] ?? now()->toDateString();
        $fileName = 'ledger-' . $accountCode . '-' . $dateSuffix . '.xlsx';

        return Excel::download(
            new GeneralLedgerExport($ledgerData, $request->user()->business, $branch?->name, $currency),
            $fileName
        );
    }

    public function trialBalance(Request $request, AccountingReportService $reports)
    {
        if ($request->boolean('download') || $request->boolean('print')) {
            return $this->trialBalancePdf($request, $reports);
        }

        $businessId = (int) $request->user()->business_id;
        $filters = $this->resolveFilters($request);
        $data = $reports->trialBalance($businessId, $filters);

        $periods = AccountingPeriod::where('business_id', $businessId)
            ->with('fiscalYear')
            ->orderByDesc('starts_on')
            ->get();

        $branches = $this->resolveBranches($request->user(), $businessId);

        return view('tenant.accounting.statements.trial_balance', $data + [
            'periods' => $periods,
            'branches' => $branches,
        ]);
    }

    public function trialBalancePdf(Request $request, AccountingReportService $reports)
    {
        $businessId = (int) $request->user()->business_id;
        $data = $reports->trialBalance($businessId, $this->resolveFilters($request));
        $branch = ! empty($data['branchId'])
            ? Branch::where('business_id', $businessId)->find($data['branchId'])
            : null;

        $viewData = $data + [
            'business' => $request->user()->business,
            'branchName' => $branch?->name ?? __('accounting.all_branches'),
            'isPdf' => $request->boolean('download'),
            'autoPrint' => $request->boolean('print', true) && ! $request->boolean('download'),
        ];

        if ($request->boolean('download')) {
            return Pdf::loadView('tenant.accounting.statements.trial_balance_pdf', $viewData)
                ->setPaper('a4', 'portrait')
                ->download('trial-balance-'.$data['asOfDate'].'.pdf');
        }

        return view('tenant.accounting.statements.trial_balance_pdf', $viewData);
    }

    public function statements(Request $request, AccountingReportService $reports)
    {
        if ($request->boolean('download') || $request->boolean('print')) {
            return $this->statementsPdf($request, $reports);
        }

        $businessId = (int) $request->user()->business_id;
        $filters = $this->resolveFilters($request);
        $data = $reports->financialStatements($businessId, $filters);

        $periods = AccountingPeriod::where('business_id', $businessId)
            ->with('fiscalYear')
            ->orderByDesc('starts_on')
            ->get();

        $branches = $this->resolveBranches($request->user(), $businessId);

        return view('tenant.accounting.statements.index', $data + [
            'periods' => $periods,
            'branches' => $branches,
        ]);
    }

    public function statementsPdf(Request $request, AccountingReportService $reports)
    {
        $businessId = (int) $request->user()->business_id;
        $data = $reports->financialStatements($businessId, $this->resolveFilters($request));
        $branch = ! empty($data['branchId'])
            ? Branch::where('business_id', $businessId)->find($data['branchId'])
            : null;

        $viewData = $data + [
            'business' => $request->user()->business,
            'branchName' => $branch?->name ?? __('accounting.all_branches'),
            'isPdf' => $request->boolean('download'),
            'autoPrint' => $request->boolean('print', true) && ! $request->boolean('download'),
        ];

        if ($request->boolean('download')) {
            return Pdf::loadView('tenant.accounting.statements.pdf', $viewData)
                ->setPaper('a4', 'portrait')
                ->download('financial-statements-'.$data['toDate'].'.pdf');
        }

        return view('tenant.accounting.statements.pdf', $viewData);
    }

    private function resolveFilters(Request $request): array
    {
        $filters = $request->all();
        if (! $request->user()->isBusinessOwner() && empty($filters['branch_id'])) {
            $assigned = $request->user()->assignedBranchIds();
            $filters['allowed_branch_ids'] = $assigned;
            if (count($assigned) === 1) {
                $filters['branch_id'] = $assigned[0];
            }
        }

        return $filters;
    }

    private function resolveBranches(\App\Models\User $user, int $businessId)
    {
        $query = Branch::where('business_id', $businessId)->where('status', 'active');
        if (! $user->isBusinessOwner()) {
            $query->whereIn('id', $user->assignedBranchIds());
        }

        return $query->orderBy('name')->get();
    }
}
