<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BranchTool extends Model
{
    use HasFactory;

    public $stock_movement_source = null;
    public $stock_movement_note = null;

    protected $fillable = [
        'business_id',
        'branch_id',
        'name',
        'code',
        'type',
        'unit',
        'cost_price',
        'stock_quantity',
        'condition',
    ];

    protected static function booted()
    {
        static::created(function ($tool) {
            if ($tool->isConsumable()) {
                \App\Models\BranchToolStockMovement::create([
                    'business_id' => $tool->business_id,
                    'branch_id' => $tool->branch_id,
                    'branch_tool_id' => $tool->id,
                    'type' => 'in',
                    'source' => 'initial',
                    'quantity' => $tool->stock_quantity,
                    'before_quantity' => 0,
                    'after_quantity' => $tool->stock_quantity,
                    'note' => 'Initial stock registered',
                    'created_by' => auth()->id(),
                ]);
            } else {
                \App\Models\BranchToolStockMovement::create([
                    'business_id' => $tool->business_id,
                    'branch_id' => $tool->branch_id,
                    'branch_tool_id' => $tool->id,
                    'type' => 'in',
                    'source' => 'initial',
                    'quantity' => 1,
                    'before_quantity' => 0,
                    'after_quantity' => 1,
                    'note' => 'Initial asset registered',
                    'created_by' => auth()->id(),
                ]);
            }
        });

        static::updated(function ($tool) {
            if ($tool->isConsumable() && $tool->wasChanged('stock_quantity')) {
                $oldQty = (double)$tool->getOriginal('stock_quantity');
                $newQty = (double)$tool->stock_quantity;
                $diff = $newQty - $oldQty;

                if ($diff != 0) {
                    $type = $diff > 0 ? 'in' : 'out';
                    $source = $tool->stock_movement_source ?? 'manual_adjustment';
                    $note = $tool->stock_movement_note ?? ($diff > 0 ? 'Stock replenished manually' : 'Stock reduced manually');

                    \App\Models\BranchToolStockMovement::create([
                        'business_id' => $tool->business_id,
                        'branch_id' => $tool->branch_id,
                        'branch_tool_id' => $tool->id,
                        'type' => $type,
                        'source' => $source,
                        'quantity' => abs($diff),
                        'before_quantity' => $oldQty,
                        'after_quantity' => $newQty,
                        'note' => $note,
                        'created_by' => auth()->id(),
                    ]);
                }
            } elseif ($tool->isNonConsumable() && $tool->wasChanged('condition')) {
                $oldCond = $tool->getOriginal('condition') ?? 'good';
                $newCond = $tool->condition;
                $type = ($newCond === 'good') ? 'in' : 'out';
                $source = $tool->stock_movement_source ?? 'condition_update';
                $note = $tool->stock_movement_note ?? "Condition changed from " . ucfirst($oldCond) . " to " . ucfirst($newCond);

                \App\Models\BranchToolStockMovement::create([
                    'business_id' => $tool->business_id,
                    'branch_id' => $tool->branch_id,
                    'branch_tool_id' => $tool->id,
                    'type' => $type,
                    'source' => $source,
                    'quantity' => 1,
                    'before_quantity' => 1,
                    'after_quantity' => 1,
                    'note' => $note,
                    'created_by' => auth()->id(),
                ]);
            }
        });
    }

    protected $casts = [
        'cost_price' => 'decimal:2',
        'stock_quantity' => 'double',
    ];

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function isConsumable(): bool
    {
        return $this->type === 'consumable';
    }

    public function isNonConsumable(): bool
    {
        return $this->type === 'non-consumable';
    }

    public function serviceUsageCost(float $quantity): float
    {
        return $this->isConsumable()
            ? (float) ($this->cost_price ?? 0) * max(0, $quantity)
            : 0.0;
    }

    public function serviceRequests()
    {
        return $this->belongsToMany(ServiceRequest::class, 'service_request_tools')
            ->withPivot(['id', 'quantity_used', 'is_returned', 'return_condition'])
            ->withTimestamps();
    }

    public function stockMovements()
    {
        return $this->hasMany(BranchToolStockMovement::class)->latest();
    }

    public function getActiveServiceRequestAttribute()
    {
        if ($this->isConsumable()) {
            return null;
        }

        return $this->serviceRequests()
            ->where('status', 'in_progress')
            ->whereDate('target_date', '<=', now())
            ->wherePivot('is_returned', false)
            ->first();
    }
}
