<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ServiceRequest extends Model
{
    use HasFactory;

    protected $fillable = [
        'business_id',
        'branch_id',
        'service_id',
        'customer_id',
        'request_no',
        'request_number',
        'requested_date',
        'target_date',
        'status',
        'priority',
        'complexity_multiplier',
        'service_price',
        'labour_cost',
        'external_materials',
        'problem',
        'problem_description',
        'diagnosis',
        'customer_notes',
        'internal_notes',
        'technician_notes',
        'created_by',
    ];

    protected $casts = [
        'requested_date' => 'datetime',
        'target_date' => 'date',
        'complexity_multiplier' => 'decimal:2',
        'service_price' => 'decimal:2',
        'labour_cost' => 'decimal:2',
        'external_materials' => 'array',
    ];

    protected $appends = [
        'total_material_cost',
        'total_service_labor_cost',
        'total_actual_cost',
        'base_service_charge',
        'billable_materials_price',
        'final_customer_cost',
        'estimated_profit',
        'total_sales_amount',
        'total_paid_amount',
        'total_due_amount',
        'payment_status',
    ];

    public function isCompleted(): bool
    {
        return $this->status === 'completed';
    }

    public function canUnlock(?User $user): bool
    {
        return $user && $user->isBusinessOwner()
            && (int) $user->business_id === (int) $this->business_id;
    }

    private function ownerUnlockKey(): string
    {
        return 'service_request_unlocks.' . $this->business_id . '.' . $this->id . '.' . auth()->id();
    }

    public function isUnlockedForOwner(): bool
    {
        return $this->canUnlock(auth()->user()) && request()->hasSession()
            && (int) session($this->ownerUnlockKey(), 0) > now()->timestamp;
    }

    public function unlockForOwner(): void
    {
        abort_unless($this->canUnlock(auth()->user()), 403);
        abort_unless($this->isCompleted(), 409);
        session()->put($this->ownerUnlockKey(), now()->addMinutes(15)->timestamp);
    }

    public function lockAfterEditing(): void
    {
        if (request()->hasSession()) {
            session()->forget($this->ownerUnlockKey());
        }
    }

    public function ensureEditable(bool $allowOwnerUnlock = false): void
    {
        abort_if($this->isCompleted() && !($allowOwnerUnlock && $this->isUnlockedForOwner()),
            409, __('service_request_show.completed_locked'));
    }

    public function setExternalMaterialsAttribute($materials): void
    {
        $normalized = collect($materials ?? [])->map(function ($material) {
            $source = $material['source'] ?? 'external';
            return [
                'name' => trim($material['name'] ?? ''),
                'source' => $source,
                'quantity' => (float) ($material['quantity'] ?? 1),
                'unit_price' => $source === 'customer' ? 0.0 : (float) ($material['unit_price'] ?? 0),
            ];
        })->values()->all();
        $this->attributes['external_materials'] = json_encode($normalized, JSON_THROW_ON_ERROR);
    }

    public function getExternalMaterialsPriceAttribute(): float
    {
        return (float) collect($this->external_materials ?? [])->sum(function ($material) {
            return ($material['source'] ?? 'external') === 'customer'
                ? 0 : (float) $material['quantity'] * (float) $material['unit_price'];
        });
    }

    public function setRequestNoAttribute($value)
    {
        $this->attributes['request_number'] = $value;
    }

    public function getRequestNoAttribute()
    {
        return $this->request_number;
    }

    public function setProblemDescriptionAttribute($value)
    {
        $this->attributes['problem'] = $value;
    }

    public function getProblemDescriptionAttribute()
    {
        return $this->problem;
    }

    /**
     * Cost of Products / Items Used (from Inventory + Consumable Tools)
     */
    public function getTotalMaterialCostAttribute(): float
    {
        $productsCost = (float) $this->products->sum(function ($product) {
            $quantity = (float) ($product->pivot->quantity ?? 0);
            $unitCost = (float) (
                $product->pivot->unit_cost
                ?? $product->buy_price
                ?? 0
            );
            return $quantity * $unitCost;
        });

        $consumableToolsCost = 0.0;
        if ($this->relationLoaded('tools') || $this->tools()->exists()) {
            $consumableToolsCost = (float) $this->tools->sum(function ($tool) {
                return $tool->serviceUsageCost((float) ($tool->pivot->quantity_used ?? 0));
            });
        }

        return $productsCost + $consumableToolsCost;
    }

    /**
     * Labour Cost (Gharama ya Ufundi / Mkono wa Fundi)
     */
    public function getTotalServiceLaborCostAttribute(): float
    {
        if (isset($this->attributes['labour_cost']) && $this->attributes['labour_cost'] !== null) {
            return (float) $this->attributes['labour_cost'];
        }

        return (float) (
            $this->service?->internal_cost
            ?? $this->service?->cost
            ?? 0
        );
    }

    /**
     * Total Internal Business Cost = Labour Cost + Products/Items Used Cost
     */
    public function getTotalActualCostAttribute(): float
    {
        return $this->total_service_labor_cost + $this->total_material_cost;
    }

    /**
     * Service Charge to Customer (Bei ya Huduma)
     */
    public function getBaseServiceChargeAttribute(): float
    {
        if (isset($this->attributes['service_price']) && $this->attributes['service_price'] !== null) {
            return (float) $this->attributes['service_price'];
        }

        $basePrice = (float) ($this->service?->price ?? $this->service?->cost ?? 0);
        $multiplier = (float) ($this->complexity_multiplier ?? 1.0);

        return $basePrice * ($multiplier > 0 ? $multiplier : 1.0);
    }

    /**
     * Billable Products/Items Charge to Customer
     */
    public function getBillableMaterialsPriceAttribute(): float
    {
        return $this->external_materials_price + (float) $this->products->sum(function ($product) {
            if (!($product->pivot->is_billable ?? true)) {
                return 0.0;
            }
            $quantity = (float) ($product->pivot->quantity ?? 0);
            $unitPrice = (float) (
                $product->pivot->unit_price
                ?? $product->sell_price
                ?? $product->price
                ?? $product->pivot->unit_cost
                ?? 0
            );
            return $quantity * $unitPrice;
        });
    }

    /**
     * Final Customer Bill = Service Charge + Billable Products/Items
     */
    public function getFinalCustomerCostAttribute(): float
    {
        $salesTotal = $this->total_sales_amount;
        if ($salesTotal > 0) {
            return $salesTotal;
        }

        return $this->base_service_charge + $this->billable_materials_price;
    }

    /**
     * Estimated Profit = Final Customer Bill - Total Internal Cost
     */
    public function getEstimatedProfitAttribute(): float
    {
        return $this->final_customer_cost - $this->external_materials_price - $this->total_actual_cost;
    }

    public function getTotalSalesAmountAttribute(): float
    {
        if ($this->relationLoaded('sales')) {
            return (float) $this->sales->sum('total');
        }
        return (float) $this->sales()->sum('total');
    }

    public function getTotalPaidAmountAttribute(): float
    {
        if ($this->relationLoaded('sales')) {
            return (float) $this->sales->sum('paid_amount');
        }
        return (float) $this->sales()->sum('paid_amount');
    }

    public function getTotalDueAmountAttribute(): float
    {
        $salesTotal = $this->total_sales_amount;
        if ($salesTotal > 0) {
            return max(0.0, $salesTotal - $this->total_paid_amount);
        }
        return max(0.0, $this->final_customer_cost - $this->total_paid_amount);
    }

    public function getPaymentStatusAttribute(): string
    {
        $totalBill = $this->total_sales_amount > 0 ? $this->total_sales_amount : $this->final_customer_cost;
        $totalPaid = $this->total_paid_amount;

        if ($totalBill <= 0) {
            return 'due';
        }

        if ($totalPaid >= $totalBill) {
            return 'paid';
        }

        if ($totalPaid > 0) {
            return 'partial';
        }

        return 'due';
    }

    public function getDueAmountAttribute(): float
    {
        return $this->total_due_amount;
    }

    public function getPaidAmountAttribute(): float
    {
        return $this->total_paid_amount;
    }

    public function getTotalBilledAmountAttribute(): float
    {
        return $this->final_customer_cost;
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function service(): BelongsTo
    {
        return $this->belongsTo(Service::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function serviceRecord(): HasOne
    {
        return $this->hasOne(
            ServiceRecord::class,
            'service_request_id'
        );
    }

    public function labourPayments(): HasMany
    {
        return $this->hasMany(Expense::class);
    }

    public function sales(): HasMany
    {
        return $this->hasMany(
            Sale::class,
            'service_request_id'
        );
    }

    public function foodOrder(): HasOne
    {
        return $this->hasOne(
            FoodOrder::class,
            'room_service_request_id'
        );
    }

    public function technicians(): BelongsToMany
    {
        return $this->belongsToMany(
            User::class,
            'service_request_user'
        )
        ->withTimestamps();
    }

    public function tools(): BelongsToMany
    {
        return $this->belongsToMany(
            BranchTool::class,
            'service_request_tools'
        )
        ->withPivot([
            'id',
            'quantity_used',
            'is_returned',
            'return_condition',
        ])
        ->withTimestamps();
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(
            Product::class,
            'service_request_products'
        )
        ->withPivot([
            'id',
            'branch_id',
            'input_unit_id', 'input_unit_name', 'input_quantity', 'input_price', 'conversion_factor',
            'quantity',
            'unit_cost',
            'unit_price',
            'is_billable',
            'usage_status',
            'stock_deducted',
            'stock_deducted_at',
            'used_at',
            'added_by',
            'note'
        ])
        ->withTimestamps();
    }

    public function createSaleFromRequest($paidAmount = 0, $paymentMethod = 'cash')
    {
        return \Illuminate\Support\Facades\DB::transaction(function () use ($paidAmount, $paymentMethod) {
            // Serialize invoice creation with payment and completion requests.
            static::query()->whereKey($this->id)->lockForUpdate()->firstOrFail();
            return $this->createRequestSale($paidAmount, $paymentMethod);
        });
    }

    private function createRequestSale($paidAmount, $paymentMethod)
    {
        if ($this->sales()->exists()) {
            return null;
        }

        $items = [];

        // 1. Add the Service itself as an item using the Service Charge (base_service_charge)
        $serviceName = $this->service ? $this->service->name : 'General Service';
        $serviceCharge = $this->base_service_charge;

        $serviceProduct = Product::where('business_id', $this->business_id)
            ->where('branch_id', $this->branch_id)
            ->where('is_service', true)
            ->where('name', $serviceName)
            ->first();

        if (!$serviceProduct) {
            $sku = 'SRV-' . strtoupper(\Illuminate\Support\Str::random(6));
            while (Product::where('business_id', $this->business_id)->where('sku', $sku)->exists()) {
                $sku = 'SRV-' . strtoupper(\Illuminate\Support\Str::random(6));
            }

            $serviceProduct = Product::create([
                'business_id' => $this->business_id,
                'branch_id' => $this->branch_id,
                'name' => $serviceName,
                'sku' => $sku,
                'barcode' => 'BAR-' . strtoupper(\Illuminate\Support\Str::random(6)),
                'buy_price' => $this->total_service_labor_cost,
                'sell_price' => $serviceCharge,
                'is_service' => true,
                'status' => 'active',
            ]);
        }

        $items[] = [
            'product_id' => $serviceProduct->id,
            'quantity' => 1,
            'price' => $serviceCharge,
        ];

        // 2. Add any consumable/billable materials used (service_request_products)
        $requestProducts = \Illuminate\Support\Facades\DB::table('service_request_products')
            ->where('service_request_id', $this->id)
            ->where('is_billable', true)
            ->get();

        foreach ($requestProducts as $reqProduct) {
            $items[] = [
                'product_id' => $reqProduct->product_id,
                'service_request_product_id' => $reqProduct->id,
                'quantity' => (float) $reqProduct->quantity,
                'price' => (float) ($reqProduct->unit_price ?? $reqProduct->unit_cost ?? 0),
            ];
        }

        // 3. Create the sale
        $saleData = [
            'branch_id' => $this->branch_id,
            'customer_id' => $this->customer_id,
            'service_request_id' => $this->id,
            'sale_date' => now()->toDateString(),
            'discount' => 0,
            'tax' => 0,
            // Outside materials belong to this request, never to the shop catalogue.
            'additional_charges' => $this->external_materials_price,
            'paid_amount' => $paidAmount,
            'payment_method' => $paymentMethod,
            'sale_status' => 'completed',
            'note' => "Service Request: {$this->request_number}\nProblem: {$this->problem}\nDiagnosis: {$this->diagnosis}\nCustomer Notes: {$this->customer_notes}\nInternal Notes: {$this->internal_notes}\nTechnician Notes: {$this->technician_notes}",
            'items' => $items,
            'created_by' => $this->created_by,
        ];

        $saleService = app(\App\Services\StockFlowKP\SaleService::class);
        $sale = $saleService->create($saleData);
        if ($requestProducts->isNotEmpty()) {
            foreach ($sale->items->sortBy('id')->values() as $index => $saleItem) {
                $material = $requestProducts->firstWhere('id', $saleData['items'][$index]['service_request_product_id'] ?? null);
                if ($material && ($material->input_quantity ?? null) !== null) {
                    $saleItem->update([
                        'input_unit_name' => $material->input_unit_name,
                        'input_quantity' => $material->input_quantity,
                        'input_price' => $material->input_price,
                        'conversion_factor' => $material->conversion_factor,
                    ]);
                }
            }
        }

        if ($requestProducts->isNotEmpty()) {
            \Illuminate\Support\Facades\DB::table('service_request_products')
                ->where('service_request_id', $this->id)
                ->where('is_billable', true)
                ->where('stock_deducted', false)
                ->update([
                    'stock_deducted' => true,
                    'stock_deducted_at' => now(),
                ]);
        }

        return $sale;
    }
}
