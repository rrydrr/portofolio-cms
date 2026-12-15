import { CheckIcon } from '@phosphor-icons/react';
import type { InputHTMLAttributes } from 'react';
import { cn } from '@/lib/utils';

type CheckboxProps = Omit<InputHTMLAttributes<HTMLInputElement>, 'type'> & {
    label: string;
};

export function Checkbox({
    id,
    label,
    checked,
    disabled,
    className,
    ...props
}: CheckboxProps) {
    return (
        <label
            htmlFor={id}
            className={cn(
                'inline-flex cursor-pointer items-center gap-2.5 select-none',
                disabled && 'cursor-not-allowed opacity-50',
                className,
            )}
        >
            <span className="relative inline-flex h-4 w-4 shrink-0 items-center justify-center">
                <input
                    id={id}
                    type="checkbox"
                    checked={checked}
                    disabled={disabled}
                    className="peer sr-only"
                    {...props}
                />
                <span
                    aria-hidden="true"
                    className="flex h-4 w-4 items-center justify-center rounded border border-foreground/25 bg-background transition-colors peer-checked:border-foreground peer-checked:bg-foreground peer-focus-visible:ring-2 peer-focus-visible:ring-foreground/30"
                >
                    {checked && (
                        <CheckIcon
                            size={11}
                            weight="bold"
                            className="text-background"
                        />
                    )}
                </span>
            </span>
            <span className="text-sm text-foreground/75">{label}</span>
        </label>
    );
}
