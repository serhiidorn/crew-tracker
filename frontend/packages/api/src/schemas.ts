import { z } from 'zod';

export const presence = z.enum(['on_site', 'uncertain', 'off_site', 'manual']);
export type Presence = z.infer<typeof presence>;

export const mark = z.object({
    presence,
    distanceMeters: z.number().nullable(),
    accuracyMeters: z.number().nullable(),
    deferred: z.boolean(),
    clockSuspect: z.boolean(),
    deviceTime: z.string().nullable(),
    receivedAt: z.string(),
    latitude: z.number().nullable(),
    longitude: z.number().nullable(),
});
export type Mark = z.infer<typeof mark>;

export const shift = z.object({
    id: z.string(),
    personId: z.string(),
    siteId: z.string(),
    siteName: z.string(),
    date: z.string(),
    startedAt: z.string(),
    finishedAt: z.string().nullable(),
    minutes: z.number().nullable(),
    start: mark,
    finish: mark.nullable(),
    correctionReason: z.string().nullable(),
    photos: z.array(z.string()),
});
export type Shift = z.infer<typeof shift>;

export const entry = z.object({
    id: z.string(),
    kind: z.enum(['advance', 'payout']),
    amount: z.number().int(),
    date: z.string(),
    comment: z.string(),
    reversed: z.boolean(),
    reversalOf: z.string().nullable(),
});
export type Entry = z.infer<typeof entry>;

export const statement = z.object({
    hourly: z.number().int().nullable(),
    hourlySince: z.string().nullable(),
    minutes: z.number().int(),
    opening: z.number().int(),
    accrued: z.number().int(),
    advances: z.number().int(),
    payouts: z.number().int(),
    closing: z.number().int(),
    entries: z.array(entry),
});
export type Statement = z.infer<typeof statement>;

export const absence = z.object({
    id: z.string(),
    personId: z.string(),
    from: z.string(),
    to: z.string(),
    comment: z.string(),
    status: z.enum(['pending', 'approved', 'rejected', 'cancelled']),
    decisionNote: z.string().nullable(),
});
export type Absence = z.infer<typeof absence>;

export const role = z.enum(['worker', 'foreman', 'owner']);
export type Role = z.infer<typeof role>;

export const site = z.object({
    id: z.string(),
    name: z.string(),
    address: z.string(),
    latitude: z.number(),
    longitude: z.number(),
    radiusMeters: z.number(),
    active: z.boolean(),
});
export type Site = z.infer<typeof site>;
