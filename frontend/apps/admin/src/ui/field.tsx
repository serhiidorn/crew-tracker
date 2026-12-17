import { useId, type InputHTMLAttributes, type ReactNode } from 'react';
import { cn } from './cn';

export const control = 'h-9 w-full min-w-0 rounded-lg border border-line bg-surface px-3 shadow-low transition-colors placeholder:text-faint hover:border-line-strong aria-invalid:border-bad disabled:opacity-50';

interface FieldProps {
    label: string;
    error?: string | undefined;
    hint?: string | undefined;
}

export function Field({ label, error, hint, id, children }: FieldProps & { id: string; children: ReactNode }) {
    return (
        <div className="grid min-w-0 content-start gap-1.5">
            <label htmlFor={id} className="text-[13px] font-medium">{label}</label>
            {children}
            {error !== undefined ? <p id={`${id}-note`} className="text-[13px] text-bad">{error}</p>
                : hint !== undefined && <p id={`${id}-note`} className="text-[13px] text-muted">{hint}</p>}
        </div>
    );
}

export function TextField({ label, error, hint, className, ...rest }: FieldProps & InputHTMLAttributes<HTMLInputElement>) {
    const id = useId();
    return (
        <Field label={label} error={error} hint={hint} id={id}>
            <input {...rest} id={id} aria-invalid={error !== undefined} aria-describedby={`${id}-note`} className={cn(control, className)} />
        </Field>
    );
}

/** 24-hour time typed as digits, whatever the language of the computer is. */
export function TimeField({ label, error, value, onChange }: FieldProps & { value: string; onChange: (value: string) => void }) {
    const id = useId();
    const format = (text: string): string => {
        const digits = text.replace(/\D/g, '').slice(0, 4);
        return digits.length > 2 ? `${digits.slice(0, 2)}:${digits.slice(2)}` : digits;
    };
    return (
        <Field label={label} error={error} id={id}>
            <input
                id={id}
                inputMode="numeric"
                placeholder="08:00"
                autoComplete="off"
                value={value}
                onChange={(event) => { onChange(format(event.target.value)); }}
                onFocus={(event) => { event.target.select(); }}
                aria-invalid={error !== undefined}
                aria-describedby={`${id}-note`}
                className={cn(control, 'tabular-nums')}
            />
        </Field>
    );
}

export function Checkbox({ label, className, ...rest }: { label: string } & InputHTMLAttributes<HTMLInputElement>) {
    return (
        <label className={cn('flex min-h-9 items-center gap-2.5', className)}>
            <input type="checkbox" {...rest} className="size-4 shrink-0 accent-ink" />
            {label}
        </label>
    );
}
