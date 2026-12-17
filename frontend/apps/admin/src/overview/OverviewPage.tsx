import { dayTitle, formatMinutes, kyivDate, kyivTime, percentChange, weekday } from '@crew/core';
import { useQuery } from '@tanstack/react-query';
import { Link } from '@tanstack/react-router';
import { ArrowRight, CheckCheck, Clock4, MapPinOff, ShieldQuestion, TimerOff } from 'lucide-react';
import type { ReactNode } from 'react';
import { api, useIsOwner, type Overview } from '../shared';
import { Avatar, Badge, cn, Failure, Page, Panel, PanelHead, Skeleton, type Tone } from '../ui';
import { HoursChart } from './HoursChart';

const problems = {
    left_open: { icon: TimerOff, tone: 'bad', label: 'Не закрито зміну' },
    off_site: { icon: MapPinOff, tone: 'bad', label: 'Поза об’єктом' },
    uncertain: { icon: ShieldQuestion, tone: 'warn', label: 'GPS неточний' },
    clock: { icon: Clock4, tone: 'warn', label: 'Годинник телефона' },
} as const;

const states: Record<Overview['roster'][number]['state'], [Tone, string]> = {
    missing: ['bad', 'Не вийшов'],
    waiting: ['quiet', 'Ще не час'],
    absent: ['quiet', 'Вихідний'],
    came: ['ok', 'Вийшов'],
};

export function OverviewPage() {
    const isOwner = useIsOwner();
    const query = useQuery({ queryKey: ['overview'], queryFn: api.overview, refetchInterval: 60_000 });
    const absences = useQuery({ queryKey: ['absences'], queryFn: api.absences });
    const today = kyivDate(new Date());
    const title = 'Огляд';
    const note = `${dayTitle(today)}, ${weekday(today)}`;

    if (query.data === undefined) return <Page title={title} note={note}>{query.isError ? <Failure error={query.error} retry={() => void query.refetch()} /> : <Placeholder />}</Page>;

    const { roster, attention, days, onShift } = query.data;
    const missing = roster.filter((entry) => entry.state === 'missing');
    const expected = roster.filter((entry) => entry.state !== 'absent').length;
    const pending = absences.data?.filter((item) => item.request.status === 'pending').length;

    return (
        <Page title={title} note={note}>
            <div className="grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4">
                <Stat to="/map" label="Зараз на зміні" value={onShift} note={`за графіком сьогодні ${expected}`} />
                <Stat to="/people" label="Не вийшли" value={missing.length} note={missing.length === 0 ? 'усі на місці' : missing.slice(0, 2).map((entry) => entry.name).join(', ')} alert={missing.length > 0} />
                <Stat to="/timesheets" label="Потрібна увага" value={attention.length} note="відмітки та незакриті зміни" alert={attention.length > 0} />
                <Stat to="/absences" label="Заявки на вихідні" value={pending ?? '…'} note="чекають на рішення" />
            </div>
            <div className="grid grid-cols-[minmax(0,1fr)] items-start gap-4 xl:grid-cols-[minmax(0,2fr)_minmax(20rem,1fr)]">
                <div className="grid grid-cols-[minmax(0,1fr)] gap-4">
                    <Panel><ChartHead days={days} /><HoursChart days={days} /></Panel>
                    <Attention items={attention} />
                </div>
                <div className="grid gap-4">
                    <Roster entries={roster} />
                    {isOwner && <Activity />}
                </div>
            </div>
        </Page>
    );
}

function Stat({ to, label, value, note, alert = false }: { to: '/map' | '/people' | '/timesheets' | '/absences'; label: string; value: ReactNode; note: string; alert?: boolean }) {
    return (
        <Link to={to} className="group rounded-xl border border-line min-w-0 bg-surface p-4 shadow-low transition-colors hover:border-line-strong sm:p-5">
            <span className="flex items-center justify-between text-muted">{label}<ArrowRight className="size-4 opacity-0 transition-opacity group-hover:opacity-100" aria-hidden /></span>
            <span className={cn('mt-2 block text-[32px] leading-none font-semibold tracking-tight tabular-nums', alert && 'text-bad')}>{value}</span>
            <span className="mt-2 block truncate text-[13px] text-muted">{note}</span>
        </Link>
    );
}

function ChartHead({ days }: { days: Overview['days'] }) {
    const sum = (part: Overview['days']): number => part.reduce((total, day) => total + day.minutes, 0);
    const week = sum(days.slice(-7));
    const change = percentChange(week, sum(days.slice(-14, -7)));
    return (
        <PanelHead
            title="Відпрацьовані години"
            note="Усі бригади, останні чотири тижні"
            actions={(
                <div className="text-right">
                    <p className="font-semibold tabular-nums">{formatMinutes(week)}</p>
                    <p className="text-[13px] text-muted">за 7 днів{change === null ? '' : `, ${change > 0 ? '+' : change < 0 ? '−' : ''}${Math.abs(change)}% до попередніх`}</p>
                </div>
            )}
        />
    );
}

