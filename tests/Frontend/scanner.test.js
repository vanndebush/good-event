import assert from 'node:assert/strict';
import { setImmediate } from 'node:timers/promises';
import test from 'node:test';
import QRCode from 'qrcode';
import jsQR from 'jsqr';
import { initScanner } from '../../resources/js/scanner.js';

test('the holder QR encoder produces an image the staff decoder can read', () => {
    const token = 'fictional-ticket-token-for-frontend-interoperability';
    const modules = QRCode.create(token).modules;
    const scale = 6;
    const size = (modules.size + 8) * scale;
    const pixels = new Uint8ClampedArray(size * size * 4).fill(255);
    for (let y = 0; y < size; y++) {
        for (let x = 0; x < size; x++) {
            const row = Math.floor(y / scale) - 4;
            const column = Math.floor(x / scale) - 4;
            if (row >= 0 && column >= 0 && row < modules.size && column < modules.size && modules.get(row, column)) {
                const offset = (y * size + x) * 4;
                pixels.fill(0, offset, offset + 3);
            }
        }
    }
    assert.equal(jsQR(pixels, size, size).data, token);
});

test('scanner uses server results, prevents duplicate submissions, and releases the camera', async () => {
    const keys = ['document', 'window', 'navigator', 'fetch', 'requestAnimationFrame', 'cancelAnimationFrame'];
    const original = Object.fromEntries(keys.map((key) => [key, Object.getOwnPropertyDescriptor(globalThis, key)]));
    const names = ['camera', 'camera-status', 'start-camera', 'stop-camera', 'validate', 'scan-again', 'token',
        'result', 'result-title', 'result-message', 'result-help', 'result-icon', 'result-check', 'result-cross', 'scan-input', 'scan-layout',
        'ticket-info', 'event-title', 'ticket-id', 'owner-name', 'scan-form'];
    const nodes = Object.fromEntries(names.map((name) => {
        const element = new EventTarget();
        Object.assign(element, {
            disabled: false, hidden: false, textContent: '', value: '', attributes: {}, focus() {},
            setAttribute(name, value) { this.attributes[name] = value; },
            removeAttribute(name) { delete this.attributes[name]; },
        });
        return [name, element];
    }));
    const window = new EventTarget();
    window.location = { hash: '' };
    nodes.result.closest = () => ({ classList: { add() {}, remove() {} } });
    const document = new EventTarget();
    document.createElement = () => ({ getContext: () => ({}) });
    document.querySelector = () => ({ content: 'test-csrf' });
    let calls = 0;
    let response;
    let finish;
    let stopped = false;
    let allowCamera = false;
    nodes.camera.play = async () => {};
    const globals = {
        window, document,
        navigator: { mediaDevices: { getUserMedia: async () => {
            if (!allowCamera) {
                throw Object.assign(new Error('Denied'), { name: 'NotAllowedError' });
            }
            return { getTracks: () => [{ stop: () => { stopped = true; } }] };
        } } },
        fetch: async (url, options) => {
            calls++;
            assert.equal(url, '/staff/scan');
            assert.equal(options.headers['X-CSRF-TOKEN'], 'test-csrf');
            assert.equal(JSON.parse(options.body).qr_token, 'demo-token');
            await new Promise((resolve) => { finish = resolve; });
            if (response instanceof Error) {
                throw response;
            }
            return response;
        },
        requestAnimationFrame: () => 1,
        cancelAnimationFrame() {},
    };
    for (const [key, value] of Object.entries(globals)) {
        Object.defineProperty(globalThis, key, { configurable: true, value });
    }
    async function settle() {
        for (let attempt = 0; attempt < 10; attempt++) {
            await setImmediate();
        }
    }
    try {
        initScanner({ dataset: { scanUrl: '/staff/scan' }, querySelector: (selector) => nodes[selector.slice(6, -1)] });
        nodes['start-camera'].dispatchEvent(new Event('click'));
        await settle();
        assert.match(nodes['camera-status'].textContent, /permission was denied/);
        assert.equal(nodes.validate.disabled, false);
        allowCamera = true;
        nodes['start-camera'].dispatchEvent(new Event('click'));
        await settle();
        assert.equal(nodes.camera.hidden, false);

        nodes.token.value = 'demo-token';
        for (const outcome of [true, false]) {
            response = { ok: true, status: 200, json: async () => ({
                valid: outcome, code: outcome ? 'VALID' : 'ALREADY_USED', message: 'Server result', ticket: null,
            }) };
            nodes['scan-form'].dispatchEvent(new Event('submit'));
            const count = calls;
            nodes['scan-form'].dispatchEvent(new Event('submit'));
            assert.equal(calls, count);
            assert.equal(stopped, true);
            finish();
            await settle();
            assert.equal(nodes['result-title'].textContent, outcome ? 'Ticket valid' : 'Ticket rejected');
            assert.equal(nodes['result-help'].hidden, outcome);
            assert.equal(nodes.result.className.includes('bg-success-surface'), outcome);
            assert.equal(nodes['result-check'].hidden, !outcome);
            assert.equal(nodes['result-cross'].hidden, outcome);
            assert.equal(nodes['scan-input'].hidden, true);
            nodes['scan-again'].dispatchEvent(new Event('click'));
            nodes.token.value = 'demo-token';
        }

        nodes['scan-form'].dispatchEvent(new Event('submit'));
        response = { ok: false, status: 500, json: async () => ({}) };
        finish();
        await settle();
        assert.equal(nodes.result.className.includes('bg-success-surface'), false);
        assert.equal(nodes['result-title'].textContent, 'Validation unavailable');

        nodes['scan-again'].dispatchEvent(new Event('click'));
        nodes.token.value = 'demo-token';
        nodes['scan-form'].dispatchEvent(new Event('submit'));
        response = new Error('Offline');
        finish();
        await settle();
        assert.equal(nodes.result.className.includes('bg-success-surface'), false);
        assert.equal(nodes['result-title'].textContent, 'Could not confirm admission');
    } finally {
        window.dispatchEvent(new Event('pagehide'));
        for (const [key, descriptor] of Object.entries(original)) {
            if (descriptor) {
                Object.defineProperty(globalThis, key, descriptor);
            } else {
                delete globalThis[key];
            }
        }
    }
});
