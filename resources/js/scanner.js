import jsQR from 'jsqr';

export function initScanner(root) {
    const find = (selector) => root.querySelector(selector);
    const video = find('[data-camera]');
    const cameraStatus = find('[data-camera-status]');
    const startButton = find('[data-start-camera]');
    const stopButton = find('[data-stop-camera]');
    const validateButton = find('[data-validate]');
    const againButton = find('[data-scan-again]');
    const tokenInput = find('[data-token]');
    const result = find('[data-result]');
    const title = find('[data-result-title]');
    const message = find('[data-result-message]');
    const help = find('[data-result-help]');
    const info = find('[data-ticket-info]');
    const scanInput = find('[data-scan-input]');
    const resultIcon = find('[data-result-icon]');
    const resultCheck = find('[data-result-check]');
    const resultCross = find('[data-result-cross]');
    const resultPanel = result.closest('section');
    const canvas = document.createElement('canvas');
    const context = canvas.getContext('2d', { willReadFrequently: true });
    let phase = 'idle';
    let cameraVersion = 0;
    let stream;
    let frame;
    let request;

    function stopCamera() {
        cameraVersion++;
        cancelAnimationFrame(frame);
        stream?.getTracks().forEach((track) => track.stop());
        stream = null;
        video.srcObject = null;
        video.hidden = true;
        stopButton.hidden = true;
        startButton.disabled = phase !== 'idle';
    }

    function showResult(heading, detail, valid = false) {
        scanInput.hidden = true;
        resultPanel.hidden = false;
        resultIcon.hidden = false;
        resultIcon.className = `mx-auto mb-3 flex h-14 w-14 items-center justify-center rounded-full text-white ${valid ? 'bg-success' : 'bg-danger'}`;
        resultCheck.hidden = !valid;
        resultCross.hidden = valid;
        title.textContent = heading;
        message.textContent = detail;
        help.hidden = valid;
        help.textContent = valid ? '' : 'Check the ticket and ask the holder to show a fresh QR, then scan again.';
        result.className = valid
            ? 'flex w-full flex-col items-center rounded-xl border border-success bg-success-surface p-4 text-center text-success'
            : 'flex w-full flex-col items-center rounded-xl border border-danger bg-danger-surface p-4 text-center text-danger';
    }

    async function validate(token) {
        if (phase !== 'idle') {
            return;
        }
        phase = 'processing';
        stopCamera();
        cameraStatus.textContent = 'Camera stopped.';
        validateButton.disabled = true;
        validateButton.setAttribute('aria-busy', 'true');
        tokenInput.disabled = true;
        info.hidden = true;
        scanInput.hidden = true;
        resultPanel.hidden = false;
        title.textContent = 'Processing…';
        message.textContent = 'Checking this ticket with the server.';
        const controller = new AbortController();
        request = controller;
        const timeout = setTimeout(() => controller.abort(), 15000);

        try {
            const response = await fetch(root.dataset.scanUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                },
                body: JSON.stringify({ qr_token: token }),
                signal: controller.signal,
            });
            const data = await response.json().catch(() => ({}));
            if (controller !== request) {
                return;
            }
            if (!response.ok || response.redirected || typeof data.valid !== 'boolean') {
                const explanation = response.status === 422
                    ? data.errors?.qr_token?.[0]
                    : data.message;
                showResult('Validation unavailable', explanation || 'Return to login or try scanning again.');
            } else {
                const fallback = data.valid
                    ? 'Admission granted.'
                    : 'The ticket was not accepted. Check its status before trying again.';
                showResult(data.valid ? 'Ticket valid' : 'Ticket rejected', data.message || fallback, data.valid === true);
                if (['ALREADY_USED', 'DATA_TAMPERED', 'INVALID_SIGNATURE', 'WRONG_EVENT'].includes(data.code)) {
                    help.textContent = 'Do not admit this holder. Contact the organizer if there is a dispute.';
                }
                if (data.ticket) {
                    find('[data-event-title]').textContent = data.ticket.event_title || '';
                    find('[data-ticket-id]').textContent = data.ticket.id || '';
                    find('[data-owner-name]').textContent = data.ticket.owner_name || '';
                    info.hidden = false;
                }
            }
        } catch {
            if (controller !== request) {
                return;
            }
            showResult('Could not confirm admission', 'The connection failed or timed out. Check your connection and scan again. The server may have already processed this ticket.');
        } finally {
            clearTimeout(timeout);
            validateButton.removeAttribute('aria-busy');
            if (controller === request) {
                request = null;
                phase = 'result';
                againButton.hidden = false;
            }
        }
    }

    function readFrame(version) {
        if (version !== cameraVersion || phase !== 'idle') {
            return;
        }
        if (video.readyState >= 2 && video.videoWidth && video.videoHeight) {
            try {
                canvas.width = Math.min(video.videoWidth, 960);
                canvas.height = Math.round(video.videoHeight * canvas.width / video.videoWidth);
                context.drawImage(video, 0, 0, canvas.width, canvas.height);
                const pixels = context.getImageData(0, 0, canvas.width, canvas.height);
                const code = jsQR(pixels.data, pixels.width, pixels.height);
                if (code?.data) {
                    validate(code.data);
                    return;
                }
            } catch {
                stopCamera();
                cameraStatus.textContent = 'Camera image could not be read. Enter the QR token manually.';
                return;
            }
        }
        frame = requestAnimationFrame(() => readFrame(version));
    }

    async function startCamera() {
        if (phase !== 'idle' || startButton.disabled) {
            return;
        }
        if (!navigator.mediaDevices?.getUserMedia || !context) {
            cameraStatus.textContent = 'Camera is unavailable. Use HTTPS or localhost, or enter the token manually.';
            return;
        }
        startButton.disabled = true;
        stopButton.hidden = false;
        const version = ++cameraVersion;
        cameraStatus.textContent = 'Waiting for camera permission…';
        try {
            const camera = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' } },
                audio: false,
            });
            if (version !== cameraVersion) {
                camera.getTracks().forEach((track) => track.stop());
                return;
            }
            stream = camera;
            video.srcObject = camera;
            video.hidden = false;
            await video.play();
            if (version !== cameraVersion) {
                return;
            }
            cameraStatus.textContent = 'Point the camera at the holder’s QR.';
            readFrame(version);
        } catch (error) {
            if (version !== cameraVersion) {
                return;
            }
            stopCamera();
            cameraStatus.textContent = error.name === 'NotAllowedError'
                ? 'Camera permission was denied. Allow access or enter the token manually.'
                : 'Camera could not be started. Enter the token manually.';
        }
    }

    find('[data-scan-form]').addEventListener('submit', (event) => {
        event.preventDefault();
        validate(tokenInput.value.trim());
    });
    startButton.addEventListener('click', startCamera);
    stopButton.addEventListener('click', () => {
        stopCamera();
        cameraStatus.textContent = 'Camera stopped. You can enter a token manually.';
    });
    againButton.addEventListener('click', () => {
        scanInput.hidden = false;
        resultPanel.hidden = true;
        resultIcon.hidden = true;
        resultCheck.hidden = true;
        resultCross.hidden = true;
        phase = 'idle';
        againButton.hidden = true;
        validateButton.disabled = false;
        tokenInput.disabled = false;
        tokenInput.value = '';
        info.hidden = true;
        result.className = 'flex w-full flex-col items-center rounded-xl border border-line bg-cream p-4 text-center';
        title.textContent = 'Waiting for scan';
        message.textContent = 'Start the camera or enter another token.';
        startButton.disabled = false;
        startButton.focus();
    });
    window.addEventListener('pagehide', () => {
        stopCamera();
        request?.abort();
        request = null;
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && phase === 'processing') {
            phase = 'result';
            showResult('Scan interrupted', 'Check the ticket status before scanning again.');
            againButton.hidden = false;
        }
    });
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stopCamera();
            cameraStatus.textContent = 'Camera stopped. Start it again when ready.';
        }
    });
}
