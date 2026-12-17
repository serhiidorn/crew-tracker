import { addMonths, kyivMonth } from '@crew/core';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Link, Outlet } from '@tanstack/react-router';
import { ChevronsUpDown, LogOut, Menu as MenuIcon, Moon, Search, Sun, X } from 'lucide-react';
import { useState } from 'react';
import { api, roleLabels, useLiveUpdates, useUiStore, type Me } from '../shared';
import { Button, cn, Menu, MenuItem, Tooltip } from '../ui';
import { CommandPalette } from './CommandPalette';
import { sectionsFor } from './navigation';

export function Layout({ me }: { me: Me }) {
    const [menuOpen, setMenuOpen] = useState(false);
    const [searchOpen, setSearchOpen] = useState(false);
    const isOwner = me.role === 'owner';

    return (
        <div className="grid h-dvh grid-cols-[minmax(0,1fr)] lg:grid-cols-[15.5rem_minmax(0,1fr)]">
            {menuOpen && <div className="fixed inset-0 z-30 bg-[#0e1012]/50 lg:hidden" onClick={() => { setMenuOpen(false); }} aria-hidden />}
            <Sidebar me={me} open={menuOpen} close={() => { setMenuOpen(false); }} />
            <div className="grid min-h-0 grid-rows-[auto_minmax(0,1fr)]">
                <TopBar openMenu={() => { setMenuOpen(true); }} openSearch={() => { setSearchOpen(true); }} />
                <main className="min-h-0 overflow-y-auto"><Outlet /></main>
            </div>
            <CommandPalette open={searchOpen} setOpen={setSearchOpen} isOwner={isOwner} />
        </div>
    );
}

function Sidebar({ me, open, close }: { me: Me; open: boolean; close: () => void }) {
    const client = useQueryClient();
    const logout = useMutation({ mutationFn: api.logout, onSettled: () => client.resetQueries() });
    const counts = useCounts(me.role === 'owner');

    return (
        <aside className={cn('fixed inset-y-0 left-0 z-40 flex w-64 flex-col bg-[#101214] text-white/70 transition-transform lg:static lg:w-auto lg:translate-x-0', !open && 'max-lg:invisible max-lg:-translate-x-full')}>
            <div className="flex h-16 shrink-0 items-center justify-between gap-3 px-5">
                <span className="flex items-center gap-2.5">
                    <svg viewBox="0 0 28 28" className="size-7" aria-hidden><rect width="28" height="28" rx="8" fill="#c8ee1e" /><path d="M7 9.5h14M7 14h10M7 18.5h6" stroke="#14171a" strokeWidth="2.6" strokeLinecap="round" /></svg>
                    <span className="font-display text-[13px] leading-none font-semibold text-white">Сьомий ярус</span>
                </span>
                <button type="button" aria-label="Закрити меню" onClick={close} className="grid size-9 place-items-center rounded-lg hover:bg-white/10 lg:hidden"><X className="size-5" /></button>
            </div>
            <nav aria-label="Розділи" className="grid flex-1 content-start gap-5 overflow-y-auto px-3 py-2">
                {sectionsFor(me.role === 'owner').map(({ group, links }) => (
                    <div key={group} className="grid gap-0.5">
                        <p className="px-3 pb-1 text-xs text-white/40">{group}</p>
                        {links.map(({ to, label, icon: Icon }) => (
                            <Link
                                key={to}
                                to={to}
                                onClick={close}
                                activeOptions={{ exact: to === '/' }}
                                className="group relative flex h-9 items-center gap-3 rounded-lg px-3 transition-colors hover:bg-white/6 hover:text-white"
                                activeProps={{ className: 'bg-white/10 font-medium text-white before:absolute before:inset-y-2 before:left-0 before:w-[3px] before:rounded-full before:bg-hivis' }}
                            >
                                <Icon className="size-[17px] opacity-80" aria-hidden />
                                {label}
                                {(counts[to] ?? 0) > 0 && <span className="ml-auto rounded-md bg-white/12 px-1.5 text-xs leading-5 font-medium text-white tabular-nums">{counts[to]}</span>}
                            </Link>
                        ))}
                    </div>
                ))}
            </nav>
            <div className="border-t border-white/8 p-3">
                <Menu trigger={(
                    <button type="button" className="flex w-full items-center gap-3 rounded-lg p-2 text-left hover:bg-white/6">
                        <span className="grid size-8 shrink-0 place-items-center rounded-full bg-white/12 text-xs font-semibold text-white" aria-hidden>{me.name.split(' ').map((word) => word[0]).join('')}</span>
                        <span className="min-w-0 flex-1">
                            <span className="block truncate font-medium text-white">{me.name}</span>
                            <span className="block text-xs text-white/50">{me.crewName ?? roleLabels[me.role]}</span>
                        </span>
                        <ChevronsUpDown className="size-4 opacity-50" aria-hidden />
                    </button>
                )}
                >
                    <MenuItem danger onSelect={() => { logout.mutate(); }}><LogOut />Вийти</MenuItem>
                </Menu>
            </div>
        </aside>
    );
}

