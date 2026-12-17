import type { Statement } from '@crew/api';
import { dayTitle, formatMinutes, formatMoney, kyivMonth } from '@crew/core';
import { useQuery } from '@tanstack/react-query';
import { useState } from 'react';
import { api, Card, Failure, Loading, MonthSwitch } from '../shared';

export function MoneyScreen() {
    const [month, setMonth] = useState(() => kyivMonth(new Date()));
    const query = useQuery({ queryKey: ['balance', month], queryFn: () => api.balance(month) });

    return (
        <div className="grid gap-4">
            <MonthSwitch month={month} onChange={setMonth} />
            {query.data === undefined
                ? query.isError ? <Failure error={query.error} retry={() => void query.refetch()} /> : <Loading />
                : <Balance statement={query.data} />}
        </div>
    );
}

function Balance({ statement: s }: { statement: Statement }) {
    const lines: [string, number][] = [
        ['Залишок на початок місяця', s.opening],
        [`Нараховано за ${formatMinutes(s.minutes)}`, s.accrued],
        ['Аванси', -s.advances],
        ['Виплати', -s.payouts],
    ];
    return (
        <>
            <Card className="grid gap-5 !p-5">
                <div>
                    <p className="text-muted">{s.closing < 0 ? 'Ви винні компанії' : 'До виплати'}</p>
                    <p className={`mt-1 text-[38px] leading-tight font-semibold tracking-tight tabular-nums ${s.closing < 0 ? 'text-bad' : ''}`}>{formatMoney(Math.abs(s.closing))}</p>
                </div>
                <dl className="grid gap-2.5 border-t border-line pt-4">
                    {lines.map(([label, amount]) => (
                        <div key={label} className="flex justify-between gap-4">
                            <dt className="text-muted">{label}</dt>
                            <dd className="shrink-0 tabular-nums">{formatMoney(amount === 0 ? 0 : amount)}</dd>
                        </div>
                    ))}
                </dl>
                {s.hourly !== null && <p className="text-sm text-muted">Ставка {formatMoney(s.hourly)} за годину</p>}
            </Card>
            {s.entries.length > 0 && (
                <ul className="grid gap-px overflow-hidden rounded-2xl border border-line bg-line shadow-[var(--shadow-low)]">
                    {s.entries.map((entry) => (
                        <li key={entry.id} className="flex items-baseline justify-between gap-4 bg-surface px-4 py-3">
                            <div>
                                <p className="font-semibold">{entry.reversalOf ? 'Скасування' : entry.kind === 'advance' ? 'Аванс' : 'Виплата'}</p>
                                <p className="text-sm text-muted">{dayTitle(entry.date)}</p>
                            </div>
                            <span className={`shrink-0 tabular-nums ${entry.reversed ? 'text-muted line-through' : ''}`}>{formatMoney(entry.amount)}</span>
                        </li>
                    ))}
                </ul>
            )}
        </>
    );
}
