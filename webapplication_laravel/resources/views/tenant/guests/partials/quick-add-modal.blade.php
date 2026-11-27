@if(auth()->user()->isBusinessOwner() || auth()->user()->hasPermission('create_guests') || auth()->user()->hasPermission('manage_guests'))
<div id="quickGuestSaved" class="alert alert-success d-none" role="status"></div>
<div class="modal fade" id="quickGuestModal" tabindex="-1" aria-labelledby="quickGuestTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="quickGuestForm" action="{{ route('tenant.guests.store') }}" method="POST" class="modal-content">
            @csrf
            <div class="modal-header">
                <h5 class="modal-title" id="quickGuestTitle">{{ __('guests.quick_add') }}</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="{{ __('guests.close') }}"></button>
            </div>
            <div class="modal-body">
                <p class="text-muted small">{{ __('guests.hint') }}</p>
                <div id="quickGuestError" class="alert alert-danger d-none" role="alert"></div>
                @foreach(['full_name' => ['text', 255], 'phone' => ['tel', 20], 'email' => ['email', 255]] as $field => $settings)
                    <div class="mb-3">
                        <label class="form-label" for="quickGuest_{{ $field }}">{{ __('guests.'.$field) }} @if($field !== 'email')<span class="text-danger">*</span>@endif</label>
                        <input id="quickGuest_{{ $field }}" name="{{ $field }}" type="{{ $settings[0] }}" maxlength="{{ $settings[1] }}" class="form-control" autocomplete="{{ ['full_name' => 'name', 'phone' => 'tel', 'email' => 'email'][$field] }}" aria-describedby="quickGuestFeedback_{{ $field }}" @if($field !== 'email') required @endif>
                        <div class="invalid-feedback" id="quickGuestFeedback_{{ $field }}"></div>
                    </div>
                @endforeach
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('guests.cancel') }}</button>
                <button type="submit" class="btn btn-primary" id="quickGuestSave">{{ __('guests.save') }}</button>
            </div>
        </form>
    </div>
</div>
@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    const form = document.getElementById('quickGuestForm');
    const modal = document.getElementById('quickGuestModal');
    const save = document.getElementById('quickGuestSave');
    const error = document.getElementById('quickGuestError');
    let busy = false;
    modal.addEventListener('shown.bs.modal', () => form.elements.full_name.focus());
    modal.addEventListener('hide.bs.modal', event => { if (busy) event.preventDefault(); });
    form.addEventListener('submit', async event => {
        event.preventDefault();
        if (busy || !form.reportValidity()) return;
        busy = true;
        save.disabled = true;
        save.textContent = @json(__('guests.saving'));
        error.classList.add('d-none');
        form.querySelectorAll('.is-invalid').forEach(input => {
            input.classList.remove('is-invalid');
            input.removeAttribute('aria-invalid');
        });
        try {
            const response = await fetch(form.action, {
                method: 'POST', body: new FormData(form), credentials: 'same-origin',
                headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            });
            const data = await response.json();
            if (!response.ok) {
                if (response.status === 422) {
                    Object.entries(data.errors || {}).forEach(([field, messages]) => {
                        const input = form.elements.namedItem(field);
                        const feedback = document.getElementById('quickGuestFeedback_' + field);
                        if (input && feedback) {
                            input.classList.add('is-invalid');
                            input.setAttribute('aria-invalid', 'true');
                            feedback.textContent = messages[0];
                        }
                    });
                    throw new Error(@json(__('guests.validation_error')));
                }
                throw new Error(@json(__('guests.error')));
            }
            if (!data.guest || !data.guest.id || !data.guest.text) throw new Error(@json(__('guests.error')));
            const guest = data.guest;
            const select = document.getElementById('guest_id');
            if (select) {
                select.add(new Option(guest.text, guest.id, true, true));
                if (window.jQuery) window.jQuery(select).trigger('change');
                else select.dispatchEvent(new Event('change', { bubbles: true }));
            } else {
                const notice = document.getElementById('quickGuestSaved');
                notice.textContent = @json(__('guests.saved')) + ' ' + guest.text;
                notice.classList.remove('d-none');
                document.querySelectorAll('[data-quick-guest-reservation-link]').forEach(link => {
                    const url = new URL(link.href);
                    url.searchParams.set('guest_id', guest.id);
                    link.href = url.href;
                });
            }
            form.reset();
            busy = false;
            bootstrap.Modal.getOrCreateInstance(modal).hide();
        } catch (failure) {
            error.textContent = failure instanceof TypeError || failure instanceof SyntaxError
                ? @json(__('guests.error')) : failure.message;
            error.classList.remove('d-none');
            form.querySelector('.is-invalid')?.focus();
        } finally {
            busy = false;
            save.disabled = false;
            save.textContent = @json(__('guests.save'));
        }
    });
});
</script>
@endpush
@endif
