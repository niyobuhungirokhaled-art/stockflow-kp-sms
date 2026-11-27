<x-mail::message>
    # New Plan Upgrade Request

    A new payment submission has been received from **{{ $business->name }}**.

    **Payment Details:**
    - **Plan:** {{ $plan->name }}
    - **Duration:** {{ $payment->duration_months }} Months
    - **Amount:** {{ number_format($payment->amount, 2) }}
    - **Reference:** {{ $payment->reference }}
    - **Date:** {{ $payment->created_at->toDayDateTimeString() }}

    <x-mail::button :url="config('app.url') . '/superadmin/plan-payments'">
        Review Payment
    </x-mail::button>

    Thanks,<br>
    {{ config('app.name') }}
</x-mail::message>