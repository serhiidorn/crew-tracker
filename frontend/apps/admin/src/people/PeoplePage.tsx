import { useMutation, useQuery } from '@tanstack/react-query';
import { Copy, Ellipsis, Pencil, Plus, Send, Users } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { api, roleLabels, useIsOwner, type Crew, type Person } from '../shared';
import { Badge, Button, cn, DataTable, Dialog, Empty, Failure, FormError, Loading, Menu, MenuItem, Page, PersonCell, type Column } from '../ui';
import { CrewDialog } from './CrewDialog';
import { PersonDialog } from './PersonDialog';

const weekdays = ['пн', 'вт', 'ср', 'чт', 'пт', 'сб', 'нд'];

export function PeoplePage() {
    const isOwner = useIsOwner();
    const people = useQuery({ queryKey: ['people'], queryFn: api.people });
    const crews = useQuery({ queryKey: ['crews'], queryFn: api.crews });
    const [crewId, setCrewId] = useState<string | null>(null);
    const [person, setPerson] = useState<Person | 'new' | null>(null);
    const [crew, setCrew] = useState<Crew | 'new' | null>(null);
    const invite = useMutation({ mutationFn: async (target: Person) => ({ name: target.name, ...(await api.invite(target.id)) }) });

    if (people.data === undefined || crews.data === undefined) {
        const failed = people.isError || crews.isError;
        return <Page title="Люди">{failed ? <Failure error={people.error ?? crews.error} retry={() => { void people.refetch(); void crews.refetch(); }} /> : <Loading />}</Page>;
    }

    const columns: Column<Person>[] = [
        { key: 'name', title: 'Ім’я', sort: (item) => item.name, render: (item) => <PersonCell name={item.name} note={roleLabels[item.role]} /> },
        { key: 'crew', title: 'Бригада', sort: (item) => item.crewName, render: (item) => item.crewName ?? <span className="text-faint">уся компанія</span> },
        { key: 'telegram', title: 'Telegram', sort: (item) => !item.connected, render: (item) => (item.active ? <Badge tone={item.connected ? 'ok' : 'quiet'}>{item.connected ? 'Підключено' : 'Не підключено'}</Badge> : <Badge tone="quiet">Доступ вимкнено</Badge>) },
        ...(isOwner ? [{
            key: 'actions', title: 'Дії', hideTitle: true, className: 'w-0 py-1',
            render: (item: Person) => (
                <Menu trigger={<Button size="iconSmall" look="ghost" aria-label={`Дії: ${item.name}`}><Ellipsis /></Button>}>
                    <MenuItem onSelect={() => { setPerson(item); }}><Pencil />Змінити</MenuItem>
                    {item.active && <MenuItem onSelect={() => { invite.mutate(item); }}><Send />Запросити в Telegram</MenuItem>}
                </Menu>
            ),
        }] : []),
    ];
    const shown = people.data.filter((item) => crewId === null || item.crewId === crewId);

    return (
        <Page title="Люди" note={`Працює: ${people.data.filter((item) => item.active).length}`} actions={isOwner && <><Button onClick={() => { setCrew('new'); }}>Нова бригада</Button><Button look="main" onClick={() => { setPerson('new'); }}><Plus />Додати людину</Button></>}>
            <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
                {crews.data.map((item) => (
                    <div key={item.id} className={cn('relative rounded-xl border bg-surface shadow-low transition-colors', crewId === item.id ? 'border-ink' : 'border-line hover:border-line-strong')}>
                        <button type="button" aria-pressed={crewId === item.id} onClick={() => { setCrewId(crewId === item.id ? null : item.id); }} className="block w-full rounded-xl p-4 text-left">
                            <span className="block font-semibold">{item.name}</span>
                            <span className="mt-0.5 block text-[13px] text-muted">Людей: {people.data.filter((member) => member.crewId === item.id && member.active).length}</span>
                            <span className="block text-[13px] text-muted">З {item.workStart}, {item.workDays.map((day) => weekdays[day - 1]).join(' ')}</span>
                        </button>
                        {isOwner && <Button size="iconSmall" look="ghost" aria-label={`Змінити бригаду ${item.name}`} className="absolute top-2.5 right-2.5" onClick={() => { setCrew(item); }}><Pencil /></Button>}
                    </div>
                ))}
            </div>
            <FormError error={invite.error} />
            {shown.length === 0
                ? <Empty icon={Users} title="Нікого немає">Додайте людину та надішліть їй запрошення.</Empty>
                : <DataTable label="Люди" rows={shown} columns={columns} rowKey={(item) => item.id} dimmed={(item) => !item.active} {...(isOwner ? { onOpen: setPerson } : {})} />}
            {person !== null && <PersonDialog person={person === 'new' ? null : person} crews={crews.data} onClose={() => { setPerson(null); }} />}
            {crew !== null && <CrewDialog crew={crew === 'new' ? null : crew} onClose={() => { setCrew(null); }} />}
            {invite.data && (
                <Dialog title={`Запрошення: ${invite.data.name}`} description="Діє 7 днів і спрацює один раз. Попередні вже не діють." open onClose={() => { invite.reset(); }}>
                    <div className="grid gap-4">
                        <p className="rounded-lg border border-line bg-bg px-3.5 py-2.5 font-medium break-all">{invite.data.link}</p>
                        <p className="text-muted">Код, якщо вводити вручну: <span className="font-semibold text-ink">{invite.data.code}</span></p>
                        <Button look="main" onClick={() => { void navigator.clipboard.writeText(invite.data.link).then(() => { toast.success('Посилання скопійовано'); }); }}><Copy />Скопіювати посилання</Button>
                    </div>
                </Dialog>
            )}
        </Page>
    );
}
