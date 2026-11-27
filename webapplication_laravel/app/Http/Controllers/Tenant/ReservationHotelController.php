<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\ReservationHotel;
use App\Models\Guest;
use Illuminate\Http\Request;

class ReservationHotelController extends Controller
{
    public function index(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('view_reservations') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $query = ReservationHotel::with(['guest', 'rooms', 'creator'])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId);

        // Search filter (guest name, booking number, phone)
        if ($request->filled('search')) {
            $search = $request->get('search');
            $query->where(function($q) use ($search) {
                $q->where('booking_number', 'like', "%{$search}%")
                  ->orWhereHas('guest', function($guestQuery) use ($search) {
                      $guestQuery->where('full_name', 'like', "%{$search}%")
                                 ->orWhere('phone', 'like', "%{$search}%");
                  });
            });
        }

        // Status filter
        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        // Date range filters
        if ($request->filled('start_date')) {
            $query->where('check_in_date', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->where('check_out_date', '<=', $request->end_date);
        }

        $reservations = $query->orderBy('created_at', 'desc')
            ->paginate(15)
            ->withQueryString();

        return view('tenant.reservations-hotel.index', compact('reservations'));
    }

    public function create()
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_reservations') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;
        $guests = Guest::where('business_id', $business->id)->where('branch_id', $branchId)->get();
        $rooms = \App\Models\Room::with(['roomType', 'reservationRooms.reservation'])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->get()
            ->map(function($room) {
                $activeResRoom = $room->reservationRooms
                    ->filter(function($rr) {
                        return $rr->reservation && !in_array($rr->reservation->status, ['cancelled', 'completed', 'checked_out']);
                    })
                    ->sortByDesc(function($rr) {
                        return $rr->reservation->check_out_date;
                    })
                    ->first();

                if ($activeResRoom && $activeResRoom->reservation) {
                    $room->current_occupied_until = \Carbon\Carbon::parse($activeResRoom->reservation->check_out_date)->format('d M Y');
                } else {
                    $room->current_occupied_until = null;
                }
                return $room;
            });

