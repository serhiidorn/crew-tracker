import { describe, expect, it } from 'vitest';
import { absenceForm, moneyForm, personForm, shiftForm, siteForm } from '../src';

const person = { name: 'Іван', role: 'worker', crewId: 'c', active: true, login: '', password: '' };

describe('forms', () => {
    it('requires a crew for everyone but the owner', () => {
        expect(personForm.safeParse({ ...person, crewId: '' }).success).toBe(false);
        expect(personForm.safeParse({ ...person, crewId: '', role: 'owner' }).success).toBe(true);
    });

    it('rejects a blank reason, a zero amount and a reversed period', () => {
        expect(shiftForm.safeParse({ date: '2026-11-10', from: '08:00', to: '17:00', reason: '  ', siteId: '' }).success).toBe(false);
        expect(moneyForm.safeParse({ kind: 'advance', amount: '0', date: '2026-11-10', comment: '' }).success).toBe(false);
        expect(absenceForm.safeParse({ from: '2026-11-11', to: '2026-11-10', comment: '' }).success).toBe(false);
    });

    it('keeps the radius in the range the server accepts', () => {
        const site = { name: 'Склад', address: '', latitude: 50, longitude: 30, active: true };
        expect([29, 30, 2000, 2001].map((radiusMeters) => siteForm.safeParse({ ...site, radiusMeters }).success)).toEqual([false, true, true, false]);
    });
});
