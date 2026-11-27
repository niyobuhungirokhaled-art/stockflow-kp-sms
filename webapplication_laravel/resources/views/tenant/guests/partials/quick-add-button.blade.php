@if(auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('create_guests') || auth()->user()->hasPermission('manage_guests'))
    <button type="button" class="btn {{ ($quickGuestCompact ?? false) ? 'btn-sm btn-link p-0' : 'btn-outline-primary' }}" data-bs-toggle="modal" data-bs-target="#quickGuestModal">
        <i class="bi bi-person-plus" aria-hidden="true"></i> {{ __('guests.quick_add') }}
    </button>
@endif
