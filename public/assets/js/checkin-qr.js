// Draws a QR code for each open check-in session. Scanning it opens
// /student/checkin?kode=XXXXXX with the code already filled in.
(() => {
    if (typeof window.qrcode !== 'function') return;
    document.querySelectorAll('[data-qr-code]').forEach((box) => {
        const url = `${window.location.origin}/student/checkin?kode=${encodeURIComponent(box.dataset.qrCode)}`;
        const qr = window.qrcode(0, 'M');
        qr.addData(url);
        qr.make();
        box.innerHTML = qr.createSvgTag({ cellSize: 6, margin: 2, scalable: true });
        box.title = url;
    });
})();
