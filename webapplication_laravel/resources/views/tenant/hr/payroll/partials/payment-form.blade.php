<form method="POST" action="{{ route('tenant.hr.payroll.payments.store', [$run, $item]) }}" class="row g-2 align-items-end bg-white border rounded-3 p-2" onsubmit="return confirm('{{ __('hr.payroll_confirm_payment') }}')">
                                        @csrf
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small mb-1" for="amount-{{ $item->id }}">{{ __('hr.payroll_payment_amount') }}</label>
                                            <input required id="amount-{{ $item->id }}" name="amount" value="{{ \App\Support\PayrollMoney::compareAmounts($paidSoFar, '0.00') === 0 ? ($item->planned_payment_amount ?? $outstandingNet) : $outstandingNet }}" inputmode="decimal" pattern="[0-9]+([.][0-9]{1,2})?" class="form-control form-control-sm">
                                            <div class="form-text">{{ __('hr.payroll_partial_payment_hint') }}</div>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small mb-1" for="date-{{ $item->id }}">{{ __('hr.payroll_payment_date') }}</label>
                                            <input required id="date-{{ $item->id }}" type="date" name="payment_date" value="{{ now()->toDateString() }}" class="form-control form-control-sm">
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small mb-1" for="method-{{ $item->id }}">{{ __('hr.payroll_payment_method') }}</label>
                                            <select required id="method-{{ $item->id }}" name="payment_method" class="form-select form-select-sm">
                                                @foreach(\App\Models\PayrollPayment::METHODS as $method)
                                                    <option value="{{ $method }}">{{ __('hr.payroll_payment_'.$method) }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small mb-1" for="pay-account-{{ $item->id }}">{{ __('hr.payroll_payout_source_account') }}</label>
                                            <select required id="pay-account-{{ $item->id }}" name="payment_account_id" class="form-select form-select-sm">
                                                @foreach($paymentAccounts as $acc)
                                                    <option value="{{ $acc->id }}">{{ $acc->code }} · {{ $acc->name }}</option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-2">
                                            <label class="form-label small mb-1" for="debit-account-{{ $item->id }}">{{ __('hr.payroll_payout_debit_account') }}</label>
                                            <select required id="debit-account-{{ $item->id }}" name="debit_account_id" class="form-select form-select-sm">
                                                @foreach($payoutDebitAccounts as $acc)
                                                    <option value="{{ $acc->id }}" @selected((int) $run->payroll_payable_account_id === (int) $acc->id)>
                                                        {{ $acc->code }} · {{ $acc->name }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        </div>
                                        <div class="col-6 col-md-1">
                                            <label class="form-label small mb-1" for="reference-{{ $item->id }}">{{ __('hr.payroll_payment_reference') }}</label>
                                            <input id="reference-{{ $item->id }}" type="text" name="reference" maxlength="120" value="{{ old('reference') }}" class="form-control form-control-sm" placeholder="{{ __('hr.payroll_reference_auto') }}">
                                        </div>
                                        <div class="col-12 col-md-1">
                                            <button class="btn btn-sm btn-success w-100" type="submit">{{ __('hr.payroll_record_payment') }}</button>
                                        </div>
                                    </form>
