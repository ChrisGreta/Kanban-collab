import assert from 'node:assert/strict';
import { initSidebar } from '../public/js/core/sidebar.js';

class Classes {
    values = new Set();
    contains(value) { return this.values.has(value); }
    toggle(value, force) {
        const enabled = force === undefined ? !this.values.has(value) : force;
        if (enabled) this.values.add(value);
        else this.values.delete(value);
        return enabled;
    }
}

const sidebar = { classList: new Classes(), contains: (target) => target === sidebar };
const handlers = {};
const trigger = {
    attributes: {},
    setAttribute(name, value) { this.attributes[name] = value; },
    addEventListener(name, callback) { this[name] = callback; },
    contains: (target) => target === trigger,
};
const body = { classList: new Classes() };
globalThis.document = {
    body,
    querySelector(selector) { return selector === '#sidebar' ? sidebar : trigger; },
    addEventListener(name, callback) { handlers[name] = callback; },
};
globalThis.window = {
    innerWidth: 1200,
    addEventListener(name, callback) { handlers[name] = callback; },
};
const storage = new Map();
globalThis.localStorage = {
    getItem: (key) => storage.get(key) ?? null,
    setItem: (key, value) => storage.set(key, value),
};

initSidebar();
assert.equal(trigger.attributes['aria-expanded'], 'true');
trigger.click();
assert.equal(body.classList.contains('sidebar-collapsed'), true);
assert.equal(trigger.attributes['aria-expanded'], 'false');
assert.equal(storage.get('kanban-sidebar-collapsed'), 'true');
window.innerWidth = 600;
handlers.resize();
assert.equal(trigger.attributes['aria-expanded'], 'false');
trigger.click();
assert.equal(sidebar.classList.contains('is-open'), true);
assert.equal(trigger.attributes['aria-expanded'], 'true');
handlers.keydown({ key: 'Escape' });
assert.equal(sidebar.classList.contains('is-open'), false);
window.innerWidth = 1200;
handlers.resize();
assert.equal(trigger.attributes['aria-expanded'], 'false');
trigger.click();
assert.equal(body.classList.contains('sidebar-collapsed'), false);
assert.equal(storage.get('kanban-sidebar-collapsed'), 'false');
console.log('Tests du menu latéral réussis.');
