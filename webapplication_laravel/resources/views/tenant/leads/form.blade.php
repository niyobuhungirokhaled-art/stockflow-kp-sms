@extends('layouts.business')
@section('title', $lead->exists ? __('leads.edit') : __('leads.add'))
@include('tenant.leads.styles')
@section('content')
<div class="leads-page">
    @include('tenant.leads.alerts')
    <div class="d-flex justify-content-between align-items-center mb-4 gap-3"><div><a class="small ld-muted" href="{{ route('tenant.leads.index') }}">← {{ __('leads.title') }}</a><h1 class="h3 ld-title mt-2">{{ $lead->exists ? __('leads.edit') : __('leads.add') }}</h1></div></div>
    <form method="POST" action="{{ $lead->exists ? route('tenant.leads.update', $lead) : route('tenant.leads.store') }}" id="leadForm">
        @csrf
        @if($lead->exists) @method('PUT') @endif
        <div class="row g-4">
            <div class="col-lg-8">
                <div class="ld-card mb-4"><div class="ld-section"><h2 class="h6 mb-0">{{ __('leads.customer_details') }}</h2></div><div class="p-4">
                    <div class="mb-3"><label for="customer_id" class="form-label">{{ __('leads.existing_customer') }}</label><select name="customer_id" id="customer_id" class="form-select select2-lead"><option value="">{{ __('leads.new_customer') }}</option>@foreach($options['customers'] as $customer)<option value="{{ $customer->id }}" @selected(old('customer_id', $lead->customer_id) == $customer->id)>{{ $customer->name }} · {{ $customer->phone }}</option>@endforeach</select></div>
                    <div class="row g-3">
                        <div class="col-sm-6"><label for="customer_name" class="form-label">{{ __('leads.customer_name') }} *</label><input class="form-control" id="customer_name" name="customer_name" required maxlength="150" value="{{ old('customer_name', $lead->customer_name) }}"></div>
                        <div class="col-sm-6"><label for="phone" class="form-label">{{ __('leads.phone') }} *</label><input type="tel" class="form-control" id="phone" name="phone" required maxlength="30" value="{{ old('phone', $lead->phone) }}" placeholder="+255..."><small class="ld-muted">{{ __('leads.phone_hint') }}</small></div>
                        <div class="col-12"><label for="email" class="form-label">{{ __('leads.email') }}</label><input type="email" class="form-control" id="email" name="email" maxlength="150" value="{{ old('email', $lead->email) }}"></div>
                    </div>
                </div></div>
                <div class="ld-card mb-4"><div class="ld-section d-flex justify-content-between align-items-center gap-2"><div><h2 class="h6 mb-1">{{ __('leads.products') }}</h2><span class="small ld-muted">{{ __('leads.products_hint') }}</span></div><button type="button" class="btn btn-sm btn-outline-primary" id="addLeadItem">+ {{ __('leads.add_product') }}</button></div><div class="px-4 py-2" id="leadItems"></div><div class="px-4 pb-3 small ld-muted" id="leadItemsEmpty">{{ __('leads.no_products') }}</div></div>
                <div class="ld-card p-4"><label for="notes" class="form-label">{{ __('leads.notes') }}</label><textarea class="form-control" rows="4" maxlength="10000" name="notes" id="notes">{{ old('notes', $lead->notes) }}</textarea></div>
            </div>
            <div class="col-lg-4"><div class="ld-card p-4">
                <h2 class="h6 mb-4">{{ __('leads.lead_details') }}</h2>
                <div class="mb-3"><label for="lead_branch_id" class="form-label">{{ __('leads.branch') }} *</label>
                    @if($lead->exists)<input type="hidden" name="branch_id" value="{{ $lead->branch_id }}"><input class="form-control" value="{{ $options['branches']->firstWhere('id', $lead->branch_id)?->name }}" readonly>
                    @else<select name="branch_id" id="lead_branch_id" class="form-select select2-lead" required>@foreach($options['branches'] as $branch)<option value="{{ $branch->id }}" @selected(old('branch_id', $lead->branch_id) == $branch->id)>{{ $branch->name }}</option>@endforeach</select>@endif
                </div>
                <div class="mb-3"><label for="lead_assigned_to" class="form-label">{{ __('leads.salesperson') }}</label><select id="lead_assigned_to" name="assigned_to" class="form-select select2-lead"><option value="">{{ __('leads.unassigned') }}</option>@foreach($options['salespeople'] as $person)<option value="{{ $person['id'] }}" @selected(old('assigned_to', $lead->assigned_to) == $person['id'])>{{ $person['name'] }}</option>@endforeach</select></div>
                @foreach(['source' => $options['sources'], 'status' => $options['statuses']] as $field => $values)<div class="mb-3"><label for="lead_{{ $field }}" class="form-label">{{ __('leads.'.$field) }}</label><select class="form-select select2-lead" id="lead_{{ $field }}" name="{{ $field }}">@foreach($values as $value)<option value="{{ $value }}" @selected(old($field, $lead->$field) === $value)>{{ __('leads.'.$value) }}</option>@endforeach</select></div>@endforeach
                <div class="mb-4"><label for="estimated_value" class="form-label">{{ __('leads.value') }} ({{ business_setting('currency', 'TZS') }})</label><input type="number" class="form-control" id="estimated_value" name="estimated_value" step="0.01" min="0" max="999999999999.99" required value="{{ old('estimated_value', $lead->estimated_value) }}"><button class="btn btn-link btn-sm px-0" type="button" id="useProductTotal">{{ __('leads.use_product_total') }}</button></div>
                <div id="leadOptionError" class="alert alert-danger small d-none" role="alert">{{ __('leads.options_error') }}</div>
                <button class="btn btn-primary w-100 py-2" type="submit">{{ __('leads.save') }}</button><a class="btn btn-outline-secondary w-100 mt-2" href="{{ route('tenant.leads.index') }}">{{ __('leads.cancel') }}</a>
            </div></div>
        </div>
    </form>