/** Numbers next to the sections: how much waits for a decision. */
function useCounts(isOwner: boolean): Partial<Record<string, number>> {
    const lastMonth = addMonths(kyivMonth(new Date()), -1);
    const absences = useQuery({ queryKey: ['absences'], queryFn: api.absences, refetchInterval: 60_000 });
    const sheets = useQuery({ queryKey: ['timesheets', lastMonth], queryFn: () => api.timesheets(lastMonth), enabled: isOwner });
    return {
        '/absences': absences.data?.filter((item) => item.request.status === 'pending').length,
        '/timesheets': sheets.data?.filter((row) => row.status === 'submitted').length,
    } as Partial<Record<string, number>>;
}

function TopBar({ openMenu, openSearch }: { openMenu: () => void; openSearch: () => void }) {
    const live = useLiveUpdates();
    const { theme, setTheme } = useUiStore();
    return (
        <header className="flex h-14 items-center gap-3 border-b border-line bg-surface px-4 lg:px-8">
            <Button look="ghost" size="icon" aria-label="Меню" onClick={openMenu} className="-ml-2 lg:hidden"><MenuIcon /></Button>
            <button type="button" onClick={openSearch} className="flex h-9 w-full max-w-sm items-center gap-2.5 rounded-lg border border-line bg-bg px-3 text-faint transition-colors hover:border-line-strong">
                <Search className="size-4" aria-hidden />
                Пошук
                <kbd className="ml-auto hidden rounded border border-line bg-surface px-1.5 font-sans text-xs leading-5 sm:block">Ctrl K</kbd>
            </button>
            <div className="ml-auto flex items-center gap-3">
                <Tooltip text={live ? 'Зміни з’являються самі, оновлювати сторінку не потрібно' : 'Дані можуть бути застарілими'}>
                    <span tabIndex={0} role="status" className="flex items-center gap-2 text-[13px] whitespace-nowrap text-muted">
                        <span className="relative flex size-2" aria-hidden>
                            {live && <span className="absolute inset-0 animate-ping rounded-full bg-ok opacity-60" />}
                            <span className={cn('relative size-2 rounded-full', live ? 'bg-ok' : 'bg-line-strong')} />
                        </span>
                        <span className="max-sm:sr-only">{live ? 'Наживо' : 'З’єднуємося'}</span>
                    </span>
                </Tooltip>
                <Button look="ghost" size="icon" aria-label={theme === 'dark' ? 'Світла тема' : 'Темна тема'} onClick={() => { setTheme(theme === 'dark' ? 'light' : 'dark'); }}>{theme === 'dark' ? <Sun /> : <Moon />}</Button>
            </div>
        </header>
    );
}
