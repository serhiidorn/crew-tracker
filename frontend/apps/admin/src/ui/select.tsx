import { Check, ChevronsUpDown } from 'lucide-react';
import { Select as Radix } from 'radix-ui';
import { useId } from 'react';
import { cn } from './cn';
import { control, Field } from './field';

export interface Option {
    value: string;
    label: string;
}

interface Props {
    value: string;
    onChange: (value: string) => void;
    options: readonly Option[];
    placeholder?: string;
    className?: string;
    id?: string;
    invalid?: boolean;
    'aria-label'?: string;
}

export function Select({ value, onChange, options, placeholder, className, id, invalid = false, ...rest }: Props) {
    return (
        <Radix.Root value={value} onValueChange={onChange}>
            <Radix.Trigger id={id} aria-label={rest['aria-label']} aria-invalid={invalid} className={cn(control, 'flex items-center justify-between gap-2 text-left data-placeholder:text-faint [&>span:first-child]:truncate', className)}>
                <Radix.Value placeholder={placeholder} />
                <Radix.Icon><ChevronsUpDown className="size-3.5 text-faint" /></Radix.Icon>
            </Radix.Trigger>
            <Radix.Portal>
                <Radix.Content position="popper" sideOffset={6} className="popup max-h-80 min-w-(--radix-select-trigger-width) overflow-hidden">
                    <Radix.Viewport className="p-1">
                        {options.map((option) => (
                            <Radix.Item key={option.value} value={option.value} className="flex h-8 items-center justify-between gap-6 rounded-md px-2.5 outline-none data-highlighted:bg-sunken">
                                <Radix.ItemText>{option.label}</Radix.ItemText>
                                <Radix.ItemIndicator><Check className="size-4" /></Radix.ItemIndicator>
                            </Radix.Item>
                        ))}
                    </Radix.Viewport>
                </Radix.Content>
            </Radix.Portal>
        </Radix.Root>
    );
}

export function SelectField({ label, error, hint, ...select }: { label: string; error?: string | undefined; hint?: string } & Omit<Props, 'id' | 'invalid'>) {
    const id = useId();
    return <Field label={label} error={error} hint={hint} id={id}><Select {...select} id={id} invalid={error !== undefined} /></Field>;
}
