import { describe, expect, it } from 'vitest';
import {
    addDays, addMonths, daysOf, formatMinutes, formatMinutesShort, formatMoney, isWeekend, kyivDate, kyivMonth, kyivTime, kyivToIso,
    minutesBetween, monthTitle, parseMoney, periodTitle, shiftPeriod,
} from '../src';

const plain = (text: string): string => text.replace(/[\u00a0\u202f]/g, ' ');

describe('money', () => {
    it('formats kopecks', () => {
        expect(plain(formatMoney(150_050))).toBe('1 500,50 ₴');
        expect(plain(formatMoney(150_000))).toBe('1 500 ₴');
        expect(plain(formatMoney(-31_005))).toBe('−310,05 ₴');
    });

    it.each([['1500', 150_000], ['1 500,5', 150_050], ['0.07', 7], ['19,99', 1999], ['1,234', null], ['-5', null], ['abc', null], ['', null]])(
        'parses %j', (input, expected) => {
            expect(parseMoney(input)).toBe(expected);
        });
});

describe('duration', () => {
    it('formats minutes', () => {
        expect([formatMinutes(570), formatMinutes(480), formatMinutes(5), formatMinutes(0)]).toEqual(['9 год 30 хв', '8 год', '5 хв', '0 хв']);
        expect(formatMinutesShort(545)).toBe('9:05');
    });

    it('never goes below zero when the phone clock lags', () => {
        expect(minutesBetween('2026-11-10T06:00:00Z', new Date('2026-11-10T05:59:00Z'))).toBe(0);
        expect(minutesBetween('2026-11-10T06:00:00Z', new Date('2026-11-10T07:30:59Z'))).toBe(90);
    });
});

describe('Kyiv calendar', () => {
    it('uses Kyiv days, not the device zone', () => {
        expect(kyivDate(new Date('2026-11-30T22:30:00Z'))).toBe('2026-12-01');
        expect(kyivMonth(new Date('2026-11-30T21:30:00Z'))).toBe('2026-11');
        expect(kyivTime('2026-07-01T05:00:00Z')).toBe('08:00');
    });

    it('converts wall clock in winter, summer and around clock changes', () => {
        expect(kyivToIso('2026-11-10', '08:00')).toBe('2026-11-10T06:00:00.000Z');
        expect(kyivToIso('2026-07-01', '08:00')).toBe('2026-07-01T05:00:00.000Z');
        expect(kyivToIso('2026-03-29', '06:00')).toBe('2026-03-29T03:00:00.000Z');
        expect(kyivToIso('2026-10-25', '06:00')).toBe('2026-10-25T04:00:00.000Z');
    });

    it('moves a skipped spring hour forward', () => {
        expect(kyivTime(kyivToIso('2026-03-29', '03:30'))).toBe('04:30');
    });

    it('walks over month and year borders', () => {
        expect(addDays('2026-12-31', 1)).toBe('2027-01-01');
        expect([addMonths('2026-12', 1), addMonths('2026-01', -1)]).toEqual(['2027-01', '2025-12']);
        expect(daysOf('2028-02')).toHaveLength(29);
        expect([isWeekend('2026-11-14'), isWeekend('2026-11-16')]).toEqual([true, false]);
    });

    it('writes titles in Ukrainian', () => {
        expect(monthTitle('2026-11')).toBe('Листопад 2026');
        expect(periodTitle('2026-11-10', '2026-11-12')).toBe('10 листопада – 12 листопада');
    });
});

describe('shift period from the correction form', () => {
    it('treats an earlier end as the next morning', () => {
        expect(shiftPeriod({ date: '2026-11-10', from: '22:00', to: '06:00' })).toEqual({
            startedAt: '2026-11-10T20:00:00.000Z', finishedAt: '2026-11-11T04:00:00.000Z',
        });
        expect(shiftPeriod({ date: '2026-11-10', from: '08:00', to: '17:00' }).finishedAt).toBe('2026-11-10T15:00:00.000Z');
    });
});
