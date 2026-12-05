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
