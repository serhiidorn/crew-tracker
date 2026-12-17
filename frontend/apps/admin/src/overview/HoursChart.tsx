import { axisTicks, dayTitle, formatMinutes, isWeekend, weekday } from '@crew/core';
import { useState } from 'react';
import type { Overview } from '../shared';

type Day = Overview['days'][number];
const HEIGHT = 190;

/** One series, one colour: hours of everyone per day. Exact values are in the tooltip and in the hidden table. */
export function HoursChart({ days }: { days: Day[] }) {
    const [active, setActive] = useState<number | null>(null);
    const ticks = axisTicks(Math.max(...days.map((day) => day.minutes / 60)));
    const top = ticks.at(-1) ?? 1;
    const shown = active === null ? undefined : days[active];

    return (
        <figure className="px-5 pb-4">
            <div className="grid grid-cols-[2.25rem_minmax(0,1fr)]">
                <div className="relative text-xs text-faint tabular-nums" style={{ height: HEIGHT }} aria-hidden>
                    {ticks.map((tick) => <span key={tick} className="absolute right-2.5 translate-y-1/2" style={{ bottom: `${(tick / top) * 100}%` }}>{tick}</span>)}
                </div>
                <div className="relative" style={{ height: HEIGHT }} onPointerLeave={() => { setActive(null); }}>
                    {ticks.map((tick) => <div key={tick} className={tick === 0 ? 'absolute inset-x-0 border-t border-line-strong' : 'absolute inset-x-0 border-t border-line'} style={{ bottom: `${(tick / top) * 100}%` }} aria-hidden />)}
                    <div className="absolute inset-0 flex" aria-hidden>
                        {days.map((day, index) => (
                            <div key={day.date} className="flex h-full flex-1 items-end justify-center px-px" onPointerEnter={() => { setActive(index); }}>
                                <div className="w-full max-w-3.5 rounded-t-[4px] bg-chart transition-opacity duration-100" style={{ height: `${(day.minutes / 60 / top) * 100}%`, opacity: active === null || active === index ? 1 : 0.45 }} />
                            </div>
                        ))}
                    </div>
                    {shown && active !== null && (
                        <div
                            className="pointer-events-none absolute -top-2 z-10 rounded-lg border border-line bg-surface px-3 py-2 whitespace-nowrap shadow-high"
                            style={{ left: `${((active + 0.5) / days.length) * 100}%`, transform: `translateX(${active < 4 ? '-10%' : active > days.length - 5 ? '-90%' : '-50%'})` }}
                        >
                            <p className="font-semibold tabular-nums">{formatMinutes(shown.minutes)}</p>
                            <p className="text-[13px] text-muted">{dayTitle(shown.date)}, {weekday(shown.date)}. Людей: {shown.people}</p>
                        </div>
                    )}
                </div>
                <div className="col-start-2 mt-2 flex text-xs text-faint tabular-nums" aria-hidden>
                    {days.map((day, index) => <span key={day.date} className={isWeekend(day.date) ? 'flex-1 text-center opacity-60' : 'flex-1 text-center'}>{index % 2 === 0 ? <span className={index % 4 === 0 ? '' : 'max-sm:hidden'}>{Number(day.date.slice(8))}</span> : null}</span>)}
                </div>
            </div>
            <table className="sr-only">
                <caption>Відпрацьовано за день</caption>
                <tbody>{days.map((day) => <tr key={day.date}><th scope="row">{dayTitle(day.date)}</th><td>{formatMinutes(day.minutes)}</td><td>{day.people} людей</td></tr>)}</tbody>
            </table>
        </figure>
    );
}
