export function initTransfer(root) {
    const find = (selector) => root.querySelector(selector);
    const form = find('[data-transfer-form]');
    const input = form.querySelector('[name="recipient_email"]');
    const button = find('[data-start-transfer]');
    const message = find('[data-transfer-message]');
    const error = find('[data-recipient-error]');
    const pending = find('[data-transfer-pending]');
    const code = find('[data-transfer-code]');
    const countdown = find('[data-transfer-countdown]');
    const cancel = find('[data-cancel-transfer]');
    let submitted = false;
    let request;
    let interval;
    let statusTimer;

    const results = {
        accepted: 'Transfer complete. The recipient now owns this ticket.',
        cancelled: 'This transfer was cancelled. The ticket is still yours.',
        expired: 'This transfer expired. The ticket is still yours.',
    };

    async function watchStatus(url) {
        let status;
        try {
            const response = await fetch(url, {
                headers: { Accept: 'application/json' },
                credentials: 'same-origin',
                cache: 'no-store',
            });
            status = response.ok ? (await response.json()).status : undefined;
        } catch {
            // Keep waiting: a failed check does not mean the transfer finished.
        }
        if (results[status]) {
            clearInterval(interval);
            code.textContent = '';
            pending.hidden = true;
            message.textContent = results[status];
            return;
        }
        statusTimer = setTimeout(() => watchStatus(url), 3000);
    }

    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        if (submitted) {
            return;
        }
        submitted = true;
        button.disabled = true;
        button.setAttribute('aria-busy', 'true');
        error.hidden = true;
        input.removeAttribute('aria-invalid');
        message.textContent = 'Starting transfer…';
        const startedAt = performance.now();
        const controller = new AbortController();
        request = controller;
        const timeout = setTimeout(() => controller.abort(), 15000);

        try {
            const response = await fetch(form.action, {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': form.querySelector('[name="_token"]').value,
                },
                body: JSON.stringify({ recipient_email: input.value.trim() }),
                signal: controller.signal,
            });
            const data = await response.json().catch(() => ({}));
            if (request !== controller) {
                return;
            }
            if (response.status === 422 && !response.redirected) {
                error.textContent = data.errors?.recipient_email?.[0] || data.message || 'The transfer could not be started.';
                error.hidden = false;
                input.setAttribute('aria-invalid', 'true');
                input.focus();
                message.textContent = '';
                submitted = false;
                button.disabled = false;
                button.removeAttribute('aria-busy');
                return;
            }
            if (response.status !== 201 || response.redirected || typeof data.transfer_id !== 'string'
                || !/^[0-9]{6}$/.test(data.transfer_code) || typeof data.transfer_code !== 'string'
                || !Number.isFinite(data.expires_in) || data.expires_in <= 0) {
                throw new Error('Transfer result unavailable');
            }
            form.hidden = true;
            cancel.action = cancel.dataset.actionTemplate.replace('__transfer__', encodeURIComponent(data.transfer_id));
            pending.hidden = false;
            message.textContent = 'Transfer pending. The recipient must enter the code to accept.';
            const deadline = startedAt + data.expires_in * 1000;
            code.textContent = data.transfer_code;

            function updateCountdown() {
                const seconds = Math.max(0, Math.ceil((deadline - performance.now()) / 1000));
                countdown.textContent = 'Time remaining: ' + Math.floor(seconds / 60) + ':' + String(seconds % 60).padStart(2, '0');
                if (seconds === 0) {
                    clearInterval(interval);
                    code.textContent = '';
                    code.hidden = true;
                    message.textContent = 'The time has elapsed. Check the ticket status to confirm the transfer result.';
                }
            }
            updateCountdown();
            interval = setInterval(updateCountdown, 1000);

            if (pending.dataset?.statusTemplate) {
                const fill = (template) => template.replace('__transfer__', encodeURIComponent(data.transfer_id));
                find('[data-transfer-status-link]').href = fill(pending.dataset.detailTemplate);
                statusTimer = setTimeout(() => watchStatus(fill(pending.dataset.statusTemplate)), 3000);
            }
        } catch {
            if (request !== controller) {
                return;
            }
            form.hidden = true;
            message.textContent = 'Could not confirm the transfer result. Check ticket status before starting another transfer. If the transfer is pending and the code is lost, cancel it from the ticket page.';
        } finally {
            clearTimeout(timeout);
            button.removeAttribute('aria-busy');
            if (request === controller) {
                request = null;
            }
        }
    });

    window.addEventListener('pagehide', () => {
        request?.abort();
        request = null;
        clearInterval(interval);
        clearTimeout(statusTimer);
        code.textContent = '';
        code.hidden = true;
    });
    window.addEventListener('pageshow', (event) => {
        if (event.persisted && submitted) {
            pending.hidden = true;
            form.hidden = true;
            message.textContent = 'Check ticket status to continue. If the code is lost, cancel the pending transfer from the ticket page.';
        }
    });
}
