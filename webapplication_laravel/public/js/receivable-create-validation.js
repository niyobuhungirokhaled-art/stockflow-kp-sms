(() => {
    const lengths = { debtor_name: 150, phone: 40, contract_number: 120, debtor_address: 255,
        historical_invoice_number: 120, reference: 120, note: 600, debt_description: 600,
        payment_frequency: 120, payment_terms: 2000, contact_name: 150, contact_phone: 40 };
    const moneyFields = ['amount', 'original_amount', 'historical_paid_amount', 'installment_amount'];
    const unformat = value => String(value ?? '').replaceAll(',', '');
    const cents = value => Math.round(Number(unformat(value)) * 100);
    function formatMoney(value, fixed = false) {
        const raw = unformat(value);
        if (raw === '' || !/^\d*(?:\.\d*)?$/.test(raw)) return raw;
        const [whole, fraction] = raw.split('.');
        const integer = (whole || '0').replace(/^0+(?=\d)/, '').replace(/\B(?=(\d{3})+(?!\d))/g, ',');
        const decimals = fixed && (fraction || '').length <= 2 ? (fraction || '').padEnd(2, '0') : fraction;
        return integer + (decimals !== undefined ? '.' + decimals : '');
    }
    function validDate(value) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(value)) return false;
        const date = new Date(`${value}T00:00:00Z`);
        return Number.isFinite(date.getTime()) && date.toISOString().slice(0, 10) === value;
    }

    // Return message keys so the same rules use the page's current language.
    function errorsFor(values, today, files = []) {
        values = { ...values };
        for (const name of Object.keys(values)) {
            if (moneyFields.includes(name) || /^payment_schedule\[\d+\]\[amount\]$/.test(name)) values[name] = unformat(values[name]);
        }
        const errors = {};
        for (const name of ['debtor_name', 'amount', 'entry_date', 'branch_id']) {
            if (!String(values[name] ?? '').trim()) errors[name] = 'required';
        }
        for (const [name, limit] of Object.entries(lengths)) {
            if (Array.from(values[name] || '').length > limit) errors[name] = 'too_long';
        }
        for (const name of moneyFields) {
            const value = values[name] ?? '';
            if (value === '') continue;
            const min = name === 'historical_paid_amount' ? 0 : 0.01;
            if (!/^(?:\d+(?:\.\d{1,2})?|\.\d{1,2})$/.test(value)
                || !Number.isFinite(Number(value)) || Number(value) < min || Number(value) > 9999999999.99) {
                errors[name] = name === 'historical_paid_amount' ? 'nonnegative_amount' : 'positive_amount';
            }
        }
        for (const name of ['entry_date', 'due_date', 'contract_date']) {
            if (values[name] && !validDate(values[name])) errors[name] = 'invalid_date';
        }
        const stageIds = [...new Set(Object.keys(values).map(key => key.match(/^payment_schedule\[(\d+)\]/)?.[1]).filter(Boolean))];
        if (validDate(values.entry_date)) {
            if (values.entry_date > today) errors.entry_date = 'future_date';
            if (validDate(values.due_date) && values.due_date < values.entry_date) errors.due_date = 'due_before_entry';
            if (!stageIds.length && validDate(values.contract_date) && values.contract_date > values.entry_date) errors.contract_date = 'contract_after_entry';
        }
        if (values.original_amount && values.amount && !errors.original_amount && !errors.amount) {
            if (cents(values.original_amount) < cents(values.amount)) errors.original_amount = 'original_below_balance';
            if (values.historical_paid_amount !== '' && values.historical_paid_amount != null && !errors.historical_paid_amount
                && cents(values.original_amount) - cents(values.historical_paid_amount) !== cents(values.amount)) {
                errors.historical_paid_amount = 'history_mismatch';
            }
        }
        let stageTotal = 0;
        let stagesValid = true;
        let previousDate = '';
        for (const id of stageIds) {
            const prefix = `payment_schedule[${id}]`;
            const amountKey = `${prefix}[amount]`;
            const dateKey = `${prefix}[due_date]`;
            const amount = values[amountKey] || '';
            const date = values[dateKey] || '';
            if (Array.from(values[`${prefix}[label]`] || '').length > 120) errors[`${prefix}[label]`] = 'too_long';
            if (!amount) errors[amountKey] = 'required';
            else if (!/^(?:\d+(?:\.\d{1,2})?|\.\d{1,2})$/.test(amount) || Number(amount) <= 0 || Number(amount) > 9999999999.99) errors[amountKey] = 'positive_amount';
            if (!date) errors[dateKey] = 'required';
            else if (!validDate(date)) errors[dateKey] = 'invalid_date';
            else if ((validDate(values.entry_date) && date < values.entry_date)
                || (validDate(values.contract_date) && date < values.contract_date)
                || (previousDate && date < previousDate)) errors[dateKey] = 'schedule_date_order';
            if (errors[amountKey] || errors[dateKey]) stagesValid = false;
            stageTotal += cents(amount);
            previousDate = validDate(date) ? date : '';
        }
        if (stageIds.length && stagesValid && !errors.amount && stageTotal !== cents(values.amount)) {
            errors[`payment_schedule[${stageIds[0]}][amount]`] = 'schedule_total_mismatch';
        }
        if (files.length > 5) errors['attachments[]'] = 'file_count';
        for (const file of files) {
            const extension = file.name.split('.').pop().toLowerCase();
            const allowedTypes = { pdf: 'application/pdf', jpg: 'image/jpeg', jpeg: 'image/jpeg', png: 'image/png' };
            if (!allowedTypes[extension] || (file.type && file.type !== allowedTypes[extension])) {
                errors['attachments[]'] = 'file_type';
            } else if (file.size > (extension === 'pdf' ? 2 : 5) * 1024 * 1024) {
                errors['attachments[]'] = extension === 'pdf' ? 'pdf_size' : 'image_size';
            }
        }
        return errors;
    }

    if (typeof module !== 'undefined' && module.exports) module.exports = { errorsFor, formatMoney, unformat };
    if (typeof document === 'undefined') return;
    const form = document.getElementById('receivable-create-form');
    if (!form) return;
    const config = JSON.parse(document.getElementById('receivable-validation-config').textContent);
    let fields = [];
    const touched = new Set();
    const serverErrors = { ...config.errors };
    let submitted = false;
    const feedback = new Map();
    function prepareFields() {
        fields = [...form.querySelectorAll('input:not([type="hidden"]), select, textarea')];
        fields.forEach(field => {
            if (feedback.has(field.name)) return;
            if (field.hasAttribute('data-money-input')) field.value = formatMoney(field.value);
            const message = document.createElement('div');
            message.id = `${field.id}-feedback`;
            message.className = 'invalid-feedback';
            message.setAttribute('aria-live', 'polite');
            field.insertAdjacentElement('afterend', message);
            field.setAttribute('aria-describedby', [field.getAttribute('aria-describedby'), message.id].filter(Boolean).join(' '));
            feedback.set(field.name, message);
        });
    }
    function validate() {
        prepareFields();
        const values = Object.fromEntries(fields.filter(field => field.type !== 'file').map(field => [field.name, field.hasAttribute('data-money-input') ? unformat(field.value) : field.value]));
        const files = form.elements.namedItem('attachments[]').files;
        const errors = errorsFor(values, config.today, [...files]);
        const summary = document.getElementById('payment-schedule-total');
        if (summary) {
            const amounts = fields.filter(field => /^payment_schedule\[\d+\]\[amount\]$/.test(field.name));
            const total = amounts.reduce((sum, field) => sum + (Number.isFinite(Number(unformat(field.value))) ? cents(field.value) : 0), 0);
            summary.textContent = amounts.length ? config.messages.schedule_summary.replace(':total', formatMoney((total / 100).toFixed(2), true)).replace(':balance', formatMoney(values.amount || '0', true)) : '';
            summary.classList.toggle('text-danger', amounts.length > 0 && total !== cents(values.amount));
        }
        fields.forEach(field => {
            // Clear the previous custom error before consulting browser validity.
            field.setCustomValidity('');
            const serverKey = field.name === 'attachments[]' ? 'attachments' : field.name.replace(/\[([^\]]+)\]/g, '.$1');
            const serverMessage = serverErrors[serverKey]?.[0]
                || (field.type === 'file' ? Object.entries(serverErrors).find(([key]) => key.startsWith('attachments.'))?.[1]?.[0] : null);
            const message = serverMessage || (errors[field.name] ? config.messages[errors[field.name]] : '')
                || (!field.validity.valid ? field.validationMessage : '');
            field.setCustomValidity(message);
            const show = submitted || touched.has(field.name) || Boolean(serverMessage);
            field.classList.toggle('is-invalid', show && Boolean(message));
            if (show) field.setAttribute('aria-invalid', message ? 'true' : 'false');
            feedback.get(field.name).textContent = show ? message : '';
        });
        return fields.find(field => !field.validity.valid);
    }
    function update(event) {
        touched.add(event.target.name);
        delete serverErrors[event.target.name.replace(/\[([^\]]+)\]/g, '.$1')];
        if (event.target.name.startsWith('payment_schedule[') || event.target.name === 'amount') delete serverErrors.payment_schedule;
        if (event.target.type === 'file') {
            Object.keys(serverErrors).filter(key => key === 'attachments' || key.startsWith('attachments.')).forEach(key => delete serverErrors[key]);
        }
        // Recheck related fields when their date or balance changes.
        if (['amount', 'original_amount', 'historical_paid_amount'].includes(event.target.name)) {
            for (const key of ['original_amount', 'historical_paid_amount']) delete serverErrors[key];
        }
        if (['entry_date', 'contract_date'].includes(event.target.name)) {
            for (const key of Object.keys(serverErrors)) if (key.startsWith('payment_schedule.')) delete serverErrors[key];
        }
        if (event.target.name === 'entry_date') {
            delete serverErrors.due_date;
            delete serverErrors.contract_date;
        }
        validate();
    }
    form.addEventListener('payment-schedule-changed', () => {
        delete serverErrors.contract_date;
        delete serverErrors.payment_schedule;
        for (const key of Object.keys(serverErrors)) if (key.startsWith('payment_schedule.')) delete serverErrors[key];
        validate();
    });
    form.addEventListener('input', event => {
        const field = event.target;
        if (!field.hasAttribute('data-money-input')) return;
        const before = field.value;
        const position = field.selectionStart;
        const characters = before.slice(0, position).replaceAll(',', '').length;
        field.value = formatMoney(before);
        let caret = 0;
        let seen = 0;
        while (caret < field.value.length && seen < characters) {
            if (field.value[caret] !== ',') seen++;
            caret++;
        }
        field.setSelectionRange(caret, caret);
    }, true);
    form.addEventListener('input', update);
    form.addEventListener('change', update);
    form.addEventListener('focusout', event => {
        if (event.target.hasAttribute('data-money-input')) event.target.value = formatMoney(event.target.value, true);
        if (feedback.has(event.target.name)) update(event);
    });
    form.addEventListener('submit', event => {
        submitted = true;
        const invalid = validate();
        if (invalid) {
            event.preventDefault();
            invalid.focus();
        } else {
            fields.filter(field => field.hasAttribute('data-money-input')).forEach(field => { field.value = unformat(field.value); });
        }
    });
    // Keep HTML validation as a fallback if the script does not load.
    form.noValidate = true;
    validate();
})();
