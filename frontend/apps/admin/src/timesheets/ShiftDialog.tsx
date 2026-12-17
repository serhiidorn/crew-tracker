import type { Shift } from '@crew/api';
import { dayTitle, kyivDate, kyivTime, shiftForm, shiftPeriod, type ShiftForm } from '@crew/core';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Controller, useForm } from 'react-hook-form';
import { toast } from 'sonner';
import { api } from '../shared';
import { Button, DateField, Dialog, DialogActions, FormError, SelectField, TextField, TimeField } from '../ui';

/** shift is null when the whole shift is entered by hand. */
export function ShiftDialog({ shift, personId, month, onClose }: { shift: Shift | null; personId: string; month: string; onClose: () => void }) {
    const client = useQueryClient();
    const [newId] = useState(() => crypto.randomUUID());
    const today = kyivDate(new Date());
    const sites = useQuery({ queryKey: ['sites'], queryFn: api.sites, enabled: shift === null });
    const [siteError, setSiteError] = useState<string>();
    const { register, control, handleSubmit, formState: { errors } } = useForm<ShiftForm>({
        resolver: zodResolver(shiftForm),
        defaultValues: {
            date: shift?.date ?? (today.startsWith(month) ? today : `${month}-01`),
            from: shift ? kyivTime(shift.startedAt) : '08:00',
            to: shift?.finishedAt ? kyivTime(shift.finishedAt) : '17:00',
            reason: '',
            siteId: '',
        },
    });

    const save = useMutation({
        mutationFn: (form: ShiftForm) => {
            const period = shiftPeriod(form);
            if (shift === null) return api.enterShift(newId, { ...period, reason: form.reason, personId, siteId: form.siteId });
            // An untouched time goes back with its seconds, so the server keeps the original mark with its location.
            return api.correctShift(shift.id, {
                startedAt: kyivTime(shift.startedAt) === form.from && shift.date === form.date ? shift.startedAt : period.startedAt,
                finishedAt: shift.finishedAt && kyivTime(shift.finishedAt) === form.to && shift.date === form.date ? shift.finishedAt : period.finishedAt,
                reason: form.reason,
            });
        },
        onSuccess: () => {
            toast.success('Збережено');
            void client.invalidateQueries({ queryKey: ['timesheets'] });
            onClose();
        },
    });

    return (
        <Dialog title={shift ? `Виправити зміну, ${dayTitle(shift.date)}` : 'Внести зміну'} description="Час за Києвом. Кінець раніше за початок означає наступний день." open onClose={onClose}>
            <form className="grid gap-4" noValidate onSubmit={(event) => { void handleSubmit((form) => {
                const noSite = shift === null && form.siteId === '';
                setSiteError(noSite ? 'Оберіть об’єкт' : undefined);
                if (!noSite) save.mutate(form);
            })(event); }}>
                {shift === null && (
                    <Controller control={control} name="siteId" render={({ field }) => <SelectField label="Об’єкт" value={field.value} onChange={field.onChange} placeholder="Оберіть об’єкт" error={siteError} options={(sites.data ?? []).filter((site) => site.active).map((site) => ({ value: site.id, label: site.name }))} />} />
                )}
                <div className="grid gap-4 sm:grid-cols-3">
                    <Controller control={control} name="date" render={({ field }) => <DateField label="День" value={field.value} onChange={field.onChange} max={today} error={errors.date?.message} />} />
                    <Controller control={control} name="from" render={({ field }) => <TimeField label="Початок" value={field.value} onChange={field.onChange} error={errors.from?.message} />} />
                    <Controller control={control} name="to" render={({ field }) => <TimeField label="Кінець" value={field.value} onChange={field.onChange} error={errors.to?.message} />} />
                </div>
                <TextField label="Причина" placeholder="Наприклад: забув закрити зміну" error={errors.reason?.message} {...register('reason')} />
                <FormError error={save.error} />
                <DialogActions>
                    <Button onClick={onClose}>Не зберігати</Button>
                    <Button type="submit" look="main" busy={save.isPending}>Зберегти</Button>
                </DialogActions>
            </form>
        </Dialog>
    );
}
