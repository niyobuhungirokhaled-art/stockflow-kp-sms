<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Builder;

class StockMovement extends Model
{
    use HasFactory;

    private const RECONCILIATION_MARKERS = [
        '[reconciliation]',
        'correction',
        'stock updated from product excel import',
    ];

    protected $fillable = [
        'business_id',
        'branch_id',
        'product_id',
        'type',
        'reference_type',
        'reference_id',
        'quantity',
        'before_quantity',
        'after_quantity',
        'unit_cost',
        'total_cost',
        'note',
        'created_by',
    ];

    protected $casts = [
        'quantity' => 'decimal:3',
        'before_quantity' => 'decimal:3',
        'after_quantity' => 'decimal:3',
        'unit_cost' => 'decimal:6',
        'total_cost' => 'decimal:2',
    ];

    protected $appends = ['balance_after'];

    public function isReconciliation(): bool
    {
        $note = strtolower($this->note ?? '');
        foreach (self::batchLossPatterns() as $pattern) {
            if (\Illuminate\Support\Str::is(str_replace('%', '*', $pattern), $note)) {
                return false;
            }
        }

        foreach (self::RECONCILIATION_MARKERS as $marker) {
            if (str_contains($note, $marker)) {
                return true;
            }
        }

        return false;
    }

    public function scopeReconciliations(Builder $query): Builder
    {
        return $query->whereIn('type', ['adjustment_add', 'adjustment_reduce'])
            ->where(function (Builder $query) {
                foreach (self::RECONCILIATION_MARKERS as $marker) {
                    $query->orWhereRaw('LOWER(note) LIKE ?', ['%' . $marker . '%']);
                }
            })->whereNot(function (Builder $query) {
                self::matchBatchLosses($query);
            });
    }

    public function scopeFinancialLosses(Builder $query): Builder
    {
        return $query->where('type', 'adjustment_reduce')
            ->nonReconciliations();
    }

    public function scopeNonReconciliations(Builder $query): Builder
    {
        return $query
            ->where(function (Builder $query) {
                $query->whereNull('note')
                    ->orWhere(function (Builder $query) {
                        foreach (self::RECONCILIATION_MARKERS as $marker) {
                            $query->whereRaw('LOWER(note) NOT LIKE ?', ['%' . $marker . '%']);
                        }
                    })->orWhere(function (Builder $query) {
                        self::matchBatchLosses($query);
                    });
            });
    }

    /** Recognize explicit batch causes, including records saved before loss classification existed. */
    private static function batchLossPatterns(): array
    {
        $patterns = [];
        foreach (['[reconciliation]', '[stock loss]'] as $prefix) {
            foreach (['lost', 'damaged', 'theft'] as $cause) {
                $label = strtolower(BatchStockAdjustment::REASON_TYPES[$cause]);
                $patterns[] = $prefix.' batch #%: ['.$label.'] %';
            }
        }
        return $patterns;
    }

    private static function matchBatchLosses(Builder $query): void
    {
        foreach (self::batchLossPatterns() as $pattern) {
            $query->orWhereRaw('LOWER(note) LIKE ?', [$pattern]);
        }
    }

    public function getBalanceAfterAttribute(): float
    {
        return (float) ($this->after_quantity ?? 0);
    }

    public function business(): BelongsTo
    {
        return $this->belongsTo(Business::class);
    }

    public function branch(): BelongsTo
    {
        return $this->belongsTo(Branch::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function reference()
    {
        return $this->morphTo();
    }

    public function allocations(): HasMany
    {
        return $this->hasMany(StockMovementAllocation::class);
    }
}
