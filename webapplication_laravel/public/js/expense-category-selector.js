(() => {
    const category = document.getElementById('expense-category');
    if (!category) return;
    const custom = document.getElementById('custom-expense-category');
    const name = document.getElementById('custom-category-name');
    const account = document.getElementById('expenseAccount');
    function update(mapAccount = false) {
        const isCustom = category.value === '__custom__';
        custom.hidden = !isCustom;
        name.disabled = !isCustom;
        name.required = isCustom;
        const accountId = category.selectedOptions[0]?.dataset.accountId;
        if (mapAccount && account && accountId && [...account.options].some(option => option.value === accountId)) {
            account.value = accountId;
            account.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }
    category.addEventListener('change', () => update(true));
    update(category.dataset.applyAccount === '1');
})();
