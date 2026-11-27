<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Services\Tenant\Sales\CustomerDueInvoice;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class CustomerDueInvoiceController extends Controller
{
    public function __invoke(Request $request, Customer $customer, CustomerDueInvoice $invoice)
    {
        $user = $request->user();
        abort_unless((int) $customer->business_id === (int) $user->business_id, 403);
        abort_unless($user->hasPermission('manage_sales') || $user->hasPermission('view_sales'), 403);
        $request->validate([
            'branch_id' => ['nullable', 'integer', 'min:1'],
            'download' => ['nullable', 'boolean'], 'print' => ['nullable', 'boolean'],
        ]);
        $branchId = $request->filled('branch_id') ? $request->integer('branch_id') : null;
        $business = $user->business;
        $branch = $branchId === null ? null : $business->branches()->findOrFail($branchId);
        $sales = $invoice->scope($customer->sales()->getQuery(), $user, $branchId)
            ->with('branch')->orderBy('sale_date')->orderBy('id')->get();
        $data = [
            'business' => $business, 'customer' => $customer, 'branch' => $branch,
            'sales' => $sales, 'totals' => $invoice->totals($sales),
            'currency' => business_setting('currency', 'TZS'), 'issuedAt' => now(),
            'reference' => 'DUE-'.$customer->id, 'isPdf' => $request->boolean('download'),
        ];
        if (! $request->routeIs('tenant.customers.due-sales') || $request->boolean('download') || $request->boolean('print')) {
            $sales->load(['items.product', 'items.service', 'items.returns']);
            $data['saleSummaries'] = $sales->mapWithKeys(fn ($sale) => [$sale->id => $invoice->attachment($sale)]);
        }

        if ($request->boolean('download')) {
            return Pdf::loadView('tenant.customers.due-invoice-print', $data)->setPaper('a4')
                ->download('Customer-'.$customer->id.'-Due-Invoice.pdf');
        }

        if ($request->boolean('print')) {
            return view('tenant.customers.due-invoice-print', $data);
        }

        if ($request->routeIs('tenant.customers.due-sales')) {
            return view('tenant.customers.due-sales', $data);
        }

        return view('tenant.customers.due-invoice', $data);
    }
}
