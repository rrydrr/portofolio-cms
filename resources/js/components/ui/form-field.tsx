import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type FormFieldProps = {
    id: string;
    label: string;
    error?: string;
    hint?: string;
    labelAction?: ReactNode;
    className?: string;
    children: ReactNode;
};

export function FormField({
    id,
    label,
    error,
    hint,
    labelAction,
    className,
    children,
}: FormFieldProps) {
    return (
        <div className={cn('flex flex-col gap-2', className)}>
            <div className="flex items-center justify-between gap-2">
                <label
                    htmlFor={id}
                    className="font-mono text-xs tracking-wider text-foreground/70 uppercase"
                >
                    {label}
                </label>
                {labelAction}
            </div>

            {children}

            {error ? (
                <p
                    id={`${id}-error`}
                    role="alert"
                    className="text-xs leading-5 text-red-600 dark:text-red-400"
                >
                    {error}
                </p>
            ) : (
                hint && (
                    <p
                        id={`${id}-hint`}
                        className="text-xs leading-5 text-foreground/55"
                    >
                        {hint}
                    </p>
                )
            )}
        </div>
    );
}