function Attention({ items }: { items: Overview['attention'] }) {
    return (
        <Panel>
            <PanelHead title="Потрібна увага" note="Сьогоднішні відмітки та всі незакриті зміни" />
            {items.length === 0 ? <p className="flex items-center gap-2 px-5 pb-5 text-muted"><CheckCheck className="size-4 text-ok" aria-hidden />Усе гаразд, перевіряти нічого.</p> : (
                <ul className="divide-y divide-line border-t border-line">
                    {items.map(({ personId, name, problem, shift }) => {
                        const { icon: Icon, tone, label } = problems[problem];
                        const far = problem === 'off_site' ? Math.max(shift.start.distanceMeters ?? 0, shift.finish?.distanceMeters ?? 0) : null;
                        return (
                            <li key={shift.id + problem}>
                                <Link to="/timesheets/$month/$personId" params={{ month: shift.date.slice(0, 7), personId }} className="flex items-center gap-4 px-5 py-3 transition-colors hover:bg-bg">
                                    <span className={cn('grid size-8 shrink-0 place-items-center rounded-lg', tone === 'bad' ? 'bg-bad-soft text-bad' : 'bg-warn-soft text-warn')}><Icon className="size-4" aria-hidden /></span>
                                    <span className="min-w-0 flex-1">
                                        <span className="block font-medium">{name}</span>
                                        <span className="block truncate text-[13px] text-muted">{shift.siteName}, початок {shift.date === kyivDate(new Date()) ? '' : `${dayTitle(shift.date)} `}о {kyivTime(shift.startedAt)}</span>
                                    </span>
                                    <Badge tone={tone}>{label}{far === null ? '' : `, ${far} м`}</Badge>
                                </Link>
                            </li>
                        );
                    })}
                </ul>
            )}
        </Panel>
    );
}

function Roster({ entries }: { entries: Overview['roster'] }) {
    const order = ['missing', 'waiting', 'absent', 'came'];
    const sorted = [...entries].sort((a, b) => order.indexOf(a.state) - order.indexOf(b.state));
    const came = entries.filter((entry) => entry.state === 'came').length;
    return (
        <Panel>
            <PanelHead title="Сьогодні за графіком" note={entries.length === 0 ? 'Вихідний день' : `Вийшли ${came} з ${entries.length}`} />
            {entries.length > 0 && (
                <>
                    <div className="mx-5 mb-3 h-1.5 overflow-hidden rounded-full bg-sunken" aria-hidden><div className="h-full rounded-full bg-chart" style={{ width: `${(came / entries.length) * 100}%` }} /></div>
                    <ul className="max-h-80 overflow-y-auto pb-2">
                        {sorted.map((entry) => (
                            <li key={entry.personId} className="flex items-center gap-3 px-5 py-1.5">
                                <Avatar name={entry.name} small />
                                <span className="min-w-0 flex-1 truncate">{entry.name}</span>
                                <Badge tone={states[entry.state][0]}>{states[entry.state][1]}</Badge>
                            </li>
                        ))}
                    </ul>
                </>
            )}
        </Panel>
    );
}

function Activity() {
    const query = useQuery({ queryKey: ['audit', 'latest'], queryFn: () => api.audit(null) });
    const entries = query.data?.entries.slice(0, 5) ?? [];
    if (entries.length === 0) return null;
    return (
        <Panel>
            <PanelHead title="Останні зміни" actions={<Link to="/audit" className="text-[13px] font-medium text-muted hover:text-ink">Увесь журнал</Link>} />
            <ol className="grid gap-3.5 px-5 pb-5">
                {entries.map((entry) => (
                    <li key={entry.id} className="text-[13px]">
                        <p>{entry.summary}</p>
                        <p className="text-muted">{entry.actorName}, {dayTitle(kyivDate(new Date(entry.at)))} о {kyivTime(entry.at)}</p>
                    </li>
                ))}
            </ol>
        </Panel>
    );
}

function Placeholder() {
    return (
        <>
            <div className="grid grid-cols-2 gap-4 xl:grid-cols-4">{Array.from({ length: 4 }, (_, index) => <Panel key={index} className="grid gap-3 p-5"><Skeleton className="h-4 w-28" /><Skeleton className="h-8 w-16" /><Skeleton className="h-3.5 w-36" /></Panel>)}</div>
            <Panel className="p-5"><Skeleton className="h-64" /></Panel>
        </>
    );
}
