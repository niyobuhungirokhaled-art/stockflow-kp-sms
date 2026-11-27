<?php

namespace App\Services\Tenant;

use Illuminate\Support\Collection;

class BulkProductImageMatcher
{
    private array $ids = [];
    private array $skus = [];

    public function __construct(Collection $products)
    {
        foreach ($products as $product) {
            $this->ids[(string) $product->id][] = $product;
            if ($product->sku !== null && $product->sku !== '') {
                $this->skus[mb_strtolower($product->sku)][] = $product;
            }
        }
    }

    public function match(string $stem, string $mode): array
    {
        $position = 1;
        $candidates = $this->candidates($stem, $mode);
        // Exact SKU always takes precedence over interpreting a gallery suffix.
        if (!$candidates && preg_match('/^(.+)_([1-9][0-9]{0,2})$/u', $stem, $parts)) {
            $candidates = $this->candidates($parts[1], $mode);
            $position = (int) $parts[2];
        }
        if (count($candidates) !== 1) {
            return ['product' => null, 'position' => $position, 'reason' => $candidates ? 'Ambiguous ID or SKU. Choose a matching mode or rename the file.' : 'No matching product in this branch.'];
        }

        return ['product' => reset($candidates), 'position' => $position, 'reason' => null];
    }

    private function candidates(string $key, string $mode): array
    {
        $found = [];
        if ($mode !== 'sku' && ctype_digit($key)) {
            foreach ($this->ids[(string) (int) $key] ?? [] as $product) {
                $found[$product->id] = $product;
            }
        }
        if ($mode !== 'id') {
            foreach ($this->skus[mb_strtolower($key)] ?? [] as $product) {
                $found[$product->id] = $product;
            }
        }

        return $found;
    }
}
