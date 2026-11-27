<div class="modal fade" id="expenseCategoriesModal" tabindex="-1" aria-labelledby="expenseCategoriesModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form class="modal-content" method="POST" action="{{ route('tenant.accounting.accounts.expense-categories') }}">
            @csrf
            <input type="hidden" name="_expense_categories" value="1">
            <div class="modal-header"><h2 class="modal-title fs-5" id="expenseCategoriesModalLabel">{{ __('expense_categories.manage') }}</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('accounting.cancel') }}"></button></div>
            <div class="modal-body">
                <p class="text-muted small">{{ __('expense_categories.manage_hint') }}</p>
                @if(old('_expense_categories') && $errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
                <div class="row g-3">
                    @foreach(['5230' => 'utilities', '5240' => 'transport', '5291' => 'marketing', '5300' => 'software'] as $code => $group)
                        <div class="col-md-6"><div class="border rounded p-3 h-100"><h3 class="h6">{{ __('expense_categories.'.$group) }} <span class="text-muted small">{{ $code }}</span></h3>
                            @foreach(($expenseCategories ?? collect())->where('account_code', $code) as $category)
                                <div class="form-check my-2"><input type="checkbox" class="form-check-input" id="expense-category-{{ $category->id }}" name="active_ids[]" value="{{ $category->id }}" @checked(old('_expense_categories') ? in_array($category->id, old('active_ids', [])) : $category->is_active)><label class="form-check-label" for="expense-category-{{ $category->id }}">{{ $category->display_name }}</label></div>
                            @endforeach
                        </div></div>
                    @endforeach
                    <div class="col-12"><h3 class="h6 mt-2">{{ __('expense_categories.add_custom') }}</h3></div>
                    <div class="col-md-7"><label for="category-custom-name" class="form-label">{{ __('expense_categories.custom_name') }}</label><input id="category-custom-name" name="custom_name" value="{{ old('custom_name') }}" class="form-control" maxlength="100"></div>
                    <div class="col-md-5"><label for="category-custom-group" class="form-label">{{ __('expense_categories.group') }}</label><select id="category-custom-group" name="custom_account_code" class="form-select"><option value="5230" @selected(old('custom_account_code', '5230') === '5230')>{{ __('expense_categories.utilities') }}</option><option value="5240" @selected(old('custom_account_code') === '5240')>{{ __('expense_categories.transport') }}</option><option value="5291" @selected(old('custom_account_code') === '5291')>{{ __('expense_categories.marketing') }}</option><option value="5300" @selected(old('custom_account_code') === '5300')>{{ __('expense_categories.software') }}</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="coa-button" data-bs-dismiss="modal">{{ __('accounting.cancel') }}</button><button type="submit" class="coa-button coa-button-primary">{{ __('expense_categories.save') }}</button></div>
        </form>
    </div>
</div>
@if(old('_expense_categories') && $errors->any())
@push('scripts')
<script>document.addEventListener('DOMContentLoaded', () => bootstrap.Modal.getOrCreateInstance(document.getElementById('expenseCategoriesModal')).show());</script>
@endpush
@endif
