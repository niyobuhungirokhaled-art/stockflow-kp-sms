<div class="row g-3">
    @unless($hideProspect ?? false)
    <div class="col-md-6">
        <label class="form-label fw-bold">Shop</label>
        <select name="customer_prospect_id" class="form-select @error('customer_prospect_id') is-invalid @enderror" required>
            <option value="">Select shop</option>
            @foreach($prospects as $prospectOption)
            <option value="{{ $prospectOption->id }}" @selected((string) old('customer_prospect_id', $selectedProspect ?? $visit?->customer_prospect_id) === (string) $prospectOption->id)>{{ $prospectOption->shop_name }}</option>
            @endforeach
        </select>
        @error('customer_prospect_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    @endunless

    <div class="col-md-{{ ($hideProspect ?? false) ? '4' : '6' }}">
        <label class="form-label fw-bold">Visit Date</label>
        <input type="date" name="visit_date" class="form-control @error('visit_date') is-invalid @enderror" value="{{ old('visit_date', optional($visit?->visit_date)->format('Y-m-d') ?? now()->format('Y-m-d')) }}" required>
        @error('visit_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold">Feedback Sentiment</label>
        <select name="feedback_sentiment" class="form-select @error('feedback_sentiment') is-invalid @enderror" required>
            @foreach($visitOptions['sentiments'] ?? $options['sentiments'] as $value => $label)
            <option value="{{ $value }}" @selected(old('feedback_sentiment', $visit?->feedback_sentiment ?? 'neutral') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('feedback_sentiment') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold">Interest Level</label>
        <select name="interest_level" class="form-select @error('interest_level') is-invalid @enderror" required>
            @foreach($visitOptions['interestLevels'] ?? $options['interestLevels'] as $value => $label)
            <option value="{{ $value }}" @selected(old('interest_level', $visit?->interest_level ?? 'medium') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('interest_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold">Outcome</label>
        <select name="outcome" class="form-select @error('outcome') is-invalid @enderror" required>
            @foreach($visitOptions['outcomes'] ?? $options['outcomes'] as $value => $label)
            <option value="{{ $value }}" @selected(old('outcome', $visit?->outcome ?? 'follow_up') === $value)>{{ $label }}</option>
            @endforeach
        </select>
        @error('outcome') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-4">
        <label class="form-label fw-bold">Follow-up Date</label>
        <input type="date" name="follow_up_date" class="form-control @error('follow_up_date') is-invalid @enderror" value="{{ old('follow_up_date', optional($visit?->follow_up_date)->format('Y-m-d')) }}">
        @error('follow_up_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-8">
        <label class="form-label fw-bold">Next Action</label>
        <input type="text" name="next_action" class="form-control @error('next_action') is-invalid @enderror" value="{{ old('next_action', $visit?->next_action) }}" placeholder="e.g. Send demo link, call owner, schedule onboarding">
        @error('next_action') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-md-12">
        <label class="form-label fw-bold">Feedback</label>
        <textarea name="feedback" rows="4" class="form-control @error('feedback') is-invalid @enderror">{{ old('feedback', $visit?->feedback) }}</textarea>
        @error('feedback') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
