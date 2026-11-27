@php
    $selectedCategory = old('category', $expense->category ?? (is_string(request('category')) ? request('category') : ''));
    $categoryChoices = $expenseCategories ?? collect();
    $previousChoices = collect($previousExpenseCategories ?? []);
    if (filled($selectedCategory) && $selectedCategory !== '__custom__' && !$categoryChoices->contains('name', $selectedCategory) && !$previousChoices->contains($selectedCategory)) {
        $previousChoices->push($selectedCategory);
    }
@endphp
<label for="expense-category" class="form-label fw-bold">{{ __('messages.category') }}</label>
<select id="expense-category" name="category" data-apply-account="{{ !isset($expense) && request()->filled('category') && !old('accounting_account_id') ? '1' : '0' }}" class="form-select @error('category') is-invalid @enderror">
    <option value="">{{ __('expense_categories.choose') }}</option>
    @foreach(['5230' => 'utilities', '5240' => 'transport', '5291' => 'marketing', '5300' => 'software'] as $code => $group)
        @if($categoryChoices->where('account_code', $code)->isNotEmpty())
            <optgroup label="{{ __('expense_categories.'.$group) }}">
                @foreach($categoryChoices->where('account_code', $code) as $category)
                    <option value="{{ $category->name }}" data-account-id="{{ ($expenseAccounts ?? collect())->firstWhere('code', $code)?->id }}" @selected($selectedCategory === $category->name)>{{ $category->display_name }}</option>
                @endforeach
            </optgroup>
        @endif
    @endforeach
    @if($previousChoices->isNotEmpty())
        <optgroup label="{{ __('expense_categories.previous') }}">@foreach($previousChoices as $name)<option value="{{ $name }}" @selected($selectedCategory === $name)>{{ $name }}</option>@endforeach</optgroup>
    @endif
    <option value="__custom__" @selected($selectedCategory === '__custom__')>{{ __('expense_categories.custom') }}</option>
</select>
@error('category')<div class="invalid-feedback">{{ $message }}</div>@enderror
<div id="custom-expense-category" class="mt-2">
    <label for="custom-category-name" class="form-label small">{{ __('expense_categories.custom_name') }}</label>
    <input id="custom-category-name" name="custom_category" value="{{ old('custom_category') }}" maxlength="100" class="form-control @error('custom_category') is-invalid @enderror">
    @error('custom_category')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="form-text">{{ __('expense_categories.selection_hint') }}</div>
@push('scripts')
<script src="{{ asset('js/expense-category-selector.js') }}" defer></script>
@endpush
