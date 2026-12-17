import type { Site } from '@crew/api';
import { useQuery } from '@tanstack/react-query';
import { Building2, Pencil, Plus } from 'lucide-react';
import { useState } from 'react';
import { api, useIsOwner } from '../shared';
import { Badge, Button, DataTable, Empty, Failure, Loading, Page, type Column } from '../ui';
import { SiteDialog } from './SiteDialog';

export function SitesPage() {
    const isOwner = useIsOwner();
    const query = useQuery({ queryKey: ['sites'], queryFn: api.sites });
    const live = useQuery({ queryKey: ['map'], queryFn: api.map });
    const [editing, setEditing] = useState<Site | 'new' | null>(null);
    const peopleOn = (site: Site): number => live.data?.people.filter((person) => person.shift.siteId === site.id).length ?? 0;
    const add = isOwner && <Button look="main" onClick={() => { setEditing('new'); }}><Plus />Додати об’єкт</Button>;

    const columns: Column<Site>[] = [
        { key: 'name', title: 'Об’єкт', sort: (site) => site.name, render: (site) => <><span className="block font-medium">{site.name}</span><span className="text-[13px] text-muted">{site.address}</span></> },
        { key: 'people', title: 'Зараз працюють', numeric: true, sort: peopleOn, render: (site) => (peopleOn(site) === 0 ? <span className="text-faint">0</span> : peopleOn(site)) },
        { key: 'radius', title: 'Радіус', numeric: true, sort: (site) => site.radiusMeters, render: (site) => `${site.radiusMeters} м` },
        { key: 'active', title: 'Стан', sort: (site) => !site.active, render: (site) => <Badge tone={site.active ? 'ok' : 'quiet'}>{site.active ? 'Працює' : 'Закрито'}</Badge> },
        ...(isOwner ? [{ key: 'actions', title: 'Дії', hideTitle: true, className: 'w-0 py-1', render: (site: Site) => <Button size="iconSmall" look="ghost" aria-label={`Змінити: ${site.name}`} onClick={() => { setEditing(site); }}><Pencil /></Button> }] : []),
    ];

    return (
        <Page title="Об’єкти" note="Точка на карті та радіус, у якому відмітка вважається відміткою на об’єкті" actions={add}>
            {query.data === undefined
                ? query.isError ? <Failure error={query.error} retry={() => void query.refetch()} /> : <Loading rows={5} />
                : query.data.length === 0 ? <Empty icon={Building2} title="Ще немає об’єктів" action={add}>Без них робітники не зможуть почати зміну.</Empty>
                    : <DataTable label="Об’єкти" rows={query.data} columns={columns} rowKey={(site) => site.id} dimmed={(site) => !site.active} {...(isOwner ? { onOpen: setEditing } : {})} />}
            {editing !== null && <SiteDialog site={editing === 'new' ? null : editing} near={query.data?.[0] ?? null} onClose={() => { setEditing(null); }} />}
        </Page>
    );
}
