<?php

namespace App\Services;

use App\Models\Business;
use App\Models\CheckIn;
use App\Models\GuestFolio;
use App\Models\ReservationHotel;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class GuestFolioService
{
    /**
     * Open a new GuestFolio for a CheckIn or return the existing one.
     * Concurrency-safe, tenant-validated, and idempotent.
     *
     * @param CheckIn $checkIn
     * @param int|null $createdBy
     * @return GuestFolio
     */
    public function openForCheckIn(CheckIn $checkIn, ?int $createdBy = null): GuestFolio
    {
        return DB::transaction(function () use ($checkIn, $createdBy) {
            // 1. Reload CheckIn with pessimistic lock
            $checkInRecord = CheckIn::query()
                ->whereKey($checkIn->id)
                ->lockForUpdate()
                ->firstOrFail();

            // 2. Lock Business row to serialize folio number generation per business tenant
            $business = Business::query()
                ->whereKey($checkInRecord->business_id)
                ->lockForUpdate()
                ->firstOrFail();

            // 3. Idempotency check: return existing folio for this business + check_in
            $existing = GuestFolio::query()
                ->where('business_id', $business->id)
                ->where('check_in_id', $checkInRecord->id)
                ->first();

            if ($existing) {
                return $existing;
            }

            // 4. Generate next concurrency-safe folio number (under business lock)
            $folioNumber = GuestFolio::generateFolioNumber($business->id);

            // 5. Resolve currency from trusted business settings / config fallback
            $currency = $this->resolveBusinessCurrency($business);

            // 6. Create folio using trusted server-side relationships
            $folio = GuestFolio::where('business_id', $business->id)
                ->where('check_in_id', $checkInRecord->id)
                ->first();

            if (!$folio) {
                $folio = GuestFolio::create([
                    'business_id' => $business->id,
                    'branch_id' => $checkInRecord->branch_id,
                    'folio_number' => $folioNumber,
                    'guest_id' => $checkInRecord->guest_id,
                    'reservation_id' => $checkInRecord->reservation_id,
                    'check_in_id' => $checkInRecord->id,
                    'currency' => $currency,
                    'status' => GuestFolio::STATUS_OPEN,
                    'payment_status' => GuestFolio::PAYMENT_STATUS_UNPAID,
                    'opened_at' => now(),
                    'subtotal' => 0.00,
                    'discount_total' => 0.00,
                    'tax_total' => 0.00,
                    'charges_total' => 0.00,
                    'payments_total' => 0.00,
                    'balance_due' => 0.00,
                    'created_by' => $createdBy,
                ]);
            }

            // 7. Post Initial Room Charge using GuestFolioPostingService
            $postingService = app(GuestFolioPostingService::class);
            $reservation = $checkInRecord->reservation_id ? ReservationHotel::find($checkInRecord->reservation_id) : null;

            if ($reservation) {
                $roomRate = (float)($reservation->room_rate > 0 ? $reservation->room_rate : $checkInRecord->room_rate);
                $nights = (int)($reservation->number_of_nights > 0 ? $reservation->number_of_nights : 1);
                $roomSubtotal = (float)($reservation->room_subtotal > 0 ? $reservation->room_subtotal : round($roomRate * $nights, 2));
            } else {
                $roomRate = (float)($checkInRecord->room_rate > 0 ? $checkInRecord->room_rate : ($checkInRecord->room?->price ?? 0));
                $nights = 1;
                $roomSubtotal = round($roomRate * $nights, 2);
            }

            $roomNumber = $checkInRecord->room?->room_number ?? 'N/A';
            $postingKey = "ROOM:CHECKIN:{$checkInRecord->id}:INITIAL";

            $postingService->postCharge($folio, [
                'category' => \App\Models\GuestFolioItem::CATEGORY_ROOM_CHARGE,
                'description' => "Room {$roomNumber} — {$nights} Night(s) Stay",
                'quantity' => $nights,
                'unit_price' => $roomRate,
                'subtotal' => $roomSubtotal,
                'total_amount' => $roomSubtotal,
                'room_id' => $checkInRecord->room_id,
                'source_type' => CheckIn::class,
                'source_id' => $checkInRecord->id,
                'posting_key' => $postingKey,
            ], $createdBy);

            // 8. If reservation has confirmed advance deposit (paid_amount > 0 and payment_status is paid/confirmed), allocate payment
            $isConfirmedDeposit = $reservation && (float)$reservation->paid_amount > 0 && in_array(strtolower($reservation->payment_status ?? ''), ['paid', 'confirmed']);
            if ($isConfirmedDeposit) {
                $paymentService = app(GuestFolioPaymentService::class);
                $depositAllocationKey = "DEPOSIT:RESERVATION:{$reservation->id}:FOLIO:{$folio->id}";

                $paymentService->recordPayment($folio, [
                    'payment_method' => \App\Models\GuestFolioPaymentAllocation::METHOD_DEPOSIT,
                    'amount' => (float)$reservation->paid_amount,
                    'currency' => $folio->currency,
                    'reference_number' => $reservation->transaction_reference ?? "RES-{$reservation->booking_number}",
                    'payment_date' => $reservation->created_at ?? now(),
                    'source_type' => ReservationHotel::class,
                    'source_id' => $reservation->id,
                    'allocation_key' => $depositAllocationKey,
                    'notes' => "Confirmed Advance Booking Deposit for Booking #{$reservation->booking_number}",
                ], $createdBy);
            }

            return $folio->fresh();
        });
    }

    /**
     * Close a GuestFolio upon successful checkout.
     * Concurrency-safe, tenant-validated, idempotent, and enforces zero balance.
     *
     * @param CheckIn $checkIn
     * @param int|null $closedBy
     * @return GuestFolio
     * @throws InvalidArgumentException|\DomainException|\Illuminate\Validation\ValidationException
     */
    public function closeForCheckOut(CheckIn $checkIn, ?int $closedBy = null): GuestFolio
    {
        return DB::transaction(function () use ($checkIn, $closedBy) {
            // 1. Search for Folio using business_id + check_in_id with pessimistic lock
            $folio = GuestFolio::query()
                ->where('business_id', $checkIn->business_id)
                ->where('check_in_id', $checkIn->id)
                ->lockForUpdate()
                ->first();

            if (!$folio) {
                throw new InvalidArgumentException("Guest Folio was not found for Check-In #{$checkIn->id}. Please resolve the Folio before Checkout.");
            }

            // 2. Validate tenant & entity integrity
            if ($folio->branch_id !== $checkIn->branch_id || $folio->guest_id !== $checkIn->guest_id) {
                throw new InvalidArgumentException("Tenant or entity mismatch detected on Guest Folio #{$folio->id}.");
            }
            if ($checkIn->reservation_id && $folio->reservation_id !== $checkIn->reservation_id) {
                throw new InvalidArgumentException("Reservation mismatch detected on Guest Folio #{$folio->id}.");
            }

            // 3. Status checks
            if ($folio->status === GuestFolio::STATUS_CLOSED) {
                return $folio; // Idempotent: already closed
            }

            if ($folio->status === GuestFolio::STATUS_VOID) {
                throw new \DomainException("Cannot checkout with a voided Guest Folio #{$folio->id}.");
            }

            // 4. Money-safe balance check (balance_due > 0 blocks checkout)
            $balanceDue = round((float) $folio->balance_due, 2);
            if ($balanceDue > 0.00) {
                $formattedBalance = number_format($balanceDue, 2);
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'check_in_id' => "Guest has an outstanding folio balance of {$folio->currency} {$formattedBalance}. Please settle the Folio before Checkout."
                ]);
            }

            // 5. Close Folio
            $folio->update([
                'status' => GuestFolio::STATUS_CLOSED,
                'closed_at' => now(),
                'closed_by' => $closedBy ?? auth()->id(),
            ]);

            return $folio->fresh();
        });
    }

    /**
     * Resolve currency for a business using trusted settings, app config, or fallback TZS.
     *
     * @param Business $business
     * @return string
     */
    public function resolveBusinessCurrency(Business $business): string
    {
        $settingCurrency = $business->settings?->currency;
        if (!empty($settingCurrency)) {
            return strtoupper(trim($settingCurrency));
        }

        $appCurrency = config('app.currency');
        if (!empty($appCurrency)) {
            return strtoupper(trim($appCurrency));
        }

        return 'TZS';
    }
}
