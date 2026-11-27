<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class SaasCredentialController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index()
    {
        $credentials = \App\Models\SaasCredential::latest()->get();
        return view('superadmin.saas-credentials.index', compact('credentials'));
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        return view('superadmin.saas-credentials.create');
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'nullable|url|max:255',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        \App\Models\SaasCredential::create($validated);

        return redirect()->route('superadmin.saas-credentials.index')
            ->with('success', 'SaaS credential created successfully.');
    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        // Not used, as index shows all we need
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(string $id)
    {
        $credential = \App\Models\SaasCredential::findOrFail($id);
        return view('superadmin.saas-credentials.edit', compact('credential'));
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'url' => 'nullable|url|max:255',
            'username' => 'nullable|string|max:255',
            'password' => 'nullable|string',
            'description' => 'nullable|string',
        ]);

        $credential = \App\Models\SaasCredential::findOrFail($id);
        
        // Only update password if provided
        if (empty($validated['password'])) {
            unset($validated['password']);
        }

        $credential->update($validated);

        return redirect()->route('superadmin.saas-credentials.index')
            ->with('success', 'SaaS credential updated successfully.');
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $credential = \App\Models\SaasCredential::findOrFail($id);
        $credential->delete();

        return redirect()->route('superadmin.saas-credentials.index')
            ->with('success', 'SaaS credential deleted successfully.');
    }
}
