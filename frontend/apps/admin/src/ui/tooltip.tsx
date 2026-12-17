import { Tooltip as Radix } from 'radix-ui';
import type { ReactNode } from 'react';

export const TooltipProvider = Radix.Provider;

export function Tooltip({ text, children }: { text: ReactNode; children: ReactNode }) {
    return (
        <Radix.Root>
            <Radix.Trigger asChild>{children}</Radix.Trigger>
            <Radix.Portal>
                <Radix.Content sideOffset={6} className="z-50 max-w-72 rounded-lg bg-[#14171a] px-2.5 py-1.5 text-[13px] text-white shadow-high animate-in fade-in">{text}</Radix.Content>
            </Radix.Portal>
        </Radix.Root>
    );
}
