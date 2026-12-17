import { reasonForm, type ReasonForm } from '@crew/core';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation } from '@tanstack/react-query';
import { useForm } from 'react-hook-form';
import { Button } from './button';
import { Dialog, DialogActions } from './dialog';
import { TextField } from './field';
import { FormError } from './parts';

interface Props {
    title: string;
    action: string;
    danger?: boolean;
    save: (reason: string) => Promise<unknown>;
    onDone: () => void;
    onClose: () => void;
}

/** Every step back in this system needs a reason, so the question looks the same everywhere. */
export function ReasonDialog({ title, action, danger = false, save, onDone, onClose }: Props) {
    const { register, handleSubmit, formState: { errors } } = useForm<ReasonForm>({ resolver: zodResolver(reasonForm), defaultValues: { reason: '' } });
    const send = useMutation({ mutationFn: (form: ReasonForm) => save(form.reason), onSuccess: onDone });
    return (
        <Dialog title={title} open onClose={onClose}>
            <form className="grid gap-5" noValidate onSubmit={(event) => { void handleSubmit((form) => { send.mutate(form); })(event); }}>
                <TextField label="Причина" hint="Потрапить у журнал змін" error={errors.reason?.message} autoFocus {...register('reason')} />
                <FormError error={send.error} />
                <DialogActions>
                    <Button onClick={onClose}>Не зараз</Button>
                    <Button type="submit" look={danger ? 'danger' : 'main'} busy={send.isPending}>{action}</Button>
                </DialogActions>
            </form>
        </Dialog>
    );
}
