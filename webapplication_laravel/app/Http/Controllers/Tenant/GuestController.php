<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use Illuminate\Http\Request;

class GuestController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_guests') && !$user->hasPermission('manage_guests')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $guests = Guest::where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('tenant.guests.index', compact('guests'));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_guests') && !$user->hasPermission('manage_guests')) {
            abort(403, 'Unauthorized access.');
        }

        return view('tenant.guests.create');
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_guests') && !$user->hasPermission('manage_guests')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'gender' => 'nullable|string|max:10',
            'nationality' => 'nullable|string|max:100',
            'id_type' => 'nullable|string|max:50',
            'id_number' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $guest = Guest::create(array_merge($validated, [
            'business_id' => $business->id,
            'branch_id' => $branchId,
        ]));

        if ($request->expectsJson()) {
            return response()->json(['guest' => [
                'id' => $guest->id,
                'full_name' => $guest->full_name,
                'phone' => $guest->phone,
                'text' => $guest->full_name . ' (' . $guest->phone . ')',
            ]], 201);
        }

        return redirect()->route('tenant.guests.index')->with('success', 'Guest created successfully.');
    }

    public function edit(Guest $guest)
    {
        $user = auth()->user();
        if ($guest->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('edit_guests') && !$user->hasPermission('manage_guests'))) {
            abort(403, 'Unauthorized access.');
        }
        return view('tenant.guests.edit', compact('guest'));
    }

    public function update(Request $request, Guest $guest)
    {
        $user = auth()->user();
        if ($guest->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('edit_guests') && !$user->hasPermission('manage_guests'))) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'full_name' => 'required|string|max:255',
            'phone' => 'required|string|max:20',
            'email' => 'nullable|email|max:255',
            'gender' => 'nullable|string|max:10',
            'nationality' => 'nullable|string|max:100',
            'id_type' => 'nullable|string|max:50',
            'id_number' => 'nullable|string|max:50',
            'address' => 'nullable|string',
            'notes' => 'nullable|string',
        ]);

        $guest->update($request->all());

        return redirect()->route('tenant.guests.index')->with('success', 'Guest updated successfully.');
    }

    public function destroy(Guest $guest)
    {
        $user = auth()->user();
        if ($guest->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('delete_guests') && !$user->hasPermission('manage_guests'))) {
            abort(403, 'Unauthorized access.');
        }

        $guest->delete();

        return redirect()->route('tenant.guests.index')->with('success', 'Guest deleted successfully.');
    }

    public function search(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_guests') && !$user->hasPermission('manage_guests')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $search = $request->get('q');

        $guests = Guest::where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->when($search, function ($query, $search) {
                return $query->where(function($q) use ($search) {
                    $q->where('full_name', 'like', "%{$search}%")
                      ->orWhere('phone', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->limit(30)
            ->get(['id', 'full_name', 'phone']);

        return response()->json($guests->map(function($guest) {
            return [
                'id' => $guest->id,
                'text' => $guest->full_name . ' (' . $guest->phone . ')',
            ];
        }));
    }
}

