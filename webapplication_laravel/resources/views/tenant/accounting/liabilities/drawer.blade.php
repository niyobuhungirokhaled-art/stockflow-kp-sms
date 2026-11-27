@foreach($loans as $loan)
    @php
        $statement = $loanSummaries[$loan->id] ?? app(\App\Services\Tenant\Accounting\LoanService::class)->statement($loan, $asOfDate);
        $totalBorrowed = (float) $loan->amount;
        $principalRemaining = (float) ($statement['principalRemaining'] ?? 0);
        $principalPaid = max(0, $totalBorrowed - $principalRemaining);
        $progressPercent = $totalBorrowed > 0 ? min(100, (int) round(($principalPaid / $totalBorrowed) * 100)) : 0;
        $totalRemaining = (float) ($statement['totalRemaining'] ?? 0);
        $overdueAmount = (float) ($statement['overdueAmount'] ?? 0);
        $isOverdue = $overdueAmount > 0.005;
        $isFullyPaid = $totalRemaining <= 0.005;
        $isCompanyScope = $loan->branch_id === null;
        $nextInstallment = $statement['rows']->firstWhere('remaining', '>', 0);
    @endphp

    <div class="offcanvas offcanvas-end shadow-lg" tabindex="-1" id="loanDrawer-{{ $loan->id }}" aria-labelledby="loanDrawerLabel-{{ $loan->id }}" style="width: 760px; max-width: 95vw;">
        <div class="offcanvas-header border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <span class="badge {{ $isCompanyScope ? 'bg-purple-subtle text-purple border' : 'bg-info-subtle text-info border' }} rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                        <i class="bi {{ $isCompanyScope ? 'bi-buildings-fill' : 'bi-geo-alt-fill' }} me-1"></i>
                        {{ $isCompanyScope ? __('accounting.loan_scope_company') : ($loan->branch?->name ?? __('accounting.loan_scope_branch')) }}
                    </span>
                    @if($isFullyPaid)
                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                            <i class="bi bi-check-circle me-1"></i>{{ __('accounting.loan_paid') }}
                        </span>
                    @elseif($isOverdue)
                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                            <i class="bi bi-exclamation-triangle me-1"></i>{{ __('accounting.loan_overdue') }}
                        </span>
                    @else
                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1" style="font-size: 0.72rem;">
                            <i class="bi bi-clock me-1"></i>{{ __('accounting.loan_upcoming') }}
                        </span>
                    @endif
                </div>
                <h2 class="offcanvas-title h5 fw-bold mb-0" id="loanDrawerLabel-{{ $loan->id }}">
                    {{ $loan->lender }}
                    @if($loan->reference)
                        <small class="text-muted fs-6 fw-normal ms-1">({{ $loan->reference }})</small>
                    @endif
                </h2>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="{{ __('accounting.loan_drawer_close') }}"></button>
        </div>

        <div class="offcanvas-body p-4">
            <!-- 1. Financial Progress Card -->
            <div class="p-3 rounded-3 border bg-light bg-opacity-25 mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <span class="text-muted small fw-bold text-uppercase" style="letter-spacing: 0.05em; font-size: 0.72rem;">
                        {{ __('accounting.loan_repayment_progress') }}
                    </span>
                    <span class="fw-bold fs-6 text-primary">{{ $progressPercent }}%</span>
                </div>
                <div class="progress mb-3" style="height: 8px;">
                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $progressPercent }}%;" aria-valuenow="{{ $progressPercent }}" aria-valuemin="0" aria-valuemax="100"></div>
                </div>

                <div class="row g-2 text-center pt-2 border-top">
                    <div class="col-4">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">{{ __('accounting.loan_total_borrowed') }}</small>
                        <strong class="fs-6">{{ number_format($totalBorrowed, 2) }}</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">{{ __('accounting.loan_total_repaid') }}</small>
                        <strong class="fs-6 text-success">{{ number_format($principalPaid, 2) }}</strong>
                    </div>
                    <div class="col-4">
                        <small class="text-muted d-block" style="font-size: 0.72rem;">{{ __('accounting.loan_principal_remaining') }}</small>
                        <strong class="fs-6 {{ $principalRemaining > 0 ? 'text-primary' : 'text-muted' }}">{{ number_format($principalRemaining, 2) }}</strong>
                    </div>
                </div>
            </div>

            <!-- 2. Facility Meta Grid -->
            <div class="row g-3 mb-4">
                <div class="col-6 col-md-3">
                    <div class="p-2 border rounded-2 bg-body">
                        <small class="text-muted d-block" style="font-size: 0.7rem;">{{ __('accounting.loan_terms') }}</small>
                        <strong>{{ $loan->interest_rate }}%</strong>
                        <div class="text-muted small" style="font-size: 0.68rem;">{{ __('accounting.loan_'.$loan->rate_period) }} · {{ __('accounting.loan_'.$loan->interest_method) }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 border rounded-2 bg-body">
                        <small class="text-muted d-block" style="font-size: 0.7rem;">{{ __('accounting.loan_frequency') }}</small>
                        <strong class="text-capitalize">{{ __('accounting.loan_'.$loan->frequency) }}</strong>
                        <div class="text-muted small" style="font-size: 0.68rem;">Grace: {{ $loan->grace_days }} days</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 border rounded-2 bg-body">
                        <small class="text-muted d-block" style="font-size: 0.7rem;">{{ __('accounting.loan_deadline') }}</small>
                        <strong>{{ $loan->matures_on->format('d M Y') }}</strong>
                        <div class="text-muted small" style="font-size: 0.68rem;">Starts: {{ $loan->starts_on->format('d M Y') }}</div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="p-2 border rounded-2 bg-body {{ $isOverdue ? 'border-danger bg-danger-subtle bg-opacity-25' : '' }}">
                        <small class="text-muted d-block" style="font-size: 0.7rem;">{{ __('accounting.loan_overdue') }}</small>
                        <strong class="{{ $isOverdue ? 'text-danger' : 'text-muted' }}">{{ number_format($overdueAmount, 2) }}</strong>
                        <div class="small {{ $isOverdue ? 'text-danger' : 'text-muted' }}" style="font-size: 0.68rem;">
                            {{ $isOverdue ? __('accounting.loan_overdue') : __('accounting.liabilities_up_to_date') }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Record Repayment Action (Collapsible Form inside Drawer) -->
            @if($canManage && $totalRemaining > 0.005)
                <div class="mb-4">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-bold h6 mb-0">{{ __('accounting.loan_record_payment') }}</span>
                        <button class="btn btn-primary btn-sm fw-semibold" type="button" data-bs-toggle="collapse" data-bs-target="#payCollapse-{{ $loan->id }}" aria-expanded="false" aria-controls="payCollapse-{{ $loan->id }}">
                            <i class="bi bi-wallet2 me-1"></i> {{ __('accounting.loan_record_payment') }}
                        </button>
                    </div>

                    <div class="collapse" id="payCollapse-{{ $loan->id }}">
                        <form method="POST" action="{{ route('tenant.accounting.liabilities.pay', $loan) }}" class="p-3 border rounded-3 bg-light bg-opacity-50">
                            @csrf
                            <input type="hidden" name="_loan_payment" value="1">
                            <input type="hidden" name="request_token" value="{{ (string) \Illuminate\Support\Str::uuid() }}">

                            <div class="d-flex justify-content-between align-items-center mb-3 p-2 bg-white rounded border">
                                <span class="small text-muted">{{ __('accounting.loan_total_remaining') }}:</span>
                                <div>
                                    <strong class="text-primary">{{ number_format($totalRemaining, 2) }} {{ $currency }}</strong>
                                    <button type="button" class="btn btn-outline-secondary btn-sm ms-2 py-0 px-2" style="font-size: 0.72rem;" onclick="document.getElementById('amount-{{ $loan->id }}').value='{{ number_format($totalRemaining, 2, '.', '') }}';">
                                        Pay Full
                                    </button>
                                </div>
                            </div>

                            <div class="row g-2">
                                <div class="col-12 col-md-6">
                                    <label class="form-label small mb-1 fw-bold">{{ __('messages.amount') }} ({{ $currency }}) *</label>
                                    <input id="amount-{{ $loan->id }}" type="number" step="0.01" min="0.01" max="{{ $totalRemaining }}" name="amount" value="{{ old('amount', $overdueAmount > 0 ? $overdueAmount : ($nextInstallment ? ($nextInstallment->remaining / 100) : '')) }}" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small mb-1 fw-bold">{{ __('accounting.entry_date') }} *</label>
                                    <input type="date" name="paid_on" value="{{ now()->toDateString() }}" min="{{ $loan->starts_on->toDateString() }}" max="{{ now()->toDateString() }}" class="form-control form-control-sm" required>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small mb-1 fw-bold">{{ __('accounting.expense_payment_account') }} *</label>
                                    <select name="payment_account_id" class="form-select form-select-sm" required>
                                        @foreach($receivingAccounts as $acc)
                                            <option value="{{ $acc->id }}" @selected((int) old('payment_account_id', $loan->receiving_account_id) === (int) $acc->id)>
                                                {{ $acc->code }} — {{ $acc->name }} ({{ strtoupper($acc->normal_balance) }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-12 col-md-6">
                                    <label class="form-label small mb-1 fw-bold">{{ __('accounting.reference') }}</label>
                                    <input type="text" name="reference" maxlength="120" placeholder="e.g. Bank slip, Cheque #..." class="form-control form-control-sm">
                                </div>
                                <div class="col-12 mt-3 text-end">
                                    <button type="submit" class="btn btn-primary btn-sm fw-semibold">
                                        <i class="bi bi-check2-circle me-1"></i> Post Repayment & Voucher
                                    </button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
            @endif

            <!-- 4. Repayment Schedule Table -->
            <div class="mb-4">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h3 class="h6 fw-bold mb-0">
                        <i class="bi bi-calendar3 me-1 text-primary"></i> {{ __('accounting.loan_schedule') }}
                    </h3>
                    <span class="small text-muted">{{ $statement['rows']->count() }} installments</span>
                </div>
                <div class="table-responsive rounded-2 border">
                    <table class="table table-sm table-hover mb-0 align-middle" style="font-size: 0.8rem;">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-2">#</th>
                                <th>{{ __('accounting.loan_due_on') }}</th>
                                <th class="text-end">{{ __('accounting.loan_principal') }}</th>
                                <th class="text-end">{{ __('accounting.loan_interest') }}</th>
                                <th class="text-end">{{ __('accounting.loan_penalty') }}</th>
                                <th class="text-end pe-2">{{ __('accounting.loan_remaining') }}</th>
                                <th class="text-center">{{ __('accounting.status') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($statement['rows'] as $row)
                                @php
                                    $rowRem = $row->remaining / 100;
                                    $rowPaid = $rowRem <= 0.005;
                                @endphp
                                <tr class="{{ $row->overdue ? 'table-danger-subtle' : '' }}">
                                    <td class="ps-2 fw-semibold">{{ $row->installment->sequence }}</td>
                                    <td>{{ $row->installment->due_on->format('d M Y') }}</td>
                                    <td class="text-end">{{ number_format((float) $row->installment->principal, 2) }}</td>
                                    <td class="text-end">{{ number_format((float) $row->installment->interest, 2) }}</td>
                                    <td class="text-end {{ $row->penalty > 0 ? 'text-danger fw-semibold' : 'text-muted' }}">
                                        {{ $row->penalty > 0 ? number_format($row->penalty / 100, 2) : '—' }}
                                    </td>
                                    <td class="text-end pe-2 fw-bold {{ $row->overdue ? 'text-danger' : ($rowPaid ? 'text-success' : '') }}">
                                        {{ number_format($rowRem, 2) }}
                                    </td>
                                    <td class="text-center">
                                        @if($rowPaid)
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-0" style="font-size: 0.68rem;">
                                                <i class="bi bi-check2"></i> {{ __('accounting.loan_paid') }}
                                            </span>
                                        @elseif($row->overdue)
                                            <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-0" style="font-size: 0.68rem;">
                                                <i class="bi bi-exclamation-circle"></i> {{ __('accounting.loan_overdue') }}
                                            </span>
                                        @else
                                            <span class="badge bg-secondary-subtle text-secondary border border-secondary-subtle rounded-pill px-2 py-0" style="font-size: 0.68rem;">
                                                {{ __('accounting.loan_upcoming') }}
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="table-light fw-bold">
                            <tr>
                                <th colspan="5" class="ps-2 text-end">{{ __('accounting.loan_total_remaining') }}:</th>
                                <th class="text-end pe-2">{{ number_format($totalRemaining, 2) }} {{ $currency }}</th>
                                <th></th>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>

            <!-- 5. Repayment History & Receipts -->
            <div>
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h3 class="h6 fw-bold mb-0">
                        <i class="bi bi-receipt me-1 text-success"></i> {{ __('accounting.loan_payments') }}
                    </h3>
                    <span class="small text-muted">{{ $loan->payments->count() }} payments</span>
                </div>
                @if($loan->payments->isEmpty())
                    <div class="p-3 border rounded text-center text-muted small">
                        {{ __('accounting.loan_no_payments') }}
                    </div>
                @else
                    <div class="table-responsive rounded-2 border">
                        <table class="table table-sm table-hover mb-0 align-middle" style="font-size: 0.8rem;">
                            <thead class="table-light">
                                <tr>
                                    <th class="ps-2">{{ __('accounting.entry_date') }}</th>
                                    <th>{{ __('accounting.reference') }}</th>
                                    <th>{{ __('accounting.expense_payment_account') }}</th>
                                    <th class="text-end">{{ __('accounting.loan_principal') }}</th>
                                    <th class="text-end">{{ __('accounting.loan_interest') }}</th>
                                    <th class="text-end">{{ __('messages.total') }}</th>
                                    <th class="text-end pe-2">Receipt</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($loan->payments as $payment)
                                    <tr>
                                        <td class="ps-2 text-muted">{{ $payment->paid_on->format('d M Y') }}</td>
                                        <td>
                                            @if($payment->journalEntry)
                                                <a href="{{ route('tenant.accounting.journals.show', $payment->journal_entry_id) }}" class="fw-semibold text-primary text-decoration-none">
                                                    {{ $payment->journalEntry->entry_number }}
                                                </a>
                                            @endif
                                            @if($payment->reference)
                                                <div class="text-muted small" style="font-size: 0.72rem;">{{ $payment->reference }}</div>
                                            @endif
                                        </td>
                                        <td class="text-muted">{{ $payment->paymentAccount?->code }} — {{ $payment->paymentAccount?->name }}</td>
                                        <td class="text-end fw-semibold">{{ number_format((float) $payment->principal, 2) }}</td>
                                        <td class="text-end text-muted">{{ number_format((float) $payment->interest, 2) }}</td>
                                        <td class="text-end fw-bold text-success">{{ number_format((float) $payment->amount, 2) }}</td>
                                        <td class="text-end pe-2">
                                            @if($payment->journal_entry_id)
                                                <a href="{{ route('tenant.accounting.journals.receipt', ['journalEntry' => $payment->journal_entry_id, 'download' => 1]) }}" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 0.75rem;" title="{{ __('accounting.download_receipt_pdf') }}">
                                                    <i class="bi bi-file-earmark-pdf text-danger"></i>
                                                </a>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div class="offcanvas-footer border-top p-3 d-flex justify-content-between align-items-center bg-light bg-opacity-25">
            <a href="{{ route('tenant.accounting.liabilities.show', ['loan' => $loan, 'as_of_date' => $asOfDate]) }}" class="btn btn-outline-primary btn-sm fw-semibold">
                <i class="bi bi-box-arrow-up-right me-1"></i> Dedicated Full-Page View
            </a>
            <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="offcanvas">
                {{ __('accounting.cancel') }}
            </button>
        </div>
    </div>
@endforeach

