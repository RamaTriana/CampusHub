// Panitia attendance page: draws the QR for each open check-in session,
// counts down to expiry and can show the QR full screen for a projector.
// Scanning the QR opens /student/checkin?kode=XXXXXX with the code filled in.
(() => {
    if (typeof window.qrcode === 'function') {
        document.querySelectorAll('[data-qr-code]').forEach((box) => {
            const url = `${window.location.origin}/student/checkin?kode=${encodeURIComponent(box.dataset.qrCode)}`;
            const qr = window.qrcode(0, 'M');
            qr.addData(url);
            qr.make();
            box.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
            box.title = url;
        });
    }

    document.querySelectorAll('[data-expires]').forEach((card) => {
        const out = card.querySelector('[data-countdown]');
        const end = new Date(card.dataset.expires).getTime();
        if (!out || Number.isNaN(end)) return;
        const tick = () => {
            const left = Math.max(0, Math.round((end - Date.now()) / 1000));
            out.textContent = `${String(Math.floor(left / 60)).padStart(2, '0')}:${String(left % 60).padStart(2, '0')}`;
            card.classList.toggle('is-ending', left > 0 && left <= 120);
            if (left === 0) {
                card.classList.add('is-expired');
                out.textContent = 'habis';
                return;
            }
            window.setTimeout(tick, 1000);
        };
        tick();

        const full = card.querySelector('[data-fullscreen]');
        full?.addEventListener('click', () => {
            if (document.fullscreenElement) {
                document.exitFullscreen();
            } else {
                card.requestFullscreen?.().catch(() => card.classList.toggle('is-projecting'));
            }
        });
    });
})();
