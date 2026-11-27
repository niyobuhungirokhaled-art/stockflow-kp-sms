<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\AccountingReceivable;
use App\Models\AccountingReceivablePayment;
use App\Models\Sale;
use App\Services\Tenant\Sales\CustomerDueInvoice;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\AccountingBranchScope;
use App\Services\Tenant\Accounting\ManualReceivableService;
use App\Services\Tenant\Accounting\SalesReceivablePaymentService;
use Illuminate\Http\Request;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Services\Tenant\Accounting\ReceivablePdfReport;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AccountingReceivableController extends Controller
{
    public function index(Request $request, ManualReceivableService $service, AccountingAccess $access)
    {
        abort_unless($access->canViewReceivables($request->user()), 403);
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:150'],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $request->user()->business_id)],
        ]);
        $actor = $request->user();
        if (! empty($data['branch_id'])) {
            app(AccountingBranchScope::class)->authorize($actor, (int) $data['branch_id']);
        }
        $query = AccountingReceivable::where('business_id', $actor->business_id)
            ->when(! $actor->isBusinessOwner(), fn ($q) => $q->whereIn('branch_id', $actor->assignedBranchIds()))
            ->when(! empty($data['branch_id']), fn ($q) => $q->where('branch_id', $data['branch_id']))
            ->when(! empty($data['search']), fn ($q) => $q->where(fn ($q) => $q
                ->where('debtor_name', 'like', '%'.$data['search'].'%')->orWhere('phone', 'like', '%'.$data['search'].'%')
                ->orWhere('contract_number', 'like', '%'.$data['search'].'%')
                ->orWhere('historical_invoice_number', 'like', '%'.$data['search'].'%')
                ->orWhere('reference', 'like', '%'.$data['search'].'%')));
        $total = (float) (clone $query)->sum('amount');
        $paid = (float) AccountingReceivablePayment::whereIn('receivable_id', (clone $query)->select('id'))->sum('amount');

        $salesQuery = app(CustomerDueInvoice::class)->scope(Sale::query(), $actor, ! empty($data['branch_id']) ? (int) $data['branch_id'] : null)
            ->when(! empty($data['search']), fn ($q) => $q->where(fn ($q) => $q
                ->where('sale_no', 'like', '%'.$data['search'].'%')
                ->orWhereHas('customer', fn ($customer) => $customer->where('business_id', $actor->business_id)
                    ->where(fn ($customer) => $customer->where('name', 'like', '%'.$data['search'].'%')->orWhere('phone', 'like', '%'.$data['search'].'%')))));
        $salesTotals = (clone $salesQuery)->selectRaw('COALESCE(SUM(total),0) total, COALESCE(SUM(paid_amount),0) paid, COALESCE(SUM(due_amount),0) outstanding')->first();

        return view('tenant.accounting.receivables.index', [
            'receivables' => $query->with(['branch', 'creator'])->withSum('payments', 'amount')->orderByDesc('entry_date')->orderByDesc('id')->paginate(20)->withQueryString(),
            'dueSales' => $salesQuery->with(['customer', 'branch', 'creator'])->orderByDesc('sale_date')->orderByDesc('id')->paginate(20, ['*'], 'sales_page')->withQueryString(),
            'branches' => $service->branches($actor), 'total' => round($total + (float) $salesTotals->total, 2), 'paid' => round($paid + (float) $salesTotals->paid, 2),
            'salesOutstanding' => (float) $salesTotals->outstanding,
            'canViewSales' => $actor->isBusinessOwner() || $actor->hasPermission('view_sales') || $actor->hasPermission('manage_sales'),
            'canManage' => $access->canManageReceivables($actor),
        ]);
    }

    public function create(Request $request, ManualReceivableService $service, AccountingAccess $access)
    {
        abort_unless($access->canManageReceivables($request->user()), 403);

        return view('tenant.accounting.receivables.create', [
            'branches' => $service->branches($request->user()),
        ]);
    }

    public function store(Request $request, ManualReceivableService $service)
    {
        $receivable = $service->record($request->user(), $request->all());

        return redirect()->route('tenant.accounting.receivables.show', $receivable)->with('success', __('accounting.debtor_saved'));
    }

    public function salePayment(Request $request, Sale $sale, SalesReceivablePaymentService $service)
    {
        $service->authorize($request->user(), $sale);
        abort_unless(app(CustomerDueInvoice::class)->scope(Sale::query(), $request->user())->whereKey($sale->id)->exists(), 404);
        $sale->load('customer', 'branch');
        return view('tenant.accounting.receivables.sale_payment', compact('sale'));
    }

    public function paySale(Request $request, Sale $sale, SalesReceivablePaymentService $service)
    {
        $service->receive($request->user(), $sale, $request->all());
        return redirect()->route('tenant.accounting.receivables.index', ['branch_id' => $sale->branch_id])
            ->with('success', __('accounting.debtor_payment_saved'));
    }

    public function show(Request $request, AccountingReceivable $receivable, ManualReceivableService $service, AccountingAccess $access)
    {
        $service->authorize($request->user(), $receivable);
        $receivable->load('branch', 'creator', 'payments.receivingAccount', 'payments.creator', 'historicalPayments.creator');
        $canManage = $access->canManageReceivables($request->user());

        return view('tenant.accounting.receivables.show', [
            'receivable' => $receivable, 'canManage' => $canManage,
            'receivingAccounts' => $canManage ? $service->receivingAccounts($request->user(), (int) $receivable->branch_id) : collect(),
        ]);
    }

    public function pdf(Request $request, AccountingReceivable $receivable, ManualReceivableService $service, ReceivablePdfReport $report)
    {
        $service->authorize($request->user(), $receivable);

        return $this->downloadPdf($request, $report->manual($receivable), 'Receivable-'.$receivable->id.'.pdf');
    }

    public function salePdf(Request $request, Sale $sale, AccountingAccess $access, ReceivablePdfReport $report)
    {
        abort_unless($access->canViewReceivables($request->user()), 403);
        abort_unless(app(CustomerDueInvoice::class)->scope(Sale::query(), $request->user())->whereKey($sale->id)->exists(), 404);

        return $this->downloadPdf($request, $report->sale($sale), 'Sales-Receivable-'.$sale->id.'.pdf');
    }

    private function downloadPdf(Request $request, array $data, string $filename)
    {
        return Pdf::loadView('tenant.accounting.receivables.pdf', $data + [
            'business' => $request->user()->business, 'currency' => business_setting('currency', 'TZS'),
            'issuedAt' => now(), 'generatedBy' => $request->user()->name,
        ])->setPaper('a4')->setOption('isRemoteEnabled', false)->download($filename);
    }

    public function historicalPayment(Request $request, AccountingReceivable $receivable, \App\Services\Tenant\Accounting\HistoricalReceivablePaymentService $service)
    {
        $service->record($request->user(), $receivable, (array) $request->input('historical', []));

        return redirect()->route('tenant.accounting.receivables.show', $receivable)->with('success', __('receivables.history_payment_saved'));
    }

    public function attachment(Request $request, AccountingReceivable $receivable, int $attachment, ManualReceivableService $service)
    {
        $service->authorize($request->user(), $receivable);
        $file = ($receivable->attachments ?? [])[$attachment] ?? null;
        abort_unless($file && Storage::disk('local')->exists($file['path']), 404);

        return Storage::disk('local')->download($file['path'], $file['name'], ['X-Content-Type-Options' => 'nosniff']);
    }

    public function pay(Request $request, AccountingReceivable $receivable, ManualReceivableService $service)
    {
        $actor = $request->user();
        abort_unless(app(AccountingAccess::class)->canManageReceivables($actor), 403);
        $service->authorize($actor, $receivable);
        $request->validate(['affects_accounting' => ['sometimes', 'required', 'boolean'], 'token' => ['required', 'uuid']]);
        $affectsAccounting = $request->boolean('affects_accounting', true);
        DB::transaction(function () use ($request, $receivable, $service, $actor, $affectsAccounting) {
            \App\Models\Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $opposite = $affectsAccounting ? $receivable->historicalPayments() : $receivable->payments();
            if ($opposite->where('token', (string) $request->input('token'))->exists()) {
                throw ValidationException::withMessages(['affects_accounting' => __('receivables.payment_mode_retry_changed')]);
            }
            if ($affectsAccounting) {
                $service->receive($actor, $receivable, $request->all());
            } else {
                app(\App\Services\Tenant\Accounting\HistoricalReceivablePaymentService::class)
                    ->record($actor, $receivable, $request->all());
            }
        });

        return redirect()->route('tenant.accounting.receivables.show', $receivable)
            ->with('success', __($affectsAccounting ? 'accounting.debtor_payment_saved' : 'receivables.history_payment_saved'));
    }
}
