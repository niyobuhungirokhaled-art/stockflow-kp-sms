@extends('layouts.business')

@section('title', __('messages.edit_service_record'))

@section('content')
<div class="row">
    <div class="col-md-12">
        <div class="card border-0 shadow-sm mb-4">
            <div class="card-body p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h3 class="mb-2">{{ __('messages.edit_service_record') }}</h3>
                    <p class="text-muted mb-0">{{ __('messages.update_transaction_details_for') }} {{ $service_record->record_no }}.</p>
                </div>
                <a href="{{ route('tenant.service-records.index') }}" class="btn btn-outline-secondary btn-sm">
                    <i class="fas fa-arrow-left me-1"></i> {{ __('messages.back') }}
                </a>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-body p-4">
                <form action="{{ route('tenant.service-records.update', $service_record->id) }}" method="POST" id="service-record-form">
                    @csrf
                    @method('PUT')

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="service_request_id" class="form-label fw-bold">{{ __('messages.service_request') }} <span class="text-danger">*</span></label>
                            <select name="service_request_id" id="service_request_id" class="form-select @error('service_request_id') is-invalid @enderror" required>
                                <option value="">{{ __('messages.select_service_request') }}</option>
                                @foreach($serviceRequests as $req)
                                <option value="{{ $req->id }}" 
                                    data-service-id="{{ $req->service_id }}" 
                                    data-customer-id="{{ $req->customer_id ?? '' }}" 
                                    data-branch-id="{{ $req->branch_id ?? '' }}" 
                                    data-problem="{{ $req->problem ?? '' }}"
                                    {{ old('service_request_id', $service_record->service_request_id) == $req->id ? 'selected' : '' }}>
                                    #{{ $req->request_number }} - {{ $req->service->name }} ({{ $req->customer->name ?? __('messages.guest') }})
                                </option>
                                @endforeach
                            </select>
                            @error('service_request_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-4 mb-3">
                            <label for="service_date" class="form-label fw-bold">{{ __('messages.date') }} <span class="text-danger">*</span></label>
                            <input type="date" name="service_date" id="service_date" class="form-control @error('service_date') is-invalid @enderror" value="{{ old('service_date', $service_record->service_date ? $service_record->service_date->format('Y-m-d') : '') }}" required>
                            @error('service_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="branch_id" class="form-label fw-bold">{{ __('messages.branch') }}</label>
                            <select name="branch_id" id="branch_id" class="form-select @error('branch_id') is-invalid @enderror">
                                <option value="">{{ __('messages.all_branches') }}</option>
                                @foreach($branches as $branch)
                                <option value="{{ $branch->id }}" {{ old('branch_id', $service_record->branch_id) == $branch->id ? 'selected' : '' }}>{{ $branch->name }}</option>
                                @endforeach
                            </select>
                            @error('branch_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-4 mb-3">
                            <label for="customer_id" class="form-label fw-bold">{{ __('messages.customer') }}</label>
                            <select name="customer_id" id="customer_id" class="form-select @error('customer_id') is-invalid @enderror">
                                <option value="">{{ __('messages.select_customer_optional') }}</option>
                                @foreach($customers as $customer)
                                <option value="{{ $customer->id }}" {{ old('customer_id', $service_record->customer_id) == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                                @endforeach
                            </select>
                            @error('customer_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <hr class="my-4">

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="service_id" class="form-label fw-bold">{{ __('messages.service') }} <span class="text-danger">*</span></label>
                            <select name="service_id" id="service_id" class="form-select @error('service_id') is-invalid @enderror" required>
                                <option value="">{{ __('messages.select_service') }}</option>
                                @foreach($services as $service)
                                <option value="{{ $service->id }}" data-price="{{ $service->cost }}" {{ old('service_id', $service_record->service_id) == $service->id ? 'selected' : '' }}>{{ $service->name }} ({{ number_format($service->cost, 2) }})</option>
                                @endforeach
                            </select>
                            @error('service_id')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="started_at" class="form-label fw-bold">{{ __('messages.started_at') }} <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="started_at" id="started_at" class="form-control @error('started_at') is-invalid @enderror" value="{{ old('started_at', $service_record->started_at ? $service_record->started_at->format('Y-m-d\TH:i') : '') }}" required>
                            @error('started_at')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="completed_at" class="form-label fw-bold">{{ __('messages.completed_at') }} <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="completed_at" id="completed_at" class="form-control @error('completed_at') is-invalid @enderror" value="{{ old('completed_at', $service_record->completed_at ? $service_record->completed_at->format('Y-m-d\TH:i') : '') }}" required>
                            @error('completed_at')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="before_condition" class="form-label fw-bold">{{ __('messages.before_condition') }}</label>
                            <textarea name="before_condition" id="before_condition" rows="2" class="form-control @error('before_condition') is-invalid @enderror" placeholder="e.g. Engine making noise, Screen cracked">{{ old('before_condition', $service_record->before_condition) }}</textarea>
                            @error('before_condition')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="after_condition" class="form-label fw-bold">{{ __('messages.after_condition') }}</label>
                            <textarea name="after_condition" id="after_condition" rows="2" class="form-control @error('after_condition') is-invalid @enderror" placeholder="e.g. Engine running smoothly, Screen replaced">{{ old('after_condition', $service_record->after_condition) }}</textarea>
                            @error('after_condition')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-12 mb-3">
                            <label for="work_done" class="form-label fw-bold">{{ __('messages.work_done') }} <span class="text-danger">*</span></label>
                            <textarea name="work_done" id="work_done" rows="3" class="form-control @error('work_done') is-invalid @enderror" placeholder="Describe exactly what you did" required>{{ old('work_done', $service_record->work_done) }}</textarea>
                            @error('work_done')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="findings" class="form-label fw-bold">{{ __('messages.findings') }}</label>
                            <textarea name="findings" id="findings" rows="2" class="form-control @error('findings') is-invalid @enderror" placeholder="e.g. Found rust on chassis">{{ old('findings', $service_record->findings) }}</textarea>
                            @error('findings')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="recommendations" class="form-label fw-bold">{{ __('messages.recommendations') }}</label>
                            <textarea name="recommendations" id="recommendations" rows="2" class="form-control @error('recommendations') is-invalid @enderror" placeholder="e.g. Need to replace tires in 2 months">{{ old('recommendations', $service_record->recommendations) }}</textarea>
                            @error('recommendations')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label for="next_service_date" class="form-label fw-bold">{{ __('messages.next_service_date') }}</label>
                            <input type="date" name="next_service_date" id="next_service_date" class="form-control @error('next_service_date') is-invalid @enderror" value="{{ old('next_service_date', $service_record->next_service_date ? $service_record->next_service_date->format('Y-m-d') : '') }}">
                            @error('next_service_date')
                            <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                        <div class="col-md-6 mb-3">
                            <label for="note" class="form-label fw-bold">{{ __('messages.note') }}</label>
                            <textarea name="note" id="note" rows="1" class="form-control">{{ old('note', $service_record->note) }}</textarea>
                        </div>
                    </div>

                    <div class="d-grid">
                        <button type="submit" class="btn btn-primary p-3">
                            <i class="fas fa-save me-1"></i> {{ __('messages.update_service_record') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const requestSelect = document.getElementById('service_request_id');
        const serviceSelect = document.getElementById('service_id');
        
        function handleRequestChange() {
            const selectedOption = requestSelect.options[requestSelect.selectedIndex];
            if (selectedOption && selectedOption.value) {
                const serviceId = selectedOption.dataset.serviceId;
                const customerId = selectedOption.dataset.customerId;
                const branchId = selectedOption.dataset.branchId;
                const problem = selectedOption.dataset.problem;

                if (serviceId) {
                    serviceSelect.value = serviceId;
                }
                if (customerId) {
                    document.getElementById('customer_id').value = customerId;
                } else {
                    document.getElementById('customer_id').value = '';
                }
                if (branchId) {
                    document.getElementById('branch_id').value = branchId;
                } else {
                    document.getElementById('branch_id').value = '';
                }
                // Don't auto-fill problem on edit if there's already a value
                if (problem && !document.getElementById('before_condition').value) {
                    document.getElementById('before_condition').value = problem;
                }
            }
        }

        requestSelect.addEventListener('change', handleRequestChange);

        // Form Submit Validation
        const form = document.getElementById('service-record-form');
        form.addEventListener('submit', function(e) {
            const startedVal = document.getElementById('started_at').value;
            const completedVal = document.getElementById('completed_at').value;
            
            if (startedVal && completedVal) {
                const startedAt = new Date(startedVal);
                const completedAt = new Date(completedVal);

                if (completedAt < startedAt) {
                    e.preventDefault();
                    alert('Error: Completed time must be after or equal to started time.');
                    return false;
                }
            }
        });
    });
</script>
@endpush
@endsection