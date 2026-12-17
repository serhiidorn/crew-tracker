import { absence, nothing, request, role, shift, site, statement, type RequestOptions } from '@crew/api';
import { z } from 'zod';

const call = <T>(path: string, schema: z.ZodType<T>, options?: RequestOptions): Promise<T> => request(`/api/admin${path}`, schema, options);
const send = (method: 'POST' | 'PUT', path: string, body: unknown = {}): Promise<undefined> => call(path, nothing, { method, body });

const me = z.object({ id: z.string(), name: z.string(), role, crewName: z.string().nullable() });
const status = z.enum(['open', 'submitted', 'approved']);
const timesheetRow = z.object({
    personId: z.string(),
    name: z.string(),
    crewName: z.string().nullable(),
    status,
    note: z.string().nullable(),
    minutes: z.number(),
    shifts: z.number(),
    attention: z.number(),
    hasOpenShift: z.boolean(),
    // PHP encodes an empty map as [].
    days: z.union([z.record(z.string(), z.number()), z.array(z.never()).transform((): Record<string, number> => ({}))]),
});
const personSheet = z.object({
    personId: z.string(),
    name: z.string(),
    timesheet: z.object({ status, note: z.string().nullable() }),
    shifts: z.array(shift),
});
const mapData = z.object({
    sites: z.array(site),
    people: z.array(z.object({ personId: z.string(), name: z.string(), crewName: z.string().nullable(), shift })),
});
const overview = z.object({
    onShift: z.number(),
    roster: z.array(z.object({ personId: z.string(), name: z.string(), crewName: z.string().nullable(), state: z.enum(['came', 'absent', 'waiting', 'missing']) })),
    attention: z.array(z.object({ personId: z.string(), name: z.string(), problem: z.enum(['left_open', 'off_site', 'uncertain', 'clock']), shift })),
    days: z.array(z.object({ date: z.string(), minutes: z.number(), people: z.number() })),
});
const payrollRow = z.object({ personId: z.string(), name: z.string(), crewName: z.string().nullable(), statement });
const person = z.object({
    id: z.string(), name: z.string(), role, crewId: z.string().nullable(), crewName: z.string().nullable(), active: z.boolean(), connected: z.boolean(),
});
const crew = z.object({ id: z.string(), name: z.string(), workStart: z.string(), workDays: z.array(z.number()) });
const audit = z.object({
    entries: z.array(z.object({ id: z.number(), at: z.string(), actorName: z.string(), action: z.string(), summary: z.string() })),
    hasMore: z.boolean(),
});

export type Me = z.infer<typeof me>;
export type TimesheetRow = z.infer<typeof timesheetRow>;
export type PersonSheet = z.infer<typeof personSheet>;
export type MapData = z.infer<typeof mapData>;
export type Overview = z.infer<typeof overview>;
export type PayrollRow = z.infer<typeof payrollRow>;
export type Person = z.infer<typeof person>;
export type Crew = z.infer<typeof crew>;

export interface Period {
    startedAt: string;
    finishedAt: string;
    reason: string;
}

export const api = {
    login: (login: string, password: string) => send('POST', '/login', { login, password }),
    logout: () => send('POST', '/logout'),
    me: () => call('/me', me),
    overview: () => call('/overview', overview),
    map: () => call('/map', mapData),

    timesheets: async (month: string) => (await call(`/timesheets/${month}`, z.object({ rows: z.array(timesheetRow) }))).rows,
    personSheet: (month: string, personId: string) => call(`/timesheets/${month}/${personId}`, personSheet),
    submitSheet: (month: string, personId: string) => send('POST', `/timesheets/${month}/${personId}/submit`),
    approveSheet: (month: string, personId: string) => send('POST', `/timesheets/${month}/${personId}/approve`),
    reopenSheet: (month: string, personId: string, reason: string) => send('POST', `/timesheets/${month}/${personId}/reopen`, { reason }),
    correctShift: (shiftId: string, period: Period) => send('PUT', `/shifts/${shiftId}`, period),
    enterShift: (shiftId: string, body: Period & { personId: string; siteId: string }) => send('POST', `/shifts/${shiftId}`, body),

    payroll: async (month: string) => (await call(`/payroll/${month}`, z.object({ rows: z.array(payrollRow) }))).rows,
    issueMoney: (id: string, body: { personId: string; kind: string; amount: number; date: string; comment: string }) => send('PUT', `/payroll/entries/${id}`, body),
    reverseMoney: (entryId: string, id: string, reason: string) => send('POST', `/payroll/entries/${entryId}/reverse`, { id, reason }),
    setRate: (personId: string, hourly: number, effectiveFrom: string) => send('PUT', `/payroll/rates/${personId}`, { hourly, effectiveFrom }),

    absences: async () => (await call('/absences', z.object({
        absences: z.array(z.object({ name: z.string(), crewName: z.string().nullable(), request: absence })),
    }))).absences,
    decideAbsence: (id: string, approve: boolean, reason: string) => send('POST', `/absences/${id}/decision`, { approve, reason }),

    sites: async () => (await call('/sites', z.object({ sites: z.array(site) }))).sites,
    saveSite: (id: string, body: unknown) => send('PUT', `/sites/${id}`, body),
    people: async () => (await call('/people', z.object({ people: z.array(person) }))).people,
    savePerson: (id: string, body: unknown) => send('PUT', `/people/${id}`, body),
    invite: (id: string) => call(`/people/${id}/invitation`, z.object({ code: z.string(), link: z.string() }), { method: 'POST', body: {} }),
    crews: async () => (await call('/crews', z.object({ crews: z.array(crew) }))).crews,
    saveCrew: (id: string, body: unknown) => send('PUT', `/crews/${id}`, body),
    audit: (before: number | null) => call(`/audit${before === null ? '' : `?before=${before}`}`, audit),
};
