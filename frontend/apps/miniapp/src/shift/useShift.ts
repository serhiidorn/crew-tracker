import type { Shift } from '@crew/api';
import { kyivDate, shiftState, type OpenShift } from '@crew/core';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useEffect, useSyncExternalStore } from 'react';
import { api, readPosition, vibrate } from '../shared';
import { queueStore } from './queueStore';

const CURRENT = ['shift', 'current'];
const FINISHED = ['shift', 'finished'];

/** Runs for the whole life of the app, so marks are delivered whatever screen is open. */
export function useMarkDelivery(): void {
    const client = useQueryClient();
    useEffect(() => queueStore.start((shift: Shift | null, mark) => {
        client.setQueryData(CURRENT, shift);
        client.setQueryData(FINISHED, mark.kind === 'finish' ? mark.markedAt : null);
        void client.invalidateQueries({ queryKey: ['shifts'] });
        void client.invalidateQueries({ queryKey: ['balance'] });
    }), [client]);
}

export function useShift() {
    const client = useQueryClient();
    const queue = useSyncExternalStore(queueStore.subscribe, queueStore.snapshot);
    const query = useQuery({ queryKey: CURRENT, queryFn: api.currentShift });

    // Loaded in advance: without a connection there would be nothing to choose from after a shift.
    const sites = useQuery({ queryKey: ['sites'], queryFn: api.sites });
    // Written only by the delivery above, so the confirmation stays after the mark has left the queue.
    const delivered = useQuery<string | null>({ queryKey: FINISHED, queryFn: () => null, enabled: false }).data ?? null;
    const server = query.data ?? null;
    const state = shiftState(server, queue.pending);

    const mark = useMutation({
        // Runs without a connection too: the mark goes to the queue in the phone, not to the network.
        networkMode: 'always',
        mutationFn: async (target: { kind: 'start'; siteId: string; siteName: string } | { kind: 'finish'; shift: OpenShift }) => {
            const markedAt = new Date().toISOString();
            const position = await readPosition();
            queueStore.add(target.kind === 'start'
                ? { kind: 'start', shiftId: crypto.randomUUID(), siteId: target.siteId, siteName: target.siteName, markedAt, ...position }
                : { kind: 'finish', shiftId: target.shift.id, siteId: target.shift.siteId, siteName: target.shift.siteName, markedAt, ...position });
        },
        onSuccess: () => { vibrate('success'); },
        onError: () => { vibrate('error'); },
    });

    const photo = useMutation({
        mutationFn: ({ shiftId, blob }: { shiftId: string; blob: Blob }) => api.addPhoto(shiftId, crypto.randomUUID(), blob),
        onSuccess: (shift) => { client.setQueryData(CURRENT, shift); },
    });

    const finishedAt = state.status === 'idle' ? state.finishing?.markedAt ?? delivered : null;
    const finishedToday = finishedAt !== null && kyivDate(new Date(finishedAt)) === kyivDate(new Date()) ? finishedAt : null;

    return { query, server, state, queue, mark, photo, sites, finishedToday };
}
