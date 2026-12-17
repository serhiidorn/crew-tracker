import type { Shift } from '@crew/api';
import { dayTitle, formatMinutes, kyivMonth, kyivTime, weekday } from '@crew/core';
import { useQuery } from '@tanstack/react-query';
import { useState } from 'react';
import { api, Badge, Card, Empty, Failure, Loading, MonthSwitch } from '../shared';

export function HoursScreen() {
    const [month, setMonth] = useState(() => kyivMonth(new Date()));
    const query = useQuery({ queryKey: ['shifts', month], queryFn: () => api.shifts(month) });

    return (
        <div className="grid gap-4">
            <MonthSwitch month={month} onChange={setMonth} />
            {query.data === undefined
                ? query.isError ? <Failure error={query.error} retry={() => void query.refetch()} /> : <Loading />
                : query.data.length === 0 ? <Empty>У цьому місяці ще немає змін.</Empty> : <Shifts shifts={query.data} />}
        </div>
    );
}

function Shifts({ shifts }: { shifts: Shift[] }) {
    const minutes = shifts.reduce((sum, shift) => sum + (shift.minutes ?? 0), 0);
    return (
        <>
            <Card className="flex items-baseline justify-between">
                <span className="text-muted">Змін: {shifts.length}</span>
                <span className="text-xl font-semibold tabular-nums">{formatMinutes(minutes)}</span>
            </Card>
            <ul className="grid gap-px overflow-hidden rounded-2xl border border-line bg-line shadow-[var(--shadow-low)]">
                {[...shifts].reverse().map((shift) => (
                    <li key={shift.id} className="grid gap-2 bg-surface px-4 py-3">
                        <div className="flex items-baseline justify-between gap-3">
                            <span className="font-semibold">{dayTitle(shift.date)}<span className="font-normal text-muted">, {weekday(shift.date)}</span></span>
                            <span className="shrink-0 tabular-nums">{shift.minutes === null ? 'триває' : formatMinutes(shift.minutes)}</span>
                        </div>
                        <div className="flex justify-between gap-3 text-sm text-muted">
                            <span>{shift.siteName}</span>
                            <span className="shrink-0 tabular-nums">{kyivTime(shift.startedAt)} – {shift.finishedAt ? kyivTime(shift.finishedAt) : '…'}</span>
                        </div>
                        <Notes shift={shift} />
                    </li>
                ))}
            </ul>
        </>
    );
}

function Notes({ shift }: { shift: Shift }) {
    const offSite = [shift.start, shift.finish].some((mark) => mark?.presence === 'off_site');
    const deferred = [shift.start, shift.finish].some((mark) => mark?.deferred === true);
    if (!offSite && !deferred && shift.correctionReason === null) return null;
    return (
        <div className="flex flex-wrap gap-1.5">
            {offSite && <Badge tone="bad">Поза об’єктом</Badge>}
            {deferred && <Badge tone="quiet">Надіслано без зв’язку</Badge>}
            {shift.correctionReason !== null && <p className="w-full text-sm text-muted">Виправлено: {shift.correctionReason}</p>}
        </div>
    );
}
