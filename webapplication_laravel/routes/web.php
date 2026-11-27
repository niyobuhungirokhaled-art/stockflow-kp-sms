<?php

use App\Http\Controllers\Tenant\ReportController;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Tenant\PurchaseController;
use App\Http\Controllers\Tenant\SupplierController;
use App\Http\Controllers\Tenant\SaleController;

Route::get('/', [App\Http\Controllers\LandingController::class, 'index']);
Route::get('pricing', [App\Http\Controllers\LandingController::class, 'pricing'])->name('pricing');
Route::get('about', [App\Http\Controllers\LandingController::class, 'about'])->name('about');
Route::get('features', [App\Http\Controllers\LandingController::class, 'features'])->name('features');
Route::get('lang/{lang}', [App\Http\Controllers\LanguageController::class, 'switch'])->name('lang.switch');
Route::get('language/{lang}', [App\Http\Controllers\LanguageController::class, 'switch'])->name('language.switch');
Route::get('login', [App\Http\Controllers\AuthController::class, 'showLogin'])->name('login');
Route::get('contact', [App\Http\Controllers\ContactController::class, 'show'])->name('contact');
Route::get('privacy', function () {
    return view('privacy');
})->name('privacy');
Route::get('terms', function () {
    return view('terms');
})->name('terms');
Route::get('verify/{sale_id}', [App\Http\Controllers\VerifyReceiptController::class, 'show'])->name('verify.receipt');
Route::post('contact', [App\Http\Controllers\ContactController::class, 'store']);
Route::post('login', [App\Http\Controllers\AuthController::class, 'login']);
Route::post('logout', [App\Http\Controllers\AuthController::class, 'logout'])->name('logout');
Route::get('register', [App\Http\Controllers\Auth\RegistrationController::class, 'showRegistrationForm'])->name('register');
Route::post('register', [App\Http\Controllers\Auth\RegistrationController::class, 'register']);

Route::middleware('auth')->group(function () {
    Route::get('phone/verify', [App\Http\Controllers\Auth\PhoneVerificationController::class, 'notice'])->name('phone-verification.notice');
    Route::post('phone/verification-code', [App\Http\Controllers\Auth\PhoneVerificationController::class, 'send'])->middleware('throttle:6,1')->name('phone-verification.send');
    Route::post('phone/verify', [App\Http\Controllers\Auth\PhoneVerificationController::class, 'verify'])->middleware('throttle:15,1')->name('phone-verification.verify');
    Route::get('email/verify', function () {
        return request()->user()->hasVerifiedEmail() ? redirect()->route('dashboard') : view('auth.verify-email');
    })->name('verification.notice');
    Route::get('email/verify/{id}/{hash}', function (\Illuminate\Foundation\Auth\EmailVerificationRequest $request) {
        $request->fulfill();
        return redirect()->route('dashboard')->with('success', 'Your email has been verified.');
    })->middleware(['signed', 'throttle:6,1'])->name('verification.verify');
    Route::post('email/verification-notification', function (\Illuminate\Http\Request $request) {
        if ($request->user()->hasVerifiedEmail()) return redirect()->route('dashboard');
        try {
            $request->user()->sendEmailVerificationNotification();
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Verification email could not be sent', ['exception' => $e]);
            return back()->with('mail_error', true);
        }
        return back()->with('status', 'verification-link-sent');
    })->middleware('throttle:6,1')->name('verification.send');
});

// Password Recovery
Route::get('forgot-password', [App\Http\Controllers\Auth\PhonePasswordResetController::class, 'requestForm'])->name('password.request');
Route::post('forgot-password', [App\Http\Controllers\Auth\PhonePasswordResetController::class, 'send'])->middleware('throttle:6,1,password-otp-send:')->name('password.otp.send');
Route::get('forgot-password/verify', [App\Http\Controllers\Auth\PhonePasswordResetController::class, 'verifyForm'])->name('password.otp.verify');
Route::post('forgot-password/verify', [App\Http\Controllers\Auth\PhonePasswordResetController::class, 'verify'])->middleware('throttle:15,1,password-otp-verify:')->name('password.otp.check');
Route::get('forgot-password/new-password', [App\Http\Controllers\Auth\PhonePasswordResetController::class, 'resetForm'])->name('password.otp.reset');
Route::post('forgot-password/new-password', [App\Http\Controllers\Auth\PhonePasswordResetController::class, 'reset'])->middleware('throttle:10,1,password-otp-reset:')->name('password.otp.update');
Route::post('forgot-password/email', [App\Http\Controllers\Auth\ForgotPasswordController::class, 'sendResetLinkEmail'])->middleware('throttle:6,1')->name('password.email');
Route::get('reset-password/{token}', [App\Http\Controllers\Auth\ResetPasswordController::class, 'showResetForm'])->name('password.reset');
Route::post('reset-password', [App\Http\Controllers\Auth\ResetPasswordController::class, 'reset'])->name('password.update');

