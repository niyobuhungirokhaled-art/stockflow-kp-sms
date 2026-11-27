@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-verify-reservation]').forEach(form => {
        let busy = false;
        form.addEventListener('submit', async event => {
            event.preventDefault();
            if (busy || !window.confirm(form.dataset.confirm)) return;
            const button = form.querySelector('button[type="submit"]');
            const original = button.innerHTML;
            const feedback = document.getElementById('reservationVerificationFeedback');
            busy = true;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            button.textContent = @json(__('hotel_reservations.verifying'));
            feedback.classList.add('d-none');
            try {
                const response = await fetch(form.action, {
                    method: 'POST', body: new FormData(form), credentials: 'same-origin',
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
                });
                const data = await response.json();
                if (!response.ok) {
                    throw new Error(response.status === 409 ? data.message : @json(__('hotel_reservations.failed')));
                }
                if (data.status !== 'confirmed') throw new Error(@json(__('hotel_reservations.failed')));
                const row = form.closest('[data-reservation-row]');
                const badge = document.createElement('span');
                badge.className = 'badge bg-success-soft';
                badge.textContent = data.status_label;
                row.querySelector('[data-reservation-status]').replaceChildren(badge);
                row.querySelector('[data-reservation-paid]').textContent = data.paid_amount;
                if (data.payment_status === 'paid') row.querySelector('[data-reservation-payment]')?.remove();
                form.remove();
                feedback.textContent = data.message;
                feedback.className = 'alert alert-success';
            } catch (error) {
                feedback.textContent = error instanceof TypeError || error instanceof SyntaxError
                    ? @json(__('hotel_reservations.network_error')) : error.message;
                feedback.className = 'alert alert-danger';
                button.disabled = false;
                button.removeAttribute('aria-busy');
                button.innerHTML = original;
            } finally {
                busy = false;
            }
        });
    });
});
</script>
@endpush
