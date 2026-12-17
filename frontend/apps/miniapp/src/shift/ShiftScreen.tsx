import type { Presence } from '@crew/api';
import { kyivTime, minutesBetween } from '@crew/core';
import { Check, CheckCircle2, CloudOff, MapPin } from 'lucide-react';
import { useEffect, useState, useSyncExternalStore } from 'react';
import { accountKey, Badge, Button, Card, Empty, Failure, Loading, LocationError, Notice, openLocationSettings, Title, type Tone, type WorkerSite } from '../shared';
import { Photos } from './Photos';
import { queueStore } from './queueStore';
import { useShift } from './useShift';

const LAST_SITE = `site:${accountKey}`;

const presenceLabels: Record<Presence, [Tone, string]> = {
    on_site: ['ok', 'На об’єкті'],
    uncertain: ['warn', 'GPS неточний'],
    off_site: ['bad', 'Поза об’єктом'],
    manual: ['quiet', 'Вніс виконроб'],
};

export function ShiftScreen() {
    const { query, server, state, queue, mark, photo, sites, finishedToday } = useShift();
    const online = useSyncExternalStore(watchOnline, () => navigator.onLine);

    if (query.isPending && queue.pending.length === 0) return <Loading />;
    if (query.isError && query.data === undefined && queue.pending.length === 0) return <Failure error={query.error} retry={() => void query.refetch()} />;

    return (
        <div className="grid gap-4">
            {queue.rejected.length > 0 && (
                <Card className="grid gap-3">
                    <p className="font-semibold text-bad">Відмітку не прийнято</p>
                    {queue.rejected.map(({ mark: item, reason }) => (
                        <p key={item.shiftId + item.kind} className="text-[15px]">
                            {item.kind === 'start' ? 'Початок' : 'Кінець'} о {kyivTime(item.markedAt)}, {item.siteName}. {reason}.
                        </p>
                    ))}
                    <Button look="plain" onClick={() => { queueStore.dismiss(); }}>Зрозуміло</Button>
                </Card>
            )}
            {queue.pending.length > 0 && (
                <Notice tone="warn">
                    <span className="flex gap-3">
                        <CloudOff className="mt-0.5 size-5 shrink-0" aria-hidden />
                        {online ? 'Надсилаємо відмітку. Вона вже збережена в телефоні.' : 'Немає зв’язку. Відмітку збережено в телефоні, вона надійде сама, щойно з’явиться інтернет.'}
                    </span>
                </Notice>
            )}

            {finishedToday !== null && (
                <Notice tone="ok"><span className="flex gap-2"><CheckCircle2 className="size-5 shrink-0" aria-hidden />Зміну завершено о {kyivTime(finishedToday)}</span></Notice>
            )}
            {state.status === 'working' ? (
                <Working
                    startedAt={state.shift.startedAt}
                    siteName={state.shift.siteName}
                    presence={server?.id === state.shift.id ? server.start.presence : null}
                    finish={() => { mark.mutate({ kind: 'finish', shift: state.shift }); }}
                    busy={mark.isPending}
                >
                    <Photos ids={server?.id === state.shift.id ? server.photos : []} shiftId={state.shift.id} upload={photo} offline={!online || state.waiting} />
                </Working>
            ) : (
                <StartForm
                    sites={sites}
                    start={(site) => { mark.mutate({ kind: 'start', siteId: site.id, siteName: site.name }); }}
                    busy={mark.isPending}
                />
            )}

            {mark.isError && (
                <Notice tone="bad">
                    <span className="grid gap-2">
                        {mark.error.message}
                        {mark.error instanceof LocationError && mark.error.canOpenSettings && (
                            <button type="button" className="justify-self-start font-semibold underline" onClick={openLocationSettings}>Відкрити дозволи</button>
                        )}
                    </span>
                </Notice>
            )}
            <p className="flex items-start gap-2 px-1 text-sm leading-snug text-muted">
                <MapPin className="mt-0.5 size-4 shrink-0" aria-hidden />
                Місце визначаємо лише в момент відмітки. Між відмітками за вами ніхто не стежить.
            </p>
        </div>
    );
}

