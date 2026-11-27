<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Branch;
use App\Models\Business;
use App\Models\Guest;
use App\Models\ReservationHotel;
use App\Models\ReservationRoom;
use App\Models\Room;
use App\Models\RoomType;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

class HotelReservationApiController extends Controller
{
    /**
     * Resolve Business and Branch ID from Request.
     */
    private function resolveBranch(Request $request)
    {
        $bToken = $request->query('b') ?? $request->input('b');
        $branchId = $request->query('branch_id') ?? $request->input('branch_id');

        if ($bToken) {
            try {
                $decoded = base64_decode($bToken);
                if (is_numeric($decoded)) {
                    $branchId = $decoded;
                }
            } catch (\Exception $e) {}
        }

        if ($branchId) {
            $branch = Branch::find($branchId);
            if ($branch) {
                return $branch;
            }
        }

        // Fallback: search for a branch that has rooms or room types configured
        $branchWithRooms = Room::value('branch_id') ?? RoomType::value('branch_id');
        if ($branchWithRooms) {
            $branch = Branch::find($branchWithRooms);
            if ($branch) {
                return $branch;
            }
        }

        return Branch::where('status', 'active')->first() ?? Branch::first();
    }

    /**
     * GET /api/hotel/rooms
     * List all available rooms and room types for the hotel branch.
     */
    public function getRooms(Request $request)
    {
        $branch = $this->resolveBranch($request);

        if (!$branch) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hotel branch not found',
                'data' => [],
            ], 404);
        }

        $checkIn = $request->query('check_in') ?? $request->input('check_in');
        $checkOut = $request->query('check_out') ?? $request->input('check_out');

        // Identify reserved room IDs during date range if dates provided
        $reservedRoomIds = [];
        if ($checkIn && $checkOut) {
            try {
                $checkInDate = Carbon::parse($checkIn)->toDateString();
                $checkOutDate = Carbon::parse($checkOut)->toDateString();

                $reservedRoomIds = ReservationRoom::whereHas('reservation', function ($q) use ($checkInDate, $checkOutDate) {
                    $q->whereNotIn('status', ['cancelled', 'checked_out'])
                      ->where(function ($dateQ) use ($checkInDate, $checkOutDate) {
                          $dateQ->whereBetween('check_in_date', [$checkInDate, $checkOutDate])
                                ->orWhereBetween('check_out_date', [$checkInDate, $checkOutDate])
                                ->orWhere(function ($overlapQ) use ($checkInDate, $checkOutDate) {
                                    $overlapQ->where('check_in_date', '<=', $checkInDate)
                                             ->where('check_out_date', '>=', $checkOutDate);
                                });
                      });
                })->pluck('room_id')->filter()->unique()->toArray();
            } catch (\Exception $e) {}
        }

        // Fetch Room Types for this business branch
        $roomTypes = RoomType::where('business_id', $branch->business_id)
            ->where(function ($q) use ($branch) {
                $q->where('branch_id', $branch->id)
                  ->orWhereNull('branch_id');
            })
            ->get();

        if ($roomTypes->isEmpty()) {
            $roomTypes = RoomType::where('business_id', $branch->business_id)->get();
        }

        if ($roomTypes->isEmpty()) {
            $roomTypes = RoomType::all();
        }

        $groupedRooms = [];

        foreach ($roomTypes as $type) {
            // Find all physical rooms of this type
            $allRoomsForType = Room::where('room_type_id', $type->id)->get();

            if ($allRoomsForType->isEmpty()) {
                $allRoomsForType = Room::where('business_id', $branch->business_id)->get();
            }

            // Filter for unreserved & active rooms (exclude only maintenance/out of order)
            $availableRooms = $allRoomsForType->filter(function ($room) use ($reservedRoomIds) {
                $status = strtolower($room->status ?? 'available');
                if (in_array($status, ['maintenance', 'out_of_order', 'out_of_service'])) {
                    return false;
                }
                // Exclude rooms reserved during specified date range
                if (in_array($room->id, $reservedRoomIds)) {
                    return false;
                }
                return true;
            });

            $availableCount = $availableRooms->count();

            // Fallback: If no specific physical room matched, use all rooms of type as total count
            if ($availableCount === 0 && $allRoomsForType->count() > 0) {
                $availableRooms = $allRoomsForType;
                $availableCount = $allRoomsForType->count();
            }

            $price = $type->base_price > 0 ? $type->base_price : 150000;

            // Collect images
            $images = [];
            if (!empty($type->images) && is_array($type->images)) {
                foreach ($type->images as $img) {
                    $images[] = str_starts_with($img, 'http') ? $img : asset('storage/' . $img);
                }
            }
            if (empty($images)) {
                $images = ['https://images.unsplash.com/photo-1618773928121-c32242e63f39?w=800&auto=format&fit=crop&q=80'];
            }

            $firstRoom = $availableRooms->first() ?? $allRoomsForType->first();

            $groupedRooms[] = [
                'id' => $type->id,
                'room_type_id' => $type->id,
                'room_id' => $firstRoom ? $firstRoom->id : null,
                'name' => $type->name,
                'category' => $type->name,
                'badge' => $availableCount . ($availableCount === 1 ? ' Room Available' : ' Rooms Available'),
                'badgeType' => 'popular',
                'description' => $type->description ?: null,
                'guests' => $type->capacity ? ($type->capacity . ' Guests') : null,
                'capacity' => $type->capacity ?: null,
                'beds' => $type->beds ?? $type->bed_type ?? null,
                'size' => $type->size ?? $type->area ?? null,
                'price' => 'TZS ' . number_format($price, 0),
                'raw_price' => (float)$price,
                'amenities' => !empty($type->amenities) ? $type->amenities : [],
                'image' => $images[0],
                'images' => $images,
                'available_count' => $availableCount,
                'available_room_numbers' => $availableRooms->pluck('room_number')->toArray(),
                'available_room_ids' => $availableRooms->pluck('id')->toArray(),
                'popular' => true,
            ];
        }

        return response()->json([
            'status' => 'success',
            'branch' => [
                'id' => $branch->id,
                'name' => $branch->name,
                'phone' => $branch->phone,
                'address' => $branch->address,
            ],
            'data' => $groupedRooms,
            'room_types' => $groupedRooms,
        ]);
    }

    /**
     * POST /api/hotel/reservations
     * Create a new reservation from guest storefront.
     */
    public function makeReservation(Request $request)
    {
        $request->validate(['client_request_id' => 'nullable|uuid']);
        $key = $request->input('client_request_id');
        if (!$key) {
            return DB::transaction(fn () => $this->createGuestReservation($request));
        }
        $fingerprint = hash('sha256', json_encode($request->except('client_request_id')));
        $existing = ReservationHotel::where('client_request_id', $key)->first();
        if ($existing) {
            return $this->repeatReservationResponse($existing, $fingerprint);
        }
        $request->attributes->set('reservation_fingerprint', $fingerprint);
        try {
            return DB::transaction(fn () => $this->createGuestReservation($request));
        } catch (\Illuminate\Database\QueryException $exception) {
            // A concurrent retry may have inserted this unique request ID first.
            $existing = ReservationHotel::where('client_request_id', $key)->first();
            if (!$existing) {
                throw $exception;
            }
            return $this->repeatReservationResponse($existing, $fingerprint);
        }
    }

    private function repeatReservationResponse(ReservationHotel $reservation, string $fingerprint)
    {
        if (!hash_equals((string)$reservation->request_fingerprint, $fingerprint)) {
            return response()->json(['status' => 'error', 'message' => 'This request has different booking details. Please start a new request.'], 409);
        }
        return $this->guestReservationResponse($reservation, 200);
    }

    private function createGuestReservation(Request $request)
    {
        $branch = $this->resolveBranch($request);

        if (!$branch) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hotel branch invalid or not found',
            ], 404);
        }

        $validated = $request->validate([
            'guest_name' => 'required|string|max:255',
            'guest_email' => 'nullable|email|max:255',
            'guest_phone' => 'required|string|max:50',
            'gender' => 'nullable|string|max:20',
            'nationality' => 'nullable|string|max:100',
            'id_type' => 'nullable|string|max:50',
            'id_number' => 'nullable|string|max:100',
            'address' => 'nullable|string|max:500',
            'room_id' => 'nullable',
            'room_type_id' => 'nullable',
            'check_in_date' => 'required|date',
            'check_out_date' => 'required|date|after:check_in_date',
            'adults' => 'nullable|integer|min:1',
            'children' => 'nullable|integer|min:0',
            'special_requests' => 'nullable|string|max:1000',
            'payment_option' => 'nullable|string|in:full,holding',
            'transaction_reference' => 'nullable|string|max:255',
            'payment_proof_image' => 'nullable|file|image|max:5120',
        ]);

        // Find or create guest record in 'guests' table
        $guest = Guest::firstOrCreate(
            [
                'business_id' => $branch->business_id,
                'phone' => $validated['guest_phone'],
            ],
            [
                'branch_id' => $branch->id,
                'full_name' => $validated['guest_name'],
                'email' => $validated['guest_email'] ?? null,
                'gender' => $validated['gender'] ?? null,
                'nationality' => $validated['nationality'] ?? null,
                'id_type' => $validated['id_type'] ?? null,
                'id_number' => $validated['id_number'] ?? null,
                'address' => $validated['address'] ?? null,
            ]
        );

        // Update guest with latest information submitted
        $guest->update([
            'full_name' => $validated['guest_name'],
            'email' => $validated['guest_email'] ?? $guest->email,
            'gender' => $validated['gender'] ?? $guest->gender,
            'nationality' => $validated['nationality'] ?? $guest->nationality,
            'id_type' => $validated['id_type'] ?? $guest->id_type,
            'id_number' => $validated['id_number'] ?? $guest->id_number,
            'address' => $validated['address'] ?? $guest->address,
        ]);

        // Determine Room
        $room = null;
        if (!empty($validated['room_id']) && is_numeric($validated['room_id'])) {
            $room = Room::find($validated['room_id']);
        }

        if (!$room) {
            $roomQuery = Room::where('business_id', $branch->business_id)
                ->where('branch_id', $branch->id);

            if (!empty($validated['room_type_id']) && is_numeric($validated['room_type_id'])) {
                $roomQuery->where('room_type_id', $validated['room_type_id']);
            }

            $room = $roomQuery->first();
        }

        // Calculate nights and price
        $checkIn = Carbon::parse($validated['check_in_date']);
        $checkOut = Carbon::parse($validated['check_out_date']);
        $nights = max(1, (int)$checkIn->diffInDays($checkOut));

        $pricePerNight = 150000;
        if ($room) {
            $pricePerNight = $room->price_override > 0 ? $room->price_override : ($room->roomType ? $room->roomType->base_price : 150000);
        } elseif (!empty($validated['room_type_id']) && is_numeric($validated['room_type_id'])) {
            $type = RoomType::find($validated['room_type_id']);
            if ($type) $pricePerNight = $type->base_price;
        }

        $subtotal = $pricePerNight * $nights;
        $totalAmount = $subtotal;
        $paymentOption = $validated['payment_option'] ?? 'full';
        $holdingAmount = $paymentOption === 'holding' ? ($totalAmount / 2) : 0;
        $bookingNumber = 'BK-' . strtoupper(Str::random(8));

        // Handle payment proof image upload if provided during reservation creation
        $paymentProofImage = null;
        if ($request->hasFile('payment_proof_image')) {
            $file = $request->file('payment_proof_image');
            $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
            $destinationPath = public_path('payment_proofs');
            if (!file_exists($destinationPath)) {
                mkdir($destinationPath, 0755, true);
            }
            $file->move($destinationPath, $filename);
            $paymentProofImage = 'payment_proofs/' . $filename;
        }

        $initialStatus = $paymentProofImage ? 'waiting_verification' : 'pending';

        $ownerUser = \App\Models\User::where('business_id', $branch->business_id)->first();
        $createdBy = $ownerUser ? $ownerUser->id : 1;

        $reservation = ReservationHotel::create([
            'business_id' => $branch->business_id,
            'branch_id' => $branch->id,
            'guest_id' => $guest->id,
            'booking_number' => $bookingNumber,
            'booking_source' => 'online_guest_portal',
            'client_request_id' => $request->input('client_request_id'),
            'request_fingerprint' => $request->attributes->get('reservation_fingerprint'),
            'check_in_date' => $checkIn->toDateString(),
            'check_out_date' => $checkOut->toDateString(),
            'adults' => $validated['adults'] ?? 2,
            'children' => $validated['children'] ?? 0,
            'special_requests' => $validated['special_requests'] ?? null,
            'subtotal' => $subtotal,
            'discount' => 0,
            'tax' => 0,
            'total_amount' => $totalAmount,
            'paid_amount' => 0,
            'payment_status' => 'unpaid',
            'payment_proof_image' => $paymentProofImage,
            'transaction_reference' => $validated['transaction_reference'] ?? null,
            'payment_option' => $paymentOption,
            'holding_amount' => $holdingAmount,
            'status' => $initialStatus,
            'created_by' => $createdBy,
        ]);

        if ($room) {
            ReservationRoom::create([
                'business_id' => $branch->business_id,
                'branch_id' => $branch->id,
                'reservation_id' => $reservation->id,
                'room_id' => $room->id,
                'room_type_id' => $room->room_type_id,
                'price_per_night' => $pricePerNight,
                'nights' => $nights,
                'adults' => $validated['adults'] ?? 2,
                'children' => $validated['children'] ?? 0,
                'subtotal' => $subtotal,
                'status' => 'confirmed',
            ]);
        }

        // Return the booking before connecting to the external broadcast service.
        DB::afterCommit(function () use ($reservation) {
            app(\App\Services\Hotel\ReservationNotification::class)->afterResponse($reservation);
        });
        return $this->guestReservationResponse($reservation, 201);
    }

    private function guestReservationResponse(ReservationHotel $reservation, int $status)
    {
        $reservation->loadMissing(['guest', 'rooms']);
        $settings = \App\Models\Setting::where('business_id', $reservation->business_id)->first();
        $paymentDetails = [];
        foreach (['lipa_namba', 'lipa_name', 'lipa_operator', 'bank_name', 'bank_account_number', 'bank_account_name', 'payment_instructions'] as $field) {
            $paymentDetails[$field] = $settings?->$field;
        }
        return response()->json([
            'status' => 'success',
            'message' => 'Reservation received.',
            'data' => [
                'booking_number' => $reservation->booking_number,
                'cancellation_token' => $this->cancellationToken($reservation),
                'reservation' => $reservation,
                'room_name' => $reservation->rooms->first()?->name ?? 'Reserved Suite',
                'nights' => max(1, (int)Carbon::parse($reservation->check_in_date)->diffInDays(Carbon::parse($reservation->check_out_date))),
                'total_price' => 'TZS ' . number_format($reservation->total_amount, 0),
                'holding_amount' => 'TZS ' . number_format($reservation->holding_amount ?? 0, 0),
                'payment_option' => $reservation->payment_option,
                'status' => $reservation->status,
                'payment_status' => $reservation->payment_status,
                'payment_details' => $paymentDetails,
            ],
        ], $status);
    }

    // Issued only when the guest creates the booking; never exposed by public
    // lookups or broadcasts. The booking reference alone cannot authorize cancellation.
    private function cancellationToken(ReservationHotel $reservation): string
    {
        return hash_hmac('sha256', 'hotel-cancel:' . $reservation->id . ':' . $reservation->booking_number, config('app.key'));
    }

    public function cancelReservation(Request $request, $booking_number)
    {
        $validated = $request->validate(['cancellation_token' => 'required|string|size:64']);
        $result = DB::transaction(function () use ($validated, $booking_number) {
            $reservation = ReservationHotel::where('booking_number', $booking_number)->lockForUpdate()->first();
            if (!$reservation || !hash_equals($this->cancellationToken($reservation), $validated['cancellation_token'])) {
                return response()->json(['status' => 'error', 'message' => 'This cancellation link is invalid. Please contact reception.'], 403);
            }
            if ($reservation->status === 'cancelled') {
                return $reservation;
            }
            if (!in_array($reservation->status, ['pending', 'waiting_verification', 'under_review', 'in_progress', 'confirmed', 'approved'], true)) {
                return response()->json(['status' => 'error', 'message' => 'This reservation cannot be cancelled online. Please contact reception.'], 409);
            }
            // Keep payment records intact: cancelling never implies a refund.
            $reservation->update(['status' => 'cancelled']);
            return $reservation;
        });
        if (!$result instanceof ReservationHotel) {
            return $result;
        }
        try {
            event(new \App\Events\NewReservationEvent($result));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Reservation cancelled; notification failed: ' . $e->getMessage());
        }
        return response()->json([
            'status' => 'success',
            'message' => 'Reservation cancelled. Contact the hotel about any payment refund.',
            'data' => ['booking_number' => $result->booking_number, 'status' => 'cancelled'],
        ]);
    }

    /**
     * GET /api/hotel/reservations/{booking_number}
     * Restore reservation state & workflow details by booking reference.
     */
    public function getReservationStatus(Request $request, $booking_number)
    {
        $reservation = ReservationHotel::where('booking_number', $booking_number)
            ->with(['guest', 'rooms.roomType', 'branch'])
            ->first();

        if (!$reservation) {
            return response()->json([
                'status' => 'error',
                'message' => 'Reservation not found for booking reference: ' . $booking_number,
            ], 404);
        }

        $firstRoom = $reservation->rooms->first();
        $roomName = $firstRoom ? ($firstRoom->name ?? $firstRoom->roomType?->name ?? 'Reserved Suite') : 'Reserved Suite';

        $checkIn = Carbon::parse($reservation->check_in_date);
        $checkOut = Carbon::parse($reservation->check_out_date);
        $nights = max(1, (int)$checkIn->diffInDays($checkOut));

        $settings = \App\Models\Setting::where('business_id', $reservation->business_id)->first();
        $paymentDetails = [
            'lipa_namba' => $settings->lipa_namba ?? null,
            'lipa_name' => $settings->lipa_name ?? null,
            'lipa_operator' => $settings->lipa_operator ?? null,
            'bank_name' => $settings->bank_name ?? null,
            'bank_account_number' => $settings->bank_account_number ?? null,
            'bank_account_name' => $settings->bank_account_name ?? null,
            'payment_instructions' => $settings->payment_instructions ?? null,
        ];

        return response()->json([
            'status' => 'success',
            'data' => [
                'booking_number' => $reservation->booking_number,
                'reservation_id' => $reservation->id,
                'status' => $reservation->status,
                'payment_status' => $reservation->payment_status,
                'payment_option' => $reservation->payment_option ?? 'full',
                'total_amount' => (float)$reservation->total_amount,
                'formatted_total_amount' => 'TZS ' . number_format($reservation->total_amount, 0),
                'holding_amount' => (float)($reservation->holding_amount ?? 0),
                'formatted_holding_amount' => 'TZS ' . number_format($reservation->holding_amount ?? 0, 0),
                'paid_amount' => (float)$reservation->paid_amount,
                'transaction_reference' => $reservation->transaction_reference,
                'payment_proof_url' => $reservation->payment_proof_url,
                'guest' => [
                    'fullName' => $reservation->guest?->full_name ?? '',
                    'email' => $reservation->guest?->email ?? '',
                    'phone' => $reservation->guest?->phone ?? '',
                    'gender' => $reservation->guest?->gender ?? 'Male',
                    'nationality' => $reservation->guest?->nationality ?? 'Tanzanian',
                    'idType' => $reservation->guest?->id_type ?? 'National ID (NIDA)',
                    'idNumber' => $reservation->guest?->id_number ?? '',
                    'address' => $reservation->guest?->address ?? '',
                ],
                'room' => [
                    'id' => $firstRoom?->id,
                    'name' => $roomName,
                    'price' => 'TZS ' . number_format($firstRoom?->pivot?->price_per_night ?? ($reservation->total_amount / $nights), 0),
                    'raw_price' => (float)($firstRoom?->pivot?->price_per_night ?? ($reservation->total_amount / $nights)),
                ],
                'check_in_date' => $reservation->check_in_date,
                'check_out_date' => $reservation->check_out_date,
                'nights' => $nights,
                'adults' => $reservation->adults,
                'children' => $reservation->children,
                'special_requests' => $reservation->special_requests,
                'payment_details' => $paymentDetails,
                'created_at' => $reservation->created_at->toIso8601String(),
            ]
        ]);
    }

    /**
     * POST /api/hotel/reservations/{booking_number}/upload-proof
     * Upload payment proof screenshot and transaction code for an active reservation.
     */
    public function uploadPaymentProof(Request $request, $booking_number)
    {
        $reservation = ReservationHotel::where('booking_number', $booking_number)->first();

        if (!$reservation) {
            return response()->json([
                'status' => 'error',
                'message' => 'Reservation not found for booking reference: ' . $booking_number,
            ], 404);
        }

        if (in_array($reservation->status, ['cancelled', 'rejected', 'checked_out', 'completed'], true)) {
            return response()->json(['status' => 'error', 'message' => 'This reservation is no longer active.'], 409);
        }


        $validated = $request->validate([
            'payment_proof_image' => 'required|file|image|max:5120',
            'transaction_reference' => 'nullable|string|max:255',
            'payment_option' => 'nullable|string|in:full,holding',
        ]);

        $file = $request->file('payment_proof_image');
        $filename = time() . '_' . Str::random(8) . '.' . $file->getClientOriginalExtension();
        $destinationPath = public_path('payment_proofs');
        if (!file_exists($destinationPath)) {
            mkdir($destinationPath, 0755, true);
        }
        $file->move($destinationPath, $filename);
        $paymentProofImage = 'payment_proofs/' . $filename;

        $updateData = [
            'payment_proof_image' => $paymentProofImage,
            'status' => 'waiting_verification',
        ];

        if (!empty($validated['transaction_reference'])) {
            $updateData['transaction_reference'] = $validated['transaction_reference'];
        }

        if (!empty($validated['payment_option'])) {
            $updateData['payment_option'] = $validated['payment_option'];
            if ($validated['payment_option'] === 'holding' && $reservation->holding_amount <= 0) {
                $updateData['holding_amount'] = $reservation->total_amount / 2;
            }
        }

        $updated = ReservationHotel::whereKey($reservation->id)
            ->whereNotIn('status', ['cancelled', 'rejected', 'checked_out', 'completed'])
            ->update($updateData);
        if (!$updated) {
            \Illuminate\Support\Facades\File::delete(public_path($paymentProofImage));
            return response()->json(['status' => 'error', 'message' => 'This reservation is no longer active.'], 409);
        }
        $reservation->refresh();

        // Re-broadcast updated reservation event to Receptionist Dashboard
        try {
            event(new \App\Events\NewReservationEvent($reservation));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('❌ [API UPLOAD PROOF] Reverb Broadcast Error: ' . $e->getMessage());
        }

        return response()->json([
            'status' => 'success',
            'message' => 'Payment proof uploaded successfully! Your reservation is now waiting for receptionist verification.',
            'data' => [
                'booking_number' => $reservation->booking_number,
                'status' => $reservation->status,
                'payment_proof_url' => $reservation->payment_proof_url,
                'transaction_reference' => $reservation->transaction_reference,
                'payment_option' => $reservation->payment_option,
                'holding_amount' => 'TZS ' . number_format($reservation->holding_amount, 0),
            ]
        ]);
    }

    /**
     * POST /api/hotel/reservations/{booking_number}/verify
     * Backend verification endpoint to mark reservation as confirmed & update paid amount.
     */
    public function verifyReservation(Request $request, $booking_number)
    {
        $reservation = ReservationHotel::where('booking_number', $booking_number)->first();

        if (!$reservation) {
            return response()->json([
                'status' => 'error',
                'message' => 'Reservation not found for booking reference: ' . $booking_number,
            ], 404);
        }

        if (in_array($reservation->status, ['cancelled', 'rejected', 'checked_out', 'completed'], true)) {
            return response()->json(['status' => 'error', 'message' => 'This reservation is no longer active.'], 409);
        }


        $paymentOption = $reservation->payment_option ?? 'full';
        $paidAmount = $reservation->paid_amount;

        if ($paymentOption === 'holding') {
            $holdingAmount = $reservation->holding_amount > 0 
                ? $reservation->holding_amount 
                : ($reservation->total_amount / 2);
            $paidAmount = max($paidAmount, $holdingAmount);
            $paymentStatus = $paidAmount >= $reservation->total_amount ? 'paid' : 'partially_paid';
        } else {
            $paidAmount = $reservation->total_amount;
            $paymentStatus = 'paid';
        }

        $updated = ReservationHotel::whereKey($reservation->id)
            ->whereNotIn('status', ['cancelled', 'rejected', 'checked_out', 'completed'])
            ->update([
                'status' => 'confirmed',
                'paid_amount' => $paidAmount,
                'payment_status' => $paymentStatus,
            ]);
        if (!$updated) {
            return response()->json(['status' => 'error', 'message' => 'This reservation is no longer active.'], 409);
        }
        $reservation->refresh();

        // Broadcast real-time update
        try {
            event(new \App\Events\NewReservationEvent($reservation));
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('❌ [API VERIFY] Reverb Broadcast Error: ' . $e->getMessage());
        }

        // Automated confirmation email dispatch
        if (!empty($reservation->guest?->email)) {
            try {
                $guestEmail = $reservation->guest->email;
                $guestName = e($reservation->guest->full_name);
                $bookingNo = e($reservation->booking_number);
                $checkIn = e($reservation->check_in_date);
                $checkOut = e($reservation->check_out_date);
                $totalAmount = number_format($reservation->total_amount, 0);
                $paidAmount = number_format($reservation->paid_amount, 0);

                \Illuminate\Support\Facades\Mail::html("
                    <div style='font-family: Arial, sans-serif; max-width: 600px; margin: 0 auto; background: #0f172a; color: #ffffff; padding: 30px; border-radius: 16px; border: 1px solid #1e293b;'>
                        <div style='text-align: center; margin-bottom: 24px;'>
                            <h1 style='color: #10b981; margin-bottom: 8px;'>🎉 Reservation Confirmed!</h1>
                            <p style='color: #94a3b8; font-size: 14px;'>Dear {$guestName}, your hotel reservation has been verified & confirmed.</p>
                        </div>
                        <div style='background: #1e293b; padding: 20px; border-radius: 12px; margin-bottom: 20px;'>
                            <table style='width: 100%; color: #ffffff; font-size: 14px;' cellpadding='8'>
                                <tr><td><strong>Booking Reference:</strong></td><td style='color: #f59e0b; font-weight: bold;'>#{$bookingNo}</td></tr>
                                <tr><td><strong>Check-in Date:</strong></td><td>{$checkIn}</td></tr>
                                <tr><td><strong>Check-out Date:</strong></td><td>{$checkOut}</td></tr>
                                <tr><td><strong>Total Amount:</strong></td><td>TZS {$totalAmount}</td></tr>
                                <tr><td><strong>Amount Paid:</strong></td><td style='color: #10b981; font-weight: bold;'>TZS {$paidAmount}</td></tr>
                                <tr><td><strong>Status:</strong></td><td><span style='background: #10b981; color: #fff; padding: 4px 12px; border-radius: 12px; font-weight: bold; font-size: 12px;'>CONFIRMED</span></td></tr>
                            </table>
                        </div>
                        <p style='color: #94a3b8; font-size: 13px; text-align: center;'>We look forward to hosting you! If you have any questions, please contact reception.</p>
                    </div>
                ", function ($message) use ($guestEmail, $bookingNo) {
                    $message->to($guestEmail)
                            ->subject("Reservation Confirmed - Booking #{$bookingNo}");
                });
                \Illuminate\Support\Facades\Log::info("📧 Automated confirmation email dispatched to {$guestEmail} for Booking #{$bookingNo}");
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error("❌ Failed to send reservation confirmation email: " . $e->getMessage());
            }
        }

        return response()->json([
            'status' => 'success',
            'message' => "Reservation #{$reservation->booking_number} verified and confirmed successfully!",
            'data' => [
                'booking_number' => $reservation->booking_number,
                'status' => $reservation->status,
                'payment_status' => $reservation->payment_status,
                'paid_amount' => (float)$reservation->paid_amount,
                'formatted_paid_amount' => 'TZS ' . number_format($reservation->paid_amount, 0),
            ]
        ]);
    }

    /**
     * GET /api/hotel/info
     * Fetch real hotel/branch profile, facilities, timings, contact info, and lounge gallery.
     */
    public function getHotelInfo(Request $request)
    {
        $branch = $this->resolveBranch($request);

        if (!$branch) {
            return response()->json([
                'status' => 'error',
                'message' => 'Hotel branch not found',
            ], 404);
        }

        $business = $branch->business;

        $loungeImages = \App\Models\LoungeImage::where('business_id', $branch->business_id)
            ->where('is_active', true)
            ->orderBy('sort_order', 'asc')
            ->latest()
            ->get()
            ->map(function ($img) {
                return [
                    'id' => $img->id,
                    'title' => $img->title ?: 'Front Lounge',
                    'description' => $img->description,
                    'image_url' => str_starts_with($img->image_path, 'http') ? $img->image_path : asset('storage/' . $img->image_path),
                ];
            });

        $additionalInfo = is_array($branch->additional_information) ? $branch->additional_information : [];
        $facilities = isset($additionalInfo['facilities']) && is_array($additionalInfo['facilities']) ? $additionalInfo['facilities'] : null;

        $logo = !empty($branch->logo) 
            ? (str_starts_with($branch->logo, 'http') ? $branch->logo : asset('storage/' . $branch->logo))
            : null;

        $heroImage = $logo ?: 'https://images.unsplash.com/photo-1542314831-068cd1dbfeeb?w=1400&auto=format&fit=crop&q=80';

        $checkInTime = $branch->opening_time ? date('g:i A', strtotime($branch->opening_time)) : ($additionalInfo['check_in_time'] ?? null);
        $checkOutTime = $branch->closing_time ? date('g:i A', strtotime($branch->closing_time)) : ($additionalInfo['check_out_time'] ?? null);
        $wifiStatus = $additionalInfo['wifi_status'] ?? null;
        $breakfastHours = $additionalInfo['breakfast_hours'] ?? null;

        $totalRooms = Room::where('business_id', $branch->business_id)
            ->where('branch_id', $branch->id)
            ->count();

        return response()->json([
            'status' => 'success',
            'data' => [
                'branch_id' => $branch->id,
                'name' => $branch->name ?: ($business?->name ?? 'Hotel & Suites'),
                'business_name' => $business?->name,
                'tagline' => $additionalInfo['tagline'] ?? null,
                'description' => $branch->description ?: ($business?->description ?? null),
                'logo' => $logo,
                'hero_image' => $heroImage,
                'phone' => $branch->phone ?: ($branch->whatsapp_number ?: null),
                'whatsapp_number' => $branch->whatsapp_number,
                'email' => $branch->email ?: ($business?->email ?? null),
                'address' => $branch->address ?: (($branch->city ? $branch->city . ', ' : '') . ($branch->country ?? '')),
                'city' => $branch->city,
                'country' => $branch->country,
                'check_in_time' => $checkInTime,
                'check_out_time' => $checkOutTime,
                'wifi_status' => $wifiStatus,
                'breakfast_hours' => $breakfastHours,
                'facilities' => $facilities,
                'total_rooms' => $totalRooms,
                'lounge_images' => $loungeImages,
            ]
        ]);
    }

    /**
     * GET /api/hotel/branches
     * Fetch all active hotel branches for directory listing.
     */
    public function getHotelBranches(Request $request)
    {
        $branches = Branch::where('status', 'active')
            ->with(['business.category'])
            ->get()
            ->map(function ($branch) {
                $minPrice = RoomType::where('business_id', $branch->business_id)
                    ->min('base_price');
                if (!$minPrice) {
                    $minPrice = Room::where('business_id', $branch->business_id)
                        ->whereNotNull('price_override')
                        ->min('price_override');
                }

                $logo = !empty($branch->logo)
                    ? (str_starts_with($branch->logo, 'http') ? $branch->logo : asset('storage/' . $branch->logo))
                    : null;

                return [
                    'id' => $branch->id,
                    'name' => $branch->name ?: ($branch->business->name ?? 'Hotel Branch'),
                    'address' => $branch->address ?: ($branch->city ?? 'Tanzania'),
                    'city' => $branch->city ?: ($branch->address ? explode(',', $branch->address)[0] : 'Tanzania'),
                    'logo' => $logo,
                    'email' => $branch->email,
                    'phone' => $branch->phone ?: $branch->phone_number,
                    'starting_price' => $minPrice ?: 85000,
                    'business' => [
                        'id' => $branch->business_id,
                        'name' => $branch->business->name ?? $branch->name,
                        'category_id' => $branch->business->business_category_id ?? 2,
                        'category' => [
                            'id' => $branch->business->category->id ?? 2,
                            'name' => $branch->business->category->name ?? 'Hotel & Guest Lounge',
                            'slug' => $branch->business->category->slug ?? 'hotel-guest-lounge'
                        ]
                    ]
                ];
            });

        return response()->json([
            'status' => 'success',
            'data' => $branches
        ]);
    }
}
