@extends('layouts.business')

@section('title', __('messages.edit'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4">
                <div class="d-flex justify-content-between align-items-center">
                    <div>
                        <h3 class="mb-2">{{ __('messages.edit') }} {{ __('messages.expenses') }}</h3>
                        <p class="text-muted mb-0 small">{{ __('messages.edit_expense_desc') }}</p>
                    </div>
                    <a href="{{ route('tenant.expenses.index') }}" class="btn btn-soft-secondary btn-sm rounded-pill">
                        <i class="fas fa-arrow-left me-1"></i> {{ __('messages.back_to_expenses') }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-12">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ route('tenant.expenses.update', $expense) }}" method="POST">
                    @csrf
                    @include('tenant.expenses.stock_fields')
                    @method('PUT')

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">{{ __('messages.branch') }} <span class="text-danger">*</span></label>
                            <select name="branch_id" class="form-select @error('branch_id') is-invalid @enderror" required>
                                <option value="">{{ __('messages.select_branch_prompt') }}</option>
                                @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id', $expense->branch_id) == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            @error('branch_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label class="form-label fw-bold">{{ __('messages.expense_date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="expense_date" class="form-control @error('expense_date') is-invalid @enderror" value="{{ old('expense_date', $expense->expense_date->format('Y-m-d')) }}" required>
                            @error('expense_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label fw-bold">{{ __('messages.expense_title') }} <span class="text-danger">*</span></label>
                        <input type="text" name="title" class="form-control @error('title') is-invalid @enderror" value="{{ old('title', $expense->title) }}" placeholder="{{ __('messages.expense_title_placeholder') }}" required>
                        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label class="form-label fw-bold">{{ __('messages.amount') }} ({{ business_setting('currency', 'TZS') }}) <span class="text-danger">*</span></label>
                            <div class="input-group">
                                <span class="input-group-text bg-light fw-bold text-primary">{{ business_setting('currency', 'TZS') }}</span>
                                <input type="number" name="amount" step="0.01" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $expense->amount) }}" placeholder="0.00" required>
                            </div>
                            @error('amount') <div class="invalid-feedback text-danger small mt-1">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            @include('tenant.expenses.category_fields')
                        </div>
                    </div>

                    @include('tenant.expenses.accounting_fields')

                    <div class="mb-4">
                        <label class="form-label fw-bold">{{ __('messages.additional_note') }}</label>
                        <textarea name="note" class="form-control @error('note') is-invalid @enderror" rows="3" placeholder="{{ __('messages.note_placeholder') }}">{{ old('note', $expense->note) }}</textarea>
                        @error('note') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="text-end">
                        <button type="submit" class="btn btn-primary rounded-pill px-5">
                            <i class="fas fa-save me-2"></i> {{ __('messages.update_expense') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection