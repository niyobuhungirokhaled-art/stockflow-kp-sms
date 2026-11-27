<x-mail::message>
    # New Contact Message

    You have received a new contact message from **{{ $contactMessage->first_name }} {{ $contactMessage->last_name }}**.

    **Email:** {{ $contactMessage->email }}

    **Message:**
    {{ $contactMessage->message }}

    <x-mail::button :url="config('app.url') . '/superadmin/contacts'">
        View in Dashboard
    </x-mail::button>

    Thanks,<br>
    {{ config('app.name') }}
</x-mail::message>