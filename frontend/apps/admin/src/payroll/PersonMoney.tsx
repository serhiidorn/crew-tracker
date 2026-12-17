import { dayTitle, formatMoney, kyivDate, moneyForm, monthTitle, parseMoney, rateForm, type MoneyForm, type RateForm } from '@crew/core';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Controller, useForm } from 'react-hook-form';
import { toast } from 'sonner';
import { api, type PayrollRow } from '../shared';
import { Button, cn, DateField, Dialog, DialogActions, FormError, ReasonDialog, SelectField, TextField } from '../ui';

export function PersonMoney({ row, month, onClose }: { row: PayrollRow; month: string; onClose: () => void }) {
    const client = useQueryClient();
    const [mode, setMode] = useState<'money' | 'rate' | null>(null);
    const [reversing, setReversing] = useState<string | null>(null);
    const [reversalId] = useState(() => crypto.randomUUID());
    const { statement: s } = row;
    const done = (): void => {
        toast.success('Збережено');
        setMode(null);
        setReversing(null);
        void client.invalidateQueries({ queryKey: ['payroll'] });
    };
    const lines = [['На початок місяця', s.opening], ['Нараховано', s.accrued], ['Аванси', -s.advances], ['Виплати', -s.payouts]] as const;

    return (
        <Dialog title={row.name} description={monthTitle(month)} place="side" open onClose={onClose}>
            <div className="grid gap-6">
                <div>
                    <p className="text-muted">{s.closing < 0 ? 'Борг працівника' : 'До виплати'}</p>
                    <p className={cn('text-[30px] leading-tight tracking-tight tabular-nums font-semibold', s.closing < 0 && 'text-bad')}>{formatMoney(Math.abs(s.closing))}</p>
                    <dl className="mt-4 grid gap-1.5">
                        {lines.map(([label, amount]) => <div key={label} className="flex justify-between"><dt className="text-muted">{label}</dt><dd className="tabular-nums">{formatMoney(amount === 0 ? 0 : amount)}</dd></div>)}
                        <div className="flex justify-between"><dt className="text-muted">Ставка</dt><dd>{s.hourly === null ? 'не встановлено' : `${formatMoney(s.hourly)} з ${dayTitle(s.hourlySince ?? '')}`}</dd></div>
                    </dl>
                </div>
                {mode === null && (
                    <div className="flex flex-wrap gap-2">
                        <Button look="main" onClick={() => { setMode('money'); }}>Видати гроші</Button>
                        <Button onClick={() => { setMode('rate'); }}>Змінити ставку</Button>
                    </div>
                )}
                {mode === 'money' && <IssueForm personId={row.personId} onDone={done} onClose={() => { setMode(null); }} />}
                {mode === 'rate' && <RateFormView personId={row.personId} onDone={done} onClose={() => { setMode(null); }} />}

                <section>
                    <h3 className="mb-2 font-semibold">Видано за місяць</h3>
                    {s.entries.length === 0 ? <p className="text-muted">Ще нічого не видавали.</p> : (
                        <ul className="divide-y divide-line border-y border-line">
                            {s.entries.map((entry) => (
                                <li key={entry.id} className="flex items-center justify-between gap-4 py-2.5">
                                    <div className="min-w-0">
                                        <p className="font-medium">{entry.reversalOf ? 'Скасування' : entry.kind === 'advance' ? 'Аванс' : 'Виплата'}</p>
                                        <p className="text-sm text-muted">{dayTitle(entry.date)}{entry.comment === '' ? '' : `, ${entry.comment}`}</p>
                                    </div>
                                    <div className="flex shrink-0 items-center gap-2">
                                        <span className={cn('tabular-nums', entry.reversed && 'text-muted line-through')}>{formatMoney(entry.amount)}</span>
                                        {!entry.reversed && !entry.reversalOf && <Button size="small" look="ghost" onClick={() => { setReversing(entry.id); }}>Скасувати</Button>}
                                    </div>
                                </li>
                            ))}
                        </ul>
                    )}
                </section>
            </div>
            {reversing !== null && (
                <ReasonDialog danger title="Скасувати видачу" action="Скасувати видачу" save={(reason) => api.reverseMoney(reversing, reversalId, reason)} onDone={done} onClose={() => { setReversing(null); }} />
            )}
        </Dialog>
    );
}

interface FormProps {
    personId: string;
    onDone: () => void;
    onClose: () => void;
}

function IssueForm({ personId, onDone, onClose }: FormProps) {
    // The id is made once per form: a repeated click or a lost answer never pays twice.
    const [id] = useState(() => crypto.randomUUID());
    const today = kyivDate(new Date());
    const { register, control, handleSubmit, formState: { errors } } = useForm<MoneyForm>({ resolver: zodResolver(moneyForm), defaultValues: { kind: 'advance', amount: '', date: today, comment: '' } });
    const save = useMutation({
        mutationFn: (form: MoneyForm) => api.issueMoney(id, { ...form, personId, amount: parseMoney(form.amount) ?? 0 }),
        onSuccess: onDone,
    });
    return (
        <form className="grid gap-4 rounded-xl bg-bg p-4" noValidate onSubmit={(event) => { void handleSubmit((form) => { save.mutate(form); })(event); }}>
            <div className="grid gap-4 sm:grid-cols-3">
                <Controller control={control} name="kind" render={({ field }) => <SelectField label="Що видаємо" value={field.value} onChange={field.onChange} options={[{ value: 'advance', label: 'Аванс' }, { value: 'payout', label: 'Виплата' }]} />} />
                <TextField label="Сума, грн" inputMode="decimal" autoFocus error={errors.amount?.message} {...register('amount')} />
                <Controller control={control} name="date" render={({ field }) => <DateField label="Дата" value={field.value} onChange={field.onChange} max={today} error={errors.date?.message} />} />
            </div>
            <TextField label="Коментар, необов’язково" error={errors.comment?.message} {...register('comment')} />
            <FormError error={save.error} />
            <DialogActions><Button onClick={onClose}>Не зараз</Button><Button type="submit" look="main" busy={save.isPending}>Видати</Button></DialogActions>
        </form>
    );
}

function RateFormView({ personId, onDone, onClose }: FormProps) {
    const { register, control, handleSubmit, formState: { errors } } = useForm<RateForm>({ resolver: zodResolver(rateForm), defaultValues: { hourly: '', effectiveFrom: kyivDate(new Date()) } });
    const save = useMutation({ mutationFn: (form: RateForm) => api.setRate(personId, parseMoney(form.hourly) ?? 0, form.effectiveFrom), onSuccess: onDone });
    return (
        <form className="grid gap-4 rounded-xl bg-bg p-4" noValidate onSubmit={(event) => { void handleSubmit((form) => { save.mutate(form); })(event); }}>
            <div className="grid gap-4 sm:grid-cols-2">
                <TextField label="Ставка, грн за годину" inputMode="decimal" autoFocus error={errors.hourly?.message} {...register('hourly')} />
                <Controller control={control} name="effectiveFrom" render={({ field }) => <DateField label="Діє з" value={field.value} onChange={field.onChange} error={errors.effectiveFrom?.message} />} />
            </div>
            <p className="text-sm text-muted">Зміни до цієї дати залишаться зі старою ставкою.</p>
            <FormError error={save.error} />
            <DialogActions><Button onClick={onClose}>Не зараз</Button><Button type="submit" look="main" busy={save.isPending}>Зберегти</Button></DialogActions>
        </form>
    );
}
