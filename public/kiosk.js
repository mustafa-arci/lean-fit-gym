const scanner = document.querySelector('[data-scanner]');
if (scanner) {
    const video = scanner.querySelector('video');
    const camera = scanner.querySelector('[data-camera]');
    const result = scanner.querySelector('[data-result]');
    const canvas = document.createElement('canvas');
    const ctx = canvas.getContext('2d', { willReadFrequently: true });
    let stream;
    let timer;
    let busy = false;
    let lastCode;
    let lastSeen = 0;

    function message(text, error = false) {
        result.hidden = false;
        result.textContent = text;
        result.classList.toggle('error', error);
    }

    function decode(source, width, height, limit) {
        const scale = Math.min(1, limit / Math.max(width, height));
        canvas.width = Math.max(1, Math.round(width * scale));
        canvas.height = Math.max(1, Math.round(height * scale));
        ctx.drawImage(source, 0, 0, canvas.width, canvas.height);
        const pixels = ctx.getImageData(0, 0, canvas.width, canvas.height);
        return window.jsQR(pixels.data, canvas.width, canvas.height, { inversionAttempts: 'dontInvert' })?.data;
    }

    async function submit(payload) {
        if (busy) return;
        if (!/^GYM-CHECKIN:1:[A-HJ-NP-Z2-9]{12}$/.test(payload)) {
            message('Use a member check-in QR code from the gym.', true);
            return;
        }

        busy = true;
        try {
            const response = await fetch(scanner.dataset.url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': scanner.querySelector('input[name=_token]').value },
                body: JSON.stringify({ qr_payload: payload }),
            });
            if (response.status === 429) {
                message('Too many attempts. Wait a moment and try again.', true);
            } else if (response.ok || response.status === 422) {
                const data = await response.json();
                message(data.message, !data.ok);
            } else {
                message('Couldn’t check in. Reload the page and try again.', true);
            }
        } catch {
            message('Connection interrupted. Try again.', true);
        } finally {
            busy = false;
        }
    }

    function stop() {
        clearTimeout(timer);
        stream?.getTracks().forEach(track => track.stop());
        stream = null;
        video.srcObject = null;
        video.hidden = true;
        camera.textContent = 'Start camera';
        lastCode = null;
    }

    function tick() {
        if (!stream) return;
        if (!busy && video.videoWidth && video.readyState >= 2) {
            const code = decode(video, video.videoWidth, video.videoHeight, 720);
            const time = Date.now();
            if (code) {
                lastSeen = time;
                if (code !== lastCode) {
                    lastCode = code;
                    void submit(code);
                }
            } else if (time - lastSeen > 1000) {
                lastCode = null;
            }
        }
        timer = setTimeout(tick, 180);
    }

    camera.addEventListener('click', async () => {
        if (stream) { stop(); return; }
        if (!navigator.mediaDevices?.getUserMedia) {
            message('Camera access requires HTTPS. Choose a QR image or enter the member ID.', true);
            return;
        }
        camera.disabled = true;
        try {
            const requested = await navigator.mediaDevices.getUserMedia({ video: { facingMode: { ideal: 'environment' } }, audio: false });
            if (document.hidden) {
                requested.getTracks().forEach(track => track.stop());
                return;
            }
            stream = requested;
            video.srcObject = stream;
            video.hidden = false;
            await video.play();
            if (stream === requested) {
                camera.textContent = 'Stop camera';
                tick();
            }
        } catch {
            stop();
            message('The camera couldn’t start. Check camera permission or choose a saved QR image.', true);
        } finally {
            camera.disabled = false;
        }
    });

    scanner.querySelector('input[type=file]').addEventListener('change', async event => {
        const file = event.target.files[0];
        event.target.value = '';
        if (!file) return;
        if (file.size > 10 * 1024 * 1024) { message('Choose a QR image smaller than 10 MB.', true); return; }
        stop();
        let image;
        try {
            image = await createImageBitmap(file);
            const code = decode(image, image.width, image.height, 1400);
            if (code) await submit(code);
            else message('No QR code found. Try a clearer image.', true);
        } catch {
            message('Couldn’t open that image.', true);
        } finally {
            image?.close();
        }
    });

    window.addEventListener('pagehide', stop);
    document.addEventListener('visibilitychange', () => { if (document.hidden) stop(); });
}
