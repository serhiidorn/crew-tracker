import type { PendingMark } from './markQueue';

export interface OpenShift {
    id: string;
    siteId: string;
    siteName: string;
    startedAt: string;
}

export type ShiftState =
    | { status: 'idle'; finishing: PendingMark | null }
    | { status: 'working'; shift: OpenShift; waiting: boolean };

/** What the worker should see: the last known server state plus marks that have not been sent yet. */
export function shiftState(server: OpenShift | null, pending: readonly PendingMark[]): ShiftState {
    let shift = server;
    let waiting = false;
    let finishing: PendingMark | null = null;

    for (const mark of pending) {
        if (mark.kind === 'start') {
            shift = { id: mark.shiftId, siteId: mark.siteId, siteName: mark.siteName, startedAt: mark.markedAt };
            waiting = true;
            finishing = null;
        } else if (shift === null || shift.id === mark.shiftId) {
            shift = null;
            waiting = false;
            finishing = mark;
        }
    }

    return shift === null ? { status: 'idle', finishing } : { status: 'working', shift, waiting };
}
