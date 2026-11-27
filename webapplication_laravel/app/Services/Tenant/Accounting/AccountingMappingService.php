<?php

namespace App\Services\Tenant\Accounting;

use App\Enums\AccountType;
use App\Models\AccountingAccount;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Illuminate\Validation\Rule;

class AccountingMappingService
{
    public const MAPPING_DEFINITIONS = [
        'sales_revenue' => [
            'default_code' => '4110',
            'allowed_types' => [AccountType::Income],
            'label_key' => 'mapping_sales_revenue',
            'hint_key' => 'mapping_sales_revenue_hint',
            'icon' => 'bi-graph-up-arrow',
        ],
        'product_purchases' => [
            'default_code' => '1150',
            'allowed_types' => [AccountType::Asset],
            'label_key' => 'mapping_product_purchases',
            'hint_key' => 'mapping_product_purchases_hint',
            'icon' => 'bi-cart3',
        ],
        'payment_cash' => [
            'default_code' => '1110',
            'allowed_types' => [AccountType::Asset],
            'label_key' => 'mapping_payment_cash',
            'hint_key' => 'mapping_payment_cash_hint',
            'icon' => 'bi-cash-stack',
        ],
        'payment_bank' => [
            'default_code' => '1121',
            'allowed_types' => [AccountType::Asset],
            'label_key' => 'mapping_payment_bank',
            'hint_key' => 'mapping_payment_bank_hint',
            'icon' => 'bi-bank',
        ],
        'payment_mobile' => [
            'default_code' => '1131',
            'allowed_types' => [AccountType::Asset],
            'label_key' => 'mapping_payment_mobile',
            'hint_key' => 'mapping_payment_mobile_hint',
            'icon' => 'bi-phone',
        ],
        'accounts_receivable' => [
            'default_code' => '1140',
            'allowed_types' => [AccountType::Asset],
            'label_key' => 'mapping_accounts_receivable',
            'hint_key' => 'mapping_accounts_receivable_hint',
            'icon' => 'bi-person-lines-fill',
        ],
        'inventory_asset' => [
            'default_code' => '1150',
            'allowed_types' => [AccountType::Asset],
            'label_key' => 'mapping_inventory_asset',
            'hint_key' => 'mapping_inventory_asset_hint',
            'icon' => 'bi-box-seam',
        ],
        'cost_of_goods_sold' => [
            'default_code' => '5110',
            'allowed_types' => [AccountType::Expense],
            'label_key' => 'mapping_cogs',
            'hint_key' => 'mapping_cogs_hint',
            'icon' => 'bi-cart-check',
        ],
        'accounts_payable' => [
            'default_code' => '2110',
            'allowed_types' => [AccountType::Liability],
            'label_key' => 'mapping_accounts_payable',
            'hint_key' => 'mapping_accounts_payable_hint',
            'icon' => 'bi-truck',
        ],
        'operating_expenses' => [
            'default_code' => '5280',
            'allowed_types' => [AccountType::Expense],
            'label_key' => 'mapping_operating_expenses',
            'hint_key' => 'mapping_operating_expenses_hint',
            'icon' => 'bi-receipt',
        ],
        'payroll_payable' => [
            'default_code' => '2150',
            'allowed_types' => [AccountType::Liability],
            'label_key' => 'mapping_payroll_payable',
            'hint_key' => 'mapping_payroll_payable_hint',
            'icon' => 'bi-person-lines-fill',
            'requires_explicit' => true,
        ],
        'payroll_deductions_payable' => [
            'default_code' => '2160',
            'allowed_types' => [AccountType::Liability],
            'label_key' => 'mapping_payroll_deductions_payable',
            'hint_key' => 'mapping_payroll_deductions_payable_hint',
            'icon' => 'bi-receipt',
            'requires_explicit' => true,
        ],
    ];

    public function __construct(
        private readonly ChartOfAccountsService $chart
    ) {}

    /**
     * Resolve each mapping key to its configured or default posting AccountingAccount.
     *
     * @return array<string, ?AccountingAccount>
     */
    public function resolveMappedAccounts(int $businessId, ?int $branchId = null): array
    {
        $allAccounts = $this->chart->accounts($businessId);

        $accounts = $allAccounts
            ->where('is_group', false)
            ->where('is_active', true)
            ->reject(fn (AccountingAccount $account) => BranchFundingService::isClearingAccount($account));

        $byId = $accounts->keyBy('id');
        $byCode = $accounts->keyBy('code');

        $savedMap = [];
        if (Schema::hasTable('accounting_account_mappings')) {
            $savedMap = DB::table('accounting_account_mappings')
                ->where('business_id', $businessId)
                ->pluck('account_id', 'mapping_key')
                ->all();
        }

        if ($branchId && Schema::hasTable('accounting_branch_mappings')) {
            $overrides = DB::table('accounting_branch_mappings')
                ->where('business_id', $businessId)->where('branch_id', $branchId)
                ->pluck('account_id', 'mapping_key')->all();
            $savedMap = array_replace($savedMap, $overrides);
        }

        $resolved = [];
        foreach (self::MAPPING_DEFINITIONS as $key => $def) {
            $savedAccountId = isset($savedMap[$key]) ? (int) $savedMap[$key] : null;
            $account = $savedAccountId ? $byId->get($savedAccountId) : null;
            if (! ($def['requires_explicit'] ?? false)) {
                $account ??= $byCode->get($def['default_code'])
                    ?? $accounts->first(fn (AccountingAccount $a) => in_array($a->type, $def['allowed_types'], true));
            }

            if ($account && ! in_array($account->type, $def['allowed_types'], true)) {
                $account = ($def['requires_explicit'] ?? false) ? null : $byCode->get($def['default_code']);
            }
            $resolved[$key] = $account;
        }

        $resolved['product_purchases'] = $resolved['inventory_asset'];

        return $resolved;
    }

