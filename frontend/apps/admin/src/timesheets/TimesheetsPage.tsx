import { crewsOf, daysOf, filterTimesheet, formatMinutes, formatMinutesShort, isWeekend, kyivDate, kyivMonth, nextSort, noFilter, readyToSubmit, sortBy, toggleAll, totalMinutes, type Sort, type TimesheetStatus } from '@crew/core';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link } from '@tanstack/react-router';
import { ArrowDown, ArrowUp, Search, TriangleAlert, X } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { api, MonthSwitch, statusLabels, useIsOwner, useUiStore, type TimesheetRow } from '../shared';
import { Avatar, Badge, Button, cn, control, Empty, Failure, Loading, Page, Panel, Select, Tooltip } from '../ui';

export function TimesheetsPage() {
    const { month, filter } = useUiStore();
    const query = useQuery({ queryKey: ['timesheets', month], queryFn: () => api.timesheets(month) });
    const [selected, setSelected] = useState<Set<string>>(new Set());
    const all = query.data ?? [];
    const rows = filterTimesheet(all, filter);

    return (
        <Page title="Табель" note={query.data && `Людей: ${rows.length}, разом ${formatMinutes(totalMinutes(rows))}`} actions={<MonthSwitch />}>
            <div className="flex flex-wrap items-center justify-between gap-3">
                <Filters all={all} />
                <Actions rows={rows} selected={selected} month={month} clear={() => { setSelected(new Set()); }} />
            </div>
            {query.data === undefined
                ? query.isError ? <Failure error={query.error} retry={() => void query.refetch()} /> : <Loading rows={10} />
                : rows.length === 0 ? <Empty icon={Search} title="Нікого не знайдено">Змініть фільтри або оберіть інший місяць.</Empty>
                    : <Grid rows={rows} month={month} selected={selected} onSelect={setSelected} />}
        </Page>
    );
}

const ANY = 'any';

function Filters({ all }: { all: TimesheetRow[] }) {
    const { filter, setFilter } = useUiStore();
    const changed = JSON.stringify(filter) !== JSON.stringify(noFilter);
    return (
        <div className="flex flex-wrap items-center gap-2">
            <div className="relative">
                <Search className="pointer-events-none absolute top-2.5 left-3 size-4 text-faint" aria-hidden />
                <input type="search" aria-label="Пошук за іменем" placeholder="Знайти людину" value={filter.search} onChange={(event) => { setFilter({ search: event.target.value }); }} className={cn(control, 'w-52 pl-9')} />
            </div>
            <Select aria-label="Бригада" className="w-44" value={filter.crew ?? ANY} onChange={(crew) => { setFilter({ crew: crew === ANY ? null : crew }); }} options={[{ value: ANY, label: 'Усі бригади' }, ...crewsOf(all).map((crew) => ({ value: crew, label: crew }))]} />
            <Select
                aria-label="Стан"
                className="w-40"
                value={filter.status ?? ANY}
                onChange={(status) => { setFilter({ status: status === ANY ? null : status as TimesheetStatus }); }}
                options={[{ value: ANY, label: 'Будь-який стан' }, ...(Object.keys(statusLabels) as TimesheetStatus[]).map((status) => ({ value: status, label: statusLabels[status][1] }))]}
            />
            <button type="button" aria-pressed={filter.onlyAttention} onClick={() => { setFilter({ onlyAttention: !filter.onlyAttention }); }} className={cn('flex h-9 items-center gap-2 rounded-lg border px-3 shadow-low transition-colors', filter.onlyAttention ? 'border-ink bg-ink text-bg' : 'border-line bg-surface hover:border-line-strong')}>
                <TriangleAlert className="size-4" aria-hidden />Потрібна увага
            </button>
            {changed && <Button look="ghost" onClick={() => { setFilter(noFilter); }}><X />Скинути</Button>}
        </div>
    );
}

/** Acts on the chosen rows, or on everyone who is ready when nothing is chosen. */
function Actions({ rows, selected, month, clear }: { rows: TimesheetRow[]; selected: ReadonlySet<string>; month: string; clear: () => void }) {
    const client = useQueryClient();
    const isOwner = useIsOwner();
    const scope = rows.some((row) => selected.has(row.personId)) ? rows.filter((row) => selected.has(row.personId)) : rows;
    const toSubmit = readyToSubmit(scope, month, kyivMonth(new Date()));
    const toApprove = isOwner ? scope.filter((row) => row.status === 'submitted') : [];
    const run = useMutation({
        mutationFn: async ({ people, action }: { people: TimesheetRow[]; action: typeof api.submitSheet }) => {
            const results = await Promise.allSettled(people.map((row) => action(month, row.personId)));
            return { done: results.filter((result) => result.status === 'fulfilled').length, total: people.length };
        },
        onSuccess: ({ done, total }) => {
            if (done === total) toast.success(`Готово, табелів: ${done}`);
            else toast.error(`Виконано ${done} з ${total}, решту перевірте окремо`);
            clear();
        },
        onSettled: () => client.invalidateQueries({ queryKey: ['timesheets'] }),
    });

    return (
        <div className="flex flex-wrap gap-2">
            {toSubmit.length > 0 && <Button busy={run.isPending} onClick={() => { run.mutate({ people: toSubmit, action: api.submitSheet }); }}>Подати ({toSubmit.length})</Button>}
            {toApprove.length > 0 && <Button look="main" busy={run.isPending} onClick={() => { run.mutate({ people: toApprove, action: api.approveSheet }); }}>Затвердити подані ({toApprove.length})</Button>}
        </div>
    );
}

