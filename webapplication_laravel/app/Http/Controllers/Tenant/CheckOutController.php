<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\CheckOut;
use App\Models\CheckIn;
use App\Models\Room;
use Illuminate\Http\Request;

class CheckOutController extends Controller
{
    public function index()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_checkouts') && !$user->hasPermission('manage_checkouts') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $checkOuts = CheckOut::with(['checkIn.room', 'checkIn.guest', 'checkedOutBy'])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('tenant.check-outs.index', compact('checkOuts'));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_checkouts') && !$user->hasPermission('manage_checkouts') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;
        $activeCheckIns = CheckIn::with(['room', 'guest'])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->where('status', 'checked_in')
            ->get();

        return view('tenant.check-outs.create', compact('activeCheckIns'));
    }

    public function store(
        Request $request,
        \App\Services\Hotel\HousekeepingService $housekeepingService,
        \App\Services\GuestFolioService $guestFolioService
    ) {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_checkouts') && !$user->hasPermission('manage_checkouts') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $request->validate([
            'check_in_id' => [
                'required',
                \Illuminate\Validation\Rule::exists('check_ins', 'id')
                    ->where('business_id', $business->id)
                    ->where('branch_id', $branchId)
                    ->where('status', 'checked_in'),
            ],
            'check_out_time' => 'required|date',
            'room_charges' => 'required|numeric|min:0',
            'additional_charges' => 'required|numeric|min:0',
            'discount' => 'required|numeric|min:0',
            'tax' => 'required|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'balance' => 'required|numeric',
            'notes' => 'nullable|string',
        ]);

        \Illuminate\Support\Facades\DB::transaction(function () use ($request, $business, $branchId, $housekeepingService, $guestFolioService) {
            // 1. Lock CheckIn record for update
            $checkIn = CheckIn::where('id', $request->check_in_id)
                ->where('business_id', $business->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($checkIn->status === 'checked_out') {
                return;
            }

            // Lock Room record for update
            $room = Room::where('id', $checkIn->room_id)
                ->where('business_id', $business->id)
                ->lockForUpdate()
                ->first();

            // 2. Validate and close Guest Folio (enforces zero balance, throws validation exception if balance_due > 0)
            $guestFolioService->closeForCheckOut($checkIn, auth()->id());

            // 3. Create CheckOut record idempotently
            CheckOut::firstOrCreate(
                ['check_in_id' => $checkIn->id],
                array_merge($request->only([
                    'check_out_time', 'room_charges', 'additional_charges', 'discount',
                    'tax', 'total_amount', 'paid_amount', 'balance', 'notes'
                ]), [
                    'business_id' => $business->id,
                    'branch_id' => $checkIn->branch_id ?? $branchId,
                    'reservation_id' => $checkIn->reservation_id,
                    'checked_out_by' => auth()->id(),
                ])
            );

            // 4. Mark CheckIn as checked_out
            $checkIn->update(['status' => 'checked_out']);

            // Close active guest conversations for this room/stay
            \App\Models\Conversation::where('check_in_id', $checkIn->id)
                ->orWhere(function ($q) use ($checkIn) {
                    $q->where('room_id', $checkIn->room_id)
                      ->where('status', \App\Models\Conversation::STATUS_ACTIVE);
                })
                ->update([
                    'status' => \App\Models\Conversation::STATUS_CLOSED,
                    'closed_at' => now(),
                ]);

            // 5. Update Reservation and ReservationRoom status if applicable
            if ($checkIn->reservation_id) {
                \App\Models\ReservationHotel::where('id', $checkIn->reservation_id)
                    ->where('business_id', $business->id)
                    ->update(['status' => 'checked_out']);

                \App\Models\ReservationRoom::where('reservation_id', $checkIn->reservation_id)
                    ->where('room_id', $checkIn->room_id)
                    ->update(['status' => 'checked_out']);
            }

            // 6. Trigger Housekeeping checkout cleaning task idempotently (sets room status to dirty and creates checkout_cleaning task)
            $housekeepingService->createCheckoutCleaning($checkIn);
        });

        return redirect()->route('tenant.check-outs.index')->with('success', 'Guest checked out successfully and checkout cleaning task initiated.');
    }

    public function destroy(CheckOut $checkOut)
    {
        if ($checkOut->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        $checkOut->delete();

        return redirect()->route('tenant.check-outs.index')->with('success', 'Check-out record deleted.');
    }
}