    public function saveMappings(User $actor, array $input): void
    {
        abort_unless(app(AccountingAccess::class)->canManageMappings($actor), 403);

        $businessId = (int) $actor->business_id;
        Validator::make($input, ['branch_id' => ['nullable', 'integer']])->validate();
        $branchId = ! empty($input['branch_id']) ? (int) $input['branch_id'] : null;
        if (! $actor->isBusinessOwner()) {
            $branchId ??= (int) $actor->branch_id;
            abort_unless(in_array($branchId, $actor->assignedBranchIds(), true), 403);
        }
        Validator::make(['branch_id' => $branchId], [
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')->where('business_id', $businessId)],
        ])->validate();
        $this->chart->initialize($businessId);

        $accounts = $this->chart->accounts($businessId)
            ->where('is_group', false)
            ->where('is_active', true)
            ->keyBy('id');

        $data = Validator::make($input, [
            'mappings' => ['required', 'array'],
            'mappings.*' => ['required', 'integer'],
        ])->validate();

        if (($data['mappings']['product_purchases'] ?? null) != ($data['mappings']['inventory_asset'] ?? null)) {
            throw ValidationException::withMessages(['mappings.product_purchases' => __('accounting.stock_receipt_inventory_required')]);
        }
        DB::transaction(function () use ($businessId, $branchId, $actor, $data, $accounts) {
            foreach (self::MAPPING_DEFINITIONS as $key => $def) {
                if (! isset($data['mappings'][$key])) {
                    continue;
                }
                $accId = (int) $data['mappings'][$key];
                /** @var AccountingAccount|null $account */
                $account = $accounts->get($accId);

                if (! $account || BranchFundingService::isClearingAccount($account) || ! in_array($account->type, $def['allowed_types'], true)) {
                    throw ValidationException::withMessages([
                        "mappings.{$key}" => __('accounting.posting_account_required'),
                    ]);
                }

                if ($branchId && in_array($key, ['payment_cash', 'payment_bank', 'payment_mobile'], true)
                    && Schema::hasTable('cash_bank_accounts')) {
                    $registration = \App\Models\CashBankAccount::where('business_id', $businessId)
                        ->where('account_id', $account->id)->first();
                    if ($registration?->sharing_configured
                        && ! $registration->allowedBranches()->where('branches.business_id', $businessId)->where('branches.id', $branchId)->exists()) {
                        throw ValidationException::withMessages(["mappings.{$key}" => __('accounting.sharing_account_unavailable')]);
                    }
                }
                $table = $branchId ? 'accounting_branch_mappings' : 'accounting_account_mappings';
                if ($branchId || Schema::hasTable($table)) {
                    DB::table($table)->updateOrInsert(
                        array_merge(['business_id' => $businessId, 'mapping_key' => $key],
                            $branchId ? ['branch_id' => $branchId] : []),
                        [
                            'account_id' => $account->id,
                            'updated_by' => $actor->id,
                            'updated_at' => now(),
                            'created_at' => now(),
                        ]
                    );
                }
            }
        });
    }

    /**
     * Classify a POS/Sale payment method into 'cash', 'bank', or 'mobile'.
     */
    public function classifyPaymentMethod(?string $method): string
    {
        $normalized = strtolower(trim((string) $method));
        if ($normalized === '') {
            return 'cash';
        }

        $bankKeywords = [
            'bank', 'card', 'visa', 'mastercard', 'cheque', 'check', 'wire', 'eft', 'swift',
            'crdb', 'nmb', 'nbc', 'stanbic', 'absa', 'equity', 'kcb', 'dtb', 'exim', 'azania',
        ];
        foreach ($bankKeywords as $kw) {
            if (str_contains($normalized, $kw)) {
                return 'bank';
            }
        }

        $mobileKeywords = [
            'mobile', 'mpesa', 'm-pesa', 'm_pesa', 'tigo', 'mixx', 'airtel', 'halo',
            't-pesa', 'tpesa', 'azam', 'lipa', 'ussd', 'wallet', 'selcom',
        ];
        foreach ($mobileKeywords as $kw) {
            if (str_contains($normalized, $kw)) {
                return 'mobile';
            }
        }

        return 'cash';
    }
}
