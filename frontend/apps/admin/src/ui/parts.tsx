import { errorMessage } from '@crew/api';
import { initials } from '@crew/core';
import { CircleAlert, Inbox } from 'lucide-react';
import type { ComponentType, ReactNode } from 'react';
import { Button } from './button';
import { cn } from './cn';

const tones = {
    ok: 'bg-ok-soft text-ok',
    warn: 'bg-warn-soft text-warn',
    bad: 'bg-bad-soft text-bad',
    quiet: 'bg-sunken text-muted',
};
export type Tone = keyof typeof tones;

export function Badge({ tone, children }: { tone: Tone; children: ReactNode }) {
    return <span className={cn('inline-flex h-[22px] items-center gap-1 rounded-md px-2 text-[12.5px] font-medium whitespace-nowrap', tones[tone])}>{children}</span>;
}

interface PageProps {
    title: string;
    note?: ReactNode;
    actions?: ReactNode;
    children: ReactNode;
}

export function Page({ title, note, actions, children }: PageProps) {
    return (
        <div className="mx-auto grid w-full max-w-[100rem] grid-cols-[minmax(0,1fr)] gap-5 p-4 sm:p-6 lg:px-8 lg:py-7">
            <div className="flex flex-wrap items-end justify-between gap-x-6 gap-y-3">
                <div className="min-w-0">
                    <h1 className="text-[22px] leading-tight font-semibold">{title}</h1>
                    {note !== undefined && <div className="mt-1 text-muted">{note}</div>}
                </div>
                {actions !== undefined && <div className="flex flex-wrap items-center gap-2">{actions}</div>}
            </div>
            {children}
        </div>
    );
}

export function Panel({ children, className }: { children: ReactNode; className?: string }) {
    return <section className={cn('relative rounded-xl border border-line bg-surface shadow-low', className)}>{children}</section>;
}

export function PanelHead({ title, note, actions }: { title: string; note?: ReactNode; actions?: ReactNode }) {
    return (
        <div className="flex items-center justify-between gap-4 px-5 pt-4 pb-3">
            <div>
                <h2 className="text-[15px] font-semibold">{title}</h2>
                {note !== undefined && <p className="text-[13px] text-muted">{note}</p>}
            </div>
            {actions}
        </div>
    );
}

export function Avatar({ name, small = false }: { name: string; small?: boolean }) {
    return <span aria-hidden className={cn('grid shrink-0 place-items-center rounded-full bg-sunken font-semibold text-muted', small ? 'size-7 text-[11px]' : 'size-8 text-xs')}>{initials(name)}</span>;
}

/** Name with the crew under it: the same cell in every table. */
export function PersonCell({ name, note, badge }: { name: string; note?: string | null; badge?: ReactNode }) {
    return (
        <span className="flex items-center gap-3">
            <Avatar name={name} />
            <span className="min-w-0">
                <span className="flex items-center gap-2 font-medium whitespace-nowrap">{name}{badge}</span>
                {note !== undefined && note !== null && <span className="block text-[13px] whitespace-nowrap text-muted">{note}</span>}
            </span>
        </span>
    );
}

export function Skeleton({ className }: { className?: string }) {
    return <div className={cn('animate-pulse rounded-md bg-sunken', className)} />;
}

export function Loading({ rows = 8 }: { rows?: number }) {
    return (
        <Panel className="divide-y divide-line">
            <span className="sr-only" role="status">Завантаження</span>
            {Array.from({ length: rows }, (_, index) => (
                <div key={index} className="flex items-center gap-4 px-4 py-3">
                    <Skeleton className="size-8 rounded-full" />
                    <Skeleton className="h-3.5 w-40" />
                    <Skeleton className="ml-auto h-3.5 w-1/3" />
                </div>
            ))}
        </Panel>
    );
}

export function Empty({ title, children, icon: Icon = Inbox, action }: { title: string; children?: ReactNode; icon?: ComponentType<{ className?: string }>; action?: ReactNode }) {
    return (
        <Panel className="grid justify-items-center gap-1 px-6 py-16 text-center">
            <span className="mb-3 grid size-11 place-items-center rounded-xl bg-sunken text-muted"><Icon className="size-5" /></span>
            <p className="font-semibold">{title}</p>
            {children !== undefined && <p className="max-w-sm text-muted text-balance">{children}</p>}
            {action !== undefined && <div className="mt-4">{action}</div>}
        </Panel>
    );
}

export function Failure({ error, retry }: { error: unknown; retry: () => void }) {
    return <Empty icon={CircleAlert} title={errorMessage(error)} action={<Button onClick={retry}>Спробувати ще раз</Button>} />;
}

export function FormError({ error }: { error: unknown }) {
    return error === null || error === undefined ? null : (
        <p role="alert" className="flex items-start gap-2 rounded-lg bg-bad-soft px-3 py-2 text-bad"><CircleAlert className="mt-0.5 size-4 shrink-0" aria-hidden />{errorMessage(error)}</p>
    );
}
