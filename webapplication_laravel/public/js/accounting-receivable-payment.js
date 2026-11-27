(() => {
    const form = document.getElementById('journal-entry-form');
    const panel = document.getElementById('receivable-payment-panel');
    if (!form || !panel) return;
    const ids = JSON.parse(form.dataset.receivableIds || '[]').map(String);
    const messages = JSON.parse(document.getElementById('receivable-payment-messages').textContent);
    const body = document.getElementById('journal-lines-body');
    const template = document.getElementById('journal-line-template');
    const branch = form.querySelector('#branch_id');
    const date = form.querySelector('#entry_date');
    const mode = document.getElementById('receivable-payment-mode');
    const account = document.getElementById('receivable-account-id');
    const amount = document.getElementById('receipt-amount');
    const receiving = document.getElementById('receiving-account-id');
    const due = document.getElementById('receivable-outstanding');
    const status = document.getElementById('receivable-payment-status');
    const prepare = document.getElementById('prepare-receivable-payment');
    const cancel = document.getElementById('cancel-receivable-payment');
    const addLine = document.getElementById('add-journal-line');
    const entryType = document.getElementById('entry_type');
    const description = document.getElementById('description');
    const submit = document.getElementById('js-submit-journal');
    const restoring = mode.value === '1';
    const oldAmount = amount.value;
    const oldReceiving = receiving.dataset.oldValue;
    let prepared = false;
    let originalLines = null;
    let originalType = entryType.value;
    let latestRequest = 0;
    let outstanding = 0;
    let controller = null;

    function recalculate() {
        body.querySelector('.js-line-debit')?.dispatchEvent(new Event('input', { bubbles: true }));
    }

    function selectedReceivable() {
        return [...body.querySelectorAll('select[name$="[account_id]"]')]
            .map(select => select.value).find(value => ids.includes(value));
    }

    function resetManual() {
        mode.value = '0';
        account.disabled = true;
        cancel.hidden = true;
        prepare.hidden = false;
        addLine.disabled = false;
        if (prepared && originalLines) {
            body.replaceChildren(...originalLines);
            entryType.value = originalType;
        }
        prepared = false;
        originalLines = null;
        recalculate();
    }

    function validPayment() {
        return Number(amount.value) > 0 && Number(amount.value) <= outstanding
            && amount.checkValidity() && receiving.value !== '';
    }

    function paymentLines() {
        body.innerHTML = template.innerHTML.replaceAll('__INDEX__', 'receipt_debit')
            + template.innerHTML.replaceAll('__INDEX__', 'receipt_credit');
        const rows = body.querySelectorAll('.journal-line-row');
        rows[0].querySelector('select').value = receiving.value;
        rows[1].querySelector('select').value = account.value;
        rows[0].querySelector('.js-line-debit').value = validPayment() ? Number(amount.value).toFixed(2) : '';
        rows[1].querySelector('.js-line-credit').value = validPayment() ? Number(amount.value).toFixed(2) : '';
        rows.forEach(row => row.querySelectorAll('input, select, button').forEach(input => { input.disabled = true; }));
        entryType.value = 'manual';
        recalculate();
        submit.disabled = !validPayment();
    }

    function preparePayment() {
        if (!validPayment()) return;
        if (!prepared) {
            originalLines = [...body.children];
            originalType = entryType.value;
        }
        prepared = true;
        mode.value = '1';
        account.disabled = false;
        amount.required = true;
        receiving.required = true;
        addLine.disabled = true;
        prepare.hidden = true;
        cancel.hidden = false;
        if (!description.value.trim()) description.value = messages.description;
        status.textContent = messages.ready;
        paymentLines();
    }

    async function loadBalance(restore = false) {
        const receivableId = selectedReceivable();
        controller?.abort();
        const sequence = ++latestRequest;
        resetManual();
        amount.required = false;
        receiving.required = false;
        panel.hidden = !receivableId;
        if (!receivableId) {
            amount.disabled = receiving.disabled = true;
            return;
        }
        account.value = receivableId;
        amount.disabled = receiving.disabled = true;
        prepare.disabled = true;
        due.textContent = '—';
        outstanding = 0;
        receiving.replaceChildren(new Option('', ''));
        if (!branch.value) {
            status.textContent = messages.branch_required;
            return;
        }
        status.textContent = messages.loading;
        controller = new AbortController();
        const url = new URL(form.dataset.receivableUrl, window.location.origin);
        url.search = new URLSearchParams({ receivable_account_id: receivableId, branch_id: branch.value, entry_date: date.value });
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                credentials: 'same-origin', signal: controller.signal,
            });
            if (!response.ok) throw new Error('Balance request failed');
            const data = await response.json();
            if (sequence !== latestRequest) return;
            outstanding = Number(data.outstanding);
            due.textContent = outstanding.toLocaleString(undefined, { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            data.receiving_accounts.forEach(item => receiving.add(new Option(item.name, item.id)));
            amount.value = restore && oldAmount ? oldAmount : outstanding.toFixed(2);
            amount.max = outstanding.toFixed(2);
            amount.disabled = receiving.disabled = outstanding <= 0 || data.receiving_accounts.length === 0;
            if (restore && oldReceiving) receiving.value = oldReceiving;
            status.textContent = outstanding <= 0 ? messages.no_due
                : data.receiving_accounts.length === 0 ? messages.no_accounts : '';
            prepare.disabled = !validPayment();
            if (restore && validPayment()) preparePayment();
        } catch (error) {
            if (error.name !== 'AbortError' && sequence === latestRequest) status.textContent = messages.load_failed;
        }
    }

    body.addEventListener('change', event => {
        if (event.target.matches('select[name$="[account_id]"]')) loadBalance();
    });
    branch.addEventListener('change', () => loadBalance());
    date.addEventListener('change', () => loadBalance());
    body.addEventListener('click', event => {
        if (event.target.closest('.js-remove-line')) queueMicrotask(() => loadBalance());
    });
    [amount, receiving].forEach(input => input.addEventListener('input', () => {
        prepare.disabled = !validPayment();
        if (prepared) paymentLines();
    }));
    entryType.addEventListener('change', () => {
        if (prepared) entryType.value = 'manual';
    });
    prepare.addEventListener('click', preparePayment);
    cancel.addEventListener('click', () => {
        resetManual();
        amount.required = receiving.required = false;
        status.textContent = '';
    });
    form.addEventListener('submit', event => {
        if (prepared && !validPayment()) {
            event.preventDefault();
            amount.reportValidity();
        }
    });
    if (restoring && ids.includes(account.value) && !selectedReceivable()) {
        body.querySelector('select[name$="[account_id]"]').value = account.value;
    }
    loadBalance(restoring);
})();
