export type SortValue = string | number | boolean | null;
export interface Sort<Key extends string = string> {
    key: Key;
    descending: boolean;
}

const collator = new Intl.Collator('uk', { numeric: true, sensitivity: 'base' });

/** Stable sort. Empty values always stay at the end, whatever the direction. */
export function sortBy<T>(items: readonly T[], valueOf: (item: T) => SortValue, descending: boolean): T[] {
    return items
        .map((item) => ({ item, value: valueOf(item) }))
        .sort((a, b) => {
            if (a.value === null || b.value === null) return Number(a.value === null) - Number(b.value === null);
            const order = typeof a.value === 'string' && typeof b.value === 'string' ? collator.compare(a.value, b.value) : Number(a.value) - Number(b.value);
            return descending ? -order : order;
        })
        .map(({ item }) => item);
}

/** Click on a header: first ascending, then descending, then back to the original order. */
export function nextSort<Key extends string>(current: Sort<Key> | null, key: Key): Sort<Key> | null {
    if (current?.key !== key) return { key, descending: false };
    return current.descending ? null : { key, descending: true };
}

/** "Select all" acts on the visible rows only and keeps the rest of the selection. */
export function toggleAll(selected: ReadonlySet<string>, visible: readonly string[]): Set<string> {
    const next = new Set(selected);
    const all = visible.every((id) => next.has(id));
    for (const id of visible) {
        if (all) next.delete(id);
        else next.add(id);
    }
    return next;
}
