@if($item->payments->isNotEmpty())
    @php
        $installments = $item->payments->sortBy('id')->values();
        $runningPaid = '0.00';
    @endphp
    <details class="my-2">
        <summary class="fw-semibold text-primary py-2" style="cursor: pointer;">{{ __('hr.payroll_installment_history') }} · {{ $item->employee->name }} <span class="badge bg-secondary-subtle text-body ms-1">{{ $installments->count() }}</span></summary>
        <p class="small text-body-secondary">{{ __('hr.payroll_installment_hint') }}</p>
        <div class="table-responsive border rounded-3">
            <table class="table table-sm align-middle mb-0 bg-body">
                <thead class="table-light"><tr>
                    <th>{{ __('hr.payroll_installment') }}</th>
                    <th>{{ __('hr.payroll_payment_date') }}</th>
                    <th class="text-end">{{ __('hr.payroll_payment_amount') }}</th>
                    <th class="text-end">{{ __('hr.payroll_installment_total') }}</th>
                    <th class="text-end">{{ __('hr.payroll_installment_balance') }}</th>
                    <th>{{ __('hr.payroll_payment_method') }}</th>
                    <th>{{ __('hr.payroll_payout_source_account') }}</th>
                    <th>{{ __('hr.payroll_payment_reference') }}</th>
                    <th>{{ __('hr.payroll_installment_recorder') }}</th>
                </tr></thead>
                <tbody>
                    @foreach($installments as $payment)
                        @php
                            $runningPaid = \App\Support\PayrollMoney::add($runningPaid, (string) $payment->amount);
                            $balanceAfter = \App\Support\PayrollMoney::subtract((string) $item->net_salary, $runningPaid, allowNegative: true);
                        @endphp
                        <tr>
                            <td>{{ $loop->iteration }}</td>
                            <td class="text-nowrap">{{ $payment->payment_date->format('Y-m-d') }}</td>
                            <td class="text-end text-nowrap">{{ \App\Support\PayrollMoney::format($payment->amount) }}</td>
                            <td class="text-end text-nowrap">{{ \App\Support\PayrollMoney::format($runningPaid) }}</td>
                            <td class="text-end text-nowrap fw-semibold">{{ \App\Support\PayrollMoney::format($balanceAfter) }}</td>
                            <td>{{ __('hr.payroll_payment_'.$payment->payment_method) }}</td>
                            <td>{{ $payment->paymentAccount ? $payment->paymentAccount->code.' · '.$payment->paymentAccount->name : '—' }}</td>
                            <td>{{ $payment->reference ?: '—' }}</td>
                            <td>{{ $payment->recorder?->name ?? '—' }}@if($payment->created_at)<div class="small text-body-secondary text-nowrap">{{ $payment->created_at->format('Y-m-d H:i') }}</div>@endif</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </details>
@endif
