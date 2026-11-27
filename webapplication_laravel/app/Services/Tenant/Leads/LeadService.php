<?php

namespace App\Services\Tenant\Leads;

use App\Models\{Branch, Customer, Product, SalesLead, SalesLeadFollowUp, User};
use App\Services\StockFlowKP\SaleService;
use Illuminate\Support\Facades\{DB, Validator};
use Illuminate\Validation\{Rule, ValidationException};

class LeadService
{
    public function __construct(private LeadAccess $access) {}

    public function branches(User $user)
    {
        return Branch::withoutGlobalScope('manager_branches')->where('business_id', $user->business_id)
            ->when(!$user->isBusinessOwner(), fn ($q) => $q->whereIn('id', $user->assignedBranchIds()));
    }

    public function products(User $user, int $branch)
    {
        return Product::where('business_id', $user->business_id)->where('status', 'active')
            ->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branch)
                ->orWhereHas('stocks', fn ($q) => $q->where('branch_id', $branch)));
    }

    public function options(User $user, ?int $branch): array
    {
        $branches = $this->branches($user)->orderBy('name')->get(['id', 'name']);
        $branch = $branch ?: $branches->first()?->id;
        if ($branch) abort_unless($branches->contains('id', $branch), 403);
        $users = User::where('business_id', $user->business_id)->where('status', 'active')
            ->whereNotIn('role', ['super_admin', 'customer'])->orderBy('name')->get();
        $users = $users->filter(fn ($u) => $u->isBusinessOwner() || in_array((int) $branch, $u->assignedBranchIds(), true))->map->only(['id', 'name'])->values();
        return [
            'branches' => $branches, 'branch_id' => $branch, 'salespeople' => $users,
            'customers' => Customer::where('business_id', $user->business_id)->where('status', 'active')
                ->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $branch))->orderBy('name')->get(['id', 'name', 'phone', 'email']),
            'products' => $branch ? $this->products($user, $branch)->orderBy('name')->get(['id', 'name', 'sell_price']) : collect(),
            'statuses' => SalesLead::STATUSES, 'sources' => SalesLead::SOURCES,
        ];
    }

    public function save(User $user, array $input, ?SalesLead $lead = null): SalesLead
    {
        $this->access->authorize($user, $lead ? 'edit' : 'create', $lead);
        $data = Validator::make($input, [
            'branch_id' => ['required', 'integer'], 'customer_id' => ['nullable', 'integer'],
            'customer_name' => ['required', 'string', 'max:150', 'regex:/\S/u'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[+0-9() .-]+$/'],
            'email' => ['nullable', 'email', 'max:150'], 'assigned_to' => ['nullable', 'integer'],
            'source' => ['required', Rule::in(SalesLead::SOURCES)],
            'status' => ['required', Rule::in(SalesLead::STATUSES)],
            'estimated_value' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'notes' => ['nullable', 'string', 'max:10000'], 'items' => ['nullable', 'array', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'numeric', 'gt:0', 'max:999999999', 'decimal:0,3'],
            'items.*.price' => ['required', 'numeric', 'min:0', 'max:999999999999.99', 'decimal:0,2'],
        ])->validate();
        $digits = preg_replace('/\D/', '', $data['phone']);
        if (strlen($digits) < 7 || strlen($digits) > 15) throw ValidationException::withMessages(['phone' => __('leads.invalid_phone')]);
        if (!$this->branches($user)->whereKey($data['branch_id'])->exists()) abort(403);
        if ($lead && (int) $lead->branch_id !== (int) $data['branch_id']) {
            throw ValidationException::withMessages(['branch_id' => __('leads.branch_fixed')]);
        }
        if (!empty($data['customer_id']) && !Customer::where('business_id', $user->business_id)
            ->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $data['branch_id']))->whereKey($data['customer_id'])->exists()) {
            throw ValidationException::withMessages(['customer_id' => __('leads.invalid_customer')]);
        }
        if (!empty($data['assigned_to'])) {
            $assignee = User::where('business_id', $user->business_id)->where('status', 'active')
                ->whereNotIn('role', ['super_admin', 'customer'])->find($data['assigned_to']);
            if (!$assignee || (!$assignee->isBusinessOwner() && !in_array((int) $data['branch_id'], $assignee->assignedBranchIds(), true))) {
                throw ValidationException::withMessages(['assigned_to' => __('leads.invalid_assignee')]);
            }
        }
        $items = $data['items'] ?? [];
        unset($data['items']);
        $products = $this->products($user, $data['branch_id'])->whereIn('id', array_column($items, 'product_id'))->get()->keyBy('id');
        if ($products->count() !== count($items)) throw ValidationException::withMessages(['items' => __('leads.invalid_products')]);
        return DB::transaction(function () use ($user, $lead, $data, $items, $products) {
            $oldStatus = null;
            if ($lead) {
                $lead = SalesLead::visibleTo($user)->lockForUpdate()->findOrFail($lead->id);
                if ($lead->converted_at) throw ValidationException::withMessages(['lead' => __('leads.already_converted')]);
                $oldStatus = $lead->status;
            } else {
                $lead = (new SalesLead)->forceFill(['business_id' => $user->business_id, 'created_by' => $user->id]);
            }
            $lead->fill($data)->save();
            $lead->items()->delete();
            foreach ($items as $item) $lead->items()->create($item + ['product_name' => $products[$item['product_id']]->name]);
            $this->activity($lead, $user, 'system', $oldStatus === null ? __('leads.created') : ($oldStatus !== $lead->status ? __('leads.status_changed', ['status' => __('leads.'.$lead->status)]) : __('leads.updated')));
            return $lead->load(['items', 'assignee', 'branch']);
        });
    }

    public function activity(SalesLead $lead, User $user, string $type, string $body): void
    {
        $lead->activities()->create(['type' => $type, 'body' => $body, 'created_by' => $user->id]);
    }

    public function convert(User $user, SalesLead $lead, array $input)
    {
        $this->access->authorize($user, 'edit', $lead);
        abort_unless($this->access->canConvert($user), 403);
        $data = Validator::make($input, [
            'target' => ['required', Rule::in(['quotation', 'sale'])],
            'paid_amount' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'payment_method' => ['nullable', Rule::in(['cash', 'bank', 'mobile_money'])],
        ])->validate();
        return DB::transaction(function () use ($user, $lead, $data) {
            // Use the same business lock as the existing sales flow, before the lead lock.
            \App\Models\Business::whereKey($user->business_id)->lockForUpdate()->firstOrFail();
            $lead = SalesLead::visibleTo($user)->lockForUpdate()->findOrFail($lead->id);
            if ($lead->status === 'lost') throw ValidationException::withMessages(['lead' => __('leads.lost_conversion')]);
            $sale = $lead->sale()->where('business_id', $user->business_id)->where('branch_id', $lead->branch_id)->first();
            if ($lead->converted_at && !$sale) throw ValidationException::withMessages(['lead' => __('leads.already_converted')]);
            if ($sale && ($data['target'] === 'quotation' || ($sale->sale_status !== 'proforma' && $sale->payment_status !== 'proforma'))) return $sale;
            $sales = app(SaleService::class);
            if ($sale) {
                $sale = $sales->convertProformaToSale($sale, ['paid_amount' => $data['paid_amount'] ?? 0, 'payment_method' => $data['payment_method'] ?? 'cash']);
            } else {
                $lead->load('items');
                if ($lead->items->isEmpty() || $lead->items->contains(fn ($i) => !$i->product_id)) throw ValidationException::withMessages(['items' => __('leads.conversion_items_required')]);
                $allowed = $this->products($user, $lead->branch_id)->whereIn('id', $lead->items->pluck('product_id'))->count();
                if ($allowed !== $lead->items->count()) throw ValidationException::withMessages(['items' => __('leads.invalid_products')]);
                $customer = $lead->customer_id ? Customer::where('business_id', $user->business_id)
                    ->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $lead->branch_id))->find($lead->customer_id) : null;
                if (!$customer) {
                    $matches = Customer::where('business_id', $user->business_id)->where('phone', $lead->phone)
                        ->where(fn ($q) => $q->whereNull('branch_id')->orWhere('branch_id', $lead->branch_id))->get();
                    $customer = $matches->count() === 1 ? $matches->first() : Customer::create([
                        'business_id' => $user->business_id, 'branch_id' => $lead->branch_id, 'name' => $lead->customer_name,
                        'phone' => $lead->phone, 'email' => $lead->email, 'status' => 'active',
                    ]);
                }
                $sale = $sales->create([
                    'branch_id' => $lead->branch_id, 'customer_id' => $customer->id,
                    'sale_date' => now()->toDateString(), 'sale_status' => $data['target'] === 'quotation' ? 'proforma' : 'completed',
                    'paid_amount' => $data['paid_amount'] ?? 0, 'payment_method' => $data['payment_method'] ?? 'cash',
                    'items' => $lead->items->map(fn ($i) => ['product_id' => $i->product_id, 'quantity' => (float) $i->quantity, 'price' => (float) $i->price])->all(),
                    'note' => __('leads.sale_reference', ['id' => $lead->id]),
                ]);
                $lead->customer_id = $customer->id;
            }
            $lead->forceFill(['sale_id' => $sale->id, 'converted_at' => $lead->converted_at ?? now(), 'status' => $data['target'] === 'sale' ? 'won' : 'quoted'])->save();
            $this->activity($lead, $user, 'system', __('leads.converted_activity', ['no' => $sale->sale_no]));
            if ($lead->status === 'won') $lead->followUps()->whereNull('completed_at')->update(['completed_at' => now()]);
            return $sale;
        });
    }
}
