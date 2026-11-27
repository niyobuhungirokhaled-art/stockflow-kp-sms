// Keep table action menus outside scroll containers while they are open.
(() => {
    const openMenus = new WeakMap();

    document.addEventListener('show.bs.dropdown', (event) => {
        const toggle = event.target;
        if (!toggle.closest('.table-responsive')) return;

        const menu = toggle.parentElement.querySelector('.dropdown-menu');
        if (!menu) return;

        const placeholder = document.createComment('table dropdown');
        menu.before(placeholder);
        openMenus.set(toggle, { menu, placeholder });
        document.body.appendChild(menu);
    });

    document.addEventListener('hidden.bs.dropdown', (event) => {
        const entry = openMenus.get(event.target);
        if (!entry) return;

        entry.placeholder.replaceWith(entry.menu);
        openMenus.delete(event.target);
    });

    // Bootstrap's delegated keyboard handler expects the menu beside its toggle.
    document.addEventListener('keydown', (event) => {
        const menu = event.target.closest('.dropdown-menu.show');
        if (!menu || menu.parentElement !== document.body) return;
        if (!['Escape', 'ArrowDown', 'ArrowUp'].includes(event.key)) return;
        if (/input|textarea/i.test(event.target.tagName) && event.key !== 'Escape') return;

        const toggle = Array.from(document.querySelectorAll('[data-bs-toggle="dropdown"][aria-expanded="true"]'))
            .find((element) => openMenus.get(element)?.menu === menu);
        if (!toggle) return;

        event.preventDefault();
        event.stopImmediatePropagation();
        if (event.key === 'Escape') {
            bootstrap.Dropdown.getInstance(toggle)?.hide();
            toggle.focus();
            return;
        }

        const items = Array.from(menu.querySelectorAll('.dropdown-item:not(.disabled):not(:disabled)'))
            .filter((item) => item.getClientRects().length);
        if (!items.length) return;
        const index = items.indexOf(document.activeElement);
        const next = event.key === 'ArrowDown' ? Math.min(index + 1, items.length - 1) : Math.max(index < 0 ? items.length - 1 : index - 1, 0);
        items[next].focus();
    }, true);
})();
