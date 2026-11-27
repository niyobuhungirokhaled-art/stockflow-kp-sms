<?php

namespace App\Services\StockCount;

class ProductPayload
{
    public static function rules(bool $create = true): array
    {
        $required = $create ? 'required' : 'sometimes';

        return [
            'uuid' => $create ? ['required', 'uuid'] : ['prohibited'],
            'name' => [$required, 'string', 'max:255'], 'unit' => [$required, 'string', 'max:50'],
            'barcode' => ['sometimes', 'nullable', 'string', 'max:255'], 'sku' => ['sometimes', 'nullable', 'string', 'max:255'],
            'brand' => ['sometimes', 'nullable', 'string', 'max:255'], 'category' => ['sometimes', 'nullable', 'string', 'max:255'],
            'image_path' => ['sometimes', 'nullable', 'string', 'max:500', 'regex:~^stock-count/(?!.*\.\.)[a-zA-Z0-9/_.-]+$~'],
            'purchase_price' => ['sometimes', 'nullable', 'regex:/^\d{1,13}(\.\d{1,2})?$/'],
            'selling_price' => ['sometimes', 'nullable', 'regex:/^\d{1,13}(\.\d{1,2})?$/'],
            'project_id' => ['prohibited'], 'stockflow_product_id' => ['prohibited'], 'status' => ['prohibited'],
            'created_by' => ['prohibited'], 'reviewed_by' => ['prohibited'], 'reviewed_at' => ['prohibited'],
            'quantity' => ['prohibited'], 'normalized_name' => ['prohibited'], 'submission_hash' => ['prohibited'],
        ];
    }

    public static function canonical(array $data, bool $create = true): array
    {
        $fields = ['name', 'unit', 'barcode', 'sku', 'brand', 'category', 'image_path', 'purchase_price', 'selling_price'];
        $out = [];
        foreach ($fields as $field) {
            if (! $create && ! array_key_exists($field, $data)) {
                continue;
            }
            $value = $data[$field] ?? null;
            if ($value !== null) {
                $value = trim((string) $value);
                if (in_array($field, ['purchase_price', 'selling_price'], true)) {
                    $parts = explode('.', $value);
                    $value = (ltrim($parts[0], '0') ?: '0').'.'.str_pad($parts[1] ?? '', 2, '0');
                } elseif ($field === 'name') {
                    $value = preg_replace('/\s+/u', ' ', $value);
                }
            }
            $out[$field] = $value;
        }

        return $out;
    }
}
