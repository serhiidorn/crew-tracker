import { describe, expect, it } from 'vitest';
import { crewsOf, filterTimesheet, noFilter, readyToSubmit, totalMinutes, type TimesheetLine } from '../src';

const line = (name: string, over: Partial<TimesheetLine> = {}): TimesheetLine => ({
    personId: name, name, crewName: 'Моноліт', status: 'open', minutes: 480, attention: 0, hasOpenShift: false, ...over,
});
const lines = [
    line('Ірина Колір', { crewName: 'Оздоблення', attention: 2 }),
    line('Андрій Косар', { status: 'approved' }),
    line('Богдан Лемешко', { hasOpenShift: true }),
];
const names = (result: TimesheetLine[]): string[] => result.map((item) => item.name);

describe('timesheet', () => {
    it('filters by every field at once', () => {
        expect(names(filterTimesheet(lines, noFilter))).toHaveLength(3);
        expect(names(filterTimesheet(lines, { ...noFilter, search: ' ІРИНА ' }))).toEqual(['Ірина Колір']);
        expect(names(filterTimesheet(lines, { ...noFilter, crew: 'Моноліт', status: 'approved' }))).toEqual(['Андрій Косар']);
        expect(names(filterTimesheet(lines, { ...noFilter, onlyAttention: true }))).toEqual(['Ірина Колір', 'Богдан Лемешко']);
    });

    it('offers to submit only finished months without open shifts', () => {
        expect(names(readyToSubmit(lines, '2026-11', '2026-12'))).toEqual(['Ірина Колір']);
        expect(readyToSubmit(lines, '2026-12', '2026-12')).toEqual([]);
    });

    it('sums and lists crews', () => {
        expect(totalMinutes(lines)).toBe(1440);
        expect(crewsOf(lines)).toEqual(['Моноліт', 'Оздоблення']);
    });
});
