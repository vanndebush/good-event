import QRCode from 'qrcode';

export function initTicketQr(root) {
    const image = root.querySelector('[data-qr-image]');
    const countdown = root.querySelector('[data-qr-countdown]');
    const status = root.querySelector('[data-qr-status]');
    const retry = root.querySelector('[data-qr-retry]');
    const tokenPanel = root.querySelector('[data-qr-token-panel]');
    const tokenField = root.querySelector('[data-qr-token]');
    const copyButton = root.querySelector('[data-qr-copy]');
    let expiresAt = 0;
    let interval;
    let statusInterval;
    let statusRequest;
    let request;
    let attemptedRenewal = false;
    let blocked = false;

    function hideQr() {
        image.hidden = true;
        image.removeAttribute('src');
        if (tokenPanel) tokenPanel.hidden = true;
        if (tokenField) tokenField.value = '';
        countdown.textContent = '';
    }

    function updateCountdown() {
        const remaining = Math.max(0, expiresAt - performance.now());

        if (remaining === 0) {
            hideQr();
            if (!request && !blocked) {
                status.textContent = 'Your QR has expired. Try again to get a new QR.';
                retry.hidden = false;
            }
        } else {
            countdown.textContent = 'Refreshes in ' + Math.ceil(remaining / 1000) + 's';
        }

        if (remaining <= 2000 && !attemptedRenewal && !request && !blocked) {
            attemptedRenewal = true;
            loadQr();
        }
    }

    async function checkTicketStatus() {
        if (blocked || document.hidden || request || statusRequest) {
            return;
        }

        const controller = new AbortController();
        statusRequest = controller;
        try {
            const response = await fetch(root.dataset.tokenUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal,
            });
            if (controller !== statusRequest) {
                return;
            }
            if (response.status === 409 && !response.redirected) {
                const data = await response.json().catch(() => ({}));
                if (data.code === 'TICKET_USED') {
                    blocked = true;
                    clearInterval(interval);
                    clearInterval(statusInterval);
                    hideQr();
                    window.location.replace(root.dataset.ticketUrl);
                }
            }
        } catch {
            // A failed status check must not claim that admission succeeded.
        } finally {
            if (controller === statusRequest) {
                statusRequest = null;
            }
        }
    }

    async function loadQr() {
        if (request || blocked || document.hidden) {
            return;
        }

        const controller = new AbortController();
        request = controller;
        const startedAt = performance.now();
        const timeout = setTimeout(() => controller.abort(), 10000);
        retry.hidden = true;
        status.textContent = image.hidden ? 'Loading your QR…' : 'Refreshing your QR…';

        try {
            const response = await fetch(root.dataset.tokenUrl, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal,
            });
            const data = await response.json().catch(() => ({}));

            if (controller !== request) {
                return;
            }

            if ([401, 403, 409].includes(response.status) || response.redirected) {
                blocked = true;
                clearInterval(interval);
                hideQr();
                status.textContent = data.message || 'This QR is unavailable. Return to your tickets or log in again.';
                if (response.status === 409 && data.code === 'TICKET_USED' && !response.redirected) {
                    window.location.replace(root.dataset.ticketUrl);
                } else {
                    const rejected = root.querySelector('[data-qr-rejected]');
                    if (rejected) {
                        rejected.hidden = false;
                    }
                }
                return;
            }

            if (!response.ok || typeof data.qr_token !== 'string' || !data.qr_token
                || !Number.isFinite(data.expires_in) || data.expires_in <= 2) {
                throw new Error('QR unavailable');
            }

            const source = await QRCode.toDataURL(data.qr_token, { width: 320, margin: 4 });
            const deadline = startedAt + data.expires_in * 1000;

            if (controller !== request) {
                return;
            }
            if (performance.now() >= deadline) {
                throw new Error('QR expired during loading');
            }

            expiresAt = deadline;
            attemptedRenewal = false;
            image.src = source;
            image.hidden = false;
            if (tokenField) tokenField.value = data.qr_token;
            if (tokenPanel) tokenPanel.hidden = false;
            status.textContent = 'Show this QR to staff at the entrance.';
        } catch {
            if (controller !== request) {
                return;
            }
            if (expiresAt <= performance.now()) {
                hideQr();
            }
            status.textContent = 'Could not refresh your QR. Check your connection and try again.';
            retry.hidden = false;
        } finally {
            clearTimeout(timeout);
            if (controller === request) {
                request = null;
            }
        }
    }

    function stop() {
        clearInterval(interval);
        clearInterval(statusInterval);
        request?.abort();
        statusRequest?.abort();
        request = null;
        statusRequest = null;
        hideQr();
        expiresAt = 0;
    }

    function start() {
        stop();
        if (blocked || document.hidden) {
            return;
        }
        attemptedRenewal = true;
        interval = setInterval(updateCountdown, 250);
        statusInterval = setInterval(checkTicketStatus, 2000);
        loadQr();
    }

    retry.addEventListener('click', loadQr);
    copyButton?.addEventListener('click', async () => {
        if (!tokenField?.value || expiresAt <= performance.now()) return;
        try {
            await navigator.clipboard.writeText(tokenField.value);
            copyButton.textContent = 'Copied';
        } catch {
            tokenField.select();
            copyButton.textContent = 'Select and copy the token';
        }
    });
    window.addEventListener('pagehide', stop);
    window.addEventListener('pageshow', start);
    document.addEventListener('visibilitychange', () => {
        if (document.hidden) {
            stop();
        } else {
            start();
        }
    });
    start();
}