const sorters = {
    name: (row: TimesheetRow) => row.name,
    minutes: (row: TimesheetRow) => row.minutes,
    status: (row: TimesheetRow) => ['submitted', 'open', 'approved'].indexOf(row.status),
};

function Grid({ rows, month, selected, onSelect }: { rows: TimesheetRow[]; month: string; selected: ReadonlySet<string>; onSelect: (selected: Set<string>) => void }) {
    const [sort, setSort] = useState<Sort<keyof typeof sorters> | null>(null);
    const days = daysOf(month);
    const today = kyivDate(new Date());
    const sorted = sort ? sortBy(rows, sorters[sort.key], sort.descending) : rows;
    const ids = rows.map((row) => row.personId);
    const perDay = days.map((day) => rows.reduce((sum, row) => sum + (row.days[day] ?? 0), 0));

    const head = (key: keyof typeof sorters, title: string) => (
        <button type="button" onClick={() => { setSort(nextSort(sort, key)); }} className={cn('inline-flex items-center gap-1 hover:text-ink', sort?.key === key && 'text-ink')}>
            {title}{sort?.key === key && (sort.descending ? <ArrowDown className="size-3.5" /> : <ArrowUp className="size-3.5" />)}
        </button>
    );

    return (
        <Panel className="overflow-x-auto">
            <table aria-label="Години по днях" className="w-full border-separate border-spacing-0 text-[13px] [&_td]:border-b [&_td]:border-line [&_th]:border-b [&_th]:border-line">
                <thead className="text-muted">
                    <tr>
                        <th scope="col" className="sticky left-0 z-10 min-w-60 bg-surface px-4 py-2.5 text-left font-medium shadow-[1px_0_0_var(--line)]">
                            <span className="flex items-center gap-3">
                                <input type="checkbox" aria-label="Обрати всіх" className="size-4 accent-ink" checked={ids.length > 0 && ids.every((id) => selected.has(id))} onChange={() => { onSelect(toggleAll(selected, ids)); }} />
                                {head('name', 'Працівник')}
                            </span>
                        </th>
                        <th scope="col" className="px-3 py-2.5 text-right font-medium">{head('minutes', 'Разом')}</th>
                        <th scope="col" className="px-3 py-2.5 text-left font-medium">{head('status', 'Стан')}</th>
                        {days.map((day) => (
                            <th key={day} scope="col" className={cn('min-w-11 px-0.5 py-2.5 text-center font-medium tabular-nums', isWeekend(day) && 'text-faint')}>
                                <span className={cn(day === today && 'rounded-md bg-ink px-1.5 py-0.5 text-bg')}>{Number(day.slice(8))}</span>
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody>
                    {sorted.map((row) => {
                        const chosen = selected.has(row.personId);
                        const back = chosen ? 'bg-sunken' : 'bg-surface group-hover:bg-bg';
                        return (
                            <tr key={row.personId} className={cn('group transition-colors', chosen ? 'bg-sunken' : 'hover:bg-bg')}>
                                <th scope="row" className={cn('sticky left-0 z-10 px-4 py-2 text-left font-normal shadow-[1px_0_0_var(--line)]', back)}>
                                    <span className="flex items-center gap-3">
                                        <input type="checkbox" aria-label={`Обрати: ${row.name}`} className="size-4 accent-ink" checked={chosen} onChange={() => { onSelect(toggleAll(selected, [row.personId])); }} />
                                        <Avatar name={row.name} small />
                                        <Link to="/timesheets/$month/$personId" params={{ month, personId: row.personId }} className="min-w-0">
                                            <span className="block text-sm font-medium whitespace-nowrap underline-offset-4 hover:underline">{row.name}</span>
                                            <span className="block whitespace-nowrap text-muted">{row.crewName}</span>
                                        </Link>
                                        {row.attention > 0 && (
                                            <Tooltip text={`Змін, які варто перевірити: ${row.attention}`}>
                                                <span tabIndex={0} className="ml-auto inline-flex items-center gap-1 rounded-md text-warn"><TriangleAlert className="size-3.5" aria-hidden />{row.attention}</span>
                                            </Tooltip>
                                        )}
                                    </span>
                                </th>
                                <td className="px-3 text-right text-sm font-semibold whitespace-nowrap tabular-nums">{formatMinutesShort(row.minutes)}</td>
                                <td className="px-3"><Badge tone={statusLabels[row.status][0]}>{statusLabels[row.status][1]}</Badge></td>
                                {days.map((day) => <DayCell key={day} minutes={row.days[day]} weekend={isWeekend(day)} />)}
                            </tr>
                        );
                    })}
                </tbody>
                <tfoot>
                    <tr className="font-medium text-muted [&>*]:!border-b-0">
                        <th scope="row" className="sticky left-0 z-10 bg-surface px-4 py-2.5 text-left font-medium shadow-[1px_0_0_var(--line)]">Разом за день</th>
                        <td className="px-3 text-right text-sm font-semibold text-ink tabular-nums">{formatMinutesShort(totalMinutes(rows))}</td>
                        <td />
                        {perDay.map((minutes, index) => <td key={days[index]} className="px-0.5 text-center tabular-nums">{minutes === 0 ? '' : Math.round(minutes / 60)}</td>)}
                    </tr>
                </tfoot>
            </table>
        </Panel>
    );
}

function DayCell({ minutes, weekend }: { minutes: number | undefined; weekend: boolean }) {
    return (
        <td className={cn('px-0.5 text-center tabular-nums', weekend && 'bg-bg/70')}>
            {minutes === undefined ? null : minutes === 0
                ? <span title="Зміна триває" className="inline-block size-2 rounded-full bg-ok"><span className="sr-only">триває</span></span>
                : formatMinutesShort(minutes)}
        </td>
    );
}
