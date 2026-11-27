(() => {
    const mode = document.getElementById('debtor-affects-accounting');
    if (!mode) return;
    const postedHint = document.querySelector('[data-debt-posting-hint]');
    const recordHint = document.querySelector('[data-debt-record-only-hint]');
    function update() {
        postedHint.hidden = mode.value !== '1';
        recordHint.hidden = mode.value === '1';
    }
    mode.addEventListener('change', update);
    update();
})();
