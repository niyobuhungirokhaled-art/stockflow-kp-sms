@extends('layouts.business')

@section('title', $isEditing ? __('hr.salary_change_title') : __('hr.add_salary'))

@section('content')
<div class="container-fluid py-3 py-md-4">
    <div class="d-flex align-items-center gap-3 mb-4">
        <a href="{{ route('tenant.hr.salaries.index') }}" class="btn btn-outline-secondary rounded-circle" aria-label="{{ __('hr.salary_directory') }}">
            <i class="bi bi-arrow-left"></i>
        </a>
        <div>
            <h1 class="h3 fw-bold mb-1">{{ $isEditing ? __('hr.salary_change_title') : __('hr.add_salary') }}</h1>
            <p class="text-body-secondary mb-0">{{ __('hr.salary_setup_note') }}</p>
        </div>
    </div>

    <div class="card border shadow-sm rounded-4">
        <div class="card-body p-3 p-md-4">
            <div class="alert alert-info d-flex gap-2" role="note">
                <i class="bi bi-info-circle mt-1"></i><span>{{ __('hr.salary_date_note') }}</span>
            </div>
            @if($errors->any())
                <div class="alert alert-danger" role="alert">
                    <div class="fw-semibold mb-1">{{ __('hr.fix_errors') }}</div>
                    <ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
                </div>
            @endif

            <form action="{{ $isEditing ? route('tenant.hr.salaries.update', $salary) : route('tenant.hr.salaries.store') }}" method="POST">
                @csrf
                @if($isEditing) @method('PUT') @endif
                <div class="row g-3">
                    <div class="col-12 col-md-6">
                        <label for="employee_id" class="form-label">{{ __('hr.salary_employee') }} <span class="text-danger">*</span></label>
                        @if($isEditing)
                            <input type="text" class="form-control" value="{{ $employee->name }} — {{ $employee->display_role }}" readonly>
                        @else
                            <select id="employee_id" name="employee_id" class="form-select @error('employee_id') is-invalid @enderror" required>
                                <option value="">{{ __('hr.salary_employee') }}</option>
                                @foreach($employees as $option)
                                    <option value="{{ $option->id }}" @selected((string) old('employee_id', $employee?->id) === (string) $option->id)>{{ $option->name }} — {{ $option->display_role }}</option>
                                @endforeach
                            </select>
                            @error('employee_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        @endif
                    </div>
                    <div class="col-12 col-md-6">
                        <label for="payment_frequency" class="form-label">{{ __('hr.payment_frequency') }} <span class="text-danger">*</span></label>
                        <select id="payment_frequency" name="payment_frequency" class="form-select @error('payment_frequency') is-invalid @enderror" required>
                            @foreach(['monthly', 'weekly', 'daily'] as $frequency)
                                <option value="{{ $frequency }}" @selected(old('payment_frequency', $salary?->payment_frequency ?? 'monthly') === $frequency)>{{ __('hr.frequency_'.$frequency) }}</option>
                            @endforeach
                        </select>
                        @error('payment_frequency')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>

                    @foreach([
                        'basic_salary' => 'basic_salary',
                        'house_allowance' => 'house_allowance',
                        'transport_allowance' => 'transport_allowance',
                        'other_allowance' => 'other_allowance',
                    ] as $field => $label)
                        <div class="col-12 col-sm-6 col-lg-3">
                            <label for="{{ $field }}" class="form-label">{{ __('hr.'.$label) }} <span class="text-danger">*</span></label>
                            <input id="{{ $field }}" name="{{ $field }}" type="number" inputmode="decimal" min="0" max="9999999999999999.99" step="0.01"
                                   class="form-control salary-amount @error($field) is-invalid @enderror"
                                   value="{{ old($field, $salary?->{$field} ?? '0.00') }}" required>
                            @error($field)<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                    @endforeach

                    <div class="col-12">
                        <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                            <h2 class="h6 fw-bold mb-0">{{ __('hr.salary_types') }}</h2>
                            @if($canManageTypes ?? false)
                                <a href="{{ route('tenant.hr.salaries.types.index') }}" class="small">{{ __('hr.manage_salary_types') }}</a>
                            @endif
                        </div>
                        <p class="small text-body-secondary">{{ __('hr.salary_types_note') }}</p>
                        <div id="salary-type-items" class="row g-3"
                             data-types-url="{{ route('tenant.hr.salaries.types.for-employee', ['employee' => '__EMPLOYEE__']) }}">
                            @foreach($salaryTypes as $type)
                                @php($fieldName = 'salary_items.'.$type->id)
                                <div class="col-12 col-sm-6 col-lg-3 salary-type-row">
                                    <label for="salary_item_{{ $type->id }}" class="form-label">
                                        {{ $type->name }}
                                        <span class="badge {{ $type->kind === 'addition' ? 'text-bg-success' : 'text-bg-warning' }}">
                                            {{ __('hr.salary_type_'.$type->kind) }}
                                        </span>
                                    </label>
                                    <input id="salary_item_{{ $type->id }}" name="salary_items[{{ $type->id }}]" type="number"
                                           inputmode="decimal" min="0" max="9999999999999999.99" step="0.01"
                                           data-kind="{{ $type->kind }}"
                                           class="form-control salary-amount @error($fieldName) is-invalid @enderror"
                                           value="{{ old($fieldName, $salaryItemAmounts[$type->id] ?? '0.00') }}">
                                    @error($fieldName)<div class="invalid-feedback">{{ $message }}</div>@enderror
                                </div>
                            @endforeach
                        </div>
                        @error('salary_items')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                        <div id="salary-types-empty" class="small text-body-secondary {{ $salaryTypes->isEmpty() ? '' : 'd-none' }}">
                            {{ __('hr.no_salary_types') }}
                        </div>
                    </div>

                    <div class="col-12">
                        <div class="rounded-3 bg-body-tertiary p-3">
                            <div class="small text-body-secondary mb-2">{{ __('hr.gross_salary_formula') }}</div>
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold">{{ __('hr.gross_salary') }}</span>
                                <output id="gross-salary-preview" class="fs-4 fw-bold text-primary" aria-live="polite">0.00</output>
                            </div>
                            <div class="d-flex justify-content-between align-items-center mt-2">
                                <span class="fw-semibold">{{ __('hr.net_salary') }}</span>
                                <output id="net-salary-preview" class="fs-5 fw-bold" aria-live="polite">0.00</output>
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="effective_from" class="form-label">{{ __('hr.effective_from') }} <span class="text-danger">*</span></label>
                        <input id="effective_from" name="effective_from" type="date" class="form-control @error('effective_from') is-invalid @enderror"
                               value="{{ old('effective_from', $isEditing ? now()->addDay()->toDateString() : now()->toDateString()) }}" required>
                        @error('effective_from')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="effective_to" class="form-label">{{ __('hr.effective_to') }}</label>
                        <input id="effective_to" name="effective_to" type="date" class="form-control @error('effective_to') is-invalid @enderror"
                               value="{{ old('effective_to') }}">
                        @error('effective_to')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="status" class="form-label">{{ __('hr.salary_status') }} <span class="text-danger">*</span></label>
                        <select id="status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                            <option value="active" @selected(old('status', $salary?->status ?? 'active') === 'active')>{{ __('messages.active_status') }}</option>
                            <option value="inactive" @selected(old('status', $salary?->status) === 'inactive')>{{ __('messages.inactive_status') }}</option>
                        </select>
                        @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2 pt-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-check2-circle me-1"></i>{{ $isEditing ? __('hr.update_salary') : __('hr.save_salary') }}
                        </button>
                        <a href="{{ route('tenant.hr.salaries.index') }}" class="btn btn-outline-secondary">{{ __('hr.reset') }}</a>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function () {
    const salaryTypes = document.getElementById('salary-type-items');
    const employeeSelect = document.getElementById('employee_id');
    const grossOutput = document.getElementById('gross-salary-preview');
    const netOutput = document.getElementById('net-salary-preview');
    const emptyMessage = document.getElementById('salary-types-empty');
    const emptyMessageText = @json(__('hr.no_salary_types'));
    const parts = new Intl.NumberFormat().formatToParts(1.1);
    const decimalSeparator = parts.find((part) => part.type === 'decimal')?.value || '.';

    function toMinorUnits(value) {
        const normalized = value.trim() || '0';
        if (!/^\d{1,16}(?:\.\d{1,2})?$/.test(normalized)) return 0n;
        const [whole, fraction = ''] = normalized.split('.');
        return BigInt(whole) * 100n + BigInt((fraction + '00').slice(0, 2));
    }

    function formatMinorUnits(value) {
        const negative = value < 0n;
        const absolute = negative ? -value : value;
        const whole = absolute / 100n;
        const fraction = String(absolute % 100n).padStart(2, '0');
        return (negative ? '-' : '') + new Intl.NumberFormat().format(whole) + decimalSeparator + fraction;
    }

    function updateSalaryPreview() {
        let gross = 0n;
        let deductions = 0n;
        document.querySelectorAll('.salary-amount').forEach((input) => {
            const amount = toMinorUnits(input.value);
            if (input.dataset.kind === 'deduction') {
                deductions += amount;
            } else {
                gross += amount;
            }
        });
        grossOutput.textContent = formatMinorUnits(gross);
        netOutput.textContent = formatMinorUnits(gross - deductions);
    }

    function renderSalaryTypes(types) {
        salaryTypes.querySelectorAll('.salary-type-row').forEach((row) => row.remove());
        types.forEach((type) => {
            const wrapper = document.createElement('div');
            wrapper.className = 'col-12 col-sm-6 col-lg-3 salary-type-row';
            const label = document.createElement('label');
            label.className = 'form-label';
            label.htmlFor = 'salary_item_' + type.id;
            label.append(document.createTextNode(type.name + ' '));

            const badge = document.createElement('span');
            badge.className = 'badge ' + (type.kind === 'addition' ? 'text-bg-success' : 'text-bg-warning');
            badge.textContent = type.kind === 'addition'
                ? @json(__('hr.salary_type_addition'))
                : @json(__('hr.salary_type_deduction'));
            label.append(badge);

            const input = document.createElement('input');
            input.id = 'salary_item_' + type.id;
            input.name = 'salary_items[' + type.id + ']';
            input.type = 'number';
            input.inputMode = 'decimal';
            input.min = '0';
            input.max = '9999999999999999.99';
            input.step = '0.01';
            input.dataset.kind = type.kind;
            input.className = 'form-control salary-amount';
            input.value = '0.00';
            input.addEventListener('input', updateSalaryPreview);
            wrapper.append(label, input);
            salaryTypes.append(wrapper);
        });
        emptyMessage.textContent = emptyMessageText;
        emptyMessage.classList.toggle('d-none', types.length > 0);
        updateSalaryPreview();
    }

    document.querySelectorAll('.salary-amount').forEach((input) => input.addEventListener('input', updateSalaryPreview));
    if (employeeSelect) {
        employeeSelect.addEventListener('change', async function () {
            if (!employeeSelect.value) {
                renderSalaryTypes([]);
                return;
            }
            renderSalaryTypes([]);
            emptyMessage.textContent = @json(__('hr.salary_types_loading'));
            emptyMessage.classList.remove('d-none');
            try {
                const url = salaryTypes.dataset.typesUrl.replace('__EMPLOYEE__', encodeURIComponent(employeeSelect.value));
                const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
                if (!response.ok) throw new Error('Unable to load salary types.');
                renderSalaryTypes(await response.json());
            } catch (error) {
                emptyMessage.textContent = @json(__('hr.salary_types_load_failed'));
                emptyMessage.classList.remove('d-none');
            }
        });
    }
    updateSalaryPreview();
});
</script>
@endpush
@endsection
