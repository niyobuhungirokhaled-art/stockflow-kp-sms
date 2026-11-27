<?php

namespace App\Services;

use App\Models\GuestFolio;
use App\Models\GuestFolioPaymentAllocation;
use Illuminate\Support\Facades\DB;
use DomainException;
use InvalidArgumentException;

class GuestFolioPaymentService
{
    /**
     * Record and allocate a payment to a GuestFolio.
     * Concurrency-safe, tenant-validated, idempotent, and enforces strict financial rules.
     */
    public function recordPayment(GuestFolio $folio, array $data, ?int $receivedBy = null): GuestFolioPaymentAllocation
    {
        return DB::transaction(function () use ($folio, $data, $receivedBy) {
            // 1. Lock Folio row for update
            $lockedFolio = GuestFolio::where('id', $folio->id)->lockForUpdate()->firstOrFail();

            // 2. Strict status rule: Only OPEN folios accept new payment allocations
            if ($lockedFolio->status !== GuestFolio::STATUS_OPEN) {
                throw new DomainException("Cannot process payment allocations on a {$lockedFolio->status} Guest Folio #{$lockedFolio->id}.");
            }

            // 3. Amount validation (> 0.00)
            $amount = round((float)($data['amount'] ?? 0), 2);
            if ($amount <= 0.00) {
                throw new InvalidArgumentException("Payment amount must be greater than zero.");
            }

            // 4. Currency validation (MUST match GuestFolio.currency)
            $providedCurrency = isset($data['currency']) ? strtoupper(trim($data['currency'])) : null;
            if ($providedCurrency && $providedCurrency !== $lockedFolio->currency) {
                throw new InvalidArgumentException("Currency mismatch: Payment currency ({$providedCurrency}) must match Guest Folio currency ({$lockedFolio->currency}).");
            }

            $paymentMethod = strtolower(trim($data['payment_method'] ?? GuestFolioPaymentAllocation::METHOD_CASH));
            $referenceNumber = !empty($data['reference_number']) ? trim($data['reference_number']) : null;
            $externalTxnId = !empty($data['external_transaction_id']) ? trim($data['external_transaction_id']) : null;
            $allocationKey = !empty($data['allocation_key']) ? trim($data['allocation_key']) : null;

            // 5. Idempotency check via allocation_key
            if ($allocationKey) {
                $existingKey = GuestFolioPaymentAllocation::where('business_id', $lockedFolio->business_id)
                    ->where('allocation_key', $allocationKey)
                    ->first();

                if ($existingKey) {
                    return $existingKey;
                }
            }

            // 6. Duplicate Electronic Transaction Reference Protection
            if (in_array($paymentMethod, [
                GuestFolioPaymentAllocation::METHOD_CARD,
                GuestFolioPaymentAllocation::METHOD_MOBILE_MONEY,
                GuestFolioPaymentAllocation::METHOD_BANK_TRANSFER
            ]) && $referenceNumber) {
                $existingRef = GuestFolioPaymentAllocation::where('business_id', $lockedFolio->business_id)
                    ->where('payment_method', $paymentMethod)
                    ->where('reference_number', $referenceNumber)
                    ->where('status', GuestFolioPaymentAllocation::STATUS_POSTED)
                    ->first();

                if ($existingRef) {
                    throw new InvalidArgumentException("Duplicate payment reference '{$referenceNumber}' for method '{$paymentMethod}'.");
                }
            }

            // 7. Create Payment Allocation Record
            $allocation = GuestFolioPaymentAllocation::create([
                'business_id' => $lockedFolio->business_id,
                'branch_id' => $lockedFolio->branch_id,
                'guest_folio_id' => $lockedFolio->id,
                'payment_method' => $paymentMethod,
                'amount' => $amount,
                'currency' => $lockedFolio->currency,
                'reference_number' => $referenceNumber,
                'external_transaction_id' => $externalTxnId,
                'payment_date' => $data['payment_date'] ?? now(),
                'status' => GuestFolioPaymentAllocation::STATUS_POSTED,
                'source_type' => $data['source_type'] ?? null,
                'source_id' => $data['source_id'] ?? null,
                'allocation_key' => $allocationKey,
                'notes' => $data['notes'] ?? null,
                'metadata' => $data['metadata'] ?? null,
                'received_by' => $receivedBy ?? auth()->id(),
            ]);

            // 8. Recalculate Folio financial totals and payment_status
            $postingService = app(GuestFolioPostingService::class);
            $postingService->recalculateFolio($lockedFolio);

            return $allocation;
        });
    }

    /**
     * Void a posted GuestFolioPaymentAllocation.
     * Idempotent, tenant-validated, and recalculates Folio balance.
     */
    public function voidAllocation(GuestFolioPaymentAllocation $allocation, string $reason, ?int $voidedBy = null): GuestFolioPaymentAllocation
    {
        return DB::transaction(function () use ($allocation, $reason, $voidedBy) {
            $folio = GuestFolio::where('id', $allocation->guest_folio_id)->lockForUpdate()->firstOrFail();

            // Strict status rule: Rejects voiding payments on CLOSED or VOID folios
            if ($folio->status !== GuestFolio::STATUS_OPEN) {
                throw new DomainException("Cannot void payment allocations on a {$folio->status} Guest Folio #{$folio->id}.");
            }

            // Idempotent: If already voided, return without re-updating or recalculating
            if ($allocation->isVoided()) {
                return $allocation;
            }

            $allocation->update([
                'status' => GuestFolioPaymentAllocation::STATUS_VOIDED,
                'voided_at' => now(),
                'voided_by' => $voidedBy ?? auth()->id(),
                'void_reason' => $reason,
            ]);

            // Recalculate Folio financial totals and payment_status
            $postingService = app(GuestFolioPostingService::class);
            $postingService->recalculateFolio($folio);

            return $allocation->fresh();
        });
    }

    /**
     * Get summary of payment allocations for a Folio.
     */
    public function getFolioPaymentSummary(GuestFolio $folio): array
    {
        $allocations = GuestFolioPaymentAllocation::where('guest_folio_id', $folio->id)->get();

        $postedTotal = $allocations->where('status', GuestFolioPaymentAllocation::STATUS_POSTED)->sum('amount');
        $voidedTotal = $allocations->where('status', GuestFolioPaymentAllocation::STATUS_VOIDED)->sum('amount');

        return [
            'total_posted' => round($postedTotal, 2),
            'total_voided' => round($voidedTotal, 2),
            'count_posted' => $allocations->where('status', GuestFolioPaymentAllocation::STATUS_POSTED)->count(),
            'count_voided' => $allocations->where('status', GuestFolioPaymentAllocation::STATUS_VOIDED)->count(),
        ];
    }
}
