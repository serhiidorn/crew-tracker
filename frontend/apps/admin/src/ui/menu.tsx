import { DropdownMenu as Radix } from 'radix-ui';
import type { ReactNode } from 'react';
import { cn } from './cn';

export function Menu({ trigger, children }: { trigger: ReactNode; children: ReactNode }) {
    return (
        <Radix.Root>
            <Radix.Trigger asChild>{trigger}</Radix.Trigger>
            <Radix.Portal><Radix.Content align="end" sideOffset={6} className="popup min-w-48 p-1">{children}</Radix.Content></Radix.Portal>
        </Radix.Root>
    );
}

export function MenuItem({ onSelect, danger = false, children }: { onSelect: () => void; danger?: boolean; children: ReactNode }) {
    return (
        <Radix.Item onSelect={onSelect} className={cn('flex h-8 cursor-pointer items-center gap-2.5 rounded-md px-2.5 outline-none data-highlighted:bg-sunken [&_svg]:size-4', danger ? 'text-bad' : '[&_svg]:text-muted')}>
            {children}
        </Radix.Item>
    );
}
