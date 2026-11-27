<?php

namespace App\Services\Tenant\Sales;

use App\Models\Sale;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class CustomerDueInvoice
{
    public function attachment(Sale $sale): array
    {
        $summary = (new InvoiceSummary)->build($sale);
        // Keep cents in attachments and show additional charges separately.
        $summary['items'] = $summary['items']->map(function (array $line) {
            $line['total'] = round($line['subtotal'], 2);
            $line['price'] = $line['quantity'] > 0 ? $line['subtotal'] / $line['quantity'] : 0;

            return $line;
        });
        $summary['subtotal'] = round($summary['items']->sum('subtotal'), 2);
        $share = (float) $sale->subtotal > 0
            ? min(1, $summary['subtotal'] / (float) $sale->subtotal)
            : ($summary['items']->isEmpty() ? 0 : 1);
        $summary['additional_charges'] = round((float) $sale->additional_charges * $share, 2);

        return $summary;
    }

    public function scope(Builder $query, User $user, ?int $branchId = null): Builder
    {
        $query->where('sales.business_id', $user->business_id)
            ->withoutProforma()->where('sales.due_amount', '>', 0)
            ->where(fn (Builder $sales) => $sales->whereNull('sales.sale_status')
                ->orWhereNotIn('sales.sale_status', ['draft', 'cancelled']));

        if (! $user->isBusinessOwner()) {
            $query->whereIn('sales.branch_id', $user->assignedBranchIds());
        }
        if ($user->isSeller()) {
            $query->where('sales.created_by', $user->id);
        }
        if ($branchId !== null) {
            $query->where('sales.branch_id', $branchId);
        }

        return $query;
    }

    public function totals(Collection $sales): array
    {
        // Sum stored two-decimal amounts in minor units to preserve cents.
        return collect(['total', 'paid_amount', 'due_amount'])->mapWithKeys(function ($column) use ($sales) {
            return [$column => $sales->sum(fn ($sale) => (int) round((float) $sale->{$column} * 100)) / 100];
        })->all();
    }
}
