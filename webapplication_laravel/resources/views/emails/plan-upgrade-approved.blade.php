<x-mail::message>
    # Subscription Upgrade Approved!

    Great news! Your request to upgrade to the **{{ $plan->name }}** plan has been approved.

    **Subscription Details:**
    - **Plan:** {{ $plan->name }}
    - **Duration:** {{ $payment->duration_months }} Months
    - **Expiry Date:** {{ $business->activeSubscription->end_date->format('d M, Y') }}

    Your new features and limits are now active. Thank you for choosing {{ config('app.name') }}!

    <x-mail::button :url="config('app.url') . '/login'">
        Go to Dashboard
    </x-mail::button>

    Thanks,<br>
    {{ config('app.name') }} team
</x-mail::message>