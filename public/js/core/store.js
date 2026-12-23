/**
 * Cache mémoire des données de la page courante.
 * Évite les rechargements inutiles pendant les interactions de drag & drop.
 */

export const store = {
    data: new Map(),
    set(key, value) { this.data.set(key, value); return value; },
    get(key, fallback = null) { return this.data.has(key) ? this.data.get(key) : fallback; },
    push(key, item) {
        const list = this.get(key, []);
        list.push(item);
        this.data.set(key, list);
        return item;
    },
    remove(key, predicate) {
        const list = (this.get(key, []) || []).filter((item) => !predicate(item));
        this.data.set(key, list);
        return list;
    },
    update(key, predicate, patch) {
        const list = this.get(key, []) || [];
        list.forEach((item, index) => {
            if (predicate(item)) list[index] = { ...item, ...patch };
        });
        this.data.set(key, list);
        return list;
    },
    clear() { this.data.clear(); },
};
