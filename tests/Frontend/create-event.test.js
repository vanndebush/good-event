import assert from 'node:assert/strict';
import test from 'node:test';
import { initCreateEvent } from '../../resources/js/create-event.js';

test('event creation permits one submission and resets when returning to the page', () => {
    const previous = Object.getOwnPropertyDescriptor(globalThis, 'window');
    const window = new EventTarget();
    Object.defineProperty(globalThis, 'window', { configurable: true, value: window });
    try {
        const form = new EventTarget();
        const button = {
            disabled: false, textContent: 'Create Event', attributes: {},
            setAttribute(name, value) { this.attributes[name] = value; },
            removeAttribute(name) { delete this.attributes[name]; },
        };
        form.querySelector = () => button;
        initCreateEvent(form);

        assert.equal(form.dispatchEvent(new Event('submit', { cancelable: true })), true);
        assert.equal(button.disabled, true);
        assert.equal(button.attributes['aria-busy'], 'true');
        assert.equal(form.dispatchEvent(new Event('submit', { cancelable: true })), false);
        window.dispatchEvent(new Event('pageshow'));
        assert.equal(button.disabled, false);
        assert.equal(button.attributes['aria-busy'], undefined);
        assert.equal(form.dispatchEvent(new Event('submit', { cancelable: true })), true);
    } finally {
        if (previous) {
            Object.defineProperty(globalThis, 'window', previous);
        } else {
            delete globalThis.window;
        }
    }
});
