<?php

namespace App\Services;

use App\Models\GuestFolio;
use App\Models\GuestFolioItem;
use Illuminate\Support\Facades\DB;
use DomainException;
use InvalidArgumentException;

class GuestFolioPostingService
{
    /**
     * Post a Charge item to a GuestFolio.
     */
    public function postCharge(GuestFolio $folio, array $data, ?int $postedBy = null): GuestFolioItem
    {
        return $this->postEntry($folio, GuestFolioItem::TYPE_CHARGE, $data, $postedBy);
    }

    /**
     * Post a Credit (payment/deposit) item to a GuestFolio.
     */
    public function postCredit(GuestFolio $folio, array $data, ?int $postedBy = null): GuestFolioItem
    {
        return $this->postEntry($folio, GuestFolioItem::TYPE_CREDIT, $data, $postedBy);
    }

    /**
     * Post a Discount item to a GuestFolio.
     */
    public function postDiscount(GuestFolio $folio, array $data, ?int $postedBy = null): GuestFolioItem
    {
        return $this->postEntry($folio, GuestFolioItem::TYPE_DISCOUNT, $data, $postedBy);
    }

    /**
     * Post an Adjustment item to a GuestFolio.
     */
    public function postAdjustment(GuestFolio $folio, array $data, ?int $postedBy = null): GuestFolioItem
    {
        return $this->postEntry($folio, GuestFolioItem::TYPE_ADJUSTMENT, $data, $postedBy);
    }

    /**
     * Centralized posting method for all entry types.
     */
    protected function postEntry(GuestFolio $folio, string $entryType, array $data, ?int $postedBy = null): GuestFolioItem
    {
        return DB::transaction(function () use ($folio, $entryType, $data, $postedBy) {
            // 1. Lock Folio row and check status
            $lockedFolio = GuestFolio::where('id', $folio->id)->lockForUpdate()->firstOrFail();

            if ($lockedFolio->status !== GuestFolio::STATUS_OPEN) {
                throw new DomainException("Cannot post financial items to a {$lockedFolio->status} Guest Folio #{$lockedFolio->id}.");
            }

            $postingKey = $data['posting_key'] ?? null;

            // 2. Idempotency check via posting_key if provided
            if ($postingKey) {
                $existingItem = GuestFolioItem::where('business_id', $lockedFolio->business_id)
                    ->where('posting_key', $postingKey)
                    ->first();

                if ($existingItem) {
                    return $existingItem;
                }
            }

            // 3. Amount & quantity calculations
            $quantity = max(0.01, (float)($data['quantity'] ?? 1));
            $unitPrice = round((float)($data['unit_price'] ?? $data['total_amount'] ?? 0), 2);
            $subtotal = round($quantity * $unitPrice, 2);
            $discountAmount = round((float)($data['discount_amount'] ?? 0), 2);
            $taxAmount = round((float)($data['tax_amount'] ?? 0), 2);

            $totalAmount = isset($data['total_amount'])
                ? round((float)$data['total_amount'], 2)
                : round(($subtotal - $discountAmount) + $taxAmount, 2);

            // 4. Create GuestFolioItem
            $item = GuestFolioItem::create([
                'business_id' => $lockedFolio->business_id,
                'branch_id' => $lockedFolio->branch_id,
                'guest_folio_id' => $lockedFolio->id,
                'room_id' => $data['room_id'] ?? $lockedFolio->checkIn?->room_id,
                'entry_type' => $entryType,
                'category' => $data['category'] ?? GuestFolioItem::CATEGORY_ROOM_CHARGE,
                'description' => $data['description'] ?? 'Ledger Posting',
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
                'discount_amount' => $discountAmount,
                'tax_amount' => $taxAmount,
                'total_amount' => $totalAmount,
                'service_date' => $data['service_date'] ?? now()->toDateString(),
                'posted_at' => $data['posted_at'] ?? now(),
                'source_type' => $data['source_type'] ?? $data['reference_type'] ?? null,
                'source_id' => $data['source_id'] ?? $data['reference_id'] ?? null,
                'posting_key' => $postingKey,
                'status' => GuestFolioItem::STATUS_POSTED,
                'posted_by' => $postedBy ?? auth()->id(),
                'metadata' => $data['metadata'] ?? null,
            ]);

            // 5. Recalculate Folio totals and payment status
            $this->recalculateFolio($lockedFolio);

            return $item;
        });
    }

