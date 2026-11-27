<ul class="coa-tree-list">
    @foreach($nodes as $node)
        @php
            $nodeCategories = $node->type->value === 'expense'
                ? ($expenseCategories ?? collect())->where('account_code', (string) $node->code)->where('is_active', true)
                : collect();
            $isParent = $node->is_group || $children->get($node->id, collect())->isNotEmpty() || $nodeCategories->isNotEmpty();
        @endphp
        <li class="coa-tree-item coa-type-{{ $node->type->value }} {{ $depth === 0 ? 'coa-root' : '' }}" data-account-item data-type="{{ $node->type->value }}" data-search="{{ $node->code }} {{ $node->name }} {{ __('accounting.'.$node->type->value) }}" style="--coa-depth: {{ $depth }}">
            @if($isParent)<details @if($depth === 0) open @endif><summary class="coa-row coa-group-row">@else<div class="coa-row coa-posting-row">@endif
                <span class="coa-account-cell">
                    @if($isParent)<i class="bi bi-chevron-right coa-chevron" aria-hidden="true"></i>@else<span class="coa-leaf-line" aria-hidden="true"></span>@endif
                    <span class="coa-account-icon"><i class="bi {{ $isParent ? 'bi-folder2' : 'bi-file-earmark-text' }}" aria-hidden="true"></i></span>
                    <span class="coa-account-name">{{ $node->name }}
                        @if(isset($sharedAccounts) && $sharedAccounts->has($node->id))
                            <span class="coa-root-caption text-primary"><i class="bi bi-people" aria-hidden="true"></i> {{ __('accounting.chart_shared_with') }}: {{ $sharedAccounts->get($node->id)->allowedBranches->pluck('name')->implode(', ') }}</span>
                        @endif
                    @if($depth === 0)<span class="coa-root-caption">{{ __('accounting.classification') }}</span>@endif</span>
                    @if($isParent)<span class="coa-child-count" title="{{ __($nodeCategories->isNotEmpty() ? 'expense_categories.manage' : 'accounting.child_accounts') }}">{{ $children->get($node->id, collect())->count() + $nodeCategories->count() }}</span>@endif
                </span>
                <span class="coa-account-code">{{ $node->code }}</span>
                <span>
                    <span class="coa-balance">
                        <span class="coa-balance-mark" aria-hidden="true">{{ $node->normal_balance === 'debit' ? 'Dr' : 'Cr' }}</span>{{ __('accounting.'.$node->normal_balance) }}
                        @if(isset($balances[$node->id]) && abs((float)$balances[$node->id]) > 0.005)
                            <strong class="ms-1">· {{ number_format((float)$balances[$node->id], 2) }} {{ business_setting('currency', 'TZS') }}</strong>
                        @endif
                    </span>
                </span>
                <span><span class="coa-status {{ $node->is_active ? 'coa-status-active' : 'coa-status-inactive' }}"><span aria-hidden="true"></span>{{ __('accounting.'.($node->is_active ? 'active' : 'inactive')) }}</span></span>
                <span class="coa-row-action">
                    @if($canManage)
                        @if($node->is_active && in_array((string) $node->code, ['5230', '5240', '5291', '5300'], true))<button type="button" class="coa-icon-button" data-bs-toggle="modal" data-bs-target="#expenseCategoriesModal" title="{{ __('expense_categories.manage') }}" aria-label="{{ __('expense_categories.manage') }}: {{ $node->name }}"><i class="bi bi-plus-lg" aria-hidden="true"></i></button>
                        @elseif($node->is_active)<a href="{{ route('tenant.accounting.accounts.create', ['parent_id' => $node->id]) }}" class="coa-icon-button" title="{{ __('accounting.add_child') }}" aria-label="{{ __('accounting.add_child') }}: {{ $node->name }}"><i class="bi bi-plus-lg" aria-hidden="true"></i></a>@endif
                        <a href="{{ route('tenant.accounting.accounts.edit', $node) }}" class="coa-icon-button" title="{{ __('accounting.edit') }}" aria-label="{{ __('accounting.edit') }}: {{ $node->name }}"><i class="bi bi-pencil" aria-hidden="true"></i></a>
                    @else<span class="coa-readonly-mark" aria-hidden="true">—</span>@endif
                </span>
            @if($isParent)
                </summary>
                @include('tenant.accounting.accounts.tree', ['nodes' => $children->get($node->id, collect()), 'depth' => $depth + 1, 'categoryNodes' => $nodeCategories])
                </details>
            @else</div>@endif
        </li>
    @endforeach
    @foreach($categoryNodes ?? collect() as $category)
        <li class="coa-tree-item coa-type-expense" data-category-item data-type="expense" data-search="{{ $category->name }} {{ $category->display_name }} {{ $category->account_code }}" style="--coa-depth: {{ $depth }}">
            <div class="coa-row coa-posting-row">
                <span class="coa-account-cell"><span class="coa-leaf-line" aria-hidden="true"></span><span class="coa-account-icon"><i class="bi bi-tag" aria-hidden="true"></i></span><span class="coa-account-name">{{ $category->display_name }}</span></span>
                <span class="coa-account-code small">{{ __('expense_categories.category_tag') }}</span>
                <span class="text-muted small">{{ __('expense_categories.uses_account', ['code' => $category->account_code]) }}</span>
                <span><span class="coa-status coa-status-active"><span aria-hidden="true"></span>{{ __('accounting.active') }}</span></span>
                <span class="coa-row-action">
                    @if($canCreateExpense ?? false)<a href="{{ route('tenant.expenses.create', ['category' => $category->name]) }}" class="coa-icon-button" title="{{ __('expense_categories.use_category') }}" aria-label="{{ __('expense_categories.use_category') }}: {{ $category->display_name }}"><i class="bi bi-plus-circle" aria-hidden="true"></i></a>@endif
                    @if($canManage)<button type="button" class="coa-icon-button" data-bs-toggle="modal" data-bs-target="#expenseCategoriesModal" title="{{ __('expense_categories.manage') }}" aria-label="{{ __('expense_categories.manage') }}"><i class="bi bi-pencil" aria-hidden="true"></i></button>@endif
                </span>
            </div>
        </li>
    @endforeach
</ul>
