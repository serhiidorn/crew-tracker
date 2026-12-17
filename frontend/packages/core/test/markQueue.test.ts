import { describe, expect, it } from 'vitest';
import { emptyQueue, enqueue, isFinalRefusal, markRejected, markSent, shiftState, type PendingMark } from '../src';

const mark = (kind: 'start' | 'finish', shiftId = 'a'): PendingMark => ({
    kind, shiftId, siteId: 'site', siteName: 'Склад', latitude: 50, longitude: 30, accuracy: 10, markedAt: '2026-11-10T06:00:00.000Z',
});

describe('mark queue', () => {
    it('ignores a double tap', () => {
        const queue = enqueue(enqueue(emptyQueue, mark('start')), { ...mark('start'), markedAt: '2026-11-10T06:00:01.000Z' });
        expect(queue.pending).toEqual([mark('start')]);
    });

    it('keeps start before finish and removes only what was sent', () => {
        const queue = enqueue(enqueue(emptyQueue, mark('start')), mark('finish'));
        expect(markSent(queue, mark('start')).pending).toEqual([mark('finish')]);
    });

    it('drops the finish together with a refused start, but not other shifts', () => {
        const queue = [mark('start'), mark('finish'), mark('start', 'b')].reduce(enqueue, emptyQueue);
        const after = markRejected(queue, mark('start'), 'Місяць закрито');
        expect(after.pending).toEqual([mark('start', 'b')]);
        expect(after.rejected.map((item) => item.mark.kind)).toEqual(['start', 'finish']);
    });

    it('keeps the start when only the finish is refused', () => {
        const queue = [mark('start', 'b'), mark('finish')].reduce(enqueue, emptyQueue);
        expect(markRejected(queue, mark('finish'), 'x').pending).toEqual([mark('start', 'b')]);
    });

    it.each([
        [null, false],
        [{ status: 500, message: '' }, false],
        [{ status: 401, message: '' }, false],
        [{ status: 429, message: '' }, false],
        [{ status: 409, message: '' }, true],
        [{ status: 422, message: '' }, true],
    ])('treats %j as final: %s', (failure, final) => {
        expect(isFinalRefusal(failure)).toBe(final);
    });
});

describe('shift state', () => {
    const server = { id: 'a', siteId: 'site', siteName: 'Склад', startedAt: '2026-11-10T06:00:00Z' };

    it('shows the server state when nothing waits', () => {
        expect(shiftState(null, [])).toEqual({ status: 'idle', finishing: null });
        expect(shiftState(server, [])).toEqual({ status: 'working', shift: server, waiting: false });
    });

    it('shows a shift started offline', () => {
        expect(shiftState(null, [mark('start')])).toMatchObject({ status: 'working', waiting: true, shift: { id: 'a' } });
    });

    it('shows a shift finished offline', () => {
        expect(shiftState(server, [mark('finish')])).toEqual({ status: 'idle', finishing: mark('finish') });
    });

    it('survives a whole day offline: finish yesterday, start today', () => {
        expect(shiftState(server, [mark('finish'), mark('start', 'b')])).toMatchObject({ status: 'working', waiting: true, shift: { id: 'b' } });
    });

    it('ignores a late finish of another shift', () => {
        expect(shiftState(server, [mark('finish', 'old')])).toMatchObject({ status: 'working', shift: { id: 'a' } });
    });
});
