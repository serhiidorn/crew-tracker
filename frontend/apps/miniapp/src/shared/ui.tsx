import { errorMessage } from '@crew/api';
import { addMonths, kyivMonth, monthTitle } from '@crew/core';
import { ChevronLeft, ChevronRight, LoaderCircle } from 'lucide-react';
import type { ButtonHTMLAttributes, ReactNode } from 'react';

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & { look?: 'main' | 'live' | 'plain'; busy?: boolean };

const looks = {
    main: 'bg-ink text-bg shadow-[var(--shadow-low)]',
    live: 'bg-hivis text-hivis-ink',
    plain: 'border border-line bg-surface text-ink',
};

export function Button({ look = 'main', busy = false, className = '', children, disabled, ...rest }: ButtonProps) {
    return (
        <button
            type="button"
            {...rest}
            disabled={disabled === true || busy}
            className={`flex min-h-13 w-full items-center justify-center gap-2 rounded-2xl px-5 text-base font-semibold transition active:scale-[0.98] disabled:opacity-55 ${looks[look]} ${className}`}
        >
            {busy && <LoaderCircle className="size-5 animate-spin" aria-hidden />}
            {children}
        </button>
    );
}

export function Title({ children }: { children: ReactNode }) {
    return <h1 className="text-[22px] leading-tight font-semibold tracking-tight text-balance">{children}</h1>;
}

export function Card({ children, className = '' }: { children: ReactNode; className?: string }) {
    return <section className={`rounded-2xl border border-line bg-surface p-4 shadow-[var(--shadow-low)] ${className}`}>{children}</section>;
}

const tones = { ok: 'bg-ok-soft text-ok', warn: 'bg-warn-soft text-warn', bad: 'bg-bad-soft text-bad', quiet: 'bg-sunken text-muted' };
export type Tone = keyof typeof tones;

export function Badge({ tone, children }: { tone: Tone; children: ReactNode }) {
    return <span className={`inline-flex shrink-0 items-center rounded-md px-2 py-1 text-[13px] leading-tight font-medium ${tones[tone]}`}>{children}</span>;
}

export function Notice({ tone, children }: { tone: Tone; children: ReactNode }) {
    return <div role="status" className={`rounded-2xl px-4 py-3 text-[15px] leading-snug ${tones[tone]}`}>{children}</div>;
}

export function Empty({ children }: { children: ReactNode }) {
    return <p className="px-6 py-12 text-center text-muted text-balance">{children}</p>;
}

export function Loading() {
    return (
        <div aria-label="Завантаження" className="grid animate-pulse gap-3">
            {[28, 16, 16].map((height, index) => <div key={index} style={{ height: `${height * 4}px` }} className="rounded-2xl border border-line bg-surface" />)}
        </div>
    );
}

export function Failure({ error, retry }: { error: unknown; retry: () => void }) {
    return (
        <Card className="grid gap-4 text-center">
            <p>{errorMessage(error)}</p>
            <Button look="plain" onClick={retry}>Спробувати ще раз</Button>
        </Card>
    );
}

export function MonthSwitch({ month, onChange }: { month: string; onChange: (month: string) => void }) {
    const arrow = 'grid size-11 place-items-center rounded-xl border border-line bg-surface shadow-[var(--shadow-low)] disabled:opacity-35';
    return (
        <div className="flex items-center justify-between">
            <button type="button" aria-label="Попередній місяць" className={arrow} onClick={() => { onChange(addMonths(month, -1)); }}>
                <ChevronLeft className="size-5" />
            </button>
            <Title>{monthTitle(month)}</Title>
            <button
                type="button"
                aria-label="Наступний місяць"
                className={arrow}
                disabled={month >= kyivMonth(new Date())}
                onClick={() => { onChange(addMonths(month, 1)); }}
            >
                <ChevronRight className="size-5" />
            </button>
        </div>
    );
}