Route::middleware(['auth'])->group(function () {
    Route::get('dashboard', function () {
        return redirect()->to(\App\Support\DashboardDestination::url(auth()->user()));
    })->name('dashboard');
    Route::middleware(['subscription', 'ensure_branch', \App\Http\Middleware\EnforceProductSalesPermissions::class])->prefix('tenant')->name('tenant.')->group(function () {
        Route::get('/dashboard', [ReportController::class, 'dashboard'])->name('dashboard');

        Route::prefix('leads')->name('leads.')->group(function () {
            $c = \App\Http\Controllers\Tenant\SalesLeadController::class;
            Route::get('/', [$c, 'index'])->name('index');
            Route::get('/options', [$c, 'options'])->name('options');
            Route::get('/dashboard', [$c, 'dashboard'])->name('dashboard');
            Route::get('/follow-ups', [$c, 'followUps'])->name('follow-ups');
            Route::get('/create', [$c, 'create'])->name('create');
            Route::post('/', [$c, 'store'])->name('store');
            Route::get('/{lead}/edit', [$c, 'edit'])->whereNumber('lead')->name('edit');
            Route::get('/{lead}', [$c, 'show'])->whereNumber('lead')->name('show');
            Route::put('/{lead}', [$c, 'update'])->whereNumber('lead')->name('update');
            Route::delete('/{lead}', [$c, 'destroy'])->whereNumber('lead')->name('destroy');
            Route::get('/{lead}/activities', [$c, 'activities'])->whereNumber('lead')->name('activities');
            Route::post('/{lead}/activities', [$c, 'activity'])->whereNumber('lead')->name('activities.store');
            Route::post('/{lead}/follow-ups', [$c, 'schedule'])->whereNumber('lead')->name('follow-ups.store');
            Route::patch('/{lead}/follow-ups/{followUp}/complete', [$c, 'completeFollowUp'])->whereNumber('lead')->whereNumber('followUp')->name('follow-ups.complete');
            Route::patch('/{lead}/status', [$c, 'status'])->whereNumber('lead')->name('status');
            Route::post('/{lead}/convert', [$c, 'convert'])->whereNumber('lead')->name('convert');
        });
        Route::prefix('workspace-tasks')->name('workspace-tasks.')
            ->withoutMiddleware([\App\Http\Middleware\ManagerBranchAccess::class, \App\Http\Middleware\EnsureHasBranch::class])
            ->group(function () {
                $controller = \App\Http\Controllers\Tenant\WorkspaceTaskController::class;
                Route::get('/', [$controller, 'index'])->name('index');
                Route::get('/create', [$controller, 'create'])->name('create');
                Route::post('/', [$controller, 'store'])->name('store');
                Route::get('/{task}/edit', [$controller, 'edit'])->whereNumber('task')->name('edit');
                Route::get('/{task}', [$controller, 'show'])->whereNumber('task')->name('show');
                Route::put('/{task}', [$controller, 'update'])->whereNumber('task')->name('update');
                Route::patch('/{task}/status', [$controller, 'status'])->whereNumber('task')->name('status');
                Route::delete('/{task}', [$controller, 'destroy'])->whereNumber('task')->name('destroy');
            });
        Route::prefix('accounting/accounts')->name('accounting.accounts.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingAccountController::class;
                Route::get('/', [$controller, 'index'])->name('index');
                Route::post('/expense-categories', [$controller, 'expenseCategories'])->name('expense-categories');
                Route::match(['get', 'post'], '/initialize', [$controller, 'initialize'])->name('initialize');
                Route::get('/create', [$controller, 'create'])->name('create');
                Route::post('/', [$controller, 'store'])->name('store');
                Route::get('/{account}/edit', [$controller, 'edit'])->name('edit');
                Route::put('/{account}', [$controller, 'update'])->name('update');
                Route::delete('/{account}', [$controller, 'destroy'])->name('destroy');
            });
        Route::prefix('accounting/years')->name('accounting.years.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingCalendarController::class;
                Route::get('/', [$controller, 'index'])->name('index');
                Route::get('/create', [$controller, 'create'])->name('create');
                Route::post('/', [$controller, 'store'])->name('store');
                Route::get('/{fiscalYear}', [$controller, 'show'])->name('show');
                Route::post('/{fiscalYear}/close', [$controller, 'closeYear'])->name('close');
                Route::post('/{fiscalYear}/reopen', [$controller, 'reopenYear'])->name('reopen');
                Route::post('/{fiscalYear}/periods/{period}/close', [$controller, 'closePeriod'])->name('periods.close');
                Route::post('/{fiscalYear}/periods/{period}/reopen', [$controller, 'reopenPeriod'])->name('periods.reopen');
            });
        Route::prefix('accounting/opening-balances')->name('accounting.opening-balances.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingOpeningBalanceController::class;
                Route::get('/', [$controller, 'index'])->name('index');
                Route::post('/', [$controller, 'store'])->name('store');
            });
        Route::prefix('accounting/mappings')->name('accounting.mappings.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingMappingController::class;
                Route::get('/', [$controller, 'index'])->name('index');
                Route::post('/', [$controller, 'update'])->name('update');
            });
        Route::prefix('accounting/receivables')->name('accounting.receivables.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingReceivableController::class;
                Route::get('/', [$controller, 'index'])->name('index');
                Route::get('/create', [$controller, 'create'])->name('create');
                Route::post('/', [$controller, 'store'])->name('store');
                Route::get('/sales/{sale}/pdf', [$controller, 'salePdf'])->name('sales.pdf');
                Route::get('/sales/{sale}/payment', [$controller, 'salePayment'])->name('sales.payment');
                Route::post('/sales/{sale}/payment', [$controller, 'paySale'])->name('sales.pay');
                Route::get('/{receivable}/pdf', [$controller, 'pdf'])->name('pdf');
                Route::get('/{receivable}/attachments/{attachment}', [$controller, 'attachment'])->whereNumber('attachment')->name('attachment');
                Route::get('/{receivable}', [$controller, 'show'])->name('show');
                Route::post('/{receivable}/payments', [$controller, 'pay'])->name('pay');
                Route::post('/{receivable}/historical-payments', [$controller, 'historicalPayment'])->name('historical-payments.store');
            });
        Route::prefix('accounting/liabilities')->name('accounting.liabilities.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingLiabilityController::class;
                Route::get('/', [$controller, 'index'])->name('index');
                Route::get('/create', [$controller, 'create'])->name('create');
                Route::post('/', [$controller, 'store'])->name('store');
                Route::get('/{loan}', [$controller, 'show'])->name('show');
                Route::get('/{loan}/edit', [$controller, 'edit'])->name('edit');
                Route::patch('/{loan}', [$controller, 'update'])->name('update');
                Route::delete('/{loan}', [$controller, 'destroy'])->name('destroy');
                Route::post('/{loan}/payments', [$controller, 'pay'])->name('pay');
            });
        Route::prefix('accounting/journals')->name('accounting.journals.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingJournalController::class;
                Route::get('/', [$controller, 'index'])->name('index');
                Route::get('/create', [$controller, 'create'])->name('create');
                Route::get('/receivable-payment', [$controller, 'receivablePayment'])->name('receivable-payment');
                Route::get('/export/pdf', [$controller, 'exportPdf'])->name('export-pdf');
                Route::get('/export/excel', [$controller, 'exportExcel'])->name('export-excel');
                Route::get('/export/zip', [$controller, 'exportZip'])->name('export-zip');
                Route::post('/', [$controller, 'store'])->name('store');
                Route::post('/sync-operations', [$controller, 'syncOperations'])->name('sync-operations');
                Route::get('/{journalEntry}', [$controller, 'show'])->name('show');
                Route::get('/{journalEntry}/receipt', [$controller, 'receipt'])->name('receipt');
                Route::post('/{journalEntry}/reverse', [$controller, 'reverse'])->name('reverse');
            });
        Route::prefix('accounting/cash-bank')->name('accounting.cash-bank.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingCashBankController::class;
                Route::get('/mapping', [$controller, 'mapping'])->name('mapping');
                Route::post('/mapping', [$controller, 'saveMapping'])->name('mapping.save');
                Route::post('/mapping/branch-cash', [$controller, 'createBranchCash'])->name('mapping.cash');
                Route::get('/', [$controller, 'index'])->name('index');
                Route::get('/create', [$controller, 'create'])->name('create');
                Route::post('/', [$controller, 'store'])->name('store');
                Route::post('/transfer', [$controller, 'transfer'])->name('transfer');
                Route::post('/reconcile', [$controller, 'reconcile'])->name('reconcile');
                Route::get('/initial-balance', [\App\Http\Controllers\Tenant\InitialCashBalanceController::class, 'index'])->name('initial-balance.index');
                Route::post('/initial-balance', [\App\Http\Controllers\Tenant\InitialCashBalanceController::class, 'store'])->name('initial-balance.store');
                Route::post('/branch-cash', [$controller, 'createBranchCash'])->name('branch-cash.store');
                Route::get('/{cashBankAccount}/edit', [$controller, 'edit'])->name('edit');
                Route::put('/{cashBankAccount}', [$controller, 'update'])->name('update');
            });
        Route::prefix('accounting/ledger')->name('accounting.ledger.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingStatementController::class;
                Route::get('/bank-statement', [$controller, 'ledger'])->name('bank-statement');
                Route::get('/', [$controller, 'ledger'])->name('index');
                Route::get('/excel', [$controller, 'ledgerExcel'])->name('excel');
                Route::delete('/transactions/{journalEntry}', [$controller, 'destroyTransaction'])->name('transactions.destroy');
            });
        Route::prefix('accounting/payables')->name('accounting.payables.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingPayableController::class;
                Route::get('/', [$controller, 'index'])->name('index');
                Route::post('/voucher', [$controller, 'storeVoucher'])->name('voucher.store');
                Route::get('/{purchase}/voucher', [$controller, 'voucher'])->name('voucher');
                Route::post('/{purchase}/activate', [$controller, 'activate'])->name('activate');
                Route::post('/{purchase}/return-for-correction', [$controller, 'returnForCorrection'])->name('return-for-correction');
                Route::post('/{purchase}/pay', [$controller, 'pay'])->name('pay');
                Route::delete('/{purchase}', [$controller, 'destroy'])->name('destroy');
                Route::post('/{purchase}/payments/{payment}/reverse', [$controller, 'reversePayment'])->name('payments.reverse');
                Route::get('/{purchase}/payments/{payment}/funding', [$controller, 'funding'])->name('funding');
                Route::post('/{purchase}/payments/{payment}/funding', [$controller, 'classifyFunding'])->name('funding.store');
            });
        Route::prefix('accounting/payroll')->name('accounting.payroll.')->group(function () {
            $controller = \App\Http\Controllers\Tenant\AccountingPayrollController::class;
            Route::get('/download-zip', [$controller, 'index'])->name('download-zip');
            Route::get('/', [$controller, 'index'])->name('index');
            Route::get('/{payrollRun}', [$controller, 'show'])->name('show');
            Route::post('/{payrollRun}/approve', [$controller, 'approve'])->name('approve');
            Route::post('/{payrollRun}/reject', [$controller, 'reject'])->name('reject');
            Route::post('/{payrollRun}/disburse-all', [$controller, 'disburseAll'])->name('disburse-all');
        });
        Route::prefix('accounting/statements')->name('accounting.statements.')
            ->middleware([\App\Http\Middleware\EnsureAccountingAccess::class, \App\Http\Middleware\EnsureAccountingBranchAccess::class])->group(function () {
                $controller = \App\Http\Controllers\Tenant\AccountingStatementController::class;
                Route::get('/', [$controller, 'statements'])->name('index');
                Route::get('/pdf', [$controller, 'statementsPdf'])->name('pdf');
                Route::get('/trial-balance', [$controller, 'trialBalance'])->name('trial-balance');
                Route::get('/trial-balance/pdf', [$controller, 'trialBalancePdf'])->name('trial-balance.pdf');
                Route::get('/inventory-reconciliation', [\App\Http\Controllers\Tenant\AccountingInventoryReconciliationController::class, 'index'])->name('inventory-reconciliation.index');
                Route::post('/inventory-reconciliation', [\App\Http\Controllers\Tenant\AccountingInventoryReconciliationController::class, 'store'])->name('inventory-reconciliation.store');
            });
        Route::get('/dashboard/consolidated', [ReportController::class, 'consolidatedDashboard'])->name('dashboard.consolidated');
        Route::prefix('branches')->name('branches.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Tenant\BranchController::class, 'index'])->name('index');
            Route::get('/switch/{branch}', [\App\Http\Controllers\Tenant\BranchController::class, 'switchBranch'])->name('switch');
            Route::get('/create', [\App\Http\Controllers\Tenant\BranchController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Tenant\BranchController::class, 'store'])->name('store');
            Route::get('/{branch}/edit', [\App\Http\Controllers\Tenant\BranchController::class, 'edit'])->name('edit');
            Route::put('/{branch}', [\App\Http\Controllers\Tenant\BranchController::class, 'update'])->name('update');
            Route::delete('/{branch}', [\App\Http\Controllers\Tenant\BranchController::class, 'destroy'])->name('destroy');
        });
        Route::get('/inventory', [\App\Http\Controllers\Tenant\InventoryController::class, 'index'])->name('inventory.index');
        Route::prefix('inventory/bulk-images')->name('inventory.bulk-images.')->controller(\App\Http\Controllers\Tenant\BulkProductImageController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
            Route::get('/{token}', 'show')->name('show');
            Route::post('/{token}/confirm', 'confirm')->name('confirm');
            Route::get('/{token}/image/{item}', 'image')->name('image');
            Route::get('/{token}/report', 'report')->name('report');
        });
        Route::prefix('bg-remover')->name('bg-remover.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Tenant\BgRemoverController::class, 'index'])->name('index');
            Route::post('/upload', [\App\Http\Controllers\Tenant\BgRemoverController::class, 'upload'])
                ->middleware('throttle:20,1')
                ->name('upload');
            Route::get('/products/search', [\App\Http\Controllers\Tenant\BgRemoverController::class, 'searchProducts'])->name('products.search');
            Route::get('/jobs/{uuid}/status', [\App\Http\Controllers\Tenant\BgRemoverController::class, 'status'])->name('status');
            Route::post('/jobs/{uuid}/save-edit', [\App\Http\Controllers\Tenant\BgRemoverController::class, 'saveEdit'])->name('save-edit');
            Route::post('/jobs/{uuid}/reprocess', [\App\Http\Controllers\Tenant\BgRemoverController::class, 'reprocess'])->name('reprocess');
            Route::post('/jobs/{uuid}/link-product', [\App\Http\Controllers\Tenant\BgRemoverController::class, 'linkProduct'])->name('link-product');
            Route::get('/jobs/{uuid}/preview/{variant}', [\App\Http\Controllers\Tenant\BgRemoverController::class, 'preview'])->name('preview');
            Route::get('/jobs/{uuid}/download/{variant}', [\App\Http\Controllers\Tenant\BgRemoverController::class, 'download'])->name('download');

            Route::get('/plans', [\App\Http\Controllers\Tenant\BgRemoverBillingController::class, 'plans'])->name('plans');
            Route::get('/plans/{plan:slug}/checkout', [\App\Http\Controllers\Tenant\BgRemoverBillingController::class, 'checkout'])->name('checkout');
            Route::post('/plans/{plan:slug}/pay', [\App\Http\Controllers\Tenant\BgRemoverBillingController::class, 'pay'])
                ->middleware('throttle:5,1')
                ->name('pay');
        });
        Route::post('/inventory/mark-selected-correct', [\App\Http\Controllers\Tenant\InventoryController::class, 'markSelectedCorrect'])->name('inventory.mark-selected-correct');
        Route::post('/inventory/{product}/quick-update-price', [\App\Http\Controllers\Tenant\InventoryController::class, 'quickUpdatePrice'])->name('inventory.quick-update-price');
        Route::post('/inventory/{product}/quick-update-barcode', [\App\Http\Controllers\Tenant\InventoryController::class, 'quickUpdateBarcode'])->name('inventory.quick-update-barcode');
        Route::post('/inventory/{product}/stock-status', [\App\Http\Controllers\Tenant\InventoryController::class, 'updateStockStatus'])->name('inventory.stock-status');
        Route::match(['post', 'delete'], '/inventory/bulk-delete', [\App\Http\Controllers\Tenant\InventoryController::class, 'bulkDelete'])->name('inventory.bulk-delete');
        Route::delete('/inventory/delete-all', [\App\Http\Controllers\Tenant\InventoryController::class, 'deleteAll'])->name('inventory.delete-all');
        Route::get('/inventory/download-template', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'downloadTemplate'])->name('inventory.download-template');
        Route::get('/inventory/download-products-template', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'downloadProductsForUpdate'])->name('inventory.download-products-template');
        Route::get('/inventory/download-correct-products', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'downloadCorrectProducts'])->name('inventory.download-correct-products');
        Route::get('/inventory/download-incorrect-products', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'downloadIncorrectProducts'])->name('inventory.download-incorrect-products');
        Route::get('/inventory/import', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'show'])->name('inventory.import-view');
        Route::get('/inventory/import/progress', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'progress'])->name('inventory.import-progress');
        Route::post('/inventory/import', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'import'])->name('inventory.import');
        Route::post('/inventory/update-from-excel', [\App\Http\Controllers\Tenant\InventoryImportController::class, 'updateFromExcel'])->name('inventory.update-from-excel');
        Route::get('/inventory/{product}/history', [\App\Http\Controllers\Tenant\InventoryController::class, 'history'])->name('inventory.history');
        Route::post('/inventory/{product}/reconcile', [\App\Http\Controllers\Tenant\InventoryController::class, 'reconcileStock'])->name('inventory.reconcile');
        Route::get('/inventory/{product}/edit-description', [\App\Http\Controllers\Tenant\InventoryController::class, 'editDescription'])->name('inventory.edit-description');
        Route::post('/inventory/{product}/description', [\App\Http\Controllers\Tenant\InventoryController::class, 'updateDescription'])->name('inventory.update-description');

        // Stock Transfers
        Route::get('/stock-transfers', [\App\Http\Controllers\Tenant\StockTransferController::class, 'index'])->name('stock-transfers.index');
        Route::get('/stock-transfers/create', [\App\Http\Controllers\Tenant\StockTransferController::class, 'create'])->name('stock-transfers.create');
        Route::post('/stock-transfers', [\App\Http\Controllers\Tenant\StockTransferController::class, 'store'])->name('stock-transfers.store');
        Route::get('/stock-transfers/{transfer}', [\App\Http\Controllers\Tenant\StockTransferController::class, 'show'])->name('stock-transfers.show');
        Route::post('/stock-transfers/{transfer}/receive', [\App\Http\Controllers\Tenant\StockTransferController::class, 'receive'])->name('stock-transfers.receive');
        Route::post('/stock-transfers/{transfer}/cancel', [\App\Http\Controllers\Tenant\StockTransferController::class, 'cancel'])->name('stock-transfers.cancel');
        Route::get('/stock-transfers/{transfer}/pdf', [\App\Http\Controllers\Tenant\StockTransferController::class, 'downloadPdf'])->name('stock-transfers.pdf');
        Route::post('/products/quick-store', [\App\Http\Controllers\Tenant\ProductController::class, 'quickStore'])->name('products.quick-store');
        Route::get('/products/{product}/serial-setup', [\App\Http\Controllers\Tenant\ProductSerialController::class, 'setup'])->name('products.serial-setup');
        Route::post('/products/{product}/serial-setup', [\App\Http\Controllers\Tenant\ProductSerialController::class, 'storeSetup'])->name('products.serial-setup.store');
        Route::put('/purchases/{purchase}/devices/{serial}/identifiers', [\App\Http\Controllers\Tenant\ProductSerialController::class, 'updatePurchaseDevice'])->name('purchases.devices.identifiers.update');
        Route::get('/products/{product}/serials', [\App\Http\Controllers\Tenant\ProductSerialController::class, 'index'])->name('products.serials');
        Route::post('/products/{product}/serials/record', [\App\Http\Controllers\Tenant\ProductSerialController::class, 'recordSerial'])->name('products.serials.record');
        Route::resource('products', \App\Http\Controllers\Tenant\ProductController::class);
        Route::get('/food', [\App\Http\Controllers\Tenant\FoodController::class, 'index'])->name('food.index');
        Route::get('/food/create', [\App\Http\Controllers\Tenant\FoodController::class, 'create'])->name('food.create');
        Route::get('/food/{product}/edit', [\App\Http\Controllers\Tenant\FoodController::class, 'edit'])->name('food.edit');
        Route::get('/categories-units', [\App\Http\Controllers\Tenant\CategoryUnitController::class, 'index'])->name('categories_units.index');
        Route::get('/categories-units/export-excel', [\App\Http\Controllers\Tenant\CategoryUnitController::class, 'exportExcel'])->name('categories_units.export-excel');
        Route::post('/categories', [\App\Http\Controllers\Tenant\CategoryUnitController::class, 'storeCategory'])->name('categories.store');
        Route::put('/categories/{category}', [\App\Http\Controllers\Tenant\CategoryUnitController::class, 'updateCategory'])->name('categories.update');
        Route::delete('/categories/{category}', [\App\Http\Controllers\Tenant\CategoryUnitController::class, 'destroyCategory'])->name('categories.destroy');
        Route::post('/units', [\App\Http\Controllers\Tenant\CategoryUnitController::class, 'storeUnit'])->name('units.store');
        Route::put('/units/{unit}', [\App\Http\Controllers\Tenant\CategoryUnitController::class, 'updateUnit'])->name('units.update');
        Route::delete('/units/{unit}', [\App\Http\Controllers\Tenant\CategoryUnitController::class, 'destroyUnit'])->name('units.destroy');
        Route::post('/categories/import', [\App\Http\Controllers\Tenant\CategoryUnitController::class, 'importCategories'])->name('categories.import');
        Route::post('/units/import', [\App\Http\Controllers\Tenant\CategoryUnitController::class, 'importUnits'])->name('units.import');
        Route::get('/purchases/usage-guide/pdf', [PurchaseController::class, 'usageGuidePdf'])->name('purchases.usage-guide.pdf');
        Route::get('/purchases/batch-prices/pdf', [\App\Http\Controllers\Tenant\BatchPriceController::class, 'pdf'])->name('purchases.batch-prices.pdf');
        Route::get('/purchases/batch-prices', [\App\Http\Controllers\Tenant\BatchPriceController::class, 'index'])->name('purchases.batch-prices.index');
        Route::patch('/purchases/batch-prices/{batch}/stock/{adjustment}/reason', [\App\Http\Controllers\Tenant\BatchPriceController::class, 'updateStockReason'])->name('purchases.batch-prices.stock-reason');
        Route::patch('/purchases/batch-prices/{batch}/stock', [\App\Http\Controllers\Tenant\BatchPriceController::class, 'updateStock'])->name('purchases.batch-prices.stock');
        Route::patch('/purchases/batch-prices/{batch}', [\App\Http\Controllers\Tenant\BatchPriceController::class, 'update'])->name('purchases.batch-prices.update');
        Route::get('/purchases/inventory-history', [PurchaseController::class, 'inventoryHistory'])->name('purchases.inventory_history');
        Route::get('/purchases/{purchase}/pdf', [PurchaseController::class, 'pdf'])->name('purchases.pdf');
        Route::get('/purchases/{purchase}/payments/create', [PurchaseController::class, 'createPayment'])->name('purchases.payments.create');
        Route::post('/purchases/{purchase}/payments', [PurchaseController::class, 'addPayment'])->name('purchases.payments.store');
        Route::delete('/purchases/delete-all', [PurchaseController::class, 'deleteAll'])->name('purchases.delete-all');
        Route::resource('purchases', PurchaseController::class);
        Route::post('/purchases/{purchase}/activate', [PurchaseController::class, 'activate'])->name('purchases.activate');
        Route::get('/suppliers/{supplier}/products', [SupplierController::class, 'products'])->name('suppliers.products');
        Route::resource('suppliers', SupplierController::class);
        Route::get('/sales/{sale}/payments/create', [SaleController::class, 'createPayment'])->name('sales.payments.create');
        Route::post('/sales/{sale}/payments', [SaleController::class, 'addPayment'])->name('sales.payments.store');
        Route::post('/sales/{sale}/returns', [SaleController::class, 'returnItems'])->name('sales.returns.store');
        Route::get('/sales/{sale}/print', [SaleController::class, 'print'])->name('sales.print');

        // Sales Import Routes
        Route::get('/sales/import', [\App\Http\Controllers\Tenant\SaleImportController::class, 'show'])->name('sales.import-view');
        Route::get('/sales/import/previews/{token}', [\App\Http\Controllers\Tenant\SaleImportController::class, 'preview'])->name('sales.import.preview');
        Route::post('/sales/import/previews/{token}/confirm', [\App\Http\Controllers\Tenant\SaleImportController::class, 'confirm'])->name('sales.import.confirm');
        Route::post('/sales/import', [\App\Http\Controllers\Tenant\SaleImportController::class, 'import'])->name('sales.import');
        Route::get('/sales/download-template', [\App\Http\Controllers\Tenant\SaleImportController::class, 'downloadTemplate'])->name('sales.download-template');
        Route::delete('/sales/bulk-delete', [SaleController::class, 'bulkDestroy'])->name('sales.bulk-delete');
        Route::post('/sales/{sale}/convert-proforma', [SaleController::class, 'convertProforma'])->name('sales.convert-proforma');
        Route::get('/sales/catalog/products', [SaleController::class, 'catalogProducts'])->name('sales.catalog.products');
        Route::get('/sales/catalog/customers', [SaleController::class, 'searchCustomers'])->name('sales.catalog.customers');
        Route::get('/sales/due', [SaleController::class, 'due'])->name('sales.due');
        Route::resource('sales', SaleController::class);
        Route::get('customers/{customer}/due-invoice', \App\Http\Controllers\Tenant\CustomerDueInvoiceController::class)->name('customers.due-invoice');
        Route::get('customers/{customer}/due-sales', \App\Http\Controllers\Tenant\CustomerDueInvoiceController::class)->name('customers.due-sales');
        Route::get('customers/{customer}/message', [\App\Http\Controllers\Tenant\CustomerMessageController::class, 'create'])->name('customers.message.create');
        Route::post('customers/{customer}/message', [\App\Http\Controllers\Tenant\CustomerMessageController::class, 'store'])->middleware('throttle:10,1')->name('customers.message.store');
        Route::resource('customers', \App\Http\Controllers\Tenant\CustomerController::class);
        Route::delete('/expenses/bulk-delete', [\App\Http\Controllers\Tenant\ExpenseController::class, 'bulkDestroy'])->name('expenses.bulk-delete');
        Route::post('/expenses/{expense}/reverse-journal', [\App\Http\Controllers\Tenant\ExpenseController::class, 'reverseJournal'])->name('expenses.reverse-journal');
        Route::get('/expenses/prepaid-preview', [\App\Http\Controllers\Tenant\ExpenseController::class, 'prepaidPreview'])->name('expenses.prepaid-preview');
        Route::post('/expenses/{expense}/payments', [\App\Http\Controllers\Tenant\ExpenseController::class, 'pay'])->name('expenses.payments.store');
        Route::resource('expenses', \App\Http\Controllers\Tenant\ExpenseController::class);
        Route::get('hr/users', [\App\Http\Controllers\Tenant\HrUserController::class, 'index'])->name('hr.users.index');
        Route::get('hr/users/{user}', [\App\Http\Controllers\Tenant\HrUserController::class, 'show'])->whereNumber('user')->name('hr.users.show');
        Route::prefix('hr/salaries')->name('hr.salaries.')->group(function () {
            $controller = \App\Http\Controllers\Tenant\Hr\EmployeeSalaryController::class;
            $typeController = \App\Http\Controllers\Tenant\Hr\SalaryTypeController::class;
            Route::get('/', [$controller, 'index'])->name('index');
            Route::get('/types', [$typeController, 'index'])->name('types.index');
            Route::post('/types', [$typeController, 'store'])->name('types.store');
            Route::put('/types/{salaryType}', [$typeController, 'update'])->name('types.update');
            Route::delete('/types/{salaryType}', [$typeController, 'destroy'])->name('types.destroy');
            Route::get('/employees/{employee}/types', [$controller, 'typesForEmployee'])->name('types.for-employee');
            Route::get('/create', [$controller, 'create'])->name('create');
            Route::post('/', [$controller, 'store'])->name('store');
            Route::get('/employees/{employee}/history', [$controller, 'history'])->name('history');
            Route::get('/{salary}/edit', [$controller, 'edit'])->name('edit');
            Route::put('/{salary}', [$controller, 'update'])->name('update');
            Route::get('/{salary}', [$controller, 'show'])->name('show');
        });
        Route::prefix('hr/loans')->name('hr.loans.')->group(function () {
            $controller = \App\Http\Controllers\Tenant\Hr\EmployeeLoanController::class;
            Route::get('/', [$controller, 'index'])->name('index');
            Route::get('/create', [$controller, 'create'])->name('create');
            Route::post('/', [$controller, 'store'])->name('store');
            Route::get('/{employeeLoan}', [$controller, 'show'])->name('show');
        });
        Route::prefix('accounting/employee-loans')->name('accounting.employee-loans.')->group(function () {
            $controller = \App\Http\Controllers\Tenant\Hr\EmployeeLoanController::class;
            Route::post('/permissions', [$controller, 'updatePermissions'])->name('permissions.update');
            Route::get('/', [$controller, 'index'])->name('index');
            Route::get('/{employeeLoan}', [$controller, 'show'])->name('show');
            Route::post('/{employeeLoan}/disburse', [$controller, 'disburse'])->name('disburse');
            Route::post('/{employeeLoan}/interest', [$controller, 'updateInterest'])->name('interest.update');
            Route::post('/{employeeLoan}/reject', [$controller, 'reject'])->name('reject');
            Route::post('/{employeeLoan}/repayments', [$controller, 'repay'])->name('repayments.store');
        });
        Route::prefix('hr/payroll')->name('hr.payroll.')->group(function () {
            $runs = \App\Http\Controllers\Tenant\Hr\PayrollRunController::class;
            $periods = \App\Http\Controllers\Tenant\Hr\PayrollPeriodController::class;
            Route::get('/', [$runs, 'index'])->name('index');
            Route::get('/summary', [$runs, 'index'])->name('summary');
            Route::get('/balances', \App\Http\Controllers\Tenant\Hr\PayrollBalanceReportController::class)->name('balances');
            Route::get('/create', [$runs, 'create'])->name('create');
            Route::post('/', [$runs, 'store'])->name('store');
            Route::post('/permissions', [$runs, 'updatePermissions'])->name('permissions.update');
            Route::post('/periods', [$periods, 'store'])->name('periods.store');
            Route::post('/periods/{period}/close', [$periods, 'close'])->name('periods.close');
            Route::get('/items/{payrollItem}/payslip', [\App\Http\Controllers\Tenant\Hr\PayrollPayslipController::class, 'show'])->name('payslips.show');
            Route::post('/{payrollRun}/calculate', [$runs, 'calculate'])->name('calculate');
            Route::put('/{payrollRun}/accounting-account', [$runs, 'updateExpenseAccount'])->name('accounting-account.update');
            Route::post('/{payrollRun}/submit', [$runs, 'submitForApproval'])->name('submit');
            Route::post('/{payrollRun}/approve', [$runs, 'approve'])->name('approve');
            Route::post('/{payrollRun}/reject', [$runs, 'reject'])->name('reject');
            Route::post('/{payrollRun}/cancel', [$runs, 'cancel'])->name('cancel');
            Route::post('/{payrollRun}/reverse-and-replace', [$runs, 'reverseAndReplace'])->name('reverse-and-replace');
            Route::post('/{payrollRun}/items/{payrollItem}/payments', [\App\Http\Controllers\Tenant\Hr\PayrollPaymentController::class, 'store'])->name('payments.store');
            Route::put('/{payrollRun}/items/{payrollItem}/payment-plan', [$runs, 'planPayment'])->name('items.payment-plan');
            Route::put('/{payrollRun}/items/{payrollItem}', [$runs, 'updateItem'])->name('items.update');
            Route::delete('/{payrollRun}/items/{payrollItem}', [$runs, 'destroyItem'])->name('items.destroy');
            Route::put('/{payrollRun}', [$runs, 'update'])->name('update');
            Route::delete('/{payrollRun}', [$runs, 'destroy'])->name('destroy');
            Route::get('/{payrollRun}', [$runs, 'show'])->name('show');
        });
        Route::resource('staff', \App\Http\Controllers\Tenant\StaffController::class);
        Route::get('bar-orders', [\App\Http\Controllers\Tenant\OrderController::class, 'barOrders'])->name('bar-orders.index');
        Route::get('orders/unread-count', [\App\Http\Controllers\Tenant\OrderController::class, 'unreadCount'])->name('orders.unread-count');
        Route::get('orders/{order}/invoice', [\App\Http\Controllers\Tenant\OrderController::class, 'generateInvoice'])->name('orders.invoice');
        Route::resource('orders', \App\Http\Controllers\Tenant\OrderController::class)->only(['index', 'update']);

        // Storefront Contact Messages
        Route::get('storefront-messages', [\App\Http\Controllers\Tenant\StorefrontMessageController::class, 'index'])->name('storefront-messages.index');
        Route::post('storefront-messages/{storefrontMessage}/mark-read', [\App\Http\Controllers\Tenant\StorefrontMessageController::class, 'markAsRead'])->name('storefront-messages.mark-read');
        Route::delete('storefront-messages/{storefrontMessage}', [\App\Http\Controllers\Tenant\StorefrontMessageController::class, 'destroy'])->name('storefront-messages.destroy');
        
        Route::get('services/export/excel', [\App\Http\Controllers\Tenant\ServiceController::class, 'exportExcel'])->name('services.export.excel');
        Route::get('services/export/pdf', [\App\Http\Controllers\Tenant\ServiceController::class, 'exportPdf'])->name('services.export.pdf');
        Route::get('services/import/template', [\App\Http\Controllers\Tenant\ServiceController::class, 'downloadTemplate'])->name('services.import.template');
        Route::post('services/import', [\App\Http\Controllers\Tenant\ServiceController::class, 'importExcel'])->name('services.import');
        Route::post('services/{service}/toggle-online', [\App\Http\Controllers\Tenant\ServiceController::class, 'toggleOnlineVisibility'])->name('services.toggle_online');
        Route::delete('services/image/{image}', [\App\Http\Controllers\Tenant\ServiceController::class, 'deleteImage'])->name('services.image.delete');
        Route::resource('services', \App\Http\Controllers\Tenant\ServiceController::class);
        Route::resource('service-categories', \App\Http\Controllers\Tenant\ServiceCategoryController::class);
        Route::post('service-requests/{service_request}/unlock', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'unlock'])->name('service-requests.unlock');
        Route::get('service-requests/{service_request}/dispatch-data', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'getDispatchData'])->name('service-requests.dispatch-data');
        Route::get('service-requests/{service_request}/dispatch', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'showDispatchForm'])->name('service-requests.dispatch-form');
        Route::post('service-requests/{service_request}/dispatch', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'dispatch'])->name('service-requests.dispatch');
        Route::get('service-requests/{service_request}/invoice', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'generateInvoice'])->name('service-requests.invoice');
        Route::get('service-requests/{service_request}/payment', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'showPaymentForm'])->name('service-requests.payment-form');
        Route::post('service-requests/{service_request}/payment', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'recordPayment'])->name('service-requests.payment');
        Route::post('service-requests/{service_request}/status', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'updateStatus'])->name('service-requests.status-update');
        Route::post('service-requests/{service_request}/update-status', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'updateStatus'])->name('service-requests.status');
        Route::post('service-requests/{service_request}/labour-payments', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'recordLabourPayment'])->name('service-requests.labour-payments.store');
        Route::patch('service-requests/{service_request}/materials/{material}', [\App\Http\Controllers\Tenant\ServiceRequestController::class, 'updateMaterial'])->whereNumber('material')->name('service-requests.materials.update');
        Route::resource('service-requests', \App\Http\Controllers\Tenant\ServiceRequestController::class);

        // Food Orders Routes
        Route::post('hotel/food-orders/{food_order}/status', [\App\Http\Controllers\Tenant\FoodOrderController::class, 'updateStatus'])->name('hotel.food-orders.status');
        Route::post('hotel/food-orders/{food_order}/charge-folio', [\App\Http\Controllers\Tenant\FoodOrderController::class, 'chargeFolio'])->name('hotel.food-orders.charge-folio');
        Route::resource('hotel/food-orders', \App\Http\Controllers\Tenant\FoodOrderController::class, ['names' => 'hotel.food-orders']);
        Route::get('branch-tools/cost-analysis', [\App\Http\Controllers\Tenant\BranchToolController::class, 'costAnalysis'])->name('branch-tools.cost-analysis');
        Route::get('branch-tools/conditions', [\App\Http\Controllers\Tenant\BranchToolController::class, 'conditions'])->name('branch-tools.conditions');
        Route::get('branch-tools/conditions/export/excel', [\App\Http\Controllers\Tenant\BranchToolController::class, 'exportConditionsExcel'])->name('branch-tools.conditions.export.excel');
        Route::get('branch-tools/conditions/export/pdf', [\App\Http\Controllers\Tenant\BranchToolController::class, 'exportConditionsPdf'])->name('branch-tools.conditions.export.pdf');
        Route::post('branch-tools/{branch_tool}/update-condition', [\App\Http\Controllers\Tenant\BranchToolController::class, 'updateCondition'])->name('branch-tools.update-condition');
        Route::get('branch-tools/export/excel', [\App\Http\Controllers\Tenant\BranchToolController::class, 'exportExcel'])->name('branch-tools.export.excel');
        Route::get('branch-tools/export/pdf', [\App\Http\Controllers\Tenant\BranchToolController::class, 'exportPdf'])->name('branch-tools.export.pdf');
        Route::get('branch-tools/import/template', [\App\Http\Controllers\Tenant\BranchToolController::class, 'downloadTemplate'])->name('branch-tools.import.template');
        Route::post('branch-tools/import', [\App\Http\Controllers\Tenant\BranchToolController::class, 'importExcel'])->name('branch-tools.import');
        Route::resource('branch-tools', \App\Http\Controllers\Tenant\BranchToolController::class);
        Route::prefix('reports')->name('reports.')->middleware(\App\Http\Middleware\EnforceReportPermissions::class)->group(function () {
            Route::get('/service-module', [\App\Http\Controllers\Tenant\ServiceModuleReportController::class, 'index'])->name('service-module');
            Route::get('/', [ReportController::class, 'index'])->name('index');
            Route::get('/sales', [ReportController::class, 'salesReport'])->name('sales');
            Route::get('/sales/export-pdf', [ReportController::class, 'salesExportPdf'])->name('sales.export-pdf');
            Route::get('/purchases', [ReportController::class, 'purchasesReport'])->name('purchases');
            Route::get('/hotel', [ReportController::class, 'hotelReport'])->name('hotel');
            Route::get('/hotel/export-pdf', [ReportController::class, 'hotelExportPdf'])->name('hotel.export-pdf');
            Route::get('/profit', [ReportController::class, 'profit'])->name('profit');
            Route::get('/profit-loss', [ReportController::class, 'profit'])->name('profit-loss');
            Route::get('/profit/export-excel', [ReportController::class, 'profitExportExcel'])->name('profit.export-excel');
            Route::get('/profit/export-pdf', [ReportController::class, 'profitExportPdf'])->name('profit.export-pdf');
            Route::get('/profit/breakdown-pdf', [ReportController::class, 'profitBreakdownPdf'])->name('profit.breakdown-pdf');
            Route::get('/inventory', [ReportController::class, 'inventory'])->name('inventory');
            Route::get('/inventory/export-excel', [ReportController::class, 'inventoryExportExcel'])->name('inventory.export-excel');
            Route::get('/inventory/export-pdf', [ReportController::class, 'inventoryExportPdf'])->name('inventory.export-pdf');
            Route::get('/returns', [ReportController::class, 'salesReturns'])->name('returns');
            Route::get('/expenses', [ReportController::class, 'expenses'])->name('expenses');
            Route::get('/expense-analysis', [\App\Http\Controllers\Tenant\ExpenseAnalysisController::class, 'index'])->name('expense-analysis');
            Route::get('/services', [ReportController::class, 'services'])->name('services');
            Route::get('/service-costs', [ReportController::class, 'serviceCosts'])->name('service-costs');
            Route::get('/services/export-excel', [ReportController::class, 'servicesExportExcel'])->name('services.export-excel');
            Route::get('/services/export-pdf', [ReportController::class, 'servicesExportPdf'])->name('services.export-pdf');
            Route::get('/adjustments', [ReportController::class, 'adjustments'])->name('adjustments');
            Route::get('/consolidated', [ReportController::class, 'consolidated'])->name('consolidated');
            Route::get('/consolidated/export-pdf', [ReportController::class, 'consolidatedExportPdf'])->name('consolidated.export-pdf');
            Route::get('/consolidated/export-excel', [ReportController::class, 'consolidatedExportExcel'])->name('consolidated.export-excel');
        });

        // Table Management
        Route::get('/tables', [\App\Http\Controllers\Tenant\TableController::class, 'index'])->name('tables.index');
        Route::post('/tables', [\App\Http\Controllers\Tenant\TableController::class, 'store'])->name('tables.store');
        Route::get('/tables/template', [\App\Http\Controllers\Tenant\TableController::class, 'downloadTemplate'])->name('tables.template');
        Route::post('/tables/import', [\App\Http\Controllers\Tenant\TableController::class, 'import'])->name('tables.import');
        Route::post('/tables/bulk-delete', [\App\Http\Controllers\Tenant\TableController::class, 'bulkDestroy'])->name('tables.bulk-destroy');
        Route::post('/tables/update-layout', [\App\Http\Controllers\Tenant\TableController::class, 'updateLayout'])->name('tables.update-layout');
        Route::post('/tables/{table}/generate-qr', [\App\Http\Controllers\Tenant\TableController::class, 'generateQr'])->name('tables.generate-qr');
        Route::put('/tables/{table}', [\App\Http\Controllers\Tenant\TableController::class, 'update'])->name('tables.update');
        Route::delete('/tables/{table}', [\App\Http\Controllers\Tenant\TableController::class, 'destroy'])->name('tables.destroy');

        // Reservations
        Route::get('/reservations', [\App\Http\Controllers\Tenant\ReservationController::class, 'index'])->name('reservations.index');
        Route::get('/reservations/create', [\App\Http\Controllers\Tenant\ReservationController::class, 'create'])->name('reservations.create');
        Route::post('/reservations', [\App\Http\Controllers\Tenant\ReservationController::class, 'store'])->name('reservations.store');
        Route::patch('/reservations/{reservation}/status', [\App\Http\Controllers\Tenant\ReservationController::class, 'updateStatus'])->name('reservations.update-status');
        Route::delete('/reservations/{reservation}', [\App\Http\Controllers\Tenant\ReservationController::class, 'destroy'])->name('reservations.destroy');

        // Hotel Management routes
        Route::get('guests/search', [\App\Http\Controllers\Tenant\GuestController::class, 'search'])->name('guests.search');
        Route::resource('guests', \App\Http\Controllers\Tenant\GuestController::class);
        Route::resource('room-types', \App\Http\Controllers\Tenant\RoomTypeController::class);
        Route::resource('floors', \App\Http\Controllers\Tenant\FloorController::class);
        Route::match(['post', 'delete'], 'rooms/bulk-delete', [\App\Http\Controllers\Tenant\RoomController::class, 'bulkDestroy'])->name('rooms.bulk-delete');
        Route::resource('rooms', \App\Http\Controllers\Tenant\RoomController::class);
        Route::get('rooms/{room}/history', [\App\Http\Controllers\Tenant\RoomController::class, 'history'])->name('rooms.history');
        Route::get('rooms/{room}/guest-info', [\App\Http\Controllers\Tenant\RoomGuestInfoController::class, 'edit'])->name('rooms.guest-info.edit');
        Route::put('rooms/{room}/guest-info', [\App\Http\Controllers\Tenant\RoomGuestInfoController::class, 'update'])->name('rooms.guest-info.update');
        Route::post('rooms/guest-info/bulk-update', [\App\Http\Controllers\Tenant\RoomGuestInfoController::class, 'bulkUpdate'])->name('rooms.guest-info.bulk-update');
        Route::post('rooms/{room}/documents', [\App\Http\Controllers\Tenant\RoomGuestInfoController::class, 'storeDocument'])->name('rooms.documents.store');
        Route::delete('rooms/{room}/documents/{document}', [\App\Http\Controllers\Tenant\RoomGuestInfoController::class, 'destroyDocument'])->name('rooms.documents.destroy');
        Route::get('/reservations-hotel/check-room-availability', [\App\Http\Controllers\Tenant\ReservationHotelController::class, 'checkRoomAvailability'])->name('reservations-hotel.check-availability');
        Route::resource('reservations-hotel', \App\Http\Controllers\Tenant\ReservationHotelController::class);
        Route::post('/reservations-hotel/{reservations_hotel}/quick-check-in', [\App\Http\Controllers\Tenant\ReservationHotelController::class, 'quickCheckIn'])->name('reservations-hotel.quick-check-in');
        Route::post('/reservations-hotel/{reservations_hotel}/quick-check-out', [\App\Http\Controllers\Tenant\ReservationHotelController::class, 'quickCheckOut'])->name('reservations-hotel.quick-check-out');
        Route::post('/reservations-hotel/{reservations_hotel}/mark-as-paid', [\App\Http\Controllers\Tenant\ReservationHotelController::class, 'markAsPaid'])->name('reservations-hotel.mark-as-paid');
        Route::post('/reservations-hotel/{reservations_hotel}/verify', [\App\Http\Controllers\Tenant\ReservationHotelController::class, 'verifyReservation'])->name('reservations-hotel.verify');
        Route::resource('check-ins', \App\Http\Controllers\Tenant\CheckInController::class);
        Route::resource('check-outs', \App\Http\Controllers\Tenant\CheckOutController::class);
        Route::resource('guest-folios', \App\Http\Controllers\Tenant\GuestFolioController::class)->only(['index', 'show']);
        Route::get('guest-folios/{guest_folio}/pdf', [\App\Http\Controllers\Tenant\GuestFolioController::class, 'downloadPdf'])->name('guest-folios.pdf');
        Route::post('guest-folios/{guest_folio}/charges', [\App\Http\Controllers\Tenant\GuestFolioController::class, 'storeCharge'])->name('guest-folios.charges.store');
        Route::post('guest-folios/{guest_folio}/payments', [\App\Http\Controllers\Tenant\GuestFolioController::class, 'storePayment'])->name('guest-folios.payments.store');
        Route::post('guest-folios/payments/{allocation}/void', [\App\Http\Controllers\Tenant\GuestFolioController::class, 'voidPayment'])->name('guest-folios.payments.void');

        // Minibar Module Routes
        Route::get('/minibar', [\App\Http\Controllers\Tenant\MinibarController::class, 'index'])->name('minibar.index');
        Route::post('/minibar/settings', [\App\Http\Controllers\Tenant\MinibarController::class, 'updateSettings'])->name('minibar.settings.update');
        Route::post('/minibar/products', [\App\Http\Controllers\Tenant\MinibarController::class, 'storeProduct'])->name('minibar.products.store');
        Route::put('/minibar/products/{minibar_product}', [\App\Http\Controllers\Tenant\MinibarController::class, 'updateProduct'])->name('minibar.products.update');
        Route::post('/minibar/products/{minibar_product}/toggle-status', [\App\Http\Controllers\Tenant\MinibarController::class, 'toggleProductStatus'])->name('minibar.products.toggle-status');
        Route::delete('/minibar/products/{minibar_product}', [\App\Http\Controllers\Tenant\MinibarController::class, 'destroyProduct'])->name('minibar.products.destroy');
        Route::get('/minibar/rooms', [\App\Http\Controllers\Tenant\MinibarController::class, 'rooms'])->name('minibar.rooms');
        Route::post('/minibar/rooms/{room}/stock', [\App\Http\Controllers\Tenant\MinibarController::class, 'storeRoomStock'])->name('minibar.rooms.stock');
        Route::get('/minibar/inspections', [\App\Http\Controllers\Tenant\MinibarController::class, 'inspections'])->name('minibar.inspections');
        Route::post('/minibar/inspections', [\App\Http\Controllers\Tenant\MinibarController::class, 'storeCheck'])->name('minibar.inspections.store');
        Route::post('/minibar/inspections/{inspection}/confirm', [\App\Http\Controllers\Tenant\MinibarController::class, 'confirmCheck'])->name('minibar.inspections.confirm');
        Route::post('/minibar/inspections/{inspection}/void', [\App\Http\Controllers\Tenant\MinibarController::class, 'voidCheck'])->name('minibar.inspections.void');
        Route::match(['post', 'delete'], '/minibar/inspections/bulk-delete', [\App\Http\Controllers\Tenant\MinibarController::class, 'bulkDestroyInspections'])->name('minibar.inspections.bulk-delete');
        Route::delete('/minibar/inspections/{inspection}', [\App\Http\Controllers\Tenant\MinibarController::class, 'destroyInspection'])->name('minibar.inspections.destroy');
        Route::post('/minibar/transfer-stock', [\App\Http\Controllers\Tenant\MinibarController::class, 'transferStock'])->name('minibar.rooms.transfer');
        Route::post('/minibar/return-stock', [\App\Http\Controllers\Tenant\MinibarController::class, 'returnStock'])->name('minibar.rooms.return');
        Route::post('/minibar/adjust-stock', [\App\Http\Controllers\Tenant\MinibarController::class, 'adjustStock'])->name('minibar.rooms.adjust');

        // Voice Call Web endpoints
        Route::post('/voice-calls/{uuid}/answer', [\App\Http\Controllers\Api\VoiceCallController::class, 'answerCall']);
        Route::post('/voice-calls/{uuid}/decline', [\App\Http\Controllers\Api\VoiceCallController::class, 'declineCall']);
        Route::post('/voice-calls/{uuid}/end', [\App\Http\Controllers\Api\VoiceCallController::class, 'endCall']);
        Route::post('/voice-calls/{uuid}/token', [\App\Http\Controllers\Api\VoiceCallController::class, 'getToken']);


        // Dedicated Notifications Hub Center Page
        Route::get('notifications', [\App\Http\Controllers\Tenant\NotificationHubController::class, 'index'])->name('notifications.index');
        Route::post('notifications/mark-all-read', [\App\Http\Controllers\Tenant\NotificationHubController::class, 'markAllRead'])->name('notifications.mark-all-read');
        Route::post('notifications/{id}/mark-read', [\App\Http\Controllers\Tenant\NotificationHubController::class, 'markRead'])->name('notifications.mark-read');
        Route::delete('notifications/clear-all-read', [\App\Http\Controllers\Tenant\NotificationHubController::class, 'clearAllRead'])->name('notifications.clear-all-read');

        // ChatBolt Staff Center
        Route::get('chat-center', [\App\Http\Controllers\Tenant\ChatCenterController::class, 'index'])->name('chat-center.index');
        Route::get('chat-center/unread-count', [\App\Http\Controllers\Tenant\ChatCenterController::class, 'getUnreadCount'])->name('chat-center.unread-count');
        Route::post('chat-center/{conversation}/messages', [\App\Http\Controllers\Tenant\ChatCenterController::class, 'sendMessage'])->name('chat-center.send-message');
        Route::post('chat-center/{conversation}/close', [\App\Http\Controllers\Tenant\ChatCenterController::class, 'closeConversation'])->name('chat-center.close');

        // Housekeeping & Maintenance
        Route::resource('housekeeping', \App\Http\Controllers\Tenant\HousekeepingController::class)->except(['create', 'show', 'edit']);
        Route::patch('housekeeping/{task}/status', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'updateStatus'])->name('housekeeping.update-status');
        Route::patch('housekeeping/{task}/assign-staff', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'assignStaff'])->name('housekeeping.assign-staff');
        Route::patch('housekeeping/{task}/approve-inspection', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'approveInspection'])->name('housekeeping.approve-inspection');
        Route::patch('housekeeping/{task}/reject-inspection', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'rejectInspection'])->name('housekeeping.reject-inspection');
        Route::patch('housekeeping/{task}/skip', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'skipTask'])->name('housekeeping.skip');
        Route::post('housekeeping/quick-room-clean/{room}', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'quickRoomClean'])->name('housekeeping.quick-room-clean');
        Route::post('housekeeping/generate-daily-tasks', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'generateDailyTasks'])->name('housekeeping.generate-daily-tasks');
        Route::post('housekeeping/clean-all', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'cleanAll'])->name('housekeeping.clean-all');
        Route::post('housekeeping/clean-bulk', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'cleanBulk'])->name('housekeeping.clean-bulk');
        Route::post('housekeeping/bulk-assign', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'bulkAssign'])->name('housekeeping.bulk-assign');
        Route::post('housekeeping/config', [\App\Http\Controllers\Tenant\HousekeepingController::class, 'updateConfig'])->name('housekeeping.config');

        Route::resource('maintenance', \App\Http\Controllers\Tenant\MaintenanceController::class)->except(['create', 'show']);
        Route::patch('maintenance/{maintenance}/status', [\App\Http\Controllers\Tenant\MaintenanceController::class, 'updateStatus'])->name('maintenance.update-status');

        // Laundry Management Module
        Route::get('/laundry/services', [\App\Http\Controllers\Tenant\LaundryServiceController::class, 'index'])->name('laundry.services.index');
        Route::post('/laundry/services', [\App\Http\Controllers\Tenant\LaundryServiceController::class, 'store'])->name('laundry.services.store');
        Route::put('/laundry/services/{service}', [\App\Http\Controllers\Tenant\LaundryServiceController::class, 'update'])->name('laundry.services.update');
        Route::delete('/laundry/services/{service}', [\App\Http\Controllers\Tenant\LaundryServiceController::class, 'destroy'])->name('laundry.services.destroy');

        Route::get('/laundry/orders', [\App\Http\Controllers\Tenant\LaundryOrderController::class, 'index'])->name('laundry.orders.index');
        Route::get('/laundry/orders/create', [\App\Http\Controllers\Tenant\LaundryOrderController::class, 'create'])->name('laundry.orders.create');
        Route::post('/laundry/orders', [\App\Http\Controllers\Tenant\LaundryOrderController::class, 'store'])->name('laundry.orders.store');
        Route::get('/laundry/orders/{order}', [\App\Http\Controllers\Tenant\LaundryOrderController::class, 'show'])->name('laundry.orders.show');
        Route::patch('/laundry/orders/{order}/status', [\App\Http\Controllers\Tenant\LaundryOrderController::class, 'updateStatus'])->name('laundry.orders.update-status');
        Route::post('/laundry/orders/{order}/post-to-folio', [\App\Http\Controllers\Tenant\LaundryOrderController::class, 'postToFolio'])->name('laundry.orders.post-to-folio');
        Route::post('/laundry/orders/{order}/cancel', [\App\Http\Controllers\Tenant\LaundryOrderController::class, 'cancel'])->name('laundry.orders.cancel');

        // Hotel Inventory Locations (Kitchens & Internal Stores)
        Route::get('/hotel/inventory-locations', [\App\Http\Controllers\Tenant\InventoryLocationController::class, 'index'])->name('hotel.inventory-locations.index');
        Route::post('/hotel/inventory-locations', [\App\Http\Controllers\Tenant\InventoryLocationController::class, 'store'])->name('hotel.inventory-locations.store');
        Route::get('/hotel/inventory-locations/{location}', [\App\Http\Controllers\Tenant\InventoryLocationController::class, 'show'])->name('hotel.inventory-locations.show');
        Route::put('/hotel/inventory-locations/{location}', [\App\Http\Controllers\Tenant\InventoryLocationController::class, 'update'])->name('hotel.inventory-locations.update');
        Route::delete('/hotel/inventory-locations/{location}', [\App\Http\Controllers\Tenant\InventoryLocationController::class, 'destroy'])->name('hotel.inventory-locations.destroy');

        // Hotel Kitchen Ingredients & Raw Materials
        Route::get('/hotel/ingredients', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'index'])->name('hotel.ingredients.index');
        Route::post('/hotel/ingredients', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'store'])->name('hotel.ingredients.store');
        Route::post('/hotel/ingredients/bulk-purchase', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'storeBulkPurchase'])->name('hotel.ingredients.bulk-purchase');
        Route::get('/hotel/ingredients/fifo-batches', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'fifoBatches'])->name('hotel.ingredients.fifo-batches');
        Route::get('/hotel/ingredients/template', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'downloadTemplate'])->name('hotel.ingredients.download-template');
        Route::post('/hotel/ingredients/import', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'import'])->name('hotel.ingredients.import');
        Route::get('/hotel/ingredients/{ingredient}/fifo', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'showIngredientFifo'])->name('hotel.ingredients.fifo');
        Route::post('/hotel/ingredients/{ingredient}/receive-batch', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'receiveBatch'])->name('hotel.ingredients.receive-batch');
        Route::put('/hotel/ingredients/{ingredient}', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'update'])->name('hotel.ingredients.update');
        Route::post('/hotel/ingredients/transfer', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'transfer'])->name('hotel.ingredients.transfer');
        Route::post('/hotel/ingredients/quick-category', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'storeCategory'])->name('hotel.ingredients.quick-category');
        Route::post('/hotel/ingredients/quick-unit', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'storeUnit'])->name('hotel.ingredients.quick-unit');
        Route::delete('/hotel/ingredients/{ingredient}', [\App\Http\Controllers\Tenant\HotelIngredientController::class, 'destroy'])->name('hotel.ingredients.destroy');

        // Hotel Unit Conversions Engine (UoM Equivalency Bridge)
        Route::get('/hotel/conversions', [\App\Http\Controllers\Tenant\UnitConversionController::class, 'index'])->name('hotel.conversions.index');
        Route::post('/hotel/conversions', [\App\Http\Controllers\Tenant\UnitConversionController::class, 'store'])->name('hotel.conversions.store');
        Route::delete('/hotel/conversions/{conversion}', [\App\Http\Controllers\Tenant\UnitConversionController::class, 'destroy'])->name('hotel.conversions.destroy');

        // Hotel Food Recipes Configuration Master
        Route::resource('hotel/recipes', \App\Http\Controllers\Tenant\ProductRecipeController::class)->names('hotel.recipes');

        // Hotel Kitchen Production Engine (Batches: Draft -> Planned -> In Progress -> Complete Atomic)
        Route::get('/hotel/production', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'index'])->name('hotel.production.index');
        Route::get('/hotel/production/create', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'create'])->name('hotel.production.create');
        Route::post('/hotel/production', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'store'])->name('hotel.production.store');
        Route::get('/hotel/production/{batch}', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'show'])->name('hotel.production.show');
        Route::put('/hotel/production/{batch}', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'update'])->name('hotel.production.update');
        Route::post('/hotel/production/{batch}/start', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'start'])->name('hotel.production.start');
        Route::post('/hotel/production/{batch}/record-usage', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'recordUsage'])->name('hotel.production.record-usage');
        Route::post('/hotel/production/{batch}/complete', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'complete'])->name('hotel.production.complete');
        Route::post('/hotel/production/{batch}/spoilage', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'recordSpoilage'])->name('hotel.production.spoilage');
        Route::post('/hotel/production/{batch}/cancel', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'cancel'])->name('hotel.production.cancel');
        Route::delete('/hotel/production/{batch}', [\App\Http\Controllers\Tenant\KitchenProductionController::class, 'destroy'])->name('hotel.production.destroy');

        Route::get('/settings', [\App\Http\Controllers\Tenant\SettingController::class, 'index'])->name('settings.index');
        Route::post('/settings', [\App\Http\Controllers\Tenant\SettingController::class, 'update'])->name('settings.update');
        Route::post('/settings/lounge-images', [\App\Http\Controllers\Tenant\SettingController::class, 'storeLoungeImage'])->name('settings.lounge_images.store');
        Route::delete('/settings/lounge-images/{loungeImage}', [\App\Http\Controllers\Tenant\SettingController::class, 'destroyLoungeImage'])->name('settings.lounge_images.destroy');

        // User Profile & Login Credentials
        Route::get('/profile', [\App\Http\Controllers\Tenant\ProfileController::class, 'edit'])->name('profile.edit');
        Route::put('/profile', [\App\Http\Controllers\Tenant\ProfileController::class, 'updateProfile'])->name('profile.update');
        Route::put('/profile/password', [\App\Http\Controllers\Tenant\ProfileController::class, 'updatePassword'])->name('profile.password.update');
    });
    Route::get('/billing/expired', function () {
        return view('billing.expired');
    })->name('billing.expired');
    Route::get('/billing/plans', [\App\Http\Controllers\Tenant\BillingController::class, 'plans'])->name('billing.plans');
    Route::get('/billing/plan/{plan}/checkout', [\App\Http\Controllers\Tenant\BillingController::class, 'checkout'])->name('billing.checkout');
    Route::get('/billing/adjust-limits', [\App\Http\Controllers\Tenant\BillingController::class, 'showAdjustment'])->name('billing.adjust-limits');
    Route::post('/billing/upgrade/{plan_id}', [\App\Http\Controllers\Tenant\BillingController::class, 'upgrade'])->name('billing.upgrade');
    Route::middleware(['super_admin'])->prefix('superadmin')->name('superadmin.')->group(function () {
        Route::resource('stock-count-team', \App\Http\Controllers\SuperAdmin\StockCountTeamController::class)
            ->parameters(['stock-count-team' => 'member'])->except(['show', 'destroy']);
        Route::post('stock-count-team/{member}/invite', [\App\Http\Controllers\SuperAdmin\StockCountTeamController::class, 'invite'])
            ->middleware('throttle:5,1')->name('stock-count-team.invite');
        Route::post('stock-count-team/{member}/reset-password', [\App\Http\Controllers\SuperAdmin\StockCountTeamController::class, 'resetPassword'])
            ->middleware('throttle:5,1')->name('stock-count-team.reset-password');

        Route::get('/sms', [\App\Http\Controllers\SuperAdmin\SmsController::class, 'index'])->name('sms.index');
        Route::post('/sms', [\App\Http\Controllers\SuperAdmin\SmsController::class, 'store'])->middleware('throttle:10,1')->name('sms.store');
        Route::match(['get', 'post'], 'bulk-permissions-assign', [\App\Http\Controllers\SuperAdmin\PermissionController::class, 'bulkAssign'])
            ->name('permissions.bulk-assign');
        Route::get('/dashboard', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'dashboard'])->name('dashboard');
        Route::get('/businesses', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'businesses'])->name('businesses');
        Route::get('/businesses/create', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'createBusiness'])->name('businesses.create');
        Route::post('/businesses', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'storeBusiness'])->name('businesses.store');
        Route::get('/businesses/{id}/edit', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'editBusiness'])->name('businesses.edit');
        Route::post('/businesses/{id}/bypass-phone-verification', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'bypassPhoneVerification'])->name('businesses.bypass-phone-verification');
        Route::post('/businesses/{id}/bypass-email-verification', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'bypassEmailVerification'])->name('businesses.bypass-email-verification');
        Route::post('/businesses/{id}/owner-password', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'updateBusinessOwnerPassword'])->name('businesses.owner-password');
        Route::put('/businesses/{id}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'updateBusiness'])->name('businesses.update');
        Route::delete('/businesses/bulk-delete', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'bulkDeleteBusiness'])->name('businesses.bulk-delete');
        Route::delete('/businesses/{id}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'deleteBusiness'])->name('businesses.delete');
        Route::post('/businesses/{id}/testing-account', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'updateTestingAccount'])->name('businesses.testing-account');
        Route::post('/businesses/{id}/toggle-status', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'toggleBusinessStatus'])->name('businesses.toggle-status');
        Route::get('/businesses/{id}/payments', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'businessPayments'])->name('businesses.payments');
        Route::get('/businesses/{id}/branches', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'businessBranches'])->name('businesses.branches');
        Route::get('/businesses/{id}/products', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'businessProducts'])->name('businesses.products');
        Route::get('/businesses/{id}/subscription', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'editSubscription'])->name('businesses.subscription.edit');
        Route::put('/businesses/{id}/subscription', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'updateSubscription'])->name('businesses.subscription.update');
        Route::get('/plans', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'plans'])->name('plans');
        Route::get('/plans/create', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'createPlan'])->name('plans.create');
        Route::post('/plans', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'storePlan'])->name('plans.store');
        Route::get('/plans/{id}/edit', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'editPlan'])->name('plans.edit');
        Route::put('/plans/{id}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'updatePlan'])->name('plans.update');
        Route::get('/settings', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'settings'])->name('settings');
        Route::post('/settings/password', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'updatePassword'])->name('settings.password.update');
        Route::post('/settings/profile', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'updateProfile'])->name('settings.profile.update');
        // System Contact & Social Media Information Settings
        Route::get('/contact-info', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'contactInfo'])->name('contact-info.edit');
        Route::put('/contact-info', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'updateContactInfo'])->name('contact-info.update');
        // Contact Management
        Route::get('/contacts', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'contactMessages'])->name('contacts.index');
        Route::delete('/contacts/{contact}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'deleteContactMessage'])->name('contacts.destroy');
        Route::post('/contacts/{contact}/mark-read', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'markContactAsRead'])->name('contacts.mark-read');
        Route::get('/plan-payments', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'planPayments'])->name('plan-payments.index');
        Route::post('/plan-payments/manual', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'storeManualPayment'])->name('plan-payments.store-manual');
        Route::delete('/plan-payments/bulk-delete', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'bulkDeletePlanPayments'])->name('plan-payments.bulk-delete');
        Route::put('/plan-payments/{payment}', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'updatePlanPayment'])->name('plan-payments.update');
        Route::post('/plan-payments/{payment}/approve', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'approvePlanPayment'])->name('plan-payments.approve');
        Route::post('/plan-payments/{payment}/reject', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'rejectPlanPayment'])->name('plan-payments.reject');
        Route::get('/role-permissions', [\App\Http\Controllers\SuperAdmin\PermissionController::class, 'rolesMatrix'])->name('roles-permissions.index');
        Route::post('/role-permissions', [\App\Http\Controllers\SuperAdmin\PermissionController::class, 'updateRolesMatrix'])->name('roles-permissions.update');
        Route::resource('permissions', \App\Http\Controllers\SuperAdmin\PermissionController::class);
        Route::get('permissions/{permission}/plans', [\App\Http\Controllers\SuperAdmin\PermissionController::class, 'plans'])
            ->name('permissions.plans.edit');
        Route::post('permissions/{permission}/plans', [\App\Http\Controllers\SuperAdmin\PermissionController::class, 'updatePlans'])
            ->name('permissions.plans.update');
        Route::get('plans/{plan}/permissions', [\App\Http\Controllers\SuperAdmin\PlanPermissionController::class, 'edit'])
            ->name('plans.permissions.edit');
        Route::post('plans/{plan}/permissions', [\App\Http\Controllers\SuperAdmin\PlanPermissionController::class, 'update'])
            ->name('plans.permissions.update');
        Route::resource('payment-accounts', \App\Http\Controllers\SuperAdmin\PaymentAccountController::class);
        Route::resource('saas-credentials', \App\Http\Controllers\SuperAdmin\SaasCredentialController::class);
        Route::get('/income-expenses', [\App\Http\Controllers\SuperAdmin\FinanceTransactionController::class, 'index'])
            ->name('finance.index');
        Route::get('/income-expenses/create', [\App\Http\Controllers\SuperAdmin\FinanceTransactionController::class, 'create'])
            ->name('finance.create');
        Route::post('/income-expenses', [\App\Http\Controllers\SuperAdmin\FinanceTransactionController::class, 'store'])
            ->name('finance.store');
        Route::get('/income-expenses/{financeTransaction}/edit', [\App\Http\Controllers\SuperAdmin\FinanceTransactionController::class, 'edit'])
            ->name('finance.edit');
        Route::put('/income-expenses/{financeTransaction}', [\App\Http\Controllers\SuperAdmin\FinanceTransactionController::class, 'update'])
            ->name('finance.update');
        Route::delete('/income-expenses/{financeTransaction}', [\App\Http\Controllers\SuperAdmin\FinanceTransactionController::class, 'destroy'])
            ->name('finance.destroy');
        Route::post('customer-prospects/send-sms', [\App\Http\Controllers\SuperAdmin\CustomerProspectController::class, 'sendSms'])
            ->middleware('throttle:5,1')->name('customer-prospects.send-sms');
        Route::resource('customer-prospects', \App\Http\Controllers\SuperAdmin\CustomerProspectController::class)
            ->parameters(['customer-prospects' => 'customerProspect']);
        Route::post('customer-prospects/{customerProspect}/visits', [\App\Http\Controllers\SuperAdmin\CustomerVisitController::class, 'store'])
            ->name('customer-prospects.visits.store');
        Route::resource('customer-visits', \App\Http\Controllers\SuperAdmin\CustomerVisitController::class)
            ->parameters(['customer-visits' => 'customerVisit']);
        Route::post('/businesses/{id}/send-update-notification', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'sendUpdateNotification'])->name('businesses.send-update-notification');
        Route::post('/businesses/broadcast-notification', [App\Http\Controllers\SuperAdmin\SuperAdminController::class, 'broadcastUpdateNotification'])->name('businesses.broadcast-notification');

        // AI Background Remover Subscription & Payment Management
        Route::prefix('bg-remover')->name('bg-remover.')->controller(\App\Http\Controllers\SuperAdmin\BgRemoverAdminController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/plans', 'storePlan')->name('plans.store');
            Route::put('/plans/{plan}', 'updatePlan')->name('plans.update');
            Route::post('/payments/manual', 'storeManualPayment')->name('payments.store-manual');
            Route::post('/payments/{payment}/approve', 'approvePayment')->name('payments.approve');
            Route::post('/payments/{payment}/reject', 'rejectPayment')->name('payments.reject');
            Route::post('/payments/{payment}/refund', 'refundPayment')->name('payments.refund');
            Route::get('/payments/{payment}/receipt', 'receipt')->name('payments.receipt');
            Route::put('/subscriptions/{subscription}', 'adjustSubscription')->name('subscriptions.adjust');
        });
    });
});