    /**
     * Void a posted GuestFolioItem.
     */
    public function voidItem(GuestFolioItem $item, string $reason, ?int $voidedBy = null): GuestFolioItem
    {
        return DB::transaction(function () use ($item, $reason, $voidedBy) {
            $folio = GuestFolio::where('id', $item->guest_folio_id)->lockForUpdate()->firstOrFail();

            if ($folio->status !== GuestFolio::STATUS_OPEN) {
                throw new DomainException("Cannot void ledger items on a {$folio->status} Guest Folio #{$folio->id}.");
            }

            if ($item->isVoided()) {
                return $item;
            }

            $item->update([
                'status' => GuestFolioItem::STATUS_VOIDED,
                'voided_by' => $voidedBy ?? auth()->id(),
                'voided_at' => now(),
                'void_reason' => $reason,
            ]);

            $this->recalculateFolio($folio);

            return $item->fresh();
        });
    }

    /**
     * Recalculate and update Folio financial totals and payment_status.
     */
    public function recalculateFolio(GuestFolio $folio): GuestFolio
    {
        return DB::transaction(function () use ($folio) {
            $lockedFolio = GuestFolio::where('id', $folio->id)->lockForUpdate()->firstOrFail();

            $activeItems = GuestFolioItem::where('guest_folio_id', $lockedFolio->id)
                ->where('status', GuestFolioItem::STATUS_POSTED)
                ->get();

            $subtotal = 0.00;
            $discountTotal = 0.00;
            $taxTotal = 0.00;
            $chargesTotal = 0.00;
            $paymentsTotal = 0.00;

            $creditsTotal = 0.00;

            foreach ($activeItems as $item) {
                $itemTotal = (float)$item->total_amount;
                $itemSubtotal = (float)$item->subtotal;
                $itemDiscount = (float)$item->discount_amount;
                $itemTax = (float)$item->tax_amount;

                $subtotal += $itemSubtotal;
                $taxTotal += $itemTax;
                $discountTotal += $itemDiscount;

                if ($item->entry_type === GuestFolioItem::TYPE_CHARGE || $item->entry_type === GuestFolioItem::TYPE_ADJUSTMENT) {
                    $chargesTotal += $itemTotal;
                } elseif ($item->entry_type === GuestFolioItem::TYPE_DISCOUNT) {
                    $discountTotal += $itemTotal;
                } elseif ($item->entry_type === GuestFolioItem::TYPE_CREDIT) {
                    $creditsTotal += $itemTotal;
                }
            }

            // Confirmed Payments Total from GuestFolioPaymentAllocation
            $postedAllocationsSum = (float) \App\Models\GuestFolioPaymentAllocation::where('guest_folio_id', $lockedFolio->id)
                ->where('status', \App\Models\GuestFolioPaymentAllocation::STATUS_POSTED)
                ->sum('amount');

            $subtotal = round($subtotal, 2);
            $discountTotal = round($discountTotal, 2);
            $taxTotal = round($taxTotal, 2);
            $chargesTotal = round($chargesTotal, 2);
            $creditsTotal = round($creditsTotal, 2);
            $postedAllocationsSum = round($postedAllocationsSum, 2);

            $paymentsTotal = round($postedAllocationsSum + $creditsTotal, 2);

            // Authoritative Balance Due Formula: (Charges + Taxes) - Discounts - Credits - Payments
            $grossCharges = round($chargesTotal + $taxTotal, 2);
            $balanceDue = round(($grossCharges - $discountTotal - $creditsTotal) - $postedAllocationsSum, 2);

            // Payment status determination
            if ($chargesTotal == 0.00 && $paymentsTotal == 0.00) {
                $paymentStatus = GuestFolio::PAYMENT_STATUS_UNPAID;
            } elseif ($balanceDue < 0.00) {
                $paymentStatus = GuestFolio::PAYMENT_STATUS_CREDIT;
            } elseif ($balanceDue == 0.00) {
                $paymentStatus = GuestFolio::PAYMENT_STATUS_PAID;
            } elseif ($paymentsTotal > 0.00) {
                $paymentStatus = GuestFolio::PAYMENT_STATUS_PARTIAL;
            } else {
                $paymentStatus = GuestFolio::PAYMENT_STATUS_UNPAID;
            }

            $lockedFolio->update([
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'tax_total' => $taxTotal,
                'charges_total' => $chargesTotal,
                'payments_total' => $paymentsTotal,
                'balance_due' => $balanceDue,
                'payment_status' => $paymentStatus,
            ]);

            if ($lockedFolio->reservation_id) {
                $reservation = \App\Models\ReservationHotel::find($lockedFolio->reservation_id);
                if ($reservation) {
                    $resStatus = ($paymentStatus === GuestFolio::PAYMENT_STATUS_PAID || $paymentStatus === GuestFolio::PAYMENT_STATUS_CREDIT) 
                        ? 'paid' 
                        : ($paymentsTotal > 0 ? 'partial' : 'unpaid');
                    
                    $reservation->update([
                        'paid_amount' => $paymentsTotal,
                        'payment_status' => $resStatus,
                    ]);
                }
            }

            return $lockedFolio->fresh();
        });
    }
}
