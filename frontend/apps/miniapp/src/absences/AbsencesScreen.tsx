import { errorMessage, type Absence } from '@crew/api';
import { absenceForm, kyivDate, periodTitle, type AbsenceForm } from '@crew/core';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { useForm } from 'react-hook-form';
import { api, Badge, Button, Card, Empty, Failure, Loading, Notice, Title, type Tone } from '../shared';

const statuses: Record<Absence['status'], [Tone, string]> = {
    pending: ['warn', 'Очікує'],
    approved: ['ok', 'Погоджено'],
    rejected: ['bad', 'Відхилено'],
    cancelled: ['quiet', 'Скасовано'],
};

export function AbsencesScreen() {
    const client = useQueryClient();
    const refresh = () => client.invalidateQueries({ queryKey: ['absences'] });
    const query = useQuery({ queryKey: ['absences'], queryFn: api.absences });
    const cancel = useMutation({ mutationFn: api.cancelAbsence, onSettled: refresh });
    const [formOpen, setFormOpen] = useState(false);

    return (
        <div className="grid gap-4">
            <Title>Вихідні</Title>
            {formOpen
                ? <RequestForm done={() => { setFormOpen(false); void refresh(); }} cancel={() => { setFormOpen(false); }} />
                : <Button onClick={() => { setFormOpen(true); }}>Попросити вихідний</Button>}
            {cancel.isError && <Notice tone="bad">{errorMessage(cancel.error)}</Notice>}
            {query.data === undefined
                ? query.isError ? <Failure error={query.error} retry={() => void query.refetch()} /> : <Loading />
                : query.data.length === 0 ? <Empty>Заявок ще не було.</Empty> : (
                    <ul className="grid gap-px overflow-hidden rounded-2xl border border-line bg-line shadow-[var(--shadow-low)]">
                        {query.data.map((item) => (
                            <li key={item.id} className="grid gap-1.5 bg-surface px-4 py-3">
                                <div className="flex items-center justify-between gap-3">
                                    <span className="font-semibold">{periodTitle(item.from, item.to)}</span>
                                    <Badge tone={statuses[item.status][0]}>{statuses[item.status][1]}</Badge>
                                </div>
                                {item.comment !== '' && <p className="text-sm text-muted">{item.comment}</p>}
                                {item.decisionNote !== null && <p className="text-sm">Причина: {item.decisionNote}</p>}
                                {item.status === 'pending' && (
                                    <button type="button" disabled={cancel.isPending} className="min-h-11 justify-self-start text-sm font-semibold underline" onClick={() => { cancel.mutate(item.id); }}>
                                        Скасувати заявку
                                    </button>
                                )}
                            </li>
                        ))}
                    </ul>
                )}
        </div>
    );
}

function RequestForm({ done, cancel }: { done: () => void; cancel: () => void }) {
    // One id per opened form: a repeated submit after a lost answer does not create a second request.
    const [id] = useState(() => crypto.randomUUID());
    const today = kyivDate(new Date());
    const { register, handleSubmit, getValues, setValue, formState: { errors } } = useForm<AbsenceForm>({
        resolver: zodResolver(absenceForm),
        defaultValues: { from: today, to: today, comment: '' },
    });
    const save = useMutation({ mutationFn: (form: AbsenceForm) => api.requestAbsence(id, form), onSuccess: done });
    const field = 'mt-1 block h-12 w-full min-w-0 appearance-none rounded-xl border border-line bg-bg px-3 text-base';

    return (
        <Card>
            <form className="grid gap-4" noValidate onSubmit={(event) => { void handleSubmit((form) => { save.mutate(form); })(event); }}>
                <div className="grid grid-cols-2 gap-3">
                    <label className="min-w-0 text-sm text-muted">
                        З дати
                        <input
                            type="date"
                            min={today}
                            className={field}
                            {...register('from', { onChange: () => { if (getValues('to') < getValues('from')) setValue('to', getValues('from')); } })}
                        />
                    </label>
                    <label className="min-w-0 text-sm text-muted">
                        По дату
                        <input type="date" min={today} className={field} {...register('to')} />
                    </label>
                </div>
                {(errors.from ?? errors.to) && <p className="text-sm text-bad">{(errors.from ?? errors.to)?.message}</p>}
                <label className="text-sm text-muted">
                    Коментар, необов’язково
                    <input type="text" maxLength={300} className={field} {...register('comment')} />
                </label>
                {save.isError && <Notice tone="bad">{errorMessage(save.error)}</Notice>}
                <div className="grid grid-cols-2 gap-3">
                    <Button look="plain" onClick={cancel}>Назад</Button>
                    <Button type="submit" busy={save.isPending}>Надіслати</Button>
                </div>
            </form>
        </Card>
    );
}
