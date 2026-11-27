<x-mail::message>
    # Subscription Upgrade Request Update

    We reviewed your request to upgrade to the **{{ $plan->name }}** plan, but we need some additional information or there was an issue with the payment reference.

    **Reason for Rejection:**
    {{ $payment->notes }}

    Please check your payment details and submit a new request, or contact our support team for assistance.

    <x-mail::button :url="config('app.url') . '/login'">
        Retry Upgrade
    </x-mail::button>

    Thanks,<br>
    {{ config('app.name') }} team
</x-mail::message>