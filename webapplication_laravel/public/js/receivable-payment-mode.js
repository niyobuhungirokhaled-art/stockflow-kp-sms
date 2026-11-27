(() => {
    const form = document.getElementById('receivable-payment-form');
    if (!form) return;
    const modal = form.closest('.modal');
    function openModal() {
        if (modal && window.bootstrap?.Modal) window.bootstrap.Modal.getOrCreateInstance(modal).show();
        else amount.focus();
    }
    const mode = form.elements.namedItem('affects_accounting');
    const date = form.elements.namedItem('paid_on');
    const amount = form.elements.namedItem('amount');
    const account = form.elements.namedItem('receiving_account_id');
    function update() {
        const affectsAccounting = mode.value === '1';
        for (const [selector, visible] of [['[data-accounting-fields]', affectsAccounting], ['[data-history-fields]', !affectsAccounting]]) {
            form.querySelectorAll(selector).forEach(group => {
                group.hidden = !visible;
                group.querySelectorAll('input, select, textarea').forEach(field => { field.disabled = !visible; });
            });
        }
        account.required = affectsAccounting;
        if (affectsAccounting) date.min = form.dataset.entryDate;
        else date.removeAttribute('min');
        date.max = affectsAccounting ? form.dataset.today : form.dataset.entryDate;
        amount.max = affectsAccounting ? form.dataset.outstanding : '9999999999.99';
    }
    document.querySelectorAll('[data-stage-payment]').forEach(button => {
        button.addEventListener('click', () => {
            mode.value = '1';
            update();
            amount.value = button.dataset.stagePayment;
            openModal();
        });
    });
    modal?.addEventListener('shown.bs.modal', () => amount.focus());
    mode.addEventListener('change', update);
    update();
    if (form.dataset.reopen === '1') openModal();
})();
