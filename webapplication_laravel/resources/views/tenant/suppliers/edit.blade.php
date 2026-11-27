@extends('layouts.business')

@section('title', __('messages.edit_supplier'))

@section('content')
<div class="row">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom-0 py-3">
                <h5 class="mb-0">{{ __('messages.supplier_info') }}</h5>
            </div>
            <div class="card-body p-4">
                <form action="{{ route('tenant.suppliers.update', $supplier->id) }}" method="POST">
                    @csrf
                    @method('PUT')

                    <div class="row mb-3">
                        <div class="col-md-12 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">{{ __('messages.supplier_name') }}</label>
                            <input type="text" name="name" class="form-control" required value="{{ old('name', $supplier->name) }}" placeholder="{{ __('messages.enter_supplier_name') }}">
                        </div>
                    </div>

                    <div class="row mb-3">
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">{{ __('messages.phone_number') }}</label>
                            <input type="text" name="phone" class="form-control" value="{{ old('phone', $supplier->phone) }}" placeholder="+255 ...">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label text-muted small text-uppercase fw-bold">{{ __('messages.email_address') }}</label>
                            <input type="email" name="email" class="form-control" value="{{ old('email', $supplier->email) }}" placeholder="supplier@example.com">
                        </div>
                    </div>

                    <div class="mb-4">
                        <label class="form-label text-muted small text-uppercase fw-bold">{{ __('messages.address') }}</label>
                        <textarea name="address" class="form-control" rows="3" placeholder="{{ __('messages.address_placeholder') }}">{{ old('address', $supplier->address) }}</textarea>
                    </div>

                    <div class="d-flex justify-content-end gap-2">
                        <a href="{{ route('tenant.suppliers.index') }}" class="btn btn-light px-4 rounded-pill">{{ __('messages.cancel') }}</a>
                        <button type="submit" class="btn btn-primary px-4 rounded-pill">{{ __('messages.update_supplier') }}</button>
                    </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-header bg-white border-bottom-0 py-3">
                <h5 class="mb-0">{{ __('messages.settings') }}</h5>
            </div>
            <div class="card-body p-4">
                <div class="mb-0">
                    <label class="form-label text-muted small text-uppercase fw-bold d-block">{{ __('messages.supplier_status') }}</label>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="status" id="status-active" value="active" {{ old('status', $supplier->status) == 'active' ? 'checked' : '' }}>
                        <label class="form-check-label" for="status-active">{{ __('messages.active') ?? 'Active' }}</label>
                    </div>
                    <div class="form-check form-check-inline">
                        <input class="form-check-input" type="radio" name="status" id="status-inactive" value="inactive" {{ old('status', $supplier->status) == 'inactive' ? 'checked' : '' }}>
                        <label class="form-check-label" for="status-inactive">{{ __('messages.inactive') ?? 'Inactive' }}</label>
                    </div>
                </div>
            </div>
        </div>

        <div class="card border-0 shadow-sm bg-soft-primary">
            <div class="card-body p-4">
                <h6 class="mb-2"><i class="fas fa-info-circle me-1"></i> {{ __('messages.quick_tip') }}</h6>
                <p class="small text-muted mb-0">
                    {{ __('messages.supplier_tip') }}
                </p>
            </div>
        </div>
    </div>
    </form>
</div>
@endsection