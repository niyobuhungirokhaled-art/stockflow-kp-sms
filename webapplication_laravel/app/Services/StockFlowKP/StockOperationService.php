<?php

namespace App\Services\StockFlowKP;

use App\Models\Business;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockOperationService
{
    public function sale(int $businessId, array $data, callable $create): Sale
    {
        $requestId = $data['client_request_id'] ?? null;
        if (!$requestId) {
            return $create();
        }
        return DB::transaction(function () use ($businessId, $requestId, $data, $create) {
            Business::whereKey($businessId)->lockForUpdate()->firstOrFail();
            $hash = hash('sha256', json_encode($this->canonical($data), JSON_THROW_ON_ERROR));
            $query = DB::table('stock_operation_requests')->where('business_id', $businessId)->where('request_id', $requestId);
            $receipt = $query->first();
            if ($receipt) {
                if (!hash_equals($receipt->payload_hash, $hash)) {
                    throw ValidationException::withMessages(['client_request_id' => 'This request ID was already used with different sale details.']);
                }
                $sale = Sale::where('business_id', $businessId)->find($receipt->sale_id);
                if (!$sale) {
                    throw ValidationException::withMessages(['client_request_id' => 'This sale was already processed and deleted. It cannot be submitted again.']);
                }
                return $sale->load(['customer', 'branch', 'items.product', 'creator', 'payments']);
            }
            $sale = $create();
            DB::table('stock_operation_requests')->insert([
                'business_id' => $businessId, 'request_id' => $requestId, 'payload_hash' => $hash,
                'sale_id' => $sale->id, 'created_at' => now(), 'updated_at' => now(),
            ]);
            return $sale;
        });
    }

    private function canonical(array $value): array
    {
        if (!array_is_list($value)) {
            ksort($value);
        }
        foreach ($value as &$item) {
            if (is_array($item)) {
                $item = $this->canonical($item);
            }
        }
        return $value;
    }
}
