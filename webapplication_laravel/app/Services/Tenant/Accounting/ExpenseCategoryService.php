<?php

namespace App\Services\Tenant\Accounting;

use App\Models\Business;
use App\Models\Expense;
use App\Models\ExpenseCategory;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ExpenseCategoryService
{
    public function defaults(): array
    {
        return [
            'electricity' => ['Electricity', '5230'], 'water' => ['Water', '5230'],
            'internet' => ['Internet', '5230'], 'telephone' => ['Telephone / Airtime', '5230'],
            'waste' => ['Waste Collection', '5230'], 'cleaning' => ['Cleaning', '5230'],
            'fuel' => ['Fuel', '5240'], 'business_travel' => ['Business Travel / Fares', '5240'],
            'delivery' => ['Delivery / Courier', '5240'], 'parking' => ['Parking', '5240'],
            'tolls' => ['Road Tolls', '5240'],
            'advertising_promotions' => ['Advertising and Promotional Expenses', '5291'],
            'social_media_marketing' => ['Social Media Marketing', '5291'],
            'marketing_printing' => ['Printing of Marketing Materials', '5291'],
            'branding_publicity' => ['Branding and Publicity', '5291'],
            'customer_promotions' => ['Customer Promotions', '5291'],
            'marketing_campaigns' => ['Marketing Campaigns', '5291'],
            'exhibitions_trade_fairs' => ['Exhibition and Trade Fair Expenses', '5291'],
            'tiktok_subscription' => ['TikTok Subscription', '5300'],
            'facebook_subscription' => ['Facebook Subscription', '5300'],
            'instagram_subscription' => ['Instagram Subscription', '5300'],
            'stockflow_subscription' => ['StockFlow KP Subscription', '5300'],
            'ai_subscription' => ['AI Tools and Information Services', '5300'],
            'cloud_subscription' => ['Cloud Storage and Hosting', '5300'],
            'business_software_subscription' => ['Business Software Subscriptions', '5300'],
            'other_software_subscription' => ['Other Software Subscriptions', '5300'],
        ];
    }

    public function all(int $businessId)
    {
        // Also support existing installations while the additive migration is rolling out.
        if (! Schema::hasTable('expense_categories')) {
            return collect($this->defaults())->map(fn ($row, $key) => new ExpenseCategory([
                'name' => $row[0], 'account_code' => $row[1], 'template_key' => $key, 'is_active' => true,
            ]))->values();
        }
        $now = now();
        ExpenseCategory::insertOrIgnore(collect($this->defaults())->map(fn ($row, $key) => [
            'business_id' => $businessId, 'name' => $row[0], 'account_code' => $row[1],
            'template_key' => $key, 'is_active' => true, 'created_at' => $now, 'updated_at' => $now,
        ])->values()->all());

        return ExpenseCategory::where('business_id', $businessId)->orderBy('account_code')->orderBy('name')->get();
    }

    public function formData(User $actor): array
    {
        $all = $this->all((int) $actor->business_id);
        return [
            'expenseCategories' => $all->where('is_active', true)->values(),
            'previousExpenseCategories' => Expense::where('business_id', $actor->business_id)
                ->whereNotNull('category')->where('category', '!=', '')->distinct()->orderBy('category')->pluck('category')->reject(fn ($name) => $all->contains('name', $name))->values(),
        ];
    }

    public function save(User $actor, array $input): void
    {
        abort_unless(app(AccountingAccess::class)->canManage($actor), 403);
        $data = Validator::make($input, [
            'active_ids' => ['nullable', 'array'],
            'active_ids.*' => ['integer', 'distinct', Rule::exists('expense_categories', 'id')->where('business_id', $actor->business_id)],
            'custom_name' => ['nullable', 'string', 'max:100'],
            'custom_account_code' => ['required', Rule::in(['5230', '5240', '5291', '5300'])],
        ])->validate();
        DB::transaction(function () use ($actor, $data) {
            Business::whereKey($actor->business_id)->lockForUpdate()->firstOrFail();
            $this->all((int) $actor->business_id);
            ExpenseCategory::where('business_id', $actor->business_id)->update(['is_active' => false]);
            ExpenseCategory::where('business_id', $actor->business_id)->whereIn('id', $data['active_ids'] ?? [])->update(['is_active' => true]);
            $name = trim($data['custom_name'] ?? '');
            if ($name !== '') {
                $existing = ExpenseCategory::where('business_id', $actor->business_id)->whereRaw('LOWER(name) = ?', [mb_strtolower($name)])->first();
                if ($existing && $existing->account_code !== $data['custom_account_code']) {
                    throw ValidationException::withMessages(['custom_name' => __('expense_categories.name_conflict')]);
                }
                if ($existing) $existing->update(['is_active' => true]);
                else ExpenseCategory::create(['business_id' => $actor->business_id, 'name' => $name,
                    'account_code' => $data['custom_account_code'], 'is_active' => true]);
            }
        });
    }
}
