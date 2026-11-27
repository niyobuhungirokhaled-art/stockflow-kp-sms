<?php

namespace App\Http\Middleware;

use App\Services\Tenant\Accounting\AccountingAccess;
use Closure;
use Illuminate\Http\Request;

class EnsureAccountingAccess
{
    public function handle(Request $request, Closure $next)
    {
        $access = app(AccountingAccess::class);
        if ($request->routeIs('tenant.accounting.receivables.*')) {
            abort_unless($request->routeIs('tenant.accounting.receivables.index', 'tenant.accounting.receivables.show')
                ? $access->canViewReceivables($request->user()) : $access->canManageReceivables($request->user()), 403);

            return $next($request);
        }
        if ($request->routeIs('tenant.accounting.liabilities.*')) {
            abort_unless($request->routeIs('tenant.accounting.liabilities.index', 'tenant.accounting.liabilities.show')
                ? $access->canViewLiabilities($request->user()) : $access->canManageLiabilities($request->user()), 403);

            return $next($request);
        }
        if ($request->routeIs('tenant.accounting.cash-bank.*')) {
            $allowed = match (true) {
                $request->routeIs('tenant.accounting.cash-bank.index') => $access->canViewCashBank($request->user()),
                $request->routeIs('tenant.accounting.cash-bank.transfer') => $access->canTransferCashBank($request->user()),
                $request->routeIs('tenant.accounting.cash-bank.reconcile') => $access->canReconcileCashBank($request->user()),
                default => $access->canManageCashBank($request->user()),
            };
            abort_unless($allowed, 403);

            return $next($request);
        }
        if ($request->routeIs('tenant.accounting.years.*')) {
            $allowed = match (true) {
                $request->routeIs('tenant.accounting.years.index', 'tenant.accounting.years.show') => $access->canViewCalendar($request->user()),
                str_ends_with($request->route()->getName(), '.close') => $access->canCloseCalendar($request->user()),
                str_ends_with($request->route()->getName(), '.reopen') => $access->canReopenCalendar($request->user()),
                default => $access->canManageCalendar($request->user()),
            };
            abort_unless($allowed, 403);

            return $next($request);
        }
        if ($request->routeIs('tenant.accounting.opening-balances.*')) {
            abort_unless($request->routeIs('tenant.accounting.opening-balances.index')
                ? $access->canViewOpeningBalances($request->user()) : $access->canManageOpeningBalances($request->user()), 403);

            return $next($request);
        }
        if ($request->routeIs('tenant.accounting.mappings.*')) {
            abort_unless($request->routeIs('tenant.accounting.mappings.index')
                ? $access->canViewMappings($request->user()) : $access->canManageMappings($request->user()), 403);

            return $next($request);
        }
        if ($request->routeIs('tenant.accounting.payables.*')) {
            abort_unless($request->routeIs('tenant.accounting.payables.index', 'tenant.accounting.payables.voucher')
                ? $access->canViewPayables($request->user()) : $access->canManagePayables($request->user()), 403);

            return $next($request);
        }
        if ($request->routeIs('tenant.accounting.journals.*')) {
            $allowed = match (true) {
                $request->routeIs('tenant.accounting.journals.index', 'tenant.accounting.journals.show', 'tenant.accounting.journals.receipt', 'tenant.accounting.journals.export-pdf', 'tenant.accounting.journals.export-excel', 'tenant.accounting.journals.export-zip') => $access->canViewJournals($request->user()),
                $request->routeIs('tenant.accounting.journals.sync-operations') => $access->canSyncOperations($request->user()),
                $request->routeIs('tenant.accounting.journals.reverse') => $access->canReverseJournals($request->user()),
                default => $access->canManageJournals($request->user()),
            };
            abort_unless($allowed, 403);

            return $next($request);
        }
        if ($request->routeIs('tenant.accounting.ledger.*')) {
            abort_unless($request->routeIs('tenant.accounting.ledger.transactions.destroy')
                ? $access->canReverseJournals($request->user()) : $access->canViewLedger($request->user()), 403);

            return $next($request);
        }
        if ($request->routeIs('tenant.accounting.statements.*')) {
            abort_unless($access->canViewStatements($request->user()), 403);

            return $next($request);
        }
        abort_unless($request->routeIs('tenant.accounting.accounts.*'), 403);
        $viewOnly = $request->routeIs('tenant.accounting.accounts.index');
        abort_unless($viewOnly ? $access->canView($request->user()) : $access->canManage($request->user()), 403);

        return $next($request);
    }
}