</div>
@endsection
@push('scripts')
@php
    $leadFormLabels = [
        'product' => __('leads.product'),
        'quantity' => __('leads.quantity'),
        'price' => __('leads.unit_price'),
        'remove' => __('leads.remove'),
        'choose' => __('leads.choose_product'),
        'new_customer' => __('leads.new_customer'),
        'unassigned' => __('leads.unassigned'),
        'change_branch_confirm' => __('leads.change_branch_confirm'),
    ];
    $savedLeadItems = old('items', $lead->items->map->only(['product_id', 'quantity', 'price'])->all());
    $leadOptionsUrl = route('tenant.leads.options');
@endphp
<script>
document.addEventListener('DOMContentLoaded', function () {
    const $ = window.jQuery;
    const hasSelect2 = Boolean($ && $.fn && $.fn.select2);
    let products = @json($options['products']);
    let customers = @json($options['customers']);
    let index = 0;
    const items = document.getElementById('leadItems');
    const empty = document.getElementById('leadItemsEmpty');
    const labels = @json($leadFormLabels);
    const optionsUrl = @json($leadOptionsUrl);

    function applySelect2(el, opts = {}) {
        if (!hasSelect2 || !el) return;
        const $el = $(el);
        if ($el.hasClass('select2-hidden-accessible')) {
            $el.select2('destroy');
        }
        $el.select2(Object.assign({ theme: 'bootstrap-5', width: '100%' }, opts));
    }

    document.querySelectorAll('.select2-lead').forEach(el => {
        const opts = {};
        if (el.id === 'customer_id') {
            opts.placeholder = labels.new_customer;
            opts.allowClear = true;
        } else if (el.id === 'lead_assigned_to') {
            opts.placeholder = labels.unassigned;
            opts.allowClear = true;
        }
        applySelect2(el, opts);
    });

    function addItem(saved = {}) {
        const row = document.createElement('div');
        row.className = 'ld-item-row';
        const prefix = `items[${index++}]`;
        const productBox = document.createElement('div');
        productBox.className = 'ld-item-product';
        const select = document.createElement('select');
        select.className = 'form-select select2-lead-product'; select.name = `${prefix}[product_id]`; select.required = true; select.setAttribute('aria-label', labels.product);
        select.add(new Option(labels.choose, ''));
        products.forEach(product => select.add(new Option(product.name, product.id)));
        select.value = saved.product_id || '';
        productBox.append(select); row.append(productBox);
        function number(field, value, step, min, max, label) {
            const input = document.createElement('input');
            input.type = 'number'; input.className = 'form-control'; input.name = `${prefix}[${field}]`;
            input.step = step; input.min = min; input.max = max; input.value = value; input.required = true;
            input.setAttribute('aria-label', label); input.title = label; row.append(input); return input;
        }
        number('quantity', saved.quantity || 1, '0.001', '0.001', '999999999', labels.quantity);
        const price = number('price', saved.price ?? 0, '0.01', '0', '999999999999.99', labels.price);
        const onProductChange = () => {
            price.value = products.find(p => String(p.id) === select.value)?.sell_price ?? 0;
        };
        if (hasSelect2) {
            $(select).on('change', onProductChange);
        } else {
            select.addEventListener('change', onProductChange);
        }
        const remove = document.createElement('button'); remove.type = 'button'; remove.className = 'btn btn-outline-danger'; remove.textContent = '×'; remove.setAttribute('aria-label', labels.remove);
        remove.addEventListener('click', () => {
            if (hasSelect2 && $(select).hasClass('select2-hidden-accessible')) {
                $(select).select2('destroy');
            }
            row.remove();
            empty.classList.toggle('d-none', items.children.length > 0);
        });
        row.append(remove);
        items.append(row); empty.classList.add('d-none');
        applySelect2(select, { placeholder: labels.choose });
    }
    document.getElementById('addLeadItem').addEventListener('click', () => addItem());
    const savedItems = @json($savedLeadItems);
    if (savedItems && savedItems.length) {
        savedItems.forEach(addItem);
    } else {
        addItem();
    }
    document.getElementById('leadForm').addEventListener('submit', () => {
        items.querySelectorAll('.ld-item-row').forEach(row => {
            const select = row.querySelector('select');
            if (select && !select.value) {
                if (hasSelect2 && $(select).hasClass('select2-hidden-accessible')) {
                    $(select).select2('destroy');
                }
                row.remove();
            }
        });
    });
    document.getElementById('useProductTotal').addEventListener('click', () => {
        let total = 0;
        items.querySelectorAll('.ld-item-row').forEach(row => { const numbers = row.querySelectorAll('input'); total += (parseFloat(numbers[0].value) || 0) * (parseFloat(numbers[1].value) || 0); });
        document.getElementById('estimated_value').value = total.toFixed(2);
    });
    const customerSelect = document.getElementById('customer_id');
    const onCustomerChange = function () {
        const customer = customers.find(c => String(c.id) === customerSelect.value);
        if (customer) ['name', 'phone', 'email'].forEach(field => { document.getElementById(field === 'name' ? 'customer_name' : field).value = customer[field] || ''; });
    };
    if (hasSelect2) {
        $(customerSelect).on('change', onCustomerChange);
    } else {
        customerSelect.addEventListener('change', onCustomerChange);
    }
    const branchSelect = document.getElementById('lead_branch_id');
    let lastBranch = branchSelect?.value;
    const onBranchChange = async function () {
        if (String(branchSelect.value) === String(lastBranch)) return;
        const hasChosenItems = Array.from(items.querySelectorAll('.ld-item-row select')).some(s => Boolean(s.value));
        if (hasChosenItems && !confirm(labels.change_branch_confirm)) {
            branchSelect.value = lastBranch;
            if (hasSelect2) $(branchSelect).trigger('change.select2');
            return;
        }
        const submit = document.querySelector('#leadForm button[type="submit"]'); submit.disabled = true;
        const error = document.getElementById('leadOptionError'); error.classList.add('d-none');
        try {
            const url = new URL(optionsUrl); url.searchParams.set('branch_id', branchSelect.value);
            const response = await fetch(url, { headers: { Accept: 'application/json' } });
            if (!response.ok) throw new Error('options');
            const {data} = await response.json(); products = data.products; customers = data.customers;
            items.querySelectorAll('select.select2-lead-product').forEach(s => {
                if (hasSelect2 && $(s).hasClass('select2-hidden-accessible')) $(s).select2('destroy');
            });
            items.replaceChildren(); empty.classList.remove('d-none');
            addItem();
            const customer = document.getElementById('customer_id'); customer.replaceChildren(new Option(labels.new_customer, ''));
            customers.forEach(c => customer.add(new Option(c.name + ' · ' + (c.phone || ''), c.id)));
            applySelect2(customer, { placeholder: labels.new_customer, allowClear: true });
            const assignee = document.getElementById('lead_assigned_to'); assignee.replaceChildren(new Option(labels.unassigned, ''));
            data.salespeople.forEach(p => assignee.add(new Option(p.name, p.id)));
            applySelect2(assignee, { placeholder: labels.unassigned, allowClear: true });
            lastBranch = branchSelect.value;
        } catch (_) {
            branchSelect.value = lastBranch;
            if (hasSelect2) $(branchSelect).trigger('change.select2');
            error.classList.remove('d-none');
        }
        finally { submit.disabled = false; }
    };
    if (branchSelect) {
        if (hasSelect2) {
            $(branchSelect).on('change', onBranchChange);
        } else {
            branchSelect.addEventListener('change', onBranchChange);
        }
    }
});
</script>
@endpush
