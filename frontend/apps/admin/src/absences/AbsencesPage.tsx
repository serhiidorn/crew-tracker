import { periodTitle } from '@crew/core';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { CalendarCheck2, Check } from 'lucide-react';
import { useState } from 'react';
import { toast } from 'sonner';
import { absenceLabels, api } from '../shared';
import { Badge, Button, DataTable, Empty, Failure, FormError, Loading, Page, Panel, PanelHead, PersonCell, ReasonDialog, type Column } from '../ui';

type Item = Awaited<ReturnType<typeof api.absences>>[number];

export function AbsencesPage() {
    const client = useQueryClient();
    const query = useQuery({ queryKey: ['absences'], queryFn: api.absences });
    const [rejecting, setRejecting] = useState<string | null>(null);
    const refresh = () => client.invalidateQueries({ queryKey: ['absences'] });
    const approve = useMutation({ mutationFn: (id: string) => api.decideAbsence(id, true, ''), onSuccess: () => { toast.success('Вихідний погоджено'); }, onSettled: refresh });

    if (query.data === undefined) return <Page title="Вихідні">{query.isError ? <Failure error={query.error} retry={() => void query.refetch()} /> : <Loading />}</Page>;
    const pending = query.data.filter((item) => item.request.status === 'pending');
    const decided = query.data.filter((item) => item.request.status !== 'pending');
    const columns: Column<Item>[] = [
        { key: 'name', title: 'Працівник', sort: (item) => item.name, render: (item) => <PersonCell name={item.name} note={item.crewName} /> },
        { key: 'from', title: 'Дати', sort: (item) => item.request.from, className: 'whitespace-nowrap', render: ({ request }) => periodTitle(request.from, request.to) },
        { key: 'comment', title: 'Коментар', className: 'min-w-48', render: ({ request }) => <>{request.comment}{request.decisionNote !== null && <span className="block text-[13px] text-muted">Відмова: {request.decisionNote}</span>}</> },
        { key: 'status', title: 'Рішення', sort: (item) => item.request.status, render: ({ request }) => <Badge tone={absenceLabels[request.status][0]}>{absenceLabels[request.status][1]}</Badge> },
    ];

    return (
        <Page title="Вихідні" note="Заявки робітники надсилають із Telegram">
            <FormError error={approve.error} />
            <Panel>
                <PanelHead title="Чекають на рішення" note={pending.length === 0 ? 'Усі заявки розглянуто' : `Заявок: ${pending.length}`} />
                {pending.length > 0 && (
                    <ul className="divide-y divide-line border-t border-line">
                        {pending.map(({ name, crewName, request }) => (
                            <li key={request.id} className="flex flex-wrap items-center gap-x-8 gap-y-3 px-5 py-3.5">
                                <span className="w-56"><PersonCell name={name} note={crewName} /></span>
                                <span className="min-w-40 flex-1"><span className="block font-medium">{periodTitle(request.from, request.to)}</span><span className="text-muted">{request.comment === '' ? 'Без коментаря' : request.comment}</span></span>
                                <span className="flex gap-2">
                                    <Button onClick={() => { setRejecting(request.id); }}>Відхилити</Button>
                                    <Button look="main" disabled={approve.isPending} onClick={() => { approve.mutate(request.id); }}><Check />Погодити</Button>
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>
            {decided.length === 0
                ? pending.length === 0 && <Empty icon={CalendarCheck2} title="Заявок ще не було" />
                : <DataTable label="Розглянуті заявки" rows={decided} columns={columns} rowKey={(item) => item.request.id} />}
            {rejecting !== null && <ReasonDialog danger title="Відхилити заявку" action="Відхилити" save={(reason) => api.decideAbsence(rejecting, false, reason)} onDone={() => { setRejecting(null); void refresh(); }} onClose={() => { setRejecting(null); }} />}
        </Page>
    );
}
