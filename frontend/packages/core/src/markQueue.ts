/**
 * Marks always go through this queue, online or not: a mark is saved in the phone first and only then sent.
 * The server recognises repeats by shiftId, so sending the same mark twice is safe.
 */
export interface PendingMark {
    kind: 'start' | 'finish';
    shiftId: string;
    siteId: string;
    siteName: string;
    latitude: number;
    longitude: number;
    accuracy: number | null;
    /** Moment of the tap by the phone clock, ISO. */
    markedAt: string;
}

export interface RejectedMark {
    mark: PendingMark;
    reason: string;
}

export interface MarkQueue {
    pending: PendingMark[];
    /** Marks the server refused for good. Shown until the worker has read them. */
    rejected: RejectedMark[];
}

export const emptyQueue: MarkQueue = { pending: [], rejected: [] };

/** A second tap on the same button adds nothing. */
export function enqueue(queue: MarkQueue, mark: PendingMark): MarkQueue {
    const known = queue.pending.some((item) => item.shiftId === mark.shiftId && item.kind === mark.kind);
    return known ? queue : { ...queue, pending: [...queue.pending, mark] };
}

export function markSent(queue: MarkQueue, sent: PendingMark): MarkQueue {
    return { ...queue, pending: queue.pending.filter((item) => !isSame(item, sent)) };
}

/** Without its start a shift does not exist on the server, so a refused start takes its finish along. */
export function markRejected(queue: MarkQueue, refused: PendingMark, reason: string): MarkQueue {
    const gone = (item: PendingMark): boolean => isSame(item, refused) || (refused.kind === 'start' && item.shiftId === refused.shiftId);
    return {
        pending: queue.pending.filter((item) => !gone(item)),
        rejected: [...queue.rejected, ...queue.pending.filter(gone).map((mark) => ({ mark, reason }))],
    };
}

export function dismissRejected(queue: MarkQueue): MarkQueue {
    return { ...queue, rejected: [] };
}

export type SendFailure = { status: number; message: string } | null;

/**
 * What to do with a mark that was not accepted. null means there was no answer at all.
 * Only a clear refusal drops the mark: no connection, an expired signature, throttling and server errors are temporary.
 */
export function isFinalRefusal(failure: SendFailure): boolean {
    return failure !== null && failure.status >= 400 && failure.status < 500 && ![401, 408, 429].includes(failure.status);
}

function isSame(a: PendingMark, b: PendingMark): boolean {
    return a.shiftId === b.shiftId && a.kind === b.kind;
}
