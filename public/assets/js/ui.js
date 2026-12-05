// Shared, CSP-friendly UI helpers (no inline handlers needed).
(() => {
    // <form data-confirm="Yakin?"> asks before submitting.
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !form.dataset.confirm) {
            return;
        }
        if (!window.confirm(form.dataset.confirm)) {
            event.preventDefault();
        }
    });
})();

// Student top bar: collapsible menu on small screens.
(() => {
    const toggle = document.querySelector('[data-nav-toggle]');
    const nav = toggle ? document.getElementById(toggle.getAttribute('aria-controls')) : null;
    if (!toggle || !nav) return;
    toggle.addEventListener('click', () => {
        const open = !nav.classList.contains('is-open');
        nav.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.textContent = open ? 'Tutup' : 'Menu';
    });
})();

// <input type="checkbox" data-toggle-target="id"> shows/hides a related field.
(() => {
    document.querySelectorAll('[data-toggle-target]').forEach((box) => {
        const target = document.getElementById(box.dataset.toggleTarget);
        if (!target) return;
        const sync = () => { target.hidden = !box.checked; };
        box.addEventListener('change', sync);
        sync();
    });
})();

// Tables become stacked cards on phones: copy each column heading into its cells.
(() => {
    document.querySelectorAll('table.table, table.ch-table:not(.ch-skkm-matrix)').forEach((table) => {
        const heads = [...table.querySelectorAll('thead th')].map((th) => th.textContent.trim());
        if (!heads.length) return;
        table.classList.add('ch-stack');
        table.querySelectorAll('tbody tr').forEach((row) => {
            [...row.children].forEach((cell, index) => {
                if (cell.colSpan > 1) { cell.classList.add('ch-stack-full'); return; }
                if (heads[index] && !cell.hasAttribute('data-label')) cell.setAttribute('data-label', heads[index]);
            });
        });
    });
})();
