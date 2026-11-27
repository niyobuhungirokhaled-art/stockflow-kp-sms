@if($canRecordLabourPayments ?? false)
<div class="sr-content-card mb-4" id="labour-payments">
    <div class="p-3 border-bottom bg-light d-flex justify-content-between align-items-center">
        <h6 class="fw-bold mb-0">{{ __('labour_payments.title') }}</h6>
        <a href="{{ route('tenant.expenses.index', ['branch_id' => $service_request->branch_id, 'category' => 'Labour Payment']) }}" class="btn btn-sm btn-outline-primary">{{ __('labour_payments.expenses') }}</a>
    </div>
    <div class="p-4">
        <p class="small text-muted">{{ __('labour_payments.help') }}</p>
        @if(!$service_request->isCompleted() && $service_request->technicians->isNotEmpty())
        <form method="POST" action="{{ route('tenant.service-requests.labour-payments.store', $service_request->id) }}" class="row g-3 mb-4">
            @csrf
            <input type="hidden" name="payment_token" value="{{ old('payment_token', (string) \Illuminate\Support\Str::uuid()) }}">
            <div class="col-md-6">
                <label class="form-label small" for="labour-staff">{{ __('labour_payments.staff') }}</label>
                <select name="staff_id" id="labour-staff" class="form-select" required>
                    <option value="">{{ __('labour_payments.choose_staff') }}</option>
                    @foreach($service_request->technicians as $technician)
                        <option value="{{ $technician->id }}" @selected((string) old('staff_id') === (string) $technician->id)>{{ $technician->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small" for="labour-amount">{{ __('labour_payments.amount') }} ({{ $currency }})</label>
                <input type="number" name="amount" id="labour-amount" class="form-control" min="0.01" max="9999999999999.99" step="0.01" value="{{ old('amount') }}" required>
            </div>
            <div class="col-md-3">
                <label class="form-label small" for="labour-date">{{ __('labour_payments.date') }}</label>
                <input type="date" name="expense_date" id="labour-date" class="form-control" value="{{ old('expense_date', now()->toDateString()) }}" required>
            </div>
            <div class="col-12">
                <label class="form-label small" for="labour-note">{{ __('labour_payments.note') }}</label>
                <input type="text" name="note" id="labour-note" class="form-control" maxlength="2000" value="{{ old('note') }}">
            </div>
            <div class="col-12"><button type="submit" class="btn btn-primary">{{ __('labour_payments.record') }}</button></div>
        </form>
        @elseif(!$service_request->isCompleted())
            <p class="text-muted">{{ __('labour_payments.assign_first') }}</p>
        @endif
        <div class="d-flex justify-content-between fw-bold mb-3">
            <span>{{ __('labour_payments.total') }}</span>
            <span>{{ number_format($service_request->labourPayments->sum('amount'), 2) }} {{ $currency }}</span>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead><tr>
                    <th>{{ __('labour_payments.date') }}</th>
                    <th>{{ __('labour_payments.staff') }}</th>
                    <th>{{ __('labour_payments.note') }}</th>
                    <th class="text-end">{{ __('labour_payments.amount') }}</th>
                </tr></thead>
                <tbody>
                    @forelse($service_request->labourPayments as $payment)
                    <tr>
                        <td>{{ $payment->expense_date->format('d/m/Y') }}</td>
                        <td>{{ $payment->staff->name ?? $payment->title }}</td>
                        <td>{{ $payment->note }}</td>
                        <td class="text-end">{{ number_format($payment->amount, 2) }} {{ $currency }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="4" class="text-muted py-3">{{ __('labour_payments.empty') }}</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endif
