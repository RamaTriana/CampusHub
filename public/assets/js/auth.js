// Login and register helpers: show/hide password, live "passwords match".
(() => {
    document.querySelectorAll('[data-reveal]').forEach((button) => {
        const input = document.getElementById(button.dataset.reveal);
        if (!input) return;
        button.addEventListener('click', () => {
            const show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            button.textContent = show ? 'Sembunyikan' : 'Tampilkan';
            button.setAttribute('aria-pressed', String(show));
        });
    });

    document.querySelectorAll('[data-match]').forEach((confirm) => {
        const original = document.getElementById(confirm.dataset.match);
        const note = confirm.parentElement.querySelector('.au-match');
        if (!original || !note) return;
        const update = () => {
            if (confirm.value === '') {
                note.textContent = '';
                confirm.setCustomValidity('');
                return;
            }
            const same = confirm.value === original.value;
            note.textContent = same ? 'Password sama.' : 'Password belum sama.';
            note.dataset.state = same ? 'ok' : 'error';
            confirm.setCustomValidity(same ? '' : 'Password belum sama.');
        };
        confirm.addEventListener('input', update);
        original.addEventListener('input', update);
    });

    // Prevent double submits while the server is working.
    document.querySelectorAll('.au-form').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!form.checkValidity()) {
                event.preventDefault();
                form.reportValidity();
                return;
            }
            const submit = form.querySelector('.au-submit');
            if (submit) {
                submit.disabled = true;
                submit.textContent = 'Memproses...';
            }
        });
    });
})();
