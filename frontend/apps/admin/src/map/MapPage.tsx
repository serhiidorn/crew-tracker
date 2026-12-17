import { kyivTime } from '@crew/core';
import { useQuery } from '@tanstack/react-query';
import { HardHat, TriangleAlert } from 'lucide-react';
import { useState } from 'react';
import { api, presenceLabels, useUiStore } from '../shared';
import { Avatar, Badge, cn, Failure, Skeleton } from '../ui';
import { LiveMap, type OnShift, type Target } from './LiveMap';

export function MapPage() {
    const theme = useUiStore((state) => state.theme);
    const query = useQuery({ queryKey: ['map'], queryFn: api.map, refetchInterval: 60_000 });
    const [target, setTarget] = useState<Target | null>(null);
    const [onlyAlerts, setOnlyAlerts] = useState(false);

    if (query.data === undefined) return query.isError ? <div className="p-8"><Failure error={query.error} retry={() => void query.refetch()} /></div> : <Skeleton className="h-full rounded-none" />;

    const { sites, people } = query.data;
    const alerts = people.filter((person) => person.shift.start.presence !== 'on_site');
    const shown = onlyAlerts ? alerts : people;
    const groups = sites.map((site) => ({ site, people: shown.filter((person) => person.shift.siteId === site.id) })).filter((group) => group.people.length > 0);

    return (
        <div className="relative h-full max-lg:grid max-lg:grid-rows-[55%_45%]">
            <div className="relative h-full"><LiveMap key={theme} data={query.data} target={target} onSelect={setTarget} /></div>
            <aside aria-label="Люди на зміні" className="flex min-h-0 flex-col bg-surface max-lg:border-t max-lg:border-line lg:absolute lg:inset-y-4 lg:right-4 lg:w-80 lg:rounded-2xl lg:border lg:border-line lg:shadow-high">
                <div className="flex items-end justify-between gap-3 border-b border-line p-4">
                    <div>
                        <p className="text-muted">Зараз на зміні</p>
                        <p className="text-[28px] leading-none font-semibold tracking-tight tabular-nums">{people.length}</p>
                    </div>
                    {alerts.length > 0 && (
                        <button type="button" aria-pressed={onlyAlerts} onClick={() => { setOnlyAlerts(!onlyAlerts); }} className={cn('flex h-8 items-center gap-1.5 rounded-lg px-2.5 text-[13px] font-medium transition-colors', onlyAlerts ? 'bg-bad text-surface' : 'bg-bad-soft text-bad')}>
                            <TriangleAlert className="size-3.5" aria-hidden />Увага: {alerts.length}
                        </button>
                    )}
                </div>
                <div className="min-h-0 flex-1 overflow-y-auto py-1.5">
                    {groups.length === 0 && <p className="grid justify-items-center gap-3 px-6 py-12 text-center text-muted"><HardHat className="size-6" aria-hidden />Ніхто ще не почав зміну</p>}
                    {groups.map(({ site, people: here }) => (
                        <section key={site.id} className="px-1.5 py-1">
                            <button type="button" onClick={() => { setTarget({ kind: 'site', id: site.id }); }} className="flex w-full items-center justify-between gap-3 rounded-lg px-2.5 py-1.5 text-left text-[13px] text-muted hover:bg-sunken hover:text-ink">
                                <span className="truncate">{site.name}</span><span className="tabular-nums">{here.length}</span>
                            </button>
                            <ul>{here.map((person) => <PersonLine key={person.personId} person={person} active={target?.id === person.personId} onSelect={() => { setTarget({ kind: 'person', id: person.personId }); }} />)}</ul>
                        </section>
                    ))}
                </div>
                <p className="border-t border-line px-4 py-2.5 text-xs text-muted">Показано місце останньої відмітки, а не стеження</p>
            </aside>
        </div>
    );
}

function PersonLine({ person, active, onSelect }: { person: OnShift; active: boolean; onSelect: () => void }) {
    const { start, startedAt } = person.shift;
    const [tone, label] = presenceLabels[start.presence];
    return (
        <li>
            <button type="button" aria-pressed={active} onClick={onSelect} className={cn('flex w-full items-center gap-2.5 rounded-lg px-2.5 py-1.5 text-left transition-colors hover:bg-sunken', active && 'bg-sunken')}>
                <Avatar name={person.name} small />
                <span className="min-w-0 flex-1">
                    <span className="block truncate font-medium">{person.name}</span>
                    {(start.presence !== 'on_site' || start.deferred) && (
                        <span className="mt-0.5 flex flex-wrap gap-1">
                            {start.presence !== 'on_site' && <Badge tone={tone}>{label}{start.distanceMeters === null ? '' : `, ${start.distanceMeters} м`}</Badge>}
                            {start.deferred && <Badge tone="quiet">Без зв’язку</Badge>}
                        </span>
                    )}
                </span>
                <span className="text-[13px] text-muted tabular-nums">{kyivTime(startedAt)}</span>
            </button>
        </li>
    );
}
