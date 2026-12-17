import { describe, expect, it } from 'vitest';
import { axisTicks, nextSort, percentChange, sortBy, toggleAll, type SortValue } from '../src';

const same = (value: SortValue): SortValue => value;

describe('sorting', () => {
    it('follows the Ukrainian alphabet', () => {
        expect(sortBy(['Ірина', 'Їжак', 'Євген', 'Андрій', 'Ґанна', 'Григорій'], same, false)).toEqual(['Андрій', 'Григорій', 'Ґанна', 'Євген', 'Ірина', 'Їжак']);
    });

    it('keeps empty values at the end in both directions', () => {
        expect(sortBy([3, null, 1], same, false)).toEqual([1, 3, null]);
        expect(sortBy([3, null, 1], same, true)).toEqual([3, 1, null]);
    });

    it('cycles through directions and starts over on another column', () => {
        const first = nextSort(null, 'name');
        const second = nextSort(first, 'name');
        expect([first, second, nextSort(second, 'name')]).toEqual([{ key: 'name', descending: false }, { key: 'name', descending: true }, null]);
        expect(nextSort(second, 'minutes' as string)).toEqual({ key: 'minutes', descending: false });
    });

    it('selects and clears only the visible rows', () => {
        expect([...toggleAll(new Set(['a']), ['b', 'c'])]).toEqual(['a', 'b', 'c']);
        expect([...toggleAll(new Set(['a', 'b', 'c']), ['b', 'c'])]).toEqual(['a']);
    });
});

describe('chart', () => {
    it('picks round ticks that cover the maximum', () => {
        expect(axisTicks(118)).toEqual([0, 50, 100, 150]);
        expect(axisTicks(8)).toEqual([0, 2, 4, 6, 8]);
        expect(axisTicks(0)).toEqual([0]);
    });

    it('compares periods', () => {
        expect([percentChange(110, 100), percentChange(0, 50), percentChange(5, 0)]).toEqual([10, -100, null]);
    });
});
