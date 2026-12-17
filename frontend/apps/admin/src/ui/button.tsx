import { cva, type VariantProps } from 'class-variance-authority';
import { LoaderCircle } from 'lucide-react';
import type { ButtonHTMLAttributes, Ref } from 'react';
import { cn } from './cn';

const button = cva(
    'inline-flex shrink-0 items-center justify-center gap-2 rounded-lg font-medium whitespace-nowrap transition-colors duration-150 disabled:pointer-events-none disabled:opacity-45 [&_svg]:size-4 [&_svg]:shrink-0',
    {
        variants: {
            look: {
                main: 'bg-ink text-bg shadow-low hover:bg-ink/88',
                plain: 'border border-line bg-surface shadow-low hover:border-line-strong hover:bg-bg',
                ghost: 'text-muted hover:bg-sunken hover:text-ink',
                danger: 'bg-bad text-surface shadow-low hover:bg-bad/90',
            },
            size: { base: 'h-9 px-3.5', small: 'h-8 px-2.5 text-[13px]', icon: 'size-9', iconSmall: 'size-8' },
        },
        defaultVariants: { look: 'plain', size: 'base' },
    },
);

interface Props extends ButtonHTMLAttributes<HTMLButtonElement>, VariantProps<typeof button> {
    busy?: boolean;
    ref?: Ref<HTMLButtonElement>;
}

export function Button({ look, size, busy = false, className, children, disabled, ...rest }: Props) {
    return (
        <button type="button" {...rest} disabled={disabled === true || busy} className={cn(button({ look, size }), className)}>
            {busy && <LoaderCircle className="animate-spin" aria-hidden />}
            {children}
        </button>
    );
}
