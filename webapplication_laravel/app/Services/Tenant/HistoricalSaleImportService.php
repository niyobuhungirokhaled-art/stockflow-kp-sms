<?php

namespace App\Services\Tenant;

use App\Models\{Branch, Category, Customer, HistoricalSaleImport, Payment, Product, Sale, SaleItem, Unit, User};
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class HistoricalSaleImportService
{
    public function authorize(User $user, ?int $branchId = null): void
    {
        abort_unless($user->isBusinessOwner() || $user->hasPermission('manage_sales'), 403);
        if ($branchId !== null) {
            abort_unless(Branch::where('business_id', $user->business_id)->whereKey($branchId)->exists(), 403);
            abort_if(!$user->isBusinessOwner() && $user->branch_id && (int) $user->branch_id !== $branchId, 403);
        }
    }

    public function preview(User $user, int $branchId, string $fileName, string $fileHash, array $rows): HistoricalSaleImport
    {
        $this->authorize($user, $branchId);
        $groups = [];
        $errors = [];
        $seen = [];
        $duplicateRows = 0;
        foreach ($rows as $row) {
            try {
                $line = $this->normalize($row['data'], (int) $user->business_id, $branchId);
                $invoiceNumber = $line['invoice_number'];
                $key = hash('sha256', $invoiceNumber !== '' ? 'invoice:'.mb_strtolower($invoiceNumber) : 'row:'.json_encode([$line['date'], mb_strtolower($line['product_name']), mb_strtolower($line['unit']), $line['input_quantity'], $line['input_buy_price'], $line['input_sell_price'], mb_strtolower($line['customer']), $line['paid_input']]));
                if ($invoiceNumber === '' && isset($seen[$key])) {
                    $duplicateRows++;
                    continue;
                }
                $seen[$key] = true;
                if (!isset($groups[$key])) {
                    $groups[$key] = [
                        'source_key' => $key, 'invoice_number' => $invoiceNumber, 'date' => $line['date'],
                        'customer' => $line['customer'], 'paid_input' => $line['paid_input'],
                        'lines' => [], 'total' => 0, 'cost' => 0,
                    ];
                }
                $group = &$groups[$key];
                foreach (['date', 'customer', 'paid_input'] as $field) {
                    if ($group[$field] !== $line[$field]) {
                        throw new \InvalidArgumentException(__('sale_import.invoice_conflict'));
                    }
                }
                $group['lines'][] = $line;
                $group['total'] = round($group['total'] + $line['total'], 2);
                $group['cost'] = round($group['cost'] + $line['cost'], 2);
                unset($group);
            } catch (\InvalidArgumentException|ValidationException $e) {
                $message = $e instanceof ValidationException ? implode(' ', $e->validator->errors()->all()) : $e->getMessage();
                $errors[] = ['row' => $row['number'], 'message' => $message];
            }
        }
        if (count($rows) === 0 || count($rows) > 5000) {
            $errors[] = ['row' => 0, 'message' => count($rows) === 0 ? __('sale_import.empty_file') : __('sale_import.too_many_rows')];
        }
        $summary = ['rows' => count($rows), 'invoices' => 0, 'duplicates' => $duplicateRows, 'total' => 0, 'cost' => 0, 'paid' => 0, 'due' => 0];
        foreach ($groups as &$group) {
            $group['duplicate'] = $this->alreadyImported((int) $user->business_id, $branchId, $group['source_key']);
            $group['paid'] = $group['paid_input'] ?? $group['total'];
            if ($group['paid'] > $group['total'] || $group['total'] > 999999999999.99) {
                $errors[] = ['row' => 0, 'message' => $group['invoice_number'].': '.__('sale_import.invalid_paid')];
            }
            $group['due'] = max(0, round($group['total'] - $group['paid'], 2));
            if ($group['due'] > 0 && $group['customer'] === '') {
                $errors[] = ['row' => 0, 'message' => __('sale_import.customer_required')];
            }
            if ($group['duplicate']) {
                $summary['duplicates']++;
                continue;
            }
            $summary['invoices']++;
            foreach (['total', 'cost', 'paid', 'due'] as $field) {
                $summary[$field] = round($summary[$field] + $group[$field], 2);
            }
        }
        unset($group);
        return HistoricalSaleImport::create([
            'token' => (string) Str::uuid(), 'business_id' => $user->business_id, 'branch_id' => $branchId,
            'created_by' => $user->id, 'file_name' => mb_substr(basename($fileName), 0, 240), 'file_hash' => $fileHash,
            'invoices' => array_values($groups), 'errors' => $errors, 'summary' => $summary,
            'expires_at' => now()->addDay(),
        ]);
    }

    public function find(User $user, string $token): HistoricalSaleImport
    {
        $this->authorize($user);
        $import = HistoricalSaleImport::where('business_id', $user->business_id)->where('created_by', $user->id)->where('token', $token)->firstOrFail();
        $this->authorize($user, (int) $import->branch_id);
        return $import;
    }

    public function confirm(User $user, string $token): HistoricalSaleImport
    {
        $target = $this->find($user, $token);
        return DB::transaction(function () use ($user, $target) {
            // Serialize confirmation per branch, including different files containing the same invoice.
            Branch::whereKey($target->branch_id)->lockForUpdate()->firstOrFail();
            $import = HistoricalSaleImport::whereKey($target->id)->lockForUpdate()->firstOrFail();
            if ($import->status === 'confirmed') {
                return $import;
            }
            if ($import->expires_at->isPast() || count($import->errors) > 0) {
                throw ValidationException::withMessages(['file' => __('sale_import.preview_invalid')]);
            }
            $summary = $import->summary;
            $summary['imported'] = 0;
            $summary['skipped'] = 0;
            $resolvedProducts = [];
            foreach ($import->invoices as $invoice) {
                if ($this->alreadyImported((int) $import->business_id, (int) $import->branch_id, $invoice['source_key'])) {
                    $summary['skipped']++;
                    continue;
                }
                $customer = $invoice['customer'] !== '' ? Customer::firstOrCreate([
                    'business_id' => $import->business_id, 'branch_id' => $import->branch_id, 'name' => $invoice['customer'],
                ], ['status' => 'active']) : null;
                $sale = Sale::create([
                    'business_id' => $import->business_id, 'branch_id' => $import->branch_id,
                    'historical_import_id' => $import->id, 'customer_id' => $customer?->id,
                    'sale_no' => 'H-SAL-'.Str::upper(Str::random(16)), 'sale_date' => $invoice['date'],
                    'subtotal' => $invoice['total'], 'total' => $invoice['total'], 'paid_amount' => $invoice['paid'],
                    'due_amount' => $invoice['due'], 'payment_status' => $invoice['due'] == 0 ? 'paid' : ($invoice['paid'] > 0 ? 'partial' : 'due'),
                    'sale_status' => 'completed', 'created_by' => $user->id,
                    'note' => 'Historical sale import'.($invoice['invoice_number'] !== '' ? ' / '.$invoice['invoice_number'] : ''),
                ]);
                foreach ($invoice['lines'] as $line) {
                    $productKey = $line['product_id'] ? 'id:'.$line['product_id'] : 'name:'.mb_strtolower($line['product_name']);
                    $product = $resolvedProducts[$productKey] ??= $this->resolveProduct($line, (int) $import->business_id, (int) $import->branch_id);
                    if (abs($this->unitFactor($product, $line['unit']) - $line['factor']) > 0.000001) {
                        throw ValidationException::withMessages(['file' => __('sale_import.product_changed')]);
                    }
                    $product->validateQuantity($line['quantity']);
                    SaleItem::create([
                        'sale_id' => $sale->id, 'product_id' => $product->id, 'quantity' => $line['quantity'],
                        'price' => $line['sell_price'], 'cost_price' => $line['buy_price'], 'total_cost' => $line['cost'],
                        'profit_amount' => round($line['total'] - $line['cost'], 2), 'subtotal' => $line['total'],
                        'input_unit_name' => $line['unit'], 'input_quantity' => $line['input_quantity'],
                        'input_price' => $line['input_sell_price'], 'conversion_factor' => $line['factor'],
                    ]);
                }
                if ($invoice['paid'] > 0) {
                    $sale->payments()->create([
                        'business_id' => $import->business_id, 'branch_id' => $import->branch_id,
                        'method' => 'cash', 'amount' => $invoice['paid'], 'paid_at' => $invoice['date'],
                        'received_by' => $user->id, 'note' => 'Historical payment from import',
                    ]);
                }
                DB::table('historical_sale_import_entries')->insert([
                    'historical_sale_import_id' => $import->id, 'business_id' => $import->business_id,
                    'branch_id' => $import->branch_id, 'source_key' => $invoice['source_key'], 'sale_id' => $sale->id,
                    'created_at' => now(), 'updated_at' => now(),
                ]);
                $summary['imported']++;
            }
            $import->update(['status' => 'confirmed', 'confirmed_at' => now(), 'summary' => $summary]);
            return $import;
        });
    }

    private function alreadyImported(int $businessId, int $branchId, string $key): bool
    {
        return DB::table('historical_sale_import_entries')->where('business_id', $businessId)->where('branch_id', $branchId)->where('source_key', $key)->exists();
    }

    private function normalize(array $data, int $businessId, int $branchId): array
    {
        $name = $this->text($data['product_name'] ?? '', 255);
        if ($name === '') {
            throw new \InvalidArgumentException(__('sale_import.product_required'));
        }
        $date = $this->date($data['date_dd_mm_yyyy'] ?? $data['date_yyyy_mm_dd'] ?? $data['date'] ?? null);
        $quantity = $this->number($data['quantity'] ?? null, true, 3);
        $buyPrice = $this->number($data['buying_price_per_unit'] ?? null, false, 6);
        $sellPrice = $this->number($data['selling_price_per_unit'] ?? null, false, 6);
        $unit = $this->text($data['unit'] ?? 'pcs', 100);
        $product = $this->productQuery($businessId, $branchId)->where('name', $name)->get();
        if ($product->count() > 1) {
            throw new \InvalidArgumentException(__('sale_import.ambiguous_product'));
        }
        $product = $product->first();
        $factor = 1.0;
        if ($product) {
            $factor = $this->unitFactor($product, $unit);
            $product->validateQuantity(round($quantity * $factor, 3));
        }
        $baseQuantity = $quantity * $factor;
        if (abs($baseQuantity - round($baseQuantity, 3)) > 0.0000001 || $baseQuantity > 999999999.999) {
            throw new \InvalidArgumentException(__('sale_import.invalid_number'));
        }
        return [
            'invoice_number' => $this->text($data['invoice_number'] ?? '', 100), 'date' => $date,
            'customer' => $this->text($data['customer_name'] ?? '', 255),
            'paid_input' => isset($data['paid_amount']) && trim((string) $data['paid_amount']) !== '' ? $this->number($data['paid_amount'], false, 2) : null,
            'product_name' => $name, 'product_id' => $product?->id,
            'category' => $this->text($data['category'] ?? 'General', 100), 'unit' => $unit,
            'factor' => $factor, 'input_quantity' => $quantity, 'input_buy_price' => $buyPrice, 'input_sell_price' => $sellPrice,
            'quantity' => round($baseQuantity, 3), 'buy_price' => round($buyPrice / $factor, 6),
            'sell_price' => round($sellPrice / $factor, 6),
            'total' => round($quantity * $sellPrice, 2), 'cost' => round($quantity * $buyPrice, 2),
        ];
    }

    private function productQuery(int $businessId, int $branchId)
    {
        return Product::with(['unit', 'purchaseUnit'])->where('business_id', $businessId)->where(function ($query) use ($branchId) {
            $query->where('branch_id', $branchId)->orWhereNull('branch_id')
                ->orWhereHas('stocks', fn ($stock) => $stock->where('branch_id', $branchId));
        });
    }

    private function resolveProduct(array $line, int $businessId, int $branchId): Product
    {
        if ($line['product_id']) {
            $product = $this->productQuery($businessId, $branchId)->whereKey($line['product_id'])->firstOrFail();
            if (abs($this->unitFactor($product, $line['unit']) - $line['factor']) > 0.000001) {
                throw ValidationException::withMessages(['file' => __('sale_import.product_changed')]);
            }
            return $product;
        }
        $product = $this->productQuery($businessId, $branchId)->where('name', $line['product_name'])->get();
        if ($product->isNotEmpty()) {
            // Preview marked this as a new product; do not silently change its unit mapping.
            throw ValidationException::withMessages(['file' => __('sale_import.product_changed')]);
        }
        $category = Category::firstOrCreate(['business_id' => $businessId, 'name' => $line['category']], ['status' => 'active']);
        $unit = Unit::firstOrCreate(['business_id' => $businessId, 'name' => $line['unit']], ['short_name' => mb_substr($line['unit'], 0, 5)]);
        return Product::create([
            'business_id' => $businessId, 'branch_id' => $branchId, 'name' => $line['product_name'],
            'category_id' => $category->id, 'unit_id' => $unit->id, 'allows_decimal' => true,
            'slug' => Str::slug($line['product_name']).'-'.Str::random(8), 'buy_price' => $line['buy_price'],
            'sell_price' => $line['sell_price'], 'status' => 'active',
        ]);
    }

    private function unitFactor(Product $product, string $unit): float
    {
        $same = fn ($value) => $value !== null && mb_strtolower(trim($value)) === mb_strtolower($unit);
        if ($same($product->unit?->name) || $same($product->unit?->short_name)) {
            return 1.0;
        }
        if ($same($product->purchaseUnit?->name) || $same($product->purchaseUnit?->short_name)) {
            $factor = (float) $product->purchase_unit_factor;
            if ($factor > 0) {
                return $factor;
            }
        }
        throw new \InvalidArgumentException(__('sale_import.unit_mismatch'));
    }

    private function number($value, bool $positive, int $decimals): float
    {
        if (!is_scalar($value) || !is_numeric($value) || !is_finite((float) $value)) {
            throw new \InvalidArgumentException(__('sale_import.invalid_number'));
        }
        $number = (float) $value;
        if ($number < 0 || ($positive && $number <= 0) || $number > 999999999.999999 || abs($number - round($number, $decimals)) > 0.0000001) {
            throw new \InvalidArgumentException(__('sale_import.invalid_number'));
        }
        return round($number, $decimals);
    }

    private function text($value, int $max): string
    {
        if (!is_scalar($value) && $value !== null) {
            throw new \InvalidArgumentException(__('sale_import.invalid_text'));
        }
        $text = trim((string) $value);
        if (mb_strlen($text) > $max) {
            throw new \InvalidArgumentException(__('sale_import.invalid_text'));
        }
        return $text;
    }

    private function date($value): string
    {
        try {
            if (is_numeric($value)) {
                $date = Carbon::instance(\PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject((float) $value));
            } else {
                $date = null;
                foreach (['Y-m-d', 'd-m-Y', 'd/m/Y'] as $format) {
                    $parsed = \DateTimeImmutable::createFromFormat('!'.$format, (string) $value);
                    if ($parsed && $parsed->format($format) === trim((string) $value)) {
                        $date = Carbon::instance($parsed);
                        break;
                    }
                }
            }
            if (!$date || $date->year < 1900 || $date->format('Y-m-d') > now()->timezone('Africa/Nairobi')->format('Y-m-d')) {
                throw new \RuntimeException();
            }
            return $date->format('Y-m-d');
        } catch (\Throwable $e) {
            throw new \InvalidArgumentException(__('sale_import.invalid_date'));
        }
    }
}
