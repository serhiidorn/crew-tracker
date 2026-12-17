import { crewForm, type CrewForm } from '@crew/core';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Controller, useForm } from 'react-hook-form';
import { toast } from 'sonner';
import { api, type Crew } from '../shared';
import { Button, cn, Dialog, DialogActions, FormError, TextField, TimeField } from '../ui';

const days = ['Пн', 'Вт', 'Ср', 'Чт', 'Пт', 'Сб', 'Нд'];

export function CrewDialog({ crew, onClose }: { crew: Crew | null; onClose: () => void }) {
    const client = useQueryClient();
    const [id] = useState(() => crew?.id ?? crypto.randomUUID());
    const { register, handleSubmit, control, formState: { errors } } = useForm<CrewForm>({
        resolver: zodResolver(crewForm),
        defaultValues: { name: crew?.name ?? '', workStart: crew?.workStart ?? '08:00', workDays: crew?.workDays ?? [1, 2, 3, 4, 5] },
    });
    const save = useMutation({
        mutationFn: (form: CrewForm) => api.saveCrew(id, form),
        onSuccess: () => {
            toast.success('Бригаду збережено');
            void client.invalidateQueries({ queryKey: ['crews'] });
            void client.invalidateQueries({ queryKey: ['people'] });
            onClose();
        },
    });

    return (
        <Dialog title={crew ? `Бригада «${crew.name}»` : 'Нова бригада'} description="За цим графіком система бачить, хто не вийшов на зміну." open onClose={onClose}>
            <form className="grid gap-4" noValidate onSubmit={(event) => { void handleSubmit((form) => { save.mutate(form); })(event); }}>
                <div className="grid gap-4 sm:grid-cols-[1fr_8rem]">
                    <TextField label="Назва" error={errors.name?.message} {...register('name')} />
                    <Controller control={control} name="workStart" render={({ field }) => <TimeField label="Початок" value={field.value} onChange={field.onChange} error={errors.workStart?.message} />} />
                </div>
                <Controller
                    control={control}
                    name="workDays"
                    render={({ field }) => (
                        <fieldset>
                            <legend className="mb-1.5 text-[13px] font-medium">Робочі дні</legend>
                            <div className="grid grid-cols-7 gap-1.5">
                                {days.map((label, index) => {
                                    const day = index + 1;
                                    const on = field.value.includes(day);
                                    return (
                                        <button
                                            key={day}
                                            type="button"
                                            aria-pressed={on}
                                            onClick={() => { field.onChange(on ? field.value.filter((item) => item !== day) : [...field.value, day].sort()); }}
                                            className={cn('h-9 rounded-lg border border-line transition-colors hover:border-line-strong', on && 'border-ink bg-ink font-medium text-bg')}
                                        >
                                            {label}
                                        </button>
                                    );
                                })}
                            </div>
                        </fieldset>
                    )}
                />
                <FormError error={save.error} />
                <DialogActions><Button onClick={onClose}>Не зберігати</Button><Button type="submit" look="main" busy={save.isPending}>Зберегти</Button></DialogActions>
            </form>
        </Dialog>
    );
}
