import { absence, nothing, request, role, shift, statement, type RequestOptions } from '@crew/api';
import type { AbsenceForm, PendingMark } from '@crew/core';
import { z } from 'zod';
import { telegram } from './telegram';

const auth = { Authorization: `tma ${telegram?.initData ?? ''}` };
const call = <T>(path: string, schema: z.ZodType<T>, options: RequestOptions = {}): Promise<T> =>
    request(`/api${path}`, schema, { ...options, headers: auth });

const me = z.object({ name: z.string(), role, crewName: z.string().nullable(), workStart: z.string().nullable() });
const siteList = z.object({ sites: z.array(z.object({ id: z.string(), name: z.string(), address: z.string() })) });
const current = z.object({ shift: shift.nullable() });

export const api = {
    me: () => call('/app/me', me),
    acceptInvitation: (code: string) => call('/invitation', z.object({ name: z.string() }), { method: 'POST', body: { code } }),
    sites: async () => (await call('/app/sites', siteList)).sites,
    currentShift: async () => (await call('/app/shifts/current', current)).shift,
    shifts: async (month: string) => (await call(`/app/shifts?month=${month}`, z.object({ shifts: z.array(shift) }))).shifts,
    sendMark: async (mark: PendingMark) => (await call(`/app/shifts/${mark.shiftId}/${mark.kind}`, current, {
        method: 'PUT',
        body: {
            latitude: mark.latitude,
            longitude: mark.longitude,
            accuracy: mark.accuracy,
            markedAt: mark.markedAt,
            sentAt: new Date().toISOString(),
            ...(mark.kind === 'start' ? { siteId: mark.siteId } : {}),
        },
    })).shift,
    addPhoto: async (shiftId: string, photoId: string, photo: Blob) => {
        const body = new FormData();
        body.append('photo', photo, 'photo.jpg');
        return (await call(`/app/shifts/${shiftId}/photos/${photoId}`, current, { method: 'POST', body })).shift;
    },
    photo: async (id: string): Promise<Blob> => {
        const response = await fetch(`/api/app/photos/${id}`, { headers: auth });
        if (!response.ok) throw new Error('Photo is not available');
        return response.blob();
    },
    balance: (month: string) => call(`/app/balance?month=${month}`, statement),
    absences: async () => (await call('/app/absences', z.object({ absences: z.array(absence) }))).absences,
    requestAbsence: (id: string, form: AbsenceForm) => call(`/app/absences/${id}`, nothing, { method: 'PUT', body: form }),
    cancelAbsence: (id: string) => call(`/app/absences/${id}`, nothing, { method: 'DELETE' }),
};

export type WorkerSite = z.infer<typeof siteList>['sites'][number];
