import assert from 'node:assert/strict';
import { setImmediate } from 'node:timers/promises';
import test from 'node:test';
import { initTicketQr } from '../../resources/js/ticket-qr.js';

test('QR lifecycle handles renewal, expiry, blocked access, and leaving the page', async () => {
    const original = Object.fromEntries(
        ['window', 'document', 'fetch', 'performance', 'setInterval', 'clearInterval']
            .map((key) => [key, Object.getOwnPropertyDescriptor(globalThis, key)]),
    );
    let now = 0;
    let tick;
    let requestCount = 0;
    let respond;
    const nodes = Object.fromEntries(['image', 'countdown', 'status', 'retry'].map((name) => {
        const element = new EventTarget();
        element.hidden = name === 'image' || name === 'retry';
        element.textContent = '';
        element.removeAttribute = (attribute) => delete element[attribute];
        return [name, element];
    }));
    const document = new EventTarget();
    document.hidden = false;
    const window = new EventTarget();

    Object.defineProperties(globalThis, {
        window: { configurable: true, value: window },
        document: { configurable: true, value: document },
        performance: { configurable: true, value: { now: () => now } },
        setInterval: { configurable: true, value: (callback) => { tick = callback; return 1; } },
        clearInterval: { configurable: true, value: () => {} },
        fetch: {
            configurable: true,
            value: async (...args) => { requestCount++; return respond(...args); },
        },
    });

    async function settle() {
        for (let attempt = 0; attempt < 100; attempt++) {
            if (!nodes.status.textContent.includes('Loading') && !nodes.status.textContent.includes('Refreshing')) {
                return;
            }
            await setImmediate();
        }
        assert.fail('QR operation did not complete');
    }

    function tokenResponse(token) {
        return { ok: true, status: 200, json: async () => ({ qr_token: token, expires_in: 30 }) };
    }

    try {
        respond = (url, options) => {
            assert.equal(url, '/qr-token');
            assert.equal(options.cache, 'no-store');
            return tokenResponse('demo-entry-one');
        };
        initTicketQr({
            dataset: { tokenUrl: '/qr-token' },
            querySelector: (selector) => nodes[selector.slice(9, -1)],
        });
        await settle();
        assert.equal(nodes.image.hidden, false);
        const firstImage = nodes.image.src;
        assert.match(firstImage, /^data:image\/png;base64,/);

        now = 28000;
        respond = () => tokenResponse('demo-entry-two');
        tick();
        await settle();
        assert.notEqual(nodes.image.src, firstImage);
        assert.equal(requestCount, 2);

        now = 56000;
        respond = () => { throw new Error('Offline'); };
        tick();
        await settle();
        assert.equal(nodes.image.hidden, false);
        now = 58001;
        tick();
        assert.equal(nodes.image.hidden, true);
        assert.equal(nodes.image.src, undefined);
        assert.equal(nodes.retry.hidden, false);

        respond = () => tokenResponse('demo-entry-three');
        nodes.retry.dispatchEvent(new Event('click'));
        await settle();
        assert.equal(nodes.image.hidden, false);
        document.hidden = true;
        document.dispatchEvent(new Event('visibilitychange'));
        assert.equal(nodes.image.hidden, true);
        document.hidden = false;
        respond = () => ({ ok: false, status: 409, json: async () => ({ message: 'This ticket has already been used.' }) });
        document.dispatchEvent(new Event('visibilitychange'));
        await settle();
        assert.equal(nodes.image.hidden, true);
        assert.equal(nodes.status.textContent, 'This ticket has already been used.');
        assert.equal(nodes.retry.hidden, true);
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
