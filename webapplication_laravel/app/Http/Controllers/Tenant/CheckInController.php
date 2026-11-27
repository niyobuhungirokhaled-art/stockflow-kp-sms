<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CheckIn;
use App\Models\Room;
use App\Models\Guest;
use App\Models\ReservationHotel;
use Illuminate\Http\Request;

class CheckInController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_checkins') && !$user->hasPermission('manage_checkins') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $checkIns = CheckIn::with(['room', 'guest', 'checkedInBy', 'folio'])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('tenant.check-ins.index', compact('checkIns'));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_checkins') && !$user->hasPermission('manage_checkins') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;
        $rooms = Room::where('business_id', $business->id)->where('branch_id', $branchId)->where('status', 'available')->get();
        $guests = Guest::where('business_id', $business->id)->where('branch_id', $branchId)->get();
        $reservations = ReservationHotel::where('business_id', $business->id)->where('branch_id', $branchId)->where('status', 'confirmed')->get();

        return view('tenant.check-ins.create', compact('rooms', 'guests', 'reservations'));
    }

    public function store(Request $request, \App\Services\GuestFolioService $guestFolioService)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_checkins') && !$user->hasPermission('manage_checkins') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'guest_id' => 'required|exists:guests,id',
            'reservation_id' => 'nullable|exists:reservationshotel,id',
            'check_in_time' => 'required|date',
            'adults' => 'required|integer|min:1',
            'children' => 'required|integer|min:0',
            'room_rate' => 'required|numeric|min:0',
            'deposit_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        return \Illuminate\Support\Facades\DB::transaction(function () use ($request, $business, $branchId, $guestFolioService) {
            $checkIn = CheckIn::create(array_merge($request->all(), [
                'business_id' => $business->id,
                'branch_id' => $branchId,
                'checked_in_by' => auth()->id(),
                'status' => 'checked_in',
            ]));

            // Update room status to occupied
            Room::where('id', $request->room_id)->update(['status' => 'occupied']);

            // If reservation is linked, update reservation status to checked_in
            if ($checkIn->reservation_id) {
                ReservationHotel::where('id', $checkIn->reservation_id)
                    ->where('business_id', $business->id)
                    ->update(['status' => 'checked_in']);
            }

            // Automatically open GuestFolio for this CheckIn
            $guestFolioService->openForCheckIn($checkIn, auth()->id());

            return redirect()->route('tenant.check-ins.index')->with('success', 'Check-in processed successfully.');
        });
    }

    public function edit(CheckIn $checkIn)
    {
        if ($checkIn->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        $business = auth()->user()->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;
        $rooms = Room::where('business_id', $business->id)->where('branch_id', $branchId)->get();
        $guests = Guest::where('business_id', $business->id)->where('branch_id', $branchId)->get();

        return view('tenant.check-ins.edit', compact('checkIn', 'rooms', 'guests'));
    }

    public function update(Request $request, CheckIn $checkIn)
    {
        if ($checkIn->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        $request->validate([
            'room_id' => 'required|exists:rooms,id',
            'guest_id' => 'required|exists:guests,id',
            'check_in_time' => 'required|date',
            'adults' => 'required|integer|min:1',
            'children' => 'required|integer|min:0',
            'room_rate' => 'required|numeric|min:0',
            'deposit_amount' => 'required|numeric|min:0',
            'notes' => 'nullable|string',
        ]);

        // If room changed, release old one and occupy new one
        if ($checkIn->room_id != $request->room_id) {
            Room::where('id', $checkIn->room_id)->update(['status' => 'available']);
            Room::where('id', $request->room_id)->update(['status' => 'occupied']);
        }

        $checkIn->update($request->all());

        return redirect()->route('tenant.check-ins.index')->with('success', 'Check-in details updated.');
    }

    public function destroy(CheckIn $checkIn)
    {
        if ($checkIn->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        // Release room
        Room::where('id', $checkIn->room_id)->update(['status' => 'available']);

        $checkIn->delete();

        return redirect()->route('tenant.check-ins.index')->with('success', 'Check-in deleted.');
    }
}
