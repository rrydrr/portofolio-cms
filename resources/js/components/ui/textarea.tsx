import type { Ref, TextareaHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

export type TextareaProps = TextareaHTMLAttributes<HTMLTextAreaElement> & {
    ref?: Ref<HTMLTextAreaElement>;
    hasError?: boolean;
};

export function Textarea({
    ref,
    hasError = false,
    className,
    rows = 4,
    ...props
}: TextareaProps) {
    return (
        <textarea
            ref={ref}
            rows={rows}
            aria-invalid={hasError || undefined}
            className={cn(
                'w-full rounded-lg border border-foreground/15 bg-background px-3.5 py-2.5 text-sm leading-6 text-foreground transition-colors placeholder:text-foreground/40 focus:border-foreground/40 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50',
                hasError &&
                    'border-red-500/60 focus:border-red-500 dark:border-red-400/60 dark:focus:border-red-400',
                className,
            )}
            {...props}
        />
    );
}