function Working({ startedAt, siteName, presence, finish, busy, children }: {
    startedAt: string;
    siteName: string;
    presence: Presence | null;
    finish: () => void;
    busy: boolean;
    children: React.ReactNode;
}) {
    const minutes = minutesBetween(startedAt, useNow());
    return (
        <section className="live-card grid gap-6 rounded-3xl p-5">
            <div className="flex items-start justify-between gap-3">
                <div>
                    <p className="flex items-center gap-2 text-sm text-white/60">
                        <span className="relative flex size-2" aria-hidden><span className="absolute inset-0 animate-ping rounded-full bg-hivis opacity-70" /><span className="relative size-2 rounded-full bg-hivis" /></span>
                        Ви на зміні
                    </p>
                    <p className="mt-1 text-lg leading-snug font-semibold text-balance">{siteName}</p>
                </div>
                {presence && <Badge tone={presenceLabels[presence][0]}>{presenceLabels[presence][1]}</Badge>}
            </div>
            <div>
                <p className="font-display text-[68px] leading-none font-medium tracking-tight tabular-nums" aria-label={`Минуло ${Math.floor(minutes / 60)} годин ${minutes % 60} хвилин`}>
                    {Math.floor(minutes / 60)}<span className="text-hivis">:</span>{String(minutes % 60).padStart(2, '0')}
                </p>
                <p className="mt-3 text-white/60">Почали о {kyivTime(startedAt)}</p>
            </div>
            {children}
            <Button look="live" busy={busy} onClick={finish} className="!min-h-15 text-[17px]">{busy ? 'Визначаємо місце…' : 'Завершити зміну'}</Button>
        </section>
    );
}

function StartForm({ sites, start, busy }: { sites: ReturnType<typeof useShift>['sites']; start: (site: WorkerSite) => void; busy: boolean }) {
    // People usually come back to the same site, so the last choice is offered first.
    const [chosen, setChosen] = useState(() => localStorage.getItem(LAST_SITE));

    if (sites.data === undefined) return sites.isError ? <Failure error={sites.error} retry={() => void sites.refetch()} /> : <Loading />;
    if (sites.data.length === 0) return <Empty>Поки немає жодного об’єкта. Зверніться до виконроба.</Empty>;
    const site = sites.data.find((item) => item.id === chosen) ?? null;

    return (
        <div className="grid gap-4">
            <Title>Де працюєте сьогодні?</Title>
            <div role="radiogroup" aria-label="Об’єкт" className="grid gap-px overflow-hidden rounded-2xl border border-line bg-line shadow-[var(--shadow-low)]">
                {sites.data.map((item) => (
                    <button
                        key={item.id}
                        type="button"
                        role="radio"
                        aria-checked={item.id === chosen}
                        onClick={() => { setChosen(item.id); }}
                        className={`flex min-h-16 items-center gap-3.5 px-4 py-2.5 text-left transition-colors ${item.id === chosen ? 'bg-sunken' : 'bg-surface'}`}
                    >
                        <span className={`grid size-6 shrink-0 place-items-center rounded-full border-2 ${item.id === chosen ? 'border-ink bg-ink text-bg' : 'border-line-strong'}`}>{item.id === chosen && <Check className="size-3.5" strokeWidth={3} aria-hidden />}</span>
                        <span>
                            <span className="block font-semibold">{item.name}</span>
                            <span className="block text-sm text-muted">{item.address}</span>
                        </span>
                    </button>
                ))}
            </div>
            <Button disabled={!site} busy={busy} onClick={() => {
                if (!site) return;
                localStorage.setItem(LAST_SITE, site.id);
                start(site);
            }} className="!min-h-15 text-[17px]">
                {busy ? 'Визначаємо місце…' : 'Почати зміну'}
            </Button>
        </div>
    );
}

function useNow(): Date {
    const [now, setNow] = useState(() => new Date());
    useEffect(() => {
        const timer = setInterval(() => { setNow(new Date()); }, 5000);
        return () => { clearInterval(timer); };
    }, []);
    return now;
}

function watchOnline(listener: () => void): () => void {
    window.addEventListener('online', listener);
    window.addEventListener('offline', listener);
    return () => {
        window.removeEventListener('online', listener);
        window.removeEventListener('offline', listener);
    };
}
