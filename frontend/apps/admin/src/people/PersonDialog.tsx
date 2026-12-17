import { personForm, type PersonForm } from '@crew/core';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Controller, useForm, useWatch } from 'react-hook-form';
import { toast } from 'sonner';
import { api, roleLabels, type Crew, type Person } from '../shared';
import { Button, Checkbox, Dialog, DialogActions, FormError, SelectField, TextField } from '../ui';

export function PersonDialog({ person, crews, onClose }: { person: Person | null; crews: Crew[]; onClose: () => void }) {
    const client = useQueryClient();
    const [id] = useState(() => person?.id ?? crypto.randomUUID());
    const { register, handleSubmit, control, formState: { errors } } = useForm<PersonForm>({
        resolver: zodResolver(personForm),
        defaultValues: { name: person?.name ?? '', role: person?.role ?? 'worker', crewId: person?.crewId ?? '', active: person?.active ?? true, login: '', password: '' },
    });
    const role = useWatch({ control, name: 'role' });
    const save = useMutation({
        mutationFn: ({ login, password, crewId, ...form }: PersonForm) => api.savePerson(id, {
            ...form, crewId: crewId || null, login: role === 'worker' ? null : login || null, password: role === 'worker' ? null : password || null,
        }),
        onSuccess: () => {
            toast.success('Збережено');
            void client.invalidateQueries({ queryKey: ['people'] });
            onClose();
        },
    });

    return (
        <Dialog title={person ? person.name : 'Нова людина'} open onClose={onClose}>
            <form className="grid gap-4" noValidate autoComplete="off" onSubmit={(event) => { void handleSubmit((form) => { save.mutate(form); })(event); }}>
                <TextField label="Ім’я та прізвище" error={errors.name?.message} {...register('name')} />
                <div className="grid gap-4 sm:grid-cols-2">
                    <Controller control={control} name="role" render={({ field }) => <SelectField label="Роль" value={field.value} onChange={field.onChange} options={Object.entries(roleLabels).map(([value, label]) => ({ value, label }))} />} />
                    {role !== 'owner' && (
                        <Controller control={control} name="crewId" render={({ field }) => <SelectField label="Бригада" value={field.value} onChange={field.onChange} placeholder="Оберіть" error={errors.crewId?.message} options={crews.map((crew) => ({ value: crew.id, label: crew.name }))} />} />
                    )}
                </div>
                {role !== 'worker' && (
                    <div className="grid gap-4 sm:grid-cols-2">
                        <TextField label="Логін для цієї панелі" autoComplete="off" hint={person ? 'Порожньо: без змін' : undefined} error={errors.login?.message} {...register('login')} />
                        <TextField label="Новий пароль" type="password" autoComplete="new-password" hint="Від 10 символів" error={errors.password?.message} {...register('password')} />
                    </div>
                )}
                <Checkbox label="Має доступ" {...register('active')} />
                <FormError error={save.error} />
                <DialogActions><Button onClick={onClose}>Не зберігати</Button><Button type="submit" look="main" busy={save.isPending}>Зберегти</Button></DialogActions>
            </form>
        </Dialog>
    );
}
