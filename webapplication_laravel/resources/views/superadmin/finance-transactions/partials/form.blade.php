<div class="row g-3">
    <div class="col-md-4">
        <label class="form-label fw-bold">Type</label>
        <select name="type" class="form-select @error('type') is-invalid @enderror" required>
            @foreach($types as $value => $label)
            <option value="{{ $value }}" @selected(old('type', $transaction?->type ?? 'income') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('type') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label fw-bold">Category</label>
        <input type="text" name="category" class="form-control @error('category') is-invalid @enderror" value="{{ old('category', $transaction?->category) }}" placeholder="e.g. Subscription, Rent, Salary" required>
        @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label fw-bold">Amount</label>
        <input type="number" name="amount" step="0.01" min="0" class="form-control @error('amount') is-invalid @enderror" value="{{ old('amount', $transaction?->amount) }}" required>
        @error('amount') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label fw-bold">Transaction Date</label>
        <input type="date" name="transaction_date" class="form-control @error('transaction_date') is-invalid @enderror" value="{{ old('transaction_date', optional($transaction?->transaction_date)->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
        @error('transaction_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label fw-bold">Branch</label>
        <select name="branch_id" class="form-select @error('branch_id') is-invalid @enderror">
            <option value="">No branch</option>
            @foreach($branches as $branch)
            <option value="{{ $branch->id }}" @selected((string) old('branch_id', $transaction?->branch_id) === (string) $branch->id)>{{ $branch->name }}</option>
            @endforeach
        </select>
        @error('branch_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label fw-bold">Payment Method</label>
        <input type="text" name="payment_method" class="form-control @error('payment_method') is-invalid @enderror" value="{{ old('payment_method', $transaction?->payment_method) }}" placeholder="e.g. Cash, M-PESA, Bank">
        @error('payment_method') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label class="form-label fw-bold">Status</label>
        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach($statuses as $value => $label)
            <option value="{{ $value }}" @selected(old('status', $transaction?->status ?? 'paid') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-8">
        <label class="form-label fw-bold">Description</label>
        <textarea name="description" rows="3" class="form-control @error('description') is-invalid @enderror" placeholder="Optional notes about this transaction">{{ old('description', $transaction?->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="d-flex justify-content-between mt-4">
    <a href="{{ route('superadmin.finance.index') }}" class="btn btn-outline-secondary">
        <i class="fas fa-arrow-left me-1"></i> Cancel
    </a>
    <button type="submit" class="btn text-white" style="background-color: #008080;">
        <i class="fas fa-save me-1"></i> {{ $submitLabel }}
    </button>
</div>
