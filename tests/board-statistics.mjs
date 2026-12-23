import assert from 'node:assert/strict';

class Element {
    constructor() {
        this.children = [];
        this.style = { setProperty(key, value) { this[key] = value; } };
        this.hidden = false;
        this.textContent = '';
    }
    append(...children) { this.children.push(...children); }
    replaceChildren(...children) { this.children = children; }
    setAttribute(key, value) { this[key] = value; }
}
const status = new Element();
const content = new Element();
const bars = new Element();
const pie = new Element();
const rows = new Element();
const filter = new Element();
const elements = {
    '[data-statistics-status]': status,
    '[data-statistics-content]': content,
    '[data-statistics-bars]': bars,
    '[data-statistics-pie]': pie,
    '[data-statistics-rows]': rows,
    '[data-statistics-member]': filter,
};
const dialog = {
    id: 'modal-board-statistics',
    open: false,
    showModal() { this.open = true; },
    querySelector(selector) { return elements[selector]; },
};
globalThis.document = {
    addEventListener() {},
    getElementById() { return dialog; },
    createElement() { return new Element(); },
    createTextNode(text) { return { textContent: text }; },
    body: { style: {} },
};
const { summarizeColumns, summarizeForMember, showBoardStatistics } = await import('../public/js/core/board-statistics.js');

const summary = summarizeColumns([
    { title: 'À faire', color: '#123456', count: 2 },
    { title: 'Terminé', color: '#abcdef', count: 1 },
    { title: 'Vide', color: '', count: 0 },
]);
assert.equal(summary.total, 3);
assert.deepEqual(summary.items.map((item) => item.count), [2, 1, 0]);
assert.equal(summary.items[0].color, '#123456');
assert.equal(summary.items[2].color, '#0891b2');
assert.deepEqual(summarizeColumns([]), { items: [], total: 0 });
assert.throws(() => summarizeColumns([{ title: 'Invalide', count: -1 }]));
assert.throws(() => summarizeColumns([{ title: 'Invalide', count: 1.5 }]));
assert.throws(() => summarizeColumns(null));
const board = {
    members: [{ id: 1, name: 'Amel' }, { id: 2, name: 'Autre' }, { id: 3, name: 'Sans carte' }],
    columns: [
        { title: 'À faire', color: '#123456', cards: [{ assignees: [{ id: 1 }, { id: 2 }] }, { assignees: [] }] },
        { title: 'Terminé', color: '#abcdef', cards: [{ assignees: [{ id: 2 }] }] },
        { title: 'Vide', color: '', cards: [] },
    ],
};
assert.deepEqual(summarizeForMember(board.columns, '1').items.map((item) => item.count), [1, 0, 0]);
assert.deepEqual(summarizeForMember(board.columns, '2').items.map((item) => item.count), [1, 1, 0]);
assert.throws(() => summarizeForMember([{ title: 'Invalide', cards: [{}] }], '1'));
await showBoardStatistics(() => board);
assert.equal(status.textContent, '3 carte(s) non archivée(s).');
assert.equal(content.hidden, false);
assert.equal(rows.children.length, 3);
assert.equal(rows.children[0].children[1].textContent, '2');
assert.equal(rows.children[0].children[2].textContent, '66,7 %');
assert.equal(rows.children[1].children[2].textContent, '33,3 %');
assert.equal(rows.children[2].children[2].textContent, '0 %');
assert.match(pie.style.background, /^conic-gradient/);
assert.equal(bars.children[0].children[1].children[0].style['--bar-height'], '100%');
assert.equal(filter.children.length, 4);
filter.value = '2';
filter.onchange();
assert.equal(status.textContent, '2 carte(s) non archivée(s).');
assert.equal(rows.children[0].children[2].textContent, '50 %');
filter.value = '3';
filter.onchange();
assert.equal(status.textContent, '0 carte(s) non archivée(s).');
assert.equal(pie.style.background, 'var(--surface-3)');
filter.value = '';
filter.onchange();
assert.equal(status.textContent, '3 carte(s) non archivée(s).');
await showBoardStatistics(() => ({ members: [], columns: [{ title: 'Vide', cards: [] }] }));
assert.equal(pie.style.background, 'var(--surface-3)');
assert.equal(rows.children[0].children[2].textContent, '0 %');
await showBoardStatistics(() => { throw new Error('test'); });
assert.equal(content.hidden, true);
assert.equal(status.textContent, 'Statistiques indisponibles : test');
console.log('Tests de statistiques réussis.');