        return view('tenant.reservations-hotel.create', compact('guests', 'rooms'));
    }

    public function store(Request $request)
    {
        $user = auth()->user();
        if (!$user->isBusinessOwner() && !$user->hasPermission('create_reservations') && !$user->hasPermission('manage_reservations')) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $request->validate([
            'guest_id' => 'required|exists:guests,id',
            'booking_number' => 'required|string',
            'check_in_date' => 'required|date',
            'check_out_date' => 'required|date|after:check_in_date',
            'adults' => 'required|integer|min:1',
            'children' => 'required|integer|min:0',
            'subtotal' => 'required|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_status' => 'required|string',
            'status' => 'required|string',
            'room_ids' => 'nullable|array',
            'room_ids.*' => 'exists:rooms,id',
        ]);

        // Check for double-booking / room conflict
        if (!empty($request->room_ids)) {
            foreach ($request->room_ids as $rId) {
                $roomObj = \App\Models\Room::find($rId);
                if ($roomObj && in_array(strtolower($roomObj->status ?? ''), ['occupied', 'maintenance', 'out_of_service', 'cleaning'])) {
                    $statusLabel = ucfirst($roomObj->status);
                    return redirect()->back()->withInput()->withErrors([
                        'room_ids' => "Room {$roomObj->room_number} is currently {$statusLabel} and cannot be reserved for another guest."
                    ]);
                }
            }

            $checkInDate = \Carbon\Carbon::parse($request->check_in_date)->toDateString();
            $checkOutDate = \Carbon\Carbon::parse($request->check_out_date)->toDateString();

            $conflict = \App\Models\ReservationRoom::whereHas('reservation', function($q) use ($checkInDate, $checkOutDate, $business, $branchId) {
                    $q->where('business_id', $business->id)
                      ->where('branch_id', $branchId)
                      ->whereNotIn('status', ['cancelled', 'completed', 'checked_out'])
                      ->whereDate('check_in_date', '<', $checkOutDate)
                      ->whereDate('check_out_date', '>', $checkInDate);
                })
                ->whereIn('room_id', $request->room_ids)
                ->with(['room', 'reservation.guest'])
                ->first();

            if ($conflict) {
                $roomNum = $conflict->room->room_number ?? 'Selected room';
                $guestName = $conflict->reservation->guest->full_name ?? 'another guest';
                $resCheckIn = \Carbon\Carbon::parse($conflict->reservation->check_in_date)->format('d M Y');
                $resCheckOut = \Carbon\Carbon::parse($conflict->reservation->check_out_date)->format('d M Y');
                return redirect()->back()->withInput()->withErrors([
                    'room_ids' => "Room {$roomNum} is already reserved by {$guestName} from {$resCheckIn} to {$resCheckOut}. Please choose a different room or change dates."
                ]);
            }
        }

        $checkIn = \Carbon\Carbon::parse($request->check_in_date);
        $checkOut = \Carbon\Carbon::parse($request->check_out_date);
        $nights = max(1, $checkIn->diffInDays($checkOut));

        $primaryRoom = !empty($request->room_ids) ? \App\Models\Room::with('roomType')->find($request->room_ids[0]) : null;
        $roomRate = $primaryRoom ? ($primaryRoom->price_override ?? $primaryRoom->price ?? $primaryRoom->roomType?->base_price ?? 0) : 0;
        $roomSubtotal = round($roomRate * $nights, 2);

        $discount = round((float)($request->discount ?? 0), 2);
        $tax = round((float)($request->tax ?? 0), 2);
        $additionalCharges = round((float)($request->additional_charges ?? 0), 2);
        $totalAmount = max(0, round(($roomSubtotal + $tax + $additionalCharges) - $discount, 2));

        $guestFolioService = app(\App\Services\GuestFolioService::class);
        $currency = $guestFolioService->resolveBusinessCurrency($business);

        $reservationData = array_merge($request->all(), [
            'business_id' => $business->id,
            'branch_id' => $branchId,
            'room_rate' => $roomRate,
            'number_of_nights' => $nights,
            'room_subtotal' => $roomSubtotal,
            'currency' => $currency,
            'subtotal' => $roomSubtotal,
            'total_amount' => $totalAmount,
            'created_by' => auth()->id(),
        ]);

        if ($request->payment_status === 'paid' && ($request->status ?? 'pending') === 'pending') {
            $reservationData['status'] = 'confirmed';
        }

        $reservation = ReservationHotel::create($reservationData);

        if ($request->has('room_ids')) {
            foreach ($request->room_ids as $roomId) {
                $room = \App\Models\Room::with('roomType')->find($roomId);
                if ($room) {
                    $price = $room->price_override ?? $room->price ?? $room->roomType?->base_price ?? 0;
                    $rSubtotal = round($price * $nights, 2);
                    \App\Models\ReservationRoom::create([
                        'business_id' => $business->id,
                        'branch_id' => $branchId,
                        'reservation_id' => $reservation->id,
                        'room_id' => $roomId,
                        'room_type_id' => $room->room_type_id,
                        'price_per_night' => $price,
                        'nights' => $nights,
                        'adults' => $request->adults ?? 1,
                        'children' => $request->children ?? 0,
                        'subtotal' => $rSubtotal,
                        'status' => 'active',
                    ]);
                }
            }
        }

        // Broadcast real-time Reverb notification alert
        try {
            event(new \App\Events\NewReservationEvent($reservation));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('Reverb Broadcast Error: ' . $e->getMessage());
        }

        return redirect()->route('tenant.reservations-hotel.index')->with('success', 'Reservation created successfully.');
    }

    public function edit(ReservationHotel $reservations_hotel)
    {
        $user = auth()->user();
        if ($reservations_hotel->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('edit_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;
        $guests = Guest::where('business_id', $business->id)->where('branch_id', $branchId)->get();
        $rooms = \App\Models\Room::with(['roomType', 'reservationRooms.reservation'])
            ->where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->get()
            ->map(function($room) {
                $activeResRoom = $room->reservationRooms
                    ->filter(function($rr) {
                        return $rr->reservation && !in_array($rr->reservation->status, ['cancelled', 'completed', 'checked_out']);
                    })
                    ->sortByDesc(function($rr) {
                        return $rr->reservation->check_out_date;
                    })
                    ->first();

                if ($activeResRoom && $activeResRoom->reservation) {
                    $room->current_occupied_until = \Carbon\Carbon::parse($activeResRoom->reservation->check_out_date)->format('d M Y');
                } else {
                    $room->current_occupied_until = null;
                }
                return $room;
            });
        $selectedRoomIds = $reservations_hotel->rooms()->pluck('rooms.id')->toArray();

        return view('tenant.reservations-hotel.edit', [
            'reservation' => $reservations_hotel,
            'guests' => $guests,
            'rooms' => $rooms,
            'selectedRoomIds' => $selectedRoomIds,
        ]);
    }

    public function update(Request $request, ReservationHotel $reservations_hotel)
    {
        $user = auth()->user();
        if ($reservations_hotel->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('edit_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        $request->validate([
            'guest_id' => 'required|exists:guests,id',
            'booking_number' => 'required|string',
            'check_in_date' => 'required|date',
            'check_out_date' => 'required|date|after:check_in_date',
            'adults' => 'required|integer|min:1',
            'children' => 'required|integer|min:0',
            'subtotal' => 'required|numeric|min:0',
            'total_amount' => 'required|numeric|min:0',
            'paid_amount' => 'required|numeric|min:0',
            'payment_status' => 'required|string',
            'status' => 'required|string',
            'room_ids' => 'nullable|array',
            'room_ids.*' => 'exists:rooms,id',
        ]);

        // Unique booking number check excluding current
        $exists = ReservationHotel::where('branch_id', $reservations_hotel->branch_id)
            ->where('booking_number', $request->booking_number)
            ->where('id', '!=', $reservations_hotel->id)
            ->exists();
        if ($exists) {
            return redirect()->back()->withInput()->withErrors(['booking_number' => 'Booking number already exists in this branch.']);
        }

        // Check for double-booking / room conflict
        if (!empty($request->room_ids)) {
            foreach ($request->room_ids as $rId) {
                $roomObj = \App\Models\Room::find($rId);
                $isCurrentlyAssigned = \App\Models\ReservationRoom::where('reservation_id', $reservations_hotel->id)
                    ->where('room_id', $rId)
                    ->exists();

                if ($roomObj && in_array(strtolower($roomObj->status ?? ''), ['occupied', 'maintenance', 'out_of_service', 'cleaning']) && !$isCurrentlyAssigned) {
                    $statusLabel = ucfirst($roomObj->status);
                    return redirect()->back()->withInput()->withErrors([
                        'room_ids' => "Room {$roomObj->room_number} is currently {$statusLabel} and cannot be assigned to another guest."
                    ]);
                }
            }

            $checkInDate = \Carbon\Carbon::parse($request->check_in_date)->toDateString();
            $checkOutDate = \Carbon\Carbon::parse($request->check_out_date)->toDateString();

            $conflict = \App\Models\ReservationRoom::whereHas('reservation', function($q) use ($checkInDate, $checkOutDate, $reservations_hotel) {
                    $q->where('business_id', $reservations_hotel->business_id)
                      ->where('branch_id', $reservations_hotel->branch_id)
                      ->where('id', '!=', $reservations_hotel->id)
                      ->whereNotIn('status', ['cancelled', 'completed', 'checked_out'])
                      ->whereDate('check_in_date', '<', $checkOutDate)
                      ->whereDate('check_out_date', '>', $checkInDate);
                })
                ->whereIn('room_id', $request->room_ids)
                ->with(['room', 'reservation.guest'])
                ->first();

            if ($conflict) {
                $roomNum = $conflict->room->room_number ?? 'Selected room';
                $guestName = $conflict->reservation->guest->full_name ?? 'another guest';
                $resCheckIn = \Carbon\Carbon::parse($conflict->reservation->check_in_date)->format('d M Y');
                $resCheckOut = \Carbon\Carbon::parse($conflict->reservation->check_out_date)->format('d M Y');
                return redirect()->back()->withInput()->withErrors([
                    'room_ids' => "Room {$roomNum} is already reserved by {$guestName} from {$resCheckIn} to {$resCheckOut}. Please choose a different room or change dates."
                ]);
            }
        }

        $checkIn = \Carbon\Carbon::parse($request->check_in_date);
        $checkOut = \Carbon\Carbon::parse($request->check_out_date);
        $nights = max(1, $checkIn->diffInDays($checkOut));

        $primaryRoom = !empty($request->room_ids) ? \App\Models\Room::with('roomType')->find($request->room_ids[0]) : null;
        $roomRate = $primaryRoom ? ($primaryRoom->price_override ?? $primaryRoom->price ?? $primaryRoom->roomType?->base_price ?? 0) : ($reservations_hotel->room_rate ?? 0);
        $roomSubtotal = round($roomRate * $nights, 2);

        $discount = round((float)($request->discount ?? 0), 2);
        $tax = round((float)($request->tax ?? 0), 2);
        $additionalCharges = round((float)($request->additional_charges ?? 0), 2);
        $totalAmount = max(0, round(($roomSubtotal + $tax + $additionalCharges) - $discount, 2));

        $guestFolioService = app(\App\Services\GuestFolioService::class);
        $currency = $guestFolioService->resolveBusinessCurrency(auth()->user()->business);

        $updateData = array_merge($request->all(), [
            'room_rate' => $roomRate,
            'number_of_nights' => $nights,
            'room_subtotal' => $roomSubtotal,
            'currency' => $currency,
            'subtotal' => $roomSubtotal,
            'total_amount' => $totalAmount,
        ]);

        if ($request->payment_status === 'paid' && ($request->status === 'pending' || $reservations_hotel->status === 'pending')) {
            $updateData['status'] = 'confirmed';
        }

        $reservations_hotel->update($updateData);

        if ($request->has('room_ids')) {
            \App\Models\ReservationRoom::where('reservation_id', $reservations_hotel->id)->delete();
            foreach ($request->room_ids as $roomId) {
                $room = \App\Models\Room::with('roomType')->find($roomId);
                if ($room) {
                    $price = $room->price_override ?? $room->price ?? $room->roomType?->base_price ?? 0;
                    $rSubtotal = round($price * $nights, 2);
                    \App\Models\ReservationRoom::create([
                        'business_id' => $reservations_hotel->business_id,
                        'branch_id' => $reservations_hotel->branch_id,
                        'reservation_id' => $reservations_hotel->id,
                        'room_id' => $roomId,
                        'room_type_id' => $room->room_type_id,
                        'price_per_night' => $price,
                        'nights' => $nights,
                        'adults' => $request->adults ?? 1,
                        'children' => $request->children ?? 0,
                        'subtotal' => $roomSubtotal,
                        'status' => 'active',
                    ]);
                }
            }
        }

        return redirect()->route('tenant.reservations-hotel.index')->with('success', 'Reservation updated successfully.');
    }

    public function destroy(ReservationHotel $reservations_hotel)
    {
        $user = auth()->user();
        if ($reservations_hotel->business_id !== $user->business->id || (!$user->isBusinessOwner() && !$user->hasPermission('delete_reservations'))) {
            abort(403, 'Unauthorized access.');
        }

        $reservations_hotel->delete();

        return redirect()->route('tenant.reservations-hotel.index')->with('success', 'Reservation deleted successfully.');
    }

    public function quickCheckIn(ReservationHotel $reservations_hotel, \App\Services\GuestFolioService $guestFolioService)
    {
        if ($reservations_hotel->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        // Get the first room associated with this reservation
        $room = $reservations_hotel->rooms()->first();
        if (!$room) {
            return redirect()->back()->with('error', 'Please assign a room to this reservation before checking in.');
        }

        // Check if room is already occupied
        if ($room->status === 'occupied') {
            return redirect()->back()->with('error', 'Room ' . $room->room_number . ' is currently occupied.');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($reservations_hotel, $room, $guestFolioService) {
            // Create CheckIn record
            $checkIn = \App\Models\CheckIn::create([
                'business_id' => $reservations_hotel->business_id,
                'branch_id' => $reservations_hotel->branch_id,
                'reservation_id' => $reservations_hotel->id,
                'room_id' => $room->id,
                'guest_id' => $reservations_hotel->guest_id,
                'checked_in_by' => auth()->id(),
                'check_in_time' => now(),
                'adults' => $reservations_hotel->adults,
                'children' => $reservations_hotel->children,
                'room_rate' => $room->price_override ?? $room->roomType->base_price ?? 0,
                'deposit_amount' => 0,
                'status' => 'checked_in',
            ]);

            // Update room status
            $room->update(['status' => 'occupied']);

            // Update reservation status
            $reservations_hotel->update(['status' => 'checked_in']);

            // Automatically open GuestFolio for this CheckIn
            $guestFolioService->openForCheckIn($checkIn, auth()->id());
        });

        return redirect()->back()->with('success', 'Guest checked in successfully.');
    }

    public function quickCheckOut(
        ReservationHotel $reservations_hotel,
        \App\Services\Hotel\HousekeepingService $housekeepingService,
        \App\Services\GuestFolioService $guestFolioService
    ) {
        if ($reservations_hotel->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        $checkIn = \App\Models\CheckIn::where('reservation_id', $reservations_hotel->id)
            ->where('business_id', $reservations_hotel->business_id)
            ->where('status', 'checked_in')
            ->first();

        if (!$checkIn) {
            return redirect()->back()->with('error', 'No active check-in found for this reservation.');
        }

        // Locate Guest Folio if present
        $folio = \App\Models\GuestFolio::where('business_id', $reservations_hotel->business_id)
            ->where('check_in_id', $checkIn->id)
            ->first();

        // Calculate checkout values
        $roomCharges = $reservations_hotel->total_amount;
        $totalAmount = $roomCharges;
        $paidAmount = $reservations_hotel->paid_amount;
        $balance = $totalAmount - $paidAmount;

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($reservations_hotel, $checkIn, $roomCharges, $totalAmount, $paidAmount, $balance, $housekeepingService, $guestFolioService) {
                $checkInLocked = \App\Models\CheckIn::where('id', $checkIn->id)
                    ->where('business_id', $reservations_hotel->business_id)
                    ->lockForUpdate()
                    ->first();

                if (!$checkInLocked || $checkInLocked->status === 'checked_out') {
                    return;
                }

                \App\Models\Room::where('id', $checkInLocked->room_id)
                    ->where('business_id', $reservations_hotel->business_id)
                    ->lockForUpdate()
                    ->first();

                // Validate and close Guest Folio (enforces zero balance)
                $guestFolioService->closeForCheckOut($checkInLocked, auth()->id());

                // Create CheckOut record idempotently
                \App\Models\CheckOut::firstOrCreate(
                    ['check_in_id' => $checkInLocked->id],
                    [
                        'business_id' => $reservations_hotel->business_id,
                        'branch_id' => $reservations_hotel->branch_id,
                        'reservation_id' => $reservations_hotel->id,
                        'checked_out_by' => auth()->id(),
                        'check_out_time' => now(),
                        'room_charges' => $roomCharges,
                        'additional_charges' => 0,
                        'discount' => 0,
                        'tax' => 0,
                        'total_amount' => $totalAmount,
                        'paid_amount' => $paidAmount,
                        'balance' => $balance,
                        'notes' => 'Quick check-out from reservation page.',
                    ]
                );

                // Update CheckIn status
                $checkInLocked->update(['status' => 'checked_out']);

                // Close active guest conversations for this room/stay
                \App\Models\Conversation::where('check_in_id', $checkInLocked->id)
                    ->orWhere(function ($q) use ($checkInLocked) {
                        $q->where('room_id', $checkInLocked->room_id)
                          ->where('status', \App\Models\Conversation::STATUS_ACTIVE);
                    })
                    ->update([
                        'status' => \App\Models\Conversation::STATUS_CLOSED,
                        'closed_at' => now(),
                    ]);

                // Update reservation status
                $reservations_hotel->update(['status' => 'checked_out']);

                // Update ReservationRoom status
                \App\Models\ReservationRoom::where('reservation_id', $reservations_hotel->id)
                    ->where('room_id', $checkInLocked->room_id)
                    ->update(['status' => 'checked_out']);

                // Trigger Housekeeping checkout cleaning task idempotently (sets room to dirty & creates task)
                $housekeepingService->createCheckoutCleaning($checkInLocked);
            });

            return redirect()->back()->with('success', 'Guest checked out successfully.');
        } catch (\Illuminate\Validation\ValidationException $e) {
            $msg = collect($e->errors())->flatten()->first() ?? $e->getMessage();
            if ($folio && $folio->balance_due > 0) {
                return redirect()->route('tenant.guest-folios.show', $folio->id)
                    ->with('error', "{$msg} Please settle or review the Guest Folio to complete checkout.");
            }
            return redirect()->back()->with('error', $msg);
        } catch (\Throwable $e) {
            if ($folio && $folio->balance_due > 0) {
                return redirect()->route('tenant.guest-folios.show', $folio->id)
                    ->with('error', "Cannot complete checkout: Guest Folio #{$folio->folio_number} has an outstanding balance of {$folio->currency} " . number_format($folio->balance_due, 2) . ".");
            }
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function markAsPaid(ReservationHotel $reservations_hotel)
    {
        if ($reservations_hotel->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        $updateData = [
            'paid_amount' => $reservations_hotel->total_amount,
            'payment_status' => 'paid',
        ];

        if ($reservations_hotel->status === 'pending') {
            $updateData['status'] = 'confirmed';
        }

        $reservations_hotel->update($updateData);

        // Record payment on open Guest Folio if one exists
        $folio = $reservations_hotel->folios()->where('status', \App\Models\GuestFolio::STATUS_OPEN)->first();
        if ($folio && $folio->balance_due > 0) {
            app(\App\Services\GuestFolioPaymentService::class)->recordPayment($folio, [
                'amount' => $folio->balance_due,
                'payment_method' => 'cash',
                'notes' => 'Payment settled via Reservation Management',
            ]);
        }

        return redirect()->back()->with('success', 'Reservation payment marked as fully paid.');
    }

    public function verifyReservation(Request $request, ReservationHotel $reservations_hotel)
    {
        if ($reservations_hotel->business_id !== auth()->user()->business->id) {
            abort(403);
        }

        $paymentOption = $reservations_hotel->payment_option ?? 'full';
        $paidAmount = $reservations_hotel->paid_amount;
        $paymentStatus = $reservations_hotel->payment_status;

        if ($paymentOption === 'holding') {
            $holdingAmount = $reservations_hotel->holding_amount > 0 
                ? $reservations_hotel->holding_amount 
                : ($reservations_hotel->total_amount / 2);
            
            $paidAmount = max($paidAmount, $holdingAmount);
            $paymentStatus = $paidAmount >= $reservations_hotel->total_amount ? 'paid' : 'partially_paid';
        } else {
            $paidAmount = $reservations_hotel->total_amount;
            $paymentStatus = 'paid';
        }

        $updated = ReservationHotel::whereKey($reservations_hotel->id)
            ->whereIn('status', ['pending', 'waiting_verification'])
            ->update([
                'status' => 'confirmed',
                'paid_amount' => $paidAmount,
                'payment_status' => $paymentStatus,
            ]);

        if (!$updated) {
            if ($request->expectsJson()) {
                return response()->json(['message' => __('hotel_reservations.already_updated')], 409);
            }
            return redirect()->back()->with('error', __('hotel_reservations.already_updated'));
        }
        $reservations_hotel->forceFill([
            'status' => 'confirmed', 'paid_amount' => $paidAmount, 'payment_status' => $paymentStatus,
        ]);

        // SMTP and realtime delivery must not delay the verification response.
        \App\Jobs\NotifyVerifiedHotelReservation::dispatchAfterResponse(
            $reservations_hotel,
            auth()->user()->business->name ?? 'Stockflow Hotel'
        );

        if ($request->expectsJson()) {
            $response = response()->json([
                'message' => __('hotel_reservations.verified', ['booking' => $reservations_hotel->booking_number]),
                'status' => $reservations_hotel->status,
                'status_label' => __('messages.confirmed'),
                'paid_amount' => number_format($reservations_hotel->paid_amount, 2),
                'payment_status' => $reservations_hotel->payment_status,
            ]);
            // Allow clients to finish reading before after-response notifications run.
            return $response->header('Content-Length', strlen($response->getContent()));
        }

        return redirect()->back()->with('success', "Reservation #{$reservations_hotel->booking_number} has been verified and confirmed successfully!");
    }

    public function checkRoomAvailability(Request $request)
    {
        $user = auth()->user();
        $business = $user->business;
        $branchId = session('branch_id') ?? $business->branches()->where('status', 'active')->first()->id;

        $checkIn = $request->get('check_in_date');
        $checkOut = $request->get('check_out_date');
        $excludeReservationId = $request->get('exclude_reservation_id');

        if (!$checkIn || !$checkOut) {
            return response()->json(['unavailable_rooms' => []]);
        }

        $checkInDate = \Carbon\Carbon::parse($checkIn)->toDateString();
        $checkOutDate = \Carbon\Carbon::parse($checkOut)->toDateString();

        $conflictingRooms = \App\Models\ReservationRoom::whereHas('reservation', function($q) use ($checkInDate, $checkOutDate, $business, $branchId, $excludeReservationId) {
                $q->where('business_id', $business->id)
                  ->where('branch_id', $branchId)
                  ->whereNotIn('status', ['cancelled', 'completed', 'checked_out'])
                  ->whereDate('check_in_date', '<', $checkOutDate)
                  ->whereDate('check_out_date', '>', $checkInDate);
                if ($excludeReservationId) {
                    $q->where('id', '!=', $excludeReservationId);
                }
            })
            ->with(['room', 'reservation.guest'])
            ->get()
            ->map(function($resRoom) {
                return [
                    'room_id' => $resRoom->room_id,
                    'room_number' => $resRoom->room->room_number ?? '',
                    'guest_name' => $resRoom->reservation->guest->full_name ?? 'Guest',
                    'check_in' => \Carbon\Carbon::parse($resRoom->reservation->check_in_date)->format('d M Y'),
                    'check_out' => \Carbon\Carbon::parse($resRoom->reservation->check_out_date)->format('d M Y'),
                ];
            })->toArray();

        // Include currently occupied, maintenance, or out of service rooms
        $busyRooms = \App\Models\Room::where('business_id', $business->id)
            ->where('branch_id', $branchId)
            ->whereIn('status', ['occupied', 'maintenance', 'out_of_service', 'cleaning'])
            ->get();

        foreach ($busyRooms as $bRoom) {
            $alreadyIncluded = false;
            foreach ($conflictingRooms as $cr) {
                if ($cr['room_id'] == $bRoom->id) {
                    $alreadyIncluded = true;
                    break;
                }
            }
            if (!$alreadyIncluded) {
                $statusLabel = strtoupper($bRoom->status ?? 'OCCUPIED');
                
                $resRoom = \App\Models\ReservationRoom::where('room_id', $bRoom->id)
                    ->whereHas('reservation', function($q) use ($business, $branchId) {
                        $q->where('business_id', $business->id)
                          ->where('branch_id', $branchId)
                          ->whereNotIn('status', ['cancelled', 'completed', 'checked_out']);
                    })
                    ->with('reservation')
                    ->get()
                    ->sortByDesc(function($rr) {
                        return $rr->reservation->check_out_date ?? null;
                    })
                    ->first();

                $untilStr = ($resRoom && $resRoom->reservation) ? \Carbon\Carbon::parse($resRoom->reservation->check_out_date)->format('d M Y') : 'Occupied';

                $conflictingRooms[] = [
                    'room_id' => $bRoom->id,
                    'room_number' => $bRoom->room_number ?? '',
                    'guest_name' => "Current Occupant ({$statusLabel})",
                    'check_in' => 'Now',
                    'check_out' => $untilStr,
                ];
            }
        }

        return response()->json(['unavailable_rooms' => $conflictingRooms]);
    }
}
