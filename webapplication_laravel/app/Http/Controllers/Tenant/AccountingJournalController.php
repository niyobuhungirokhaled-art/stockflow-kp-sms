<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Exports\Tenant\AccountingJournalsExport;
use Maatwebsite\Excel\Facades\Excel;
use Illuminate\Database\Eloquent\Builder;
use App\Models\AccountingJournalEntry;
use App\Models\AccountingPeriod;
use App\Models\Branch;
use App\Models\Payment;
use App\Models\Purchase;
use App\Services\Tenant\Accounting\AccountingAccess;
use App\Services\Tenant\Accounting\AccountingJournalService;
use App\Services\Tenant\Accounting\ChartOfAccountsService;
use App\Services\Tenant\Accounting\ReceivablePaymentService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;
use Throwable;
use ZipArchive;

class AccountingJournalController extends Controller
{
    public function index(Request $request, AccountingAccess $access, AccountingJournalService $journals)
    {

        $businessId = (int) $request->user()->business_id;
        $entries = $this->entriesQuery($request)->paginate(15)->withQueryString();

        $openPeriods = AccountingPeriod::where('business_id', $businessId)
            ->where('status', 'open')
            ->whereHas('fiscalYear', fn ($q) => $q->where('status', 'open'))
            ->with('fiscalYear')
            ->orderByDesc('starts_on')
            ->get();

        $allPeriods = AccountingPeriod::where('business_id', $businessId)
            ->with('fiscalYear')
            ->orderByDesc('starts_on')
            ->get();

        $branches = Branch::where('business_id', $businessId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('tenant.accounting.journals.index', [
            'entries' => $entries,
            'openPeriods' => $openPeriods,
            'allPeriods' => $allPeriods,
            'branches' => $branches,
            'canManage' => $access->canManageJournals($request->user()),
            'canSync' => $access->canSyncOperations($request->user()),
        ]);
    }

    private function entriesQuery(Request $request): Builder
    {
        $businessId = (int) $request->user()->business_id;
        $type = $request->get('entry_type');
        $status = $request->get('status');
        $branchId = $request->get('branch_id');
        $periodId = $request->get('period_id');
        $q = trim((string) $request->get('q', ''));

        return AccountingJournalEntry::where('business_id', $businessId)
            ->with(['branch', 'period.fiscalYear', 'creator', 'lines.account'])
            ->withCount('lines')
            ->when($type, fn ($query) => $query->where('entry_type', $type))
            ->when($status, fn ($query) => $query->where('status', $status))
            ->when($branchId, fn ($query) => $query->where('branch_id', (int) $branchId), function ($query) use ($request) {
                if (! $request->user()->isBusinessOwner()) {
                    $query->whereIn('branch_id', $request->user()->assignedBranchIds());
                }
            })
            ->when($periodId, fn ($query) => $query->where('period_id', (int) $periodId))
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($sub) use ($q) {
                    $sub->where('entry_number', 'like', "%{$q}%")
                        ->orWhere('reference', 'like', "%{$q}%")
                        ->orWhere('description', 'like', "%{$q}%");
                });
            })
            ->orderByDesc('entry_date')
            ->orderByDesc('id');
    }

    public function exportPdf(Request $request)
    {
        $entries = $this->entriesQuery($request)->get();

        return Pdf::loadView('tenant.accounting.journals.export_pdf', [
            'entries' => $entries,
            'business' => $request->user()->business,
            'currency' => business_setting('currency', 'TZS'),
            'filters' => $request->only(['q', 'entry_type', 'status', 'branch_id', 'period_id']),
        ])->setPaper('a4', 'landscape')->download('journal-entries-'.now()->format('Y-m-d').'.pdf');
    }

    public function exportExcel(Request $request)
    {
        return Excel::download(new AccountingJournalsExport($this->entriesQuery($request)->get()),
            'journal-entries-'.now()->format('Y-m-d').'.xlsx');
    }

    public function exportZip(Request $request)
    {
        $archivePath = tempnam(sys_get_temp_dir(), 'stockflow-journals-');
        if ($archivePath === false) {
            throw new RuntimeException('Unable to create the journal archive.');
        }
        $directory = sys_get_temp_dir().'/stockflow-journal-pdfs-'.Str::uuid();
        $files = [];
        try {
            if (! mkdir($directory, 0700)) {
                throw new RuntimeException('Unable to prepare journal PDFs.');
            }
            $zip = new ZipArchive;
            if ($zip->open($archivePath, ZipArchive::OVERWRITE) !== true) {
                throw new RuntimeException('Unable to open the journal archive.');
            }
            try {
                $count = 0;
                // Ignore pagination and load small batches, while preserving every list filter.
                $entries = $this->entriesQuery($request)->with(['lines.account', 'reverser', 'reversedEntry'])
                    ->reorder()->lazyByIdDesc(50);
                foreach ($entries as $entry) {
                    $name = (preg_replace('/[^A-Za-z0-9_-]/', '_', $entry->entry_number) ?: 'journal').'-'.$entry->id.'.pdf';
                    $path = $directory.'/'.$name;
                    $files[] = $path;
                    $pdf = Pdf::loadView('tenant.accounting.journals.receipt', $this->receiptData($request, $entry, true, false))
                        ->setPaper('a4');
                    if (file_put_contents($path, $pdf->output()) === false || ! $zip->addFile($path, 'journals/'.$name)) {
                        throw new RuntimeException('Unable to add a journal PDF to the archive.');
                    }
                    unset($pdf);
                    $count++;
                }
                if (! $zip->addFromString('README.txt', __('accounting.journal_zip_readme')."\n\n".__('accounting.journal_zip_count', ['count' => $count])."\n")) {
                    throw new RuntimeException('Unable to add the journal archive summary.');
                }
            } finally {
                if (! $zip->close()) {
                    throw new RuntimeException('Unable to finish the journal archive.');
                }
            }

            clearstatcache(true, $archivePath);

            return response()->download($archivePath, 'journal-entries-'.now()->format('Y-m-d').'.zip', [
                'Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store',
            ])->setPrivate()->deleteFileAfterSend(true);
        } catch (Throwable $exception) {
            if (is_file($archivePath)) unlink($archivePath);
            throw $exception;
        } finally {
            foreach ($files as $path) {
                if (is_file($path)) unlink($path);
            }
            if (is_dir($directory)) rmdir($directory);
        }
    }

    public function create(Request $request, ChartOfAccountsService $chart, AccountingJournalService $journals)
    {
        $businessId = (int) $request->user()->business_id;
        $postingAccounts = $chart->accounts($businessId)
            ->where('is_group', false)
            ->where('is_active', true)
            ->values();

        $openPeriods = AccountingPeriod::where('business_id', $businessId)
            ->where('status', 'open')
            ->whereHas('fiscalYear', fn ($q) => $q->where('status', 'open'))
            ->with('fiscalYear')
            ->orderByDesc('starts_on')
            ->get();

        $branches = Branch::where('business_id', $businessId)
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        return view('tenant.accounting.journals.create', [
            'postingAccounts' => $postingAccounts,
            'receivableAccountIds' => app(ReceivablePaymentService::class)->receivableAccounts($businessId)->modelKeys(),
            'openPeriods' => $openPeriods,
            'branches' => $branches,
        ]);
    }

    public function receivablePayment(Request $request, ReceivablePaymentService $receivables)
    {
        return response()->json($receivables->details($request->user(), $request->all()));
    }

    public function store(Request $request, AccountingJournalService $journals)
    {
        $entry = $request->boolean('receivable_payment')
            ? app(ReceivablePaymentService::class)->receive($request->user(), $request->all())
            : $journals->create($request->user(), $request->all());

        return redirect()
            ->route('tenant.accounting.journals.show', $entry)
            ->with('success', __('accounting.journal_created', ['number' => $entry->entry_number]));
    }

    public function show(Request $request, AccountingJournalEntry $journalEntry, AccountingAccess $access)
    {
        abort_unless((int) $journalEntry->business_id === (int) $request->user()->business_id, 404);
        $journalEntry->load(['lines.account', 'branch', 'period.fiscalYear', 'creator', 'reverser', 'reversedEntry']);
        [$sourcePurchase, $sourcePayment] = $this->resolveSourceContext($journalEntry);

        return view('tenant.accounting.journals.show', [
            'entry' => $journalEntry,
            'sourcePurchase' => $sourcePurchase,
            'sourcePayment' => $sourcePayment,
            'canReverse' => $access->canReverseJournals($request->user())
                && ! str_starts_with((string) $journalEntry->sync_key, 'opening_balance:')
                && ! str_starts_with((string) $journalEntry->sync_key, 'manual-receivables:')
                && ! str_starts_with((string) $journalEntry->sync_key, 'loans:')
                && ! str_starts_with((string) $journalEntry->sync_key, 'payables:')
                && ! str_starts_with((string) $journalEntry->sync_key, 'sales:')
                && ! str_starts_with((string) $journalEntry->sync_key, 'inventory:opening:')
                && ! str_starts_with((string) $journalEntry->sync_key, 'sync:')
                && ! str_starts_with((string) $journalEntry->sync_key, 'sync-adjust:')
                && $journalEntry->status === 'posted'
                && $journalEntry->entry_type !== 'reversal',
        ]);
    }

    public function receipt(Request $request, AccountingJournalEntry $journalEntry)
    {
        abort_unless((int) $journalEntry->business_id === (int) $request->user()->business_id, 404);
        $data = $this->receiptData($request, $journalEntry, $request->boolean('download'),
            $request->boolean('print', true) && ! $request->boolean('download'));

        if ($request->boolean('download')) {
            return Pdf::loadView('tenant.accounting.journals.receipt', $data)
                ->setPaper('a4')
                ->download('receipt-'.$journalEntry->entry_number.'.pdf');
        }

        return view('tenant.accounting.journals.receipt', $data);
    }

    private function receiptData(Request $request, AccountingJournalEntry $entry, bool $isPdf, bool $autoPrint): array
    {
        $entry->loadMissing(['lines.account', 'branch', 'period.fiscalYear', 'creator', 'reverser', 'reversedEntry']);
        [$sourcePurchase, $sourcePayment] = $this->resolveSourceContext($entry);

        return [
            'entry' => $entry, 'business' => $request->user()->business,
            'sourcePurchase' => $sourcePurchase, 'sourcePayment' => $sourcePayment,
            'isPdf' => $isPdf, 'autoPrint' => $autoPrint,
        ];
    }

    /**
     * @return array{0: ?Purchase, 1: ?Payment}
     */
    private function resolveSourceContext(AccountingJournalEntry $journalEntry): array
    {
        $businessId = (int) $journalEntry->business_id;
        $branchRestricted = ! auth()->user()->isBusinessOwner();
        $syncKey = (string) $journalEntry->sync_key;
        $purchase = null;
        $payment = null;

        if (str_starts_with($syncKey, 'payables:payment:') && Schema::hasTable('payments')) {
            $paymentId = (int) substr($syncKey, strlen('payables:payment:'));
            $payment = Payment::where('business_id', $businessId)
                ->when($branchRestricted, fn ($query) => $query->where('branch_id', $journalEntry->branch_id))
                ->with(['receiver'])
                ->find($paymentId);

            if ($payment && Schema::hasTable('purchases')) {
                $purchase = Purchase::where('business_id', $businessId)
                    ->when($branchRestricted, fn ($query) => $query->where('branch_id', $journalEntry->branch_id))
                    ->with(['supplier', 'branch', 'items.product', 'creator'])
                    ->find($payment->payable_id);
            }
        } elseif (str_starts_with($syncKey, 'payables:purchase:') && Schema::hasTable('purchases')) {
            $purchaseId = (int) substr($syncKey, strlen('payables:purchase:'));
            $purchase = Purchase::where('business_id', $businessId)
                    ->when($branchRestricted, fn ($query) => $query->where('branch_id', $journalEntry->branch_id))
                ->with(['supplier', 'branch', 'items.product', 'creator'])
                ->find($purchaseId);
        } elseif ($journalEntry->reference && str_starts_with((string) $journalEntry->reference, 'PUR-') && Schema::hasTable('purchases')) {
            $purchase = Purchase::where('business_id', $businessId)
                    ->when($branchRestricted, fn ($query) => $query->where('branch_id', $journalEntry->branch_id))
                ->where('purchase_no', $journalEntry->reference)
                ->with(['supplier', 'branch', 'items.product', 'creator'])
                ->first();
        }

        return [$purchase, $payment];
    }

    public function reverse(Request $request, AccountingJournalEntry $journalEntry, AccountingJournalService $journals)
    {
        abort_unless((int) $journalEntry->business_id === (int) $request->user()->business_id, 404);
        $reversal = $journals->reverse($request->user(), $journalEntry->id, $request->all());

        return redirect()
            ->route('tenant.accounting.journals.show', $reversal)
            ->with('success', __('accounting.journal_reversed', ['number' => $reversal->entry_number]));
    }

    public function syncOperations(Request $request, AccountingJournalService $journals)
    {
        $summary = $journals->syncBranchOperations($request->user(), $request->all());

        return redirect()
            ->route('tenant.accounting.journals.index')
            ->with('success', __('accounting.operations_synced', ['count' => $summary['synced_entries']]));
    }
}
