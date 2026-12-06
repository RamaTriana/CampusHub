// Student check-in: scan the panitia's QR with the camera.
// Uses the browser's BarcodeDetector when available, otherwise jsQR
// (vendored, Apache-2.0) is loaded on demand. The decoded code is put in the
// form and submitted; nothing is sent anywhere else.
(() => {
    const root = document.querySelector('[data-scanner]');
    if (!root) return;
    const form = document.getElementById('checkin-form');
    const input = document.getElementById('kode-checkin');
    const startBtn = root.querySelector('[data-scan-start]');
    const stopBtn = root.querySelector('[data-scan-stop]');
    const video = root.querySelector('video');
    const status = root.querySelector('[data-scan-status]');
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    let stream = null;
    let detector = null;
    let jsQR = null;
    let running = false;

    const say = (text, tone = '') => {
        status.textContent = text;
        status.dataset.tone = tone;
    };

    // A QR holds either the check-in URL or the bare 6-character code.
    const extractCode = (text) => {
        try {
            const url = new URL(text, window.location.origin);
            const kode = url.searchParams.get('kode');
            if (kode) return kode;
        } catch { /* not a URL */ }
        const match = String(text).toUpperCase().match(/[A-Z0-9]{6}/);
        return match ? match[0] : null;
    };

    const loadJsQR = () => new Promise((resolve, reject) => {
        if (window.jsQR) return resolve(window.jsQR);
        const s = document.createElement('script');
        s.src = '/public/assets/vendor/jsqr/jsQR.js';
        s.onload = () => (window.jsQR ? resolve(window.jsQR) : reject(new Error('jsQR')));
        s.onerror = reject;
        document.head.appendChild(s);
    });

    const stop = () => {
        running = false;
        stream?.getTracks().forEach((t) => t.stop());
        stream = null;
        root.classList.remove('is-scanning');
    };

    const found = (raw) => {
        const code = extractCode(raw);
        if (!code) {
            say('QR terbaca, tapi bukan QR check-in CampusHub.', 'error');
            return false;
        }
        stop();
        input.value = code;
        say(`Kode ${code} terbaca. Mencatat kehadiran...`, 'ok');
        if (navigator.vibrate) navigator.vibrate(80);
        form.requestSubmit ? form.requestSubmit() : form.submit();
        return true;
    };

    const scanFrame = async () => {
        if (!running) return;
        if (video.readyState >= 2) {
            try {
                if (detector) {
                    const codes = await detector.detect(video);
                    if (codes.length && found(codes[0].rawValue)) return;
                } else if (jsQR) {
                    canvas.width = video.videoWidth;
                    canvas.height = video.videoHeight;
                    ctx.drawImage(video, 0, 0);
                    const img = ctx.getImageData(0, 0, canvas.width, canvas.height);
                    const hit = jsQR(img.data, img.width, img.height, { inversionAttempts: 'dontInvert' });
                    if (hit && found(hit.data)) return;
                }
            } catch { /* keep trying */ }
        }
        requestAnimationFrame(scanFrame);
    };

    startBtn.addEventListener('click', async () => {
        if (!window.isSecureContext || !navigator.mediaDevices?.getUserMedia) {
            say('Kamera di browser hanya bisa dipakai lewat HTTPS. Pakai aplikasi kamera HP untuk memindai QR, atau ketik kodenya di bawah.', 'error');
            return;
        }
        say('Meminta izin kamera...');
        try {
            if ('BarcodeDetector' in window) {
                const formats = await window.BarcodeDetector.getSupportedFormats?.();
                if (!formats || formats.includes('qr_code')) detector = new window.BarcodeDetector({ formats: ['qr_code'] });
            }
            if (!detector) jsQR = await loadJsQR();
            stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            video.srcObject = stream;
            await video.play();
            root.classList.add('is-scanning');
            running = true;
            say('Arahkan kamera ke QR yang ditampilkan panitia.');
            requestAnimationFrame(scanFrame);
        } catch (error) {
            stop();
            say(error && error.name === 'NotAllowedError'
                ? 'Izin kamera ditolak. Izinkan kamera di pengaturan browser, atau ketik kodenya.'
                : 'Kamera tidak bisa dibuka di perangkat ini. Ketik kodenya di bawah.', 'error');
        }
    });
    stopBtn.addEventListener('click', () => { stop(); say('Pemindaian dihentikan.'); });
    window.addEventListener('pagehide', stop);
})();
