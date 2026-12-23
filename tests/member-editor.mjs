import assert from 'node:assert/strict';

const listeners = new Map();
const status = { textContent: '' };
const dialog = { querySelector: () => status };
const filters = { addEventListener() {} };
const board = { addEventListener() {} };
class Element {
    constructor() {
        this.children = [];
        this.style = { setProperty() {} };
    }
    append(...children) { this.children.push(...children); }
    replaceChildren(...children) { this.children = children; }
    setAttribute() {}
}
const statisticsElements = {
    '[data-statistics-status]': new Element(),
    '[data-statistics-content]': new Element(),
    '[data-statistics-member]': new Element(),
    '[data-statistics-bars]': new Element(),
    '[data-statistics-pie]': new Element(),
    '[data-statistics-rows]': new Element(),
};
const statisticsDialog = {
    id: 'modal-board-statistics',
    dataset: { statisticsModule: new URL('../public/js/core/board-statistics.js?v=test', import.meta.url).href },
    open: false,
    showModal() { this.open = true; },
    querySelector(selector) { return statisticsElements[selector]; },
};
const statisticsData = { textContent: JSON.stringify({
    members: [{ id: 1, name: 'Amel' }],
    columns: [{ title: 'À faire', cards: [{ assignees: [{ id: 1 }] }] }],
}) };
let clickStatistics;
globalThis.location = { href: 'https://example.invalid/kanban/view/member-token', hash: '' };
globalThis.document = {
    addEventListener(name, callback) {
        if (!listeners.has(name)) listeners.set(name, []);
        listeners.get(name).push(callback);
    },
    querySelectorAll: () => [],
    querySelector(selector) {
        if (selector === '[data-member-filters]') return filters;
        if (selector === '[data-member-board]') return board;
        if (selector === '[data-member-statistics]') return { addEventListener(_, handler) { clickStatistics = handler; } };
        return null;
    },
    getElementById(id) {
        if (id === 'modal-board-statistics') return statisticsDialog;
        if (id === 'member-statistics-data') return statisticsData;
        return null;
    },
    createElement() { return new Element(); },
    createTextNode(text) { return { textContent: text }; },
    body: { style: {} },
};
globalThis.FormData = class {
    get(name) { return name === 'action' ? 'comment' : null; }
};
const requests = [];
globalThis.fetch = async (url, options) => {
    requests.push({ url, options });
    return { ok: false, status: 422 };
};

await import('../public/js/member-editor.js');
const form = {
    action: { value: 'comment' },
    closest: () => dialog,
    getAttribute: () => null,
};
const submit = listeners.get('submit')[0];
submit({ target: form, submitter: null, preventDefault() {} });
await new Promise((resolve) => setImmediate(resolve));
assert.equal(requests[0].url, location.href);
assert.equal(requests[0].options.method, 'POST');
assert.equal(status.textContent, 'Enregistrement impossible (HTTP 422).');

form.getAttribute = () => '/kanban/view/explicit';
submit({ target: form, submitter: null, preventDefault() {} });
await new Promise((resolve) => setImmediate(resolve));
assert.equal(requests[1].url, '/kanban/view/explicit');
await clickStatistics();
assert.equal(statisticsElements['[data-statistics-member]'].disabled, false);
assert.equal(statisticsElements['[data-statistics-member]'].children[1].textContent, 'Amel');
assert.equal(statisticsElements['[data-statistics-status]'].textContent, '1 carte(s) non archivée(s).');
statisticsDialog.dataset.statisticsModule = new URL('./missing-statistics.js', import.meta.url).href;
await clickStatistics();
assert.match(statisticsElements['[data-statistics-status]'].textContent, /^Statistiques indisponibles :/);
console.log('Tests d’envoi membre réussis.');
