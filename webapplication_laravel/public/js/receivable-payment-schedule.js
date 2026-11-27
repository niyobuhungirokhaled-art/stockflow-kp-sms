(() => {
    const form = document.getElementById('receivable-create-form');
    if (!form) return;
    const rows = document.getElementById('payment-schedule-rows');
    const add = document.getElementById('add-payment-stage');
    const template = document.getElementById('payment-stage-template');
    let next = Math.max(-1, ...[...rows.querySelectorAll('input')].map(input => Number(input.name.match(/\[(\d+)\]/)?.[1] ?? -1))) + 1;
    function refresh() {
        add.disabled = rows.children.length >= 60;
        form.dispatchEvent(new Event('payment-schedule-changed'));
    }
    add.addEventListener('click', () => {
        if (rows.children.length >= 60) return;
        rows.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(next++)));
        refresh();
        rows.lastElementChild.querySelector('input').focus();
    });
    rows.addEventListener('click', event => {
        if (!event.target.closest('[data-remove-stage]')) return;
        event.target.closest('[data-payment-stage]').remove();
        refresh();
    });
})();
