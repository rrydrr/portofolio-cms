import type { InputHTMLAttributes, ReactNode, Ref } from 'react';
import { cn } from '@/lib/utils';

export type InputProps = InputHTMLAttributes<HTMLInputElement> & {
    ref?: Ref<HTMLInputElement>;
    hasError?: boolean;
    leadingIcon?: ReactNode;
    trailingAction?: ReactNode;
};

export function Input({
    ref,
    hasError = false,
    leadingIcon,
    trailingAction,
    className,
    ...props
}: InputProps) {
    return (
        <div className="relative flex items-center">
            {leadingIcon && (
                <span
                    aria-hidden="true"
                    className="pointer-events-none absolute left-3.5 inline-flex text-foreground/45"
                >
                    {leadingIcon}
                </span>
            )}
            <input
                ref={ref}
                aria-invalid={hasError || undefined}
                className={cn(
                    'h-11 w-full rounded-lg border border-foreground/15 bg-background px-3.5 text-sm text-foreground transition-colors placeholder:text-foreground/40 focus:border-foreground/40 focus:outline-none disabled:cursor-not-allowed disabled:opacity-50',
                    leadingIcon && 'pl-10',
                    trailingAction && 'pr-11',
                    hasError &&
                        'border-red-500/60 focus:border-red-500 dark:border-red-400/60 dark:focus:border-red-400',
                    className,
                )}
                {...props}
            />
            {trailingAction && (
                <span className="absolute right-1.5 inline-flex items-center">
                    {trailingAction}
                </span>
            )}
        </div>
    );
}
