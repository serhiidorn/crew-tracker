import { kyivMonth } from '@crew/core';
import { useQuery } from '@tanstack/react-query';
import { useNavigate } from '@tanstack/react-router';
import { Command } from 'cmdk';
import { Building2, Moon, Search, Sun } from 'lucide-react';
import { useEffect } from 'react';
import { api, useUiStore } from '../shared';
import { Avatar } from '../ui';
import { sectionsFor } from './navigation';

const item = 'flex h-10 cursor-pointer items-center gap-3 rounded-lg px-3 data-[selected=true]:bg-sunken [&>svg]:size-4 [&>svg]:text-muted';
const heading = '[&_[cmdk-group-heading]]:px-3 [&_[cmdk-group-heading]]:pt-3 [&_[cmdk-group-heading]]:pb-1.5 [&_[cmdk-group-heading]]:text-xs [&_[cmdk-group-heading]]:font-medium [&_[cmdk-group-heading]]:text-faint';

/** Ctrl+K: jump to any section, person or site without the mouse. */
export function CommandPalette({ open, setOpen, isOwner }: { open: boolean; setOpen: (open: boolean) => void; isOwner: boolean }) {
    const navigate = useNavigate();
    const { theme, setTheme } = useUiStore();
    const people = useQuery({ queryKey: ['people'], queryFn: api.people, enabled: open });
    const sites = useQuery({ queryKey: ['sites'], queryFn: api.sites, enabled: open });

    useEffect(() => {
        const onKey = (event: KeyboardEvent): void => {
            if ((event.ctrlKey || event.metaKey) && event.code === 'KeyK') {
                event.preventDefault();
                setOpen(!open);
            }
        };
        document.addEventListener('keydown', onKey);
        return () => { document.removeEventListener('keydown', onKey); };
    }, [open, setOpen]);

    const run = (action: () => unknown) => () => { setOpen(false); void action(); };

    return (
        <Command.Dialog
            open={open}
            onOpenChange={setOpen}
            label="Пошук"
            filter={(value, search) => (value.toLocaleLowerCase('uk').includes(search.trim().toLocaleLowerCase('uk')) ? 1 : 0)}
            overlayClassName="fixed inset-0 z-40 bg-[#0e1012]/40 backdrop-blur-[2px] animate-in fade-in"
            contentClassName="fixed top-[14vh] left-1/2 z-50 w-[min(36rem,calc(100vw-2rem))] -translate-x-1/2 overflow-hidden rounded-2xl border border-line bg-surface shadow-high animate-in fade-in zoom-in-[0.98] duration-150"
        >
            <div className="flex items-center gap-3 border-b border-line px-4">
                <Search className="size-4 text-faint" aria-hidden />
                <Command.Input placeholder="Людина, об’єкт або розділ" className="h-13 w-full bg-transparent text-[15px] outline-none placeholder:text-faint" />
            </div>
            <Command.List className="max-h-[min(26rem,60vh)] overflow-y-auto p-2">
                <Command.Empty className="px-3 py-8 text-center text-muted">Нічого не знайдено</Command.Empty>
                <Command.Group heading="Розділи" className={heading}>
                    {sectionsFor(isOwner).flatMap(({ links }) => links).map(({ to, label, icon: Icon }) => (
                        <Command.Item key={to} value={`розділ ${label}`} className={item} onSelect={run(() => navigate({ to }))}><Icon />{label}</Command.Item>
                    ))}
                </Command.Group>
                <Command.Group heading="Люди" className={heading}>
                    {people.data?.filter((person) => person.active).map((person) => (
                        <Command.Item key={person.id} value={`${person.name} ${person.crewName ?? ''}`} className={item} onSelect={run(() => navigate({ to: '/timesheets/$month/$personId', params: { month: kyivMonth(new Date()), personId: person.id } }))}>
                            <Avatar name={person.name} small />{person.name}<span className="ml-auto text-[13px] text-muted">{person.crewName}</span>
                        </Command.Item>
                    ))}
                </Command.Group>
                <Command.Group heading="Об’єкти" className={heading}>
                    {sites.data?.map((site) => <Command.Item key={site.id} value={`${site.name} ${site.address}`} className={item} onSelect={run(() => navigate({ to: '/sites' }))}><Building2 />{site.name}</Command.Item>)}
                </Command.Group>
                <Command.Group heading="Вигляд" className={heading}>
                    <Command.Item value="тема темна світла" className={item} onSelect={run(() => { setTheme(theme === 'dark' ? 'light' : 'dark'); })}>
                        {theme === 'dark' ? <Sun /> : <Moon />}{theme === 'dark' ? 'Світла тема' : 'Темна тема'}
                    </Command.Item>
                </Command.Group>
            </Command.List>
        </Command.Dialog>
    );
}
