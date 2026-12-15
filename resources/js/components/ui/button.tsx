import { CircleNotchIcon } from '@phosphor-icons/react';
import type { ButtonHTMLAttributes, ReactNode } from 'react';
import { cn } from '@/lib/utils';

export type ButtonVariant = 'primary' | 'secondary' | 'ghost';
export type ButtonSize = 'sm' | 'md' | 'icon';

const VARIANT_CLASSES: Record<ButtonVariant, string> = {
    primary:
        'rounded-full bg-foreground text-background transition-opacity hover:opacity-85',
    secondary:
        'rounded-full border border-foreground/15 bg-background text-foreground transition-colors hover:bg-foreground/5',
    ghost: 'rounded-md text-foreground/70 transition-colors hover:bg-foreground/5 hover:text-foreground',
};

const SIZE_CLASSES: Record<ButtonSize, string> = {
    sm: 'h-9 px-4 text-xs',
    md: 'h-11 px-6 text-sm',
    icon: 'h-9 w-9 p-0',
};

type ButtonStyleOptions = {
    variant?: ButtonVariant;
    size?: ButtonSize;
    fullWidth?: boolean;
    className?: string;
};

export function buttonClasses({
    variant = 'primary',
    size = 'md',
    fullWidth = false,
    className,
}: ButtonStyleOptions = {}): string {
    return cn(
        'inline-flex items-center justify-center gap-2 font-medium focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30 disabled:cursor-not-allowed disabled:opacity-50',
        VARIANT_CLASSES[variant],
        SIZE_CLASSES[size],
        fullWidth && 'w-full',
        className,
    );
}

type ButtonProps = ButtonHTMLAttributes<HTMLButtonElement> & {
    variant?: ButtonVariant;
    size?: ButtonSize;
    loading?: boolean;
    fullWidth?: boolean;
    leadingIcon?: ReactNode;
    trailingIcon?: ReactNode;
};

export function Button({
    variant = 'primary',
    size = 'md',
    loading = false,
    fullWidth = false,
    leadingIcon,
    trailingIcon,
    disabled,
    type = 'button',
    className,
    children,
    ...props
}: ButtonProps) {
    return (
        <button
            type={type}
            disabled={disabled || loading}
            aria-busy={loading || undefined}
            className={buttonClasses({ variant, size, fullWidth, className })}
            {...props}
        >
            {loading ? (
                <CircleNotchIcon
                    size={16}
                    aria-hidden="true"
                    className="animate-spin"
                />
            ) : (
                leadingIcon
            )}
            {children}
            {!loading && trailingIcon}
        </button>
    );
}
