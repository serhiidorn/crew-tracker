import { emptyQueue, enqueue, isFinalRefusal, markRejected, markSent, dismissRejected, type MarkQueue, type PendingMark } from '@crew/core';
import { ApiError } from '@crew/api';
import type { Shift } from '@crew/api';
import { accountKey, api } from '../shared';

const KEY = `marks:${accountKey}`;
const RETRY_MS = 15_000;

/** shift is the state after the mark: null when the shift is over. */
type Accepted = (shift: Shift | null, mark: PendingMark) => void;

/** Keeps the mark queue in the phone and sends it in order. The rules themselves live in @crew/core. */
class QueueStore {
    private queue: MarkQueue = load();
    private readonly listeners = new Set<() => void>();
    private sending = false;
    private onAccepted: Accepted = () => undefined;

    readonly subscribe = (listener: () => void): (() => void) => {
        this.listeners.add(listener);
        return () => { this.listeners.delete(listener); };
    };

    readonly snapshot = (): MarkQueue => this.queue;

    add(mark: PendingMark): void {
        this.change(enqueue(this.queue, mark));
        void this.flush();
    }

    dismiss(): void {
        this.change(dismissRejected(this.queue));
    }

    /** Sends marks one by one: a finish must not overtake its start. Stops at the first temporary failure. */
    async flush(): Promise<void> {
        if (this.sending) return;
        this.sending = true;
        try {
            for (let mark = this.queue.pending[0]; mark; mark = this.queue.pending[0]) {
                try {
                    const shift = await api.sendMark(mark);
                    this.onAccepted(shift, mark);
                    this.change(markSent(this.queue, mark));
                } catch (error) {
                    const failure = error instanceof ApiError ? error : null;
                    if (!isFinalRefusal(failure)) return;
                    this.change(markRejected(this.queue, mark, failure?.message ?? ''));
                }
            }
        } finally {
            this.sending = false;
        }
    }

    start(onAccepted: Accepted): () => void {
        this.onAccepted = onAccepted;
        const flush = (): void => { if (!document.hidden) void this.flush(); };
        window.addEventListener('online', flush);
        document.addEventListener('visibilitychange', flush);
        const timer = setInterval(flush, RETRY_MS);
        flush();
        return () => {
            window.removeEventListener('online', flush);
            document.removeEventListener('visibilitychange', flush);
            clearInterval(timer);
        };
    }

    private change(queue: MarkQueue): void {
        this.queue = queue;
        localStorage.setItem(KEY, JSON.stringify(queue));
        this.listeners.forEach((listener) => { listener(); });
    }
}

function load(): MarkQueue {
    try {
        const saved = JSON.parse(localStorage.getItem(KEY) ?? 'null') as MarkQueue | null;
        return Array.isArray(saved?.pending) && Array.isArray(saved.rejected) ? saved : emptyQueue;
    } catch {
        return emptyQueue;
    }
}

export const queueStore = new QueueStore();
