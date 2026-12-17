import { z } from 'zod';
import { kyivToIso } from './dates';
import { parseMoney } from './money';

/** Form checks give a quick hint. The server checks everything again and has the last word. */
const date = z.string().regex(/^\d{4}-\d{2}-\d{2}$/, 'Вкажіть дату');
const time = z.string().regex(/^([01]\d|2[0-3]):[0-5]\d$/, 'Вкажіть час');
const reason = z.string().trim().min(1, 'Вкажіть причину').max(300, 'Не більше 300 символів');
const money = z.string().refine((value) => (parseMoney(value) ?? 0) > 0, 'Вкажіть суму, наприклад 1500 або 1500,50');

export const reasonForm = z.object({ reason });
export type ReasonForm = z.infer<typeof reasonForm>;

export const shiftForm = z.object({ date, from: time, to: time, reason, siteId: z.string() });
export type ShiftForm = z.infer<typeof shiftForm>;

/** "22:00 to 06:00" means the next morning. */
export function shiftPeriod(form: Pick<ShiftForm, 'date' | 'from' | 'to'>): { startedAt: string; finishedAt: string } {
    const nextDay = new Date(Date.parse(`${form.date}T00:00:00Z`) + 86_400_000).toISOString().slice(0, 10);
    return {
        startedAt: kyivToIso(form.date, form.from),
        finishedAt: kyivToIso(form.to <= form.from ? nextDay : form.date, form.to),
    };
}

export const moneyForm = z.object({
    kind: z.enum(['advance', 'payout']),
    amount: money,
    date,
    comment: z.string().max(300, 'Не більше 300 символів'),
});
export type MoneyForm = z.infer<typeof moneyForm>;

export const rateForm = z.object({ hourly: money, effectiveFrom: date });
export type RateForm = z.infer<typeof rateForm>;

export const siteForm = z.object({
    name: z.string().trim().min(1, 'Вкажіть назву').max(120, 'Не більше 120 символів'),
    address: z.string().max(200, 'Не більше 200 символів'),
    latitude: z.number().min(-90).max(90),
    longitude: z.number().min(-180).max(180),
    radiusMeters: z.number('Вкажіть радіус').int('Ціле число').min(30, 'Від 30 до 2000 метрів').max(2000, 'Від 30 до 2000 метрів'),
    active: z.boolean(),
});
export type SiteForm = z.infer<typeof siteForm>;

export const personForm = z.object({
    name: z.string().trim().min(1, 'Вкажіть ім’я').max(120, 'Не більше 120 символів'),
    role: z.enum(['worker', 'foreman', 'owner']),
    crewId: z.string(),
    active: z.boolean(),
    login: z.union([z.literal(''), z.string().regex(/^[a-zA-Z0-9._@-]{3,60}$/, 'Від 3 символів: латиниця, цифри, крапка, дефіс')]),
    password: z.union([z.literal(''), z.string().min(10, 'Щонайменше 10 символів')]),
}).refine((form) => form.role === 'owner' || form.crewId !== '', { path: ['crewId'], message: 'Оберіть бригаду' });
export type PersonForm = z.infer<typeof personForm>;

export const crewForm = z.object({
    name: z.string().trim().min(1, 'Вкажіть назву').max(120, 'Не більше 120 символів'),
    workStart: time,
    workDays: z.array(z.number().int().min(1).max(7)),
});
export type CrewForm = z.infer<typeof crewForm>;

export const absenceForm = z.object({
    from: date,
    to: date,
    comment: z.string().max(300, 'Не більше 300 символів'),
}).refine((form) => form.to >= form.from, { path: ['to'], message: 'Кінець раніше за початок' });
export type AbsenceForm = z.infer<typeof absenceForm>;
