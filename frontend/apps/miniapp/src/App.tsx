import { ApiError } from '@crew/api';
import { useQuery } from '@tanstack/react-query';
import { CalendarDays, Clock3, HardHat, Wallet } from 'lucide-react';
import { useState } from 'react';
import { AbsencesScreen } from './absences';
import { HoursScreen } from './hours';
import { InvitationScreen } from './invitation';
import { MoneyScreen } from './money';
import { api, Card, Failure, Loading, Title } from './shared';
import { ShiftScreen, useMarkDelivery } from './shift';

const tabs = [
    { id: 'shift', label: 'Зміна', icon: HardHat, screen: ShiftScreen },
    { id: 'hours', label: 'Години', icon: Clock3, screen: HoursScreen },
    { id: 'money', label: 'Гроші', icon: Wallet, screen: MoneyScreen },
    { id: 'absences', label: 'Вихідні', icon: CalendarDays, screen: AbsencesScreen },
] as const;

export function App() {
    const [active, setActive] = useState<(typeof tabs)[number]['id']>('shift');
    useMarkDelivery();
    const me = useQuery({ queryKey: ['me'], queryFn: api.me });

    const code = me.error instanceof ApiError && me.error.status === 401 ? me.error.code : null;
    if (code === 'not_invited') return <Page><InvitationScreen accepted={() => void me.refetch()} /></Page>;
    if (code !== null) return <Page><Card className="mt-8 grid gap-2 !p-5"><Title>Немає доступу</Title><p className="text-muted">{me.error?.message}.</p></Card></Page>;
    if (me.data === undefined) return <Page>{me.isError ? <Failure error={me.error} retry={() => void me.refetch()} /> : <Loading />}</Page>;

    const Screen = tabs.find((tab) => tab.id === active)?.screen ?? ShiftScreen;
    return (
        <Page>
            <header className="mb-5 flex items-baseline justify-between gap-3 text-sm">
                <span className="font-semibold">{me.data.name}</span>
                <span className="text-muted">{me.data.crewName}</span>
            </header>
            <main><Screen /></main>
            <nav aria-label="Розділи" className="fixed inset-x-0 bottom-0 border-t border-line bg-surface/95 backdrop-blur pb-[env(safe-area-inset-bottom)]">
                <div className="mx-auto grid max-w-lg grid-cols-4">
                    {tabs.map(({ id, label, icon: Icon }) => (
                        <button
                            key={id}
                            type="button"
                            aria-current={id === active ? 'page' : undefined}
                            onClick={() => { setActive(id); window.scrollTo(0, 0); }}
                            className={`relative grid min-h-16 place-items-center content-center gap-1 text-xs ${id === active ? 'font-semibold text-ink before:absolute before:top-0 before:h-[3px] before:w-9 before:rounded-b-full before:bg-ink' : 'text-muted'}`}
                        >
                            <Icon className="size-[22px]" strokeWidth={id === active ? 2.3 : 1.8} aria-hidden />
                            {label}
                        </button>
                    ))}
                </div>
            </nav>
        </Page>
    );
}

function Page({ children }: { children: React.ReactNode }) {
    return <div className="mx-auto max-w-lg px-4 pt-4 pb-28">{children}</div>;
}
