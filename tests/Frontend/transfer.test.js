import assert from 'node:assert/strict';
import { setImmediate } from 'node:timers/promises';
import test from 'node:test';
import { initTransfer } from '../../resources/js/transfer.js';

test('transfer preserves a leading-zero code, displays validation, and sends only one request', async () => {
    const keys = ['window', 'fetch', 'performance', 'setInterval', 'clearInterval'];
    const original = Object.fromEntries(keys.map((key) => [key, Object.getOwnPropertyDescriptor(globalThis, key)]));
    const selectors = ['transfer-form', 'start-transfer', 'transfer-message', 'recipient-error',
        'transfer-pending', 'transfer-code', 'transfer-countdown', 'cancel-transfer'];
    const nodes = Object.fromEntries(selectors.map((key) => [key, Object.assign(new EventTarget(), {
        hidden: false, disabled: false, textContent: '', attributes: {},
        setAttribute(name, value) { this.attributes[name] = value; },
        removeAttribute(name) { delete this.attributes[name]; },
    })]));
    const input = { value: ' holder@example.test ', removeAttribute() {}, setAttribute() {}, focus() {} };
    const form = nodes['transfer-form'];
    form.action = '/holder/tickets/demo/transfers';
    form.querySelector = (selector) => selector.includes('_token') ? { value: 'test-csrf' } : input;
    nodes['cancel-transfer'].dataset = { actionTemplate: '/holder/transfers/__transfer__/cancel' };
    let now = 0;
    let tick;
    let calls = 0;
    let respond;
    let release;
    const window = new EventTarget();
    const globals = {
        window,
        performance: { now: () => now },
        setInterval: (callback) => { tick = callback; return 1; },
        clearInterval() {},
        fetch: async (url, options) => {
            calls++;
            assert.equal(url, form.action);
            assert.equal(options.headers['X-CSRF-TOKEN'], 'test-csrf');
            assert.equal(JSON.parse(options.body).recipient_email, 'holder@example.test');
            await new Promise((resolve) => { release = resolve; });
            return respond;
        },
    };
    for (const [key, value] of Object.entries(globals)) {
        Object.defineProperty(globalThis, key, { configurable: true, value });
    }
    async function settle() {
        for (let i = 0; i < 5; i++) {
            await setImmediate();
        }
    }
    try {
        initTransfer({ querySelector: (selector) => nodes[selector.slice(6, -1)] });
        respond = { status: 422, json: async () => ({ errors: { recipient_email: ['This holder cannot receive the ticket.'] } }) };
        form.dispatchEvent(new Event('submit'));
        release();
        await settle();
        assert.equal(nodes['recipient-error'].textContent, 'This holder cannot receive the ticket.');
        assert.equal(nodes['start-transfer'].disabled, false);
        assert.equal(form.hidden, false);

        respond = { status: 201, json: async () => ({
            transfer_id: 'demo-transfer', transfer_code: '042917', expires_in: 300,
        }) };
        form.dispatchEvent(new Event('submit'));
        form.dispatchEvent(new Event('submit'));
        assert.equal(calls, 2);
        release();
        await settle();
        assert.equal(nodes['transfer-code'].textContent, '042917');
        assert.equal(nodes['cancel-transfer'].action, '/holder/transfers/demo-transfer/cancel');
        assert.equal(form.hidden, true);
        assert.equal(nodes['transfer-pending'].hidden, false);
        now = 300001;
        tick();
        assert.equal(nodes['transfer-code'].textContent, '');
        assert.equal(nodes['transfer-code'].hidden, true);
        window.dispatchEvent(new Event('pagehide'));
    } finally {
        for (const [key, descriptor] of Object.entries(original)) {
            if (descriptor) {
                Object.defineProperty(globalThis, key, descriptor);
            } else {
                delete globalThis[key];
            }
        }
    }
});
