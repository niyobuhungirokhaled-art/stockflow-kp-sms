<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\PaymentAccount;
use Illuminate\Http\Request;

class PaymentAccountController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $accounts = PaymentAccount::latest()->get();
        return view('superadmin.payment-accounts.index', compact('accounts'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('superadmin.payment-accounts.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'account_number' => 'required|string|max:255',
            'account_name' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        PaymentAccount::create($validated);

        return redirect()->route('superadmin.payment-accounts.index')
            ->with('success', 'Payment account created successfully.');
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(PaymentAccount $paymentAccount)
    {
        return view('superadmin.payment-accounts.edit', [
            'account' => $paymentAccount
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, PaymentAccount $paymentAccount)
    {
        $validated = $request->validate([
            'account_number' => 'required|string|max:255',
            'account_name' => 'required|string|max:255',
            'is_active' => 'boolean',
        ]);

        $paymentAccount->update($validated);

        return redirect()->route('superadmin.payment-accounts.index')
            ->with('success', 'Payment account updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(PaymentAccount $paymentAccount)
    {
        $paymentAccount->delete();

        return redirect()->route('superadmin.payment-accounts.index')
            ->with('success', 'Payment account deleted successfully.');
    }
}
