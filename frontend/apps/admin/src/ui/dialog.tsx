import { X } from 'lucide-react';
import { Dialog as Radix } from 'radix-ui';
import type { ReactNode } from 'react';
import { cn } from './cn';

interface Props {
    title: string;
    description?: string;
    open: boolean;
    onClose: () => void;
    /** side: a panel at the right edge for long content. */
    place?: 'center' | 'side';
    wide?: boolean;
    children: ReactNode;
}

export function Dialog({ title, description, open, onClose, place = 'center', wide = false, children }: Props) {
    return (
        <Radix.Root open={open} onOpenChange={(next) => { if (!next) onClose(); }}>
            <Radix.Portal>
                <Radix.Overlay className="fixed inset-0 z-40 bg-[#0e1012]/40 backdrop-blur-[2px] data-[state=closed]:animate-out data-[state=closed]:fade-out data-[state=open]:animate-in data-[state=open]:fade-in" />
                <Radix.Content
                    {...(description === undefined ? { 'aria-describedby': undefined } : {})}
                    className={cn(
                        'fixed z-50 flex flex-col bg-surface shadow-high outline-none data-[state=closed]:animate-out data-[state=open]:animate-in',
                        place === 'center'
                            ? cn('top-1/2 left-1/2 max-h-[calc(100dvh-2rem)] -translate-1/2 rounded-2xl duration-200 data-[state=closed]:fade-out data-[state=open]:fade-in data-[state=open]:zoom-in-[0.97]',
                                wide ? 'w-[min(52rem,calc(100vw-2rem))]' : 'w-[min(30rem,calc(100vw-2rem))]')
                            : 'inset-y-0 right-0 w-[min(33rem,100vw)] duration-250 data-[state=closed]:slide-out-to-right data-[state=open]:slide-in-from-right sm:inset-y-2 sm:right-2 sm:rounded-2xl',
                    )}
                >
                    <div className="flex items-start justify-between gap-4 border-b border-line px-6 py-4">
                        <div className="min-w-0">
                            <Radix.Title className="text-[17px] font-semibold text-balance">{title}</Radix.Title>
                            {description !== undefined && <Radix.Description className="mt-0.5 text-muted">{description}</Radix.Description>}
                        </div>
                        <Radix.Close aria-label="Закрити" className="-mr-2 grid size-8 shrink-0 place-items-center rounded-lg text-muted hover:bg-sunken hover:text-ink"><X className="size-4.5" /></Radix.Close>
                    </div>
                    <div className="min-h-0 overflow-y-auto px-6 py-5">{children}</div>
                </Radix.Content>
            </Radix.Portal>
        </Radix.Root>
    );
}

/** Buttons at the end of every form: the way out on the left, the action on the right. */
export function DialogActions({ children }: { children: ReactNode }) {
    return <div className="flex justify-end gap-2 pt-1">{children}</div>;
}
