@extends('layouts.business')

@section('title', __('messages.add_service_record'))

@push('styles')
<style>
    :root {
        --sr-primary: #1264f4;
        --sr-success: #08a66c;
        --sr-warning: #fd7e14;
        --sr-danger: #ef3340;
        --sr-border-color: #e2e8f0;
    }

    .sr-card {
        background: #ffffff;
        border: 1px solid var(--sr-border-color);
        border-radius: 12px;
        box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.05);
        margin-bottom: 24px;
    }

    .sr-card-header {
        padding: 20px 24px;
        border-bottom: 1px solid var(--sr-border-color);
        background-color: transparent;
    }

    .sr-card-body {
        padding: 24px;
    }

    .info-callout {
        background-color: #f0f6ff;
        border: 1px solid #dbeafe;
        border-radius: 10px;
        padding: 16px;
    }
</style>
@endpush

@section('content')
<form action="{{ route('tenant.service-records.store') }}" method="POST" id="service-record-form">
    @csrf

    <!-- Top Action Bar -->
    <div class="card border-0 shadow-sm mb-4">
        <div class="card-body p-4 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <div>
                <h3 class="fw-extrabold mb-1" style="letter-spacing: -0.5px;">Record Service Work</h3>
                <p class="text-muted small mb-0">Document technical findings, duration, and completion details for this service job.</p>
            </div>

            <div class="d-flex gap-2">
                <a href="{{ route('tenant.service-records.index') }}" class="btn btn-outline-secondary px-4 py-2.5 fw-bold bg-white text-dark border-secondary-subtle" style="font-size: 0.85rem; border-radius: 8px;">
                    Back to Records
                </a>
                <button type="submit" class="btn btn-primary d-flex align-items-center gap-2 px-4 py-2.5 fw-bold" style="font-size: 0.85rem; border-radius: 8px; background-color: var(--sr-primary); border-color: var(--sr-primary);">
                    <i class="bi bi-check-circle"></i> Save & Complete Service
                </button>
            </div>
        </div>
    </div>

    @if($errors->any())
    <div class="alert alert-danger border-0 shadow-sm mb-4 py-3 px-4 rounded-3">
        <i class="bi bi-exclamation-circle-fill fs-5 me-2"></i>
        <strong>Please correct the following errors:</strong>
        <ul class="mb-0 mt-2">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
    @endif

    <div class="row">
        <!-- Left Side: Service Request & Sales Information -->
        <div class="col-lg-4">
            <!-- Select Service Request Card -->
            <div class="sr-card">
                <div class="sr-card-header d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-text text-primary fs-5"></i>
                    <h5 class="fw-bold text-dark mb-0">Service Request</h5>
                </div>
                <div class="sr-card-body">
                    <div class="mb-3">
                        <label for="service_request_id" class="form-label fw-bold text-dark small">Select Service Request <span class="text-danger">*</span></label>
                        <select name="service_request_id" id="service_request_id" class="form-select rounded-3 @error('service_request_id') is-invalid @enderror" required>
                            <option value="">Choose request...</option>
                            @foreach($serviceRequests as $req)
                            <option value="{{ $req->id }}" 
                                data-request-number="{{ $req->request_number }}"
                                data-service-id="{{ $req->service_id }}" 
                                data-service-name="{{ $req->service->name }}"
                                data-service-cost="{{ number_format($req->service->cost, 2) }}"
                                data-customer-id="{{ $req->customer_id ?? '' }}" 
                                data-customer-name="{{ $req->customer->name ?? 'Walk-in Customer' }}"
                                data-customer-phone="{{ $req->customer->phone ?? '-' }}"
                                data-branch-id="{{ $req->branch_id ?? '' }}" 
                                data-branch-name="{{ $req->branch->name ?? 'Main Branch' }}"
                                data-problem="{{ $req->problem ?? '' }}"
                                {{ (old('service_request_id') == $req->id || (isset($selectedRequest) && $selectedRequest->id == $req->id)) ? 'selected' : '' }}>
                                #{{ $req->request_number }} - {{ $req->service->name }} ({{ $req->customer->name ?? 'Guest' }})
                            </option>
                            @endforeach
                        </select>
                    </div>

                    <!-- Dynamic Request Details Card -->
                    <div id="request-details-card" class="mt-4 p-3 bg-light rounded-3 d-none">
                        <div class="d-flex align-items-center justify-content-between mb-3 border-bottom pb-2">
                            <span class="fw-bold text-dark" style="font-size: 0.85rem;">Job Details</span>
                            <span class="badge bg-primary-soft text-primary rounded-pill px-2.5 py-1" style="font-size: 10px;" id="lbl-request-number">#REQ</span>
                        </div>
                        <table class="table table-borderless table-sm align-middle mb-0" style="font-size: 0.82rem;">
                            <tr>
                                <td class="text-muted ps-0">Service</td>
                                <td class="text-end fw-bold text-dark pe-0" id="lbl-service-name">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Customer</td>
                                <td class="text-end fw-bold text-dark pe-0" id="lbl-customer-name">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Phone</td>
                                <td class="text-end fw-semibold text-dark pe-0" id="lbl-customer-phone">-</td>
                            </tr>
                            <tr>
                                <td class="text-muted ps-0">Branch</td>
                                <td class="text-end fw-semibold text-primary pe-0" id="lbl-branch-name">-</td>
                            </tr>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Billing & Sales Information -->
            <div class="sr-card">
                <div class="sr-card-header d-flex align-items-center gap-2">
                    <i class="bi bi-wallet2 text-primary fs-5"></i>
                    <h5 class="fw-bold text-dark mb-0">Sales & Billing Connection</h5>
                </div>
                <div class="sr-card-body">
                    <div class="info-callout mb-4">
                        <div class="d-flex align-items-start gap-2.5">
                            <i class="bi bi-info-circle-fill text-primary fs-5 mt-0.5"></i>
                            <div>
                                <h6 class="fw-bold text-dark small mb-1">Automated Transaction</h6>
                                <p class="text-muted small mb-0" style="line-height: 1.4;">Completing this service log will automatically create a completed sales transaction in the system.</p>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex flex-column gap-3">
                        <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                            <span class="text-muted small">Billing Status</span>
                            <span class="badge bg-success-soft text-success px-2 py-1 rounded-2 fw-bold" style="font-size: 10px;">Will Auto-Create Sale</span>
                        </div>
                        <div class="d-flex justify-content-between align-items-center pb-2 border-bottom">
                            <span class="text-muted small">Service Cost</span>
                            <strong class="text-dark" id="lbl-service-cost">-</strong>
                        </div>
                        <div class="d-flex justify-content-between align-items-center">
                            <span class="text-muted small">Consumable Materials</span>
                            <span class="text-muted small fw-semibold">Billed from Job Dispatch</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Side: Technical Log Fields -->
        <div class="col-lg-8">
            <!-- Hidden inputs mapped automatically via JS -->
            <input type="hidden" name="service_id" id="service_id">
            <input type="hidden" name="branch_id" id="branch_id">
            <input type="hidden" name="customer_id" id="customer_id">

            <!-- Card 1: Time Logging -->
            <div class="sr-card">
                <div class="sr-card-header d-flex align-items-center gap-2">
                    <i class="bi bi-clock-history text-primary fs-5"></i>
                    <h5 class="fw-bold text-dark mb-0">Service Duration & Timing</h5>
                </div>
                <div class="sr-card-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label for="service_date" class="form-label fw-semibold text-dark small">Service Log Date <span class="text-danger">*</span></label>
                            <input type="date" name="service_date" id="service_date" class="form-control rounded-3" value="{{ old('service_date', date('Y-m-d')) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label for="started_at" class="form-label fw-semibold text-dark small">Time Started <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="started_at" id="started_at" class="form-control rounded-3" value="{{ old('started_at', date('Y-m-d\TH:i')) }}" required>
                        </div>
                        <div class="col-md-4">
                            <label for="completed_at" class="form-label fw-semibold text-dark small">Time Completed <span class="text-danger">*</span></label>
                            <input type="datetime-local" name="completed_at" id="completed_at" class="form-control rounded-3" value="{{ old('completed_at', date('Y-m-d\TH:i')) }}" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 2: Condition & Inspection -->
            <div class="sr-card">
                <div class="sr-card-header d-flex align-items-center gap-2">
                    <i class="bi bi-search text-primary fs-5"></i>
                    <h5 class="fw-bold text-dark mb-0">Condition & Inspection</h5>
                </div>
                <div class="sr-card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="before_condition" class="form-label fw-semibold text-dark small">Before Condition / Problem</label>
                            <textarea name="before_condition" id="before_condition" rows="3" class="form-control rounded-3" placeholder="e.g. Engine making heavy noise, system overheating">{{ old('before_condition') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="after_condition" class="form-label fw-semibold text-dark small">After Condition / Outcome</label>
                            <textarea name="after_condition" id="after_condition" rows="3" class="form-control rounded-3" placeholder="e.g. Engine running silently, temperature stable at 40C">{{ old('after_condition') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 3: Action Log & Findings -->
            <div class="sr-card">
                <div class="sr-card-header d-flex align-items-center gap-2">
                    <i class="bi bi-wrench-adjustable text-primary fs-5"></i>
                    <h5 class="fw-bold text-dark mb-0">Work Performed & Technical Findings</h5>
                </div>
                <div class="sr-card-body">
                    <div class="mb-4">
                        <label for="work_done" class="form-label fw-semibold text-dark small">Work Done / Action Taken <span class="text-danger">*</span></label>
                        <textarea name="work_done" id="work_done" rows="4" class="form-control rounded-3" placeholder="Describe in detail what procedures you carried out..." required>{{ old('work_done') }}</textarea>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-6">
                            <label for="findings" class="form-label fw-semibold text-dark small">Technical Findings / Diagnosis</label>
                            <textarea name="findings" id="findings" rows="3" class="form-control rounded-3" placeholder="e.g. Worn-out belt bearings, loose cable connection">{{ old('findings') }}</textarea>
                        </div>
                        <div class="col-md-6">
                            <label for="recommendations" class="form-label fw-semibold text-dark small">Future Recommendations</label>
                            <textarea name="recommendations" id="recommendations" rows="3" class="form-control rounded-3" placeholder="e.g. Advised customer to replace fuel filter in 3 months">{{ old('recommendations') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card 4: Follow-up & Internal Notes -->
            <div class="sr-card">
                <div class="sr-card-header d-flex align-items-center gap-2">
                    <i class="bi bi-journal-text text-primary fs-5"></i>
                    <h5 class="fw-bold text-dark mb-0">Follow-up & Additional Notes</h5>
                </div>
                <div class="sr-card-body">
                    <div class="row g-3">
                        <div class="col-md-5">
                            <label for="next_service_date" class="form-label fw-semibold text-dark small">Recommended Next Service Date</label>
                            <input type="date" name="next_service_date" id="next_service_date" class="form-control rounded-3" value="{{ old('next_service_date') }}">
                        </div>
                        <div class="col-md-7">
                            <label for="note" class="form-label fw-semibold text-dark small">Additional Notes (Internal/Technician)</label>
                            <textarea name="note" id="note" rows="2" class="form-control rounded-3" placeholder="Any internal remarks or handover instructions...">{{ old('note') }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</form>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        const requestSelect = document.getElementById('service_request_id');
        const serviceSelect = document.getElementById('service_id');
        
        const detailsCard = document.getElementById('request-details-card');
        const lblRequestNumber = document.getElementById('lbl-request-number');
        const lblServiceName = document.getElementById('lbl-service-name');
        const lblCustomerName = document.getElementById('lbl-customer-name');
        const lblCustomerPhone = document.getElementById('lbl-customer-phone');
        const lblBranchName = document.getElementById('lbl-branch-name');
        const lblServiceCost = document.getElementById('lbl-service-cost');

        function handleRequestChange() {
            const selectedOption = requestSelect.options[requestSelect.selectedIndex];
            if (selectedOption && selectedOption.value) {
                const reqNo = selectedOption.dataset.requestNumber;
                const serviceId = selectedOption.dataset.serviceId;
                const serviceName = selectedOption.dataset.serviceName;
                const serviceCost = selectedOption.dataset.serviceCost;
                const customerId = selectedOption.dataset.customerId;
                const customerName = selectedOption.dataset.customerName;
                const customerPhone = selectedOption.dataset.customerPhone;
                const branchId = selectedOption.dataset.branchId;
                const branchName = selectedOption.dataset.branchName;
                const problem = selectedOption.dataset.problem;

                // Set hidden inputs
                serviceSelect.value = serviceId || '';
                document.getElementById('customer_id').value = customerId || '';
                document.getElementById('branch_id').value = branchId || '';

                // Set pre-condition from request problem if empty
                if (problem && !document.getElementById('before_condition').value) {
                    document.getElementById('before_condition').value = problem;
                }

                // Update details preview card
                lblRequestNumber.textContent = `#${reqNo}`;
                lblServiceName.textContent = serviceName;
                lblCustomerName.textContent = customerName;
                lblCustomerPhone.textContent = customerPhone;
                lblBranchName.textContent = branchName;
                lblServiceCost.textContent = `${serviceCost} TZS`;

                detailsCard.classList.remove('d-none');
            } else {
                detailsCard.classList.add('d-none');
                lblServiceCost.textContent = '-';
                serviceSelect.value = '';
                document.getElementById('customer_id').value = '';
                document.getElementById('branch_id').value = '';
            }
        }

        requestSelect.addEventListener('change', handleRequestChange);

        // Initial trigger on load (if pre-selected e.g. via query param)
        if (requestSelect.value) {
            handleRequestChange();
        }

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