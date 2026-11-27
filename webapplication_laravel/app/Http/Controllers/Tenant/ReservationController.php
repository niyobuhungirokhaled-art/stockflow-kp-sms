<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Reservation;
use Illuminate\Http\Request;

class ReservationController extends Controller
{
    /**
     * Display a listing of the reservations.
     */
    public function index()
    {
        $business = auth()->user()->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $reservations = Reservation::with(['customer', 'table', 'event'])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->orderBy('reserved_from', 'desc')
            ->paginate(15);

        return view('tenant.reservations.index', compact('reservations'));
    }
    /**
     * Show the form for creating a new reservation.
     */
    public function create()
    {
        $business = auth()->user()->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;
        
        $tables = \App\Models\Table::where('business_id', $business->id)->where('branch_id', $branchId)->get();
        $customers = \App\Models\Customer::where('business_id', $business->id)->where('branch_id', $branchId)->get();
        $events = \App\Models\Event::where('business_id', $business->id)->where('branch_id', $branchId)->get();

        return view('tenant.reservations.create', compact('tables', 'customers', 'events'));
    }

    /**
     * Store a newly created reservation in storage.
     */
    public function store(Request $request)
    {
        $business = auth()->user()->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;
        
        $request->validate([
            'customer_id' => 'nullable|exists:customers,id',
            'table_id' => 'required|exists:tables,id',
            'event_id' => 'nullable|exists:events,id',
            'guests_count' => 'required|integer|min:1',
            'reserved_from' => 'required|date',
            'reserved_until' => 'required|date|after:reserved_from',
            'is_paid' => 'boolean'
        ]);

        $table = \App\Models\Table::findOrFail($request->table_id);

        // Check for overlapping reservations
        $overlappingReservations = Reservation::where('table_id', $table->id)
            ->whereIn('status', ['pending', 'confirmed', 'checked_in'])
            ->where(function ($query) use ($request) {
                $query->where('reserved_from', '<', $request->reserved_until)
                      ->where('reserved_until', '>', $request->reserved_from);
            })
            ->get();

        $bookedGuests = $overlappingReservations->sum('guests_count');

        if ($bookedGuests + $request->guests_count > $table->capacity) {
            return redirect()->back()
                ->withInput()
                ->with('error', "Cannot book this table. Capacity exceeded. Remaining seats for this time slot: " . max(0, $table->capacity - $bookedGuests));
        }

        Reservation::create([
            'business_id' => $business->id,
            'branch_id' => $branchId,
            'customer_id' => $request->customer_id,
            'table_id' => $request->table_id,
            'event_id' => $request->event_id,
            'guests_count' => $request->guests_count,
            'reserved_from' => $request->reserved_from,
            'reserved_until' => $request->reserved_until,
            'status' => 'pending',
            'is_paid' => $request->has('is_paid')
        ]);

        return redirect()->route('tenant.reservations.index')->with('success', 'Reservation created successfully!');
    }
    /**
     * Update the status of a reservation.
     */
    public function updateStatus(Request $request, Reservation $reservation)
    {
        // Security Check
        if ($reservation->business_id !== auth()->user()->business->id) {
            abort(403, 'Unauthorized action.');
        }

        $request->validate([
            'status' => 'required|in:pending,confirmed,checked_in,no_show,cancelled,completed'
        ]);

        $reservation->update([
            'status' => $request->status
        ]);

        // Update table status based on reservation status
        // Deprecated: We now rely on dynamic capacity/time checks instead of hardcoded table statuses.
        // The physical status column on tables can be reserved for manual "Out of order" states.

        // Optional: Send SMS/WhatsApp notification to customer if status is confirmed etc.
        // if ($request->status == 'confirmed' && $reservation->customer) { ... }

        return redirect()->back()->with('success', 'Reservation status updated to ' . ucfirst($request->status) . '!');
    }

    /**
     * Remove the specified reservation from storage.
     */
    public function destroy(Reservation $reservation)
    {
        // Security Check
        if ($reservation->business_id !== auth()->user()->business->id) {
            abort(403, 'Unauthorized action.');
        }

        $reservation->delete();

        return redirect()->back()->with('success', 'Reservation deleted successfully!');
    }
}
