import assert from 'node:assert/strict';
import { setImmediate, setTimeout as wait } from 'node:timers/promises';
import test from 'node:test';
import { initTicketQr } from '../../resources/js/ticket-qr.js';

test('holder navigates after a confirmed scan on the next two-second status check', async () => {
    const keys = ['window', 'document', 'fetch', 'performance', 'setInterval', 'clearInterval'];
    const original = Object.fromEntries(keys.map((key) => [key, Object.getOwnPropertyDescriptor(globalThis, key)]));
    const timers = [];
    const navigations = [];
    const nodes = Object.fromEntries(['image', 'countdown', 'status', 'retry', 'rejected'].map((name) => {
        const node = new EventTarget();
        node.hidden = name !== 'status' && name !== 'countdown';
        node.textContent = '';
        node.removeAttribute = (attribute) => delete node[attribute];
        return [name, node];
    }));
    const window = new EventTarget();
    window.location = { replace: (url) => navigations.push(url) };
    const document = new EventTarget();
    document.hidden = false;
    let responses = 0;

    try {
        Object.defineProperties(globalThis, {
            window: { configurable: true, value: window },
            document: { configurable: true, value: document },
            performance: { configurable: true, value: { now: () => 0 } },
            setInterval: { configurable: true, value: (callback, milliseconds) => { timers.push({ callback, milliseconds }); return timers.length; } },
            clearInterval: { configurable: true, value: () => {} },
            fetch: { configurable: true, value: async () => ++responses === 1
                ? { ok: true, status: 200, json: async () => ({ qr_token: 'demo-entry-one', expires_in: 30 }) }
                : { ok: false, status: 409, json: async () => ({ code: 'TICKET_USED' }) } },
        });
        initTicketQr({ dataset: { tokenUrl: '/qr-token', ticketUrl: '/tickets/42' }, querySelector: (selector) => nodes[selector.slice(9, -1)] });
        for (let attempt = 0; attempt < 100 && nodes.image.hidden; attempt++) {
            await wait(5);
        }
        assert.equal(nodes.image.hidden, false);
        const statusTimer = timers.find((timer) => timer.milliseconds === 2000);
        assert.ok(statusTimer);

        statusTimer.callback();
        for (let attempt = 0; attempt < 100 && navigations.length === 0; attempt++) {
            await setImmediate();
        }
        assert.deepEqual(navigations, ['/tickets/42']);
        assert.equal(nodes.image.hidden, true);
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

for (const rejection of [
    { status: 409, code: 'TICKET_USED', navigates: true },
    { status: 409, code: 'TRANSFER_PENDING', navigates: false },
    { status: 409, code: 'DATA_TAMPERED', navigates: false },
    { status: 409, navigates: false },
    { status: 403, code: 'TICKET_USED', navigates: false },
    { status: 409, code: 'TICKET_USED', redirected: true, navigates: false },
]) {
    test(`QR lifecycle navigates only for confirmed used tickets: ${JSON.stringify(rejection)}`, async () => {
        const original = Object.fromEntries(
            ['window', 'document', 'fetch', 'performance', 'setInterval', 'clearInterval']
                .map((key) => [key, Object.getOwnPropertyDescriptor(globalThis, key)]),
        );
        let now = 0;
        const ticks = [];
        let requestCount = 0;
        let respond;
        const nodes = Object.fromEntries(['image', 'countdown', 'status', 'retry', 'rejected'].map((name) => {
            const element = new EventTarget();
            element.hidden = name === 'image' || name === 'retry' || name === 'rejected';
            element.textContent = '';
            element.removeAttribute = (attribute) => delete element[attribute];
            return [name, element];
        }));
        const document = new EventTarget();
        document.hidden = false;
        const window = new EventTarget();
        const navigations = [];
        window.location = { replace: (url) => navigations.push(url) };

        Object.defineProperties(globalThis, {
            window: { configurable: true, value: window },
            document: { configurable: true, value: document },
            performance: { configurable: true, value: { now: () => now } },
            setInterval: { configurable: true, value: (callback) => { ticks.push(callback); return ticks.length; } },
            clearInterval: { configurable: true, value: () => {} },
            fetch: {
                configurable: true,
                value: async (...args) => { requestCount++; return respond(...args); },
            },
        });

        async function settle() {
            for (let attempt = 0; attempt < 10000; attempt++) {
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
                dataset: { tokenUrl: '/qr-token', ticketUrl: '/tickets/42' },
                querySelector: (selector) => nodes[selector.slice(9, -1)],
            });
            await settle();
            assert.equal(nodes.image.hidden, false);
            const firstImage = nodes.image.src;
            assert.match(firstImage, /^data:image\/png;base64,/);

            now = 28000;
            respond = () => tokenResponse('demo-entry-two');
            ticks[0]();
            await settle();
            assert.notEqual(nodes.image.src, firstImage);
            assert.equal(requestCount, 2);
            assert.deepEqual(navigations, []);

            now = 56000;
            respond = () => { throw new Error('Offline'); };
            ticks[0]();
            await settle();
            assert.equal(nodes.image.hidden, false);
            now = 58001;
            ticks[0]();
            assert.equal(nodes.image.hidden, true);
            assert.equal(nodes.image.src, undefined);
            assert.equal(nodes.retry.hidden, false);
            assert.deepEqual(navigations, []);

            respond = () => tokenResponse('demo-entry-three');
            nodes.retry.dispatchEvent(new Event('click'));
            await settle();
            assert.equal(nodes.image.hidden, false);
            document.hidden = true;
            document.dispatchEvent(new Event('visibilitychange'));
            assert.equal(nodes.image.hidden, true);
            document.hidden = false;
            respond = () => ({
                ok: false,
                status: rejection.status,
                redirected: rejection.redirected,
                json: async () => ({ code: rejection.code, message: 'QR unavailable.' }),
            });
            document.dispatchEvent(new Event('visibilitychange'));
            await settle();
            assert.equal(nodes.image.hidden, true);
            assert.equal(nodes.status.textContent, 'QR unavailable.');
            assert.equal(nodes.retry.hidden, true);
            assert.deepEqual(navigations, rejection.navigates ? ['/tickets/42'] : []);
        assert.equal(nodes.rejected.hidden, rejection.navigates);
            const completedRequests = requestCount;
            nodes.retry.dispatchEvent(new Event('click'));
            window.dispatchEvent(new Event('pageshow'));
            ticks[0]();
            await setImmediate();
            assert.equal(requestCount, completedRequests);
            assert.equal(navigations.length, rejection.navigates ? 1 : 0);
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
}
