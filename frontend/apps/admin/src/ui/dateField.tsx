import { CalendarDays, ChevronLeft, ChevronRight } from 'lucide-react';
import { Popover } from 'radix-ui';
import { useId, useState } from 'react';
import { DayPicker } from 'react-day-picker';
import { uk } from 'react-day-picker/locale';
import { cn } from './cn';
import { control, Field } from './field';

interface Props {
    label: string;
    /** Y-m-d */
    value: string;
    onChange: (value: string) => void;
    max?: string;
    error?: string | undefined;
}

const toDate = (value: string): Date => new Date(`${value}T12:00:00`);
const toValue = (date: Date): string => `${date.getFullYear()}-${String(date.getMonth() + 1).padStart(2, '0')}-${String(date.getDate()).padStart(2, '0')}`;
const show = (value: string): string => value.split('-').reverse().join('.');

export function DateField({ label, value, onChange, max, error }: Props) {
    const id = useId();
    const [open, setOpen] = useState(false);
    return (
        <Field label={label} error={error} id={id}>
            <Popover.Root open={open} onOpenChange={setOpen}>
                <Popover.Trigger id={id} aria-invalid={error !== undefined} className={cn(control, 'flex items-center justify-between gap-2 text-left tabular-nums')}>
                    {value === '' ? <span className="text-faint">Оберіть день</span> : show(value)}
                    <CalendarDays className="size-4 text-faint" aria-hidden />
                </Popover.Trigger>
                <Popover.Portal>
                    <Popover.Content align="start" sideOffset={6} className="popup p-3">
                        <DayPicker
                            mode="single"
                            locale={uk}
                            autoFocus
                            {...(value === '' ? {} : { selected: toDate(value), defaultMonth: toDate(value) })}
                            {...(max === undefined ? {} : { disabled: { after: toDate(max) } })}
                            onSelect={(date) => { if (date) { onChange(toValue(date)); setOpen(false); } }}
                            components={{ Chevron: ({ orientation }) => (orientation === 'left' ? <ChevronLeft className="size-4" /> : <ChevronRight className="size-4" />) }}
                            classNames={{
                                months: 'relative',
                                month_caption: 'flex h-8 items-center justify-center font-semibold capitalize',
                                nav: 'absolute inset-x-0 top-0 flex justify-between',
                                button_previous: 'grid size-8 place-items-center rounded-lg text-muted hover:bg-sunken',
                                button_next: 'grid size-8 place-items-center rounded-lg text-muted hover:bg-sunken',
                                month_grid: 'mt-2 border-collapse',
                                weekday: 'size-9 text-xs font-medium text-faint',
                                day: 'p-0 text-center tabular-nums',
                                day_button: 'grid size-9 place-items-center rounded-lg hover:bg-sunken',
                                today: 'font-bold [&>button]:underline [&>button]:underline-offset-4',
                                selected: '[&>button]:bg-ink [&>button]:text-bg [&>button]:hover:bg-ink',
                                disabled: 'pointer-events-none text-faint/50',
                                outside: 'text-faint/60',
                            }}
                        />
                    </Popover.Content>
                </Popover.Portal>
            </Popover.Root>
        </Field>
    );
}
