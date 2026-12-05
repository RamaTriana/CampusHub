// Mobile menu toggle for the landing page.
(() => {
    const toggle = document.querySelector('.lp-menu-toggle');
    const menu = document.getElementById('lp-menu');
    if (!toggle || !menu) return;
    const set = (open) => {
        menu.classList.toggle('is-open', open);
        toggle.setAttribute('aria-expanded', String(open));
        toggle.textContent = open ? 'Tutup' : 'Menu';
    };
    toggle.addEventListener('click', () => set(!menu.classList.contains('is-open')));
    menu.addEventListener('click', (event) => { if (event.target.closest('a')) set(false); });
    document.addEventListener('keydown', (event) => { if (event.key === 'Escape') set(false); });
})();
