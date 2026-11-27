<?php

namespace App\Services;

use App\Models\UnitConversion;
use Exception;
use Illuminate\Support\Facades\Log;

class UnitConversionService
{
    /**
     * Converts a given quantity from $fromUnitId to $toUnitId.
     * Uses 3-tier precedence: Product-specific -> Business-specific -> Global system default.
     * Supports bi-directional mathematical inference.
     *
     * @throws Exception if no valid conversion rule exists or division by zero occurs.
     */
    public function convert(
        float $quantity,
        int $fromUnitId,
        int $toUnitId,
        ?int $productId = null,
        ?int $businessId = null
    ): float {
        if ($fromUnitId === $toUnitId) {
            return $quantity;
        }

        $conversion = $this->findConversion($fromUnitId, $toUnitId, $productId, $businessId);

        if (!$conversion) {
            throw new Exception("No unit conversion rule found between unit ID {$fromUnitId} and unit ID {$toUnitId}" . ($productId ? " for product ID {$productId}" : "") . ".");
        }

        $factor = (float) $conversion['factor'];
        $isInverted = $conversion['is_inverted'];

        if ($factor <= 0) {
            throw new Exception("Invalid conversion factor {$factor} between unit ID {$fromUnitId} and unit ID {$toUnitId}.");
        }

        if ($isInverted) {
            return round($quantity * (1.0 / $factor), 8);
        }

        return round($quantity * $factor, 8);
    }

    /**
     * Finds conversion rule using 3-tier precedence and checks direct & reverse directions.
     * Returns array ['factor' => float, 'is_inverted' => bool] or null if none found.
     */
    public function findConversion(
        int $fromUnitId,
        int $toUnitId,
        ?int $productId = null,
        ?int $businessId = null
    ): ?array {
        if ($fromUnitId === $toUnitId) {
            return ['factor' => 1.0, 'is_inverted' => false];
        }

        // TIER 1: Product-specific rule
        if ($productId) {
            $direct = UnitConversion::where('product_id', $productId)
                ->where('from_unit_id', $fromUnitId)
                ->where('to_unit_id', $toUnitId)
                ->where('is_active', true)
                ->first();
            if ($direct) {
                return ['factor' => (float) $direct->conversion_factor, 'is_inverted' => false];
            }

            $reverse = UnitConversion::where('product_id', $productId)
                ->where('from_unit_id', $toUnitId)
                ->where('to_unit_id', $fromUnitId)
                ->where('is_active', true)
                ->first();
            if ($reverse) {
                return ['factor' => (float) $reverse->conversion_factor, 'is_inverted' => true];
            }
        }

        // TIER 2: Tenant/Business-specific rule
        if ($businessId) {
            $direct = UnitConversion::whereNull('product_id')
                ->where('business_id', $businessId)
                ->where('from_unit_id', $fromUnitId)
                ->where('to_unit_id', $toUnitId)
                ->where('is_active', true)
                ->first();
            if ($direct) {
                return ['factor' => (float) $direct->conversion_factor, 'is_inverted' => false];
            }

            $reverse = UnitConversion::whereNull('product_id')
                ->where('business_id', $businessId)
                ->where('from_unit_id', $toUnitId)
                ->where('to_unit_id', $fromUnitId)
                ->where('is_active', true)
                ->first();
            if ($reverse) {
                return ['factor' => (float) $reverse->conversion_factor, 'is_inverted' => true];
            }
        }

        // TIER 3: Global System default
        $direct = UnitConversion::whereNull('product_id')
            ->whereNull('business_id')
            ->where('from_unit_id', $fromUnitId)
            ->where('to_unit_id', $toUnitId)
            ->where('is_active', true)
            ->first();
        if ($direct) {
            return ['factor' => (float) $direct->conversion_factor, 'is_inverted' => false];
        }

        $reverse = UnitConversion::whereNull('product_id')
            ->whereNull('business_id')
            ->where('from_unit_id', $toUnitId)
            ->where('to_unit_id', $fromUnitId)
            ->where('is_active', true)
            ->first();
        if ($reverse) {
            return ['factor' => (float) $reverse->conversion_factor, 'is_inverted' => true];
        }

        return null;
    }

    /**
     * Store or update a unit conversion with application-level duplicate guard for nullable columns.
     */
    public function saveConversion(array $data): UnitConversion
    {
        $businessId  = $data['business_id'] ?? null;
        $productId   = $data['product_id'] ?? null;
        $fromUnitId  = (int) $data['from_unit_id'];
        $toUnitId    = (int) $data['to_unit_id'];
        $factor      = (float) $data['conversion_factor'];
        $notes       = $data['notes'] ?? null;
        $createdBy   = $data['created_by'] ?? null;

        if ($fromUnitId === $toUnitId) {
            throw new Exception("From Unit and To Unit cannot be the same.");
        }

        if ($factor <= 0) {
            throw new Exception("Conversion factor must be greater than zero.");
        }

        $query = UnitConversion::query();

        if ($productId) {
            $query->where('product_id', $productId);
        } else {
            $query->whereNull('product_id');
        }

        if ($businessId) {
            $query->where('business_id', $businessId);
        } else {
            $query->whereNull('business_id');
        }

        $existing = $query->where('from_unit_id', $fromUnitId)
            ->where('to_unit_id', $toUnitId)
            ->first();

        if ($existing) {
            $existing->update([
                'conversion_factor' => $factor,
                'notes'             => $notes,
                'is_active'         => true,
            ]);
            return $existing;
        }

        return UnitConversion::create([
            'business_id'       => $businessId,
            'product_id'        => $productId,
            'from_unit_id'      => $fromUnitId,
            'to_unit_id'        => $toUnitId,
            'conversion_factor' => $factor,
            'notes'             => $notes,
            'is_active'         => true,
            'created_by'        => $createdBy,
        ]);
    }
}
