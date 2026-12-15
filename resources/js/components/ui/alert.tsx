import {
    CheckCircleIcon,
    InfoIcon,
    WarningCircleIcon,
} from '@phosphor-icons/react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type AlertVariant = 'info' | 'success' | 'error';

type AlertProps = {
    variant?: AlertVariant;
    icon?: ReactNode;
    className?: string;
    children: ReactNode;
};

const VARIANT_CLASSES: Record<AlertVariant, string> = {
    info: 'border-foreground/10 bg-foreground/[.03] text-foreground/80',
    success:
        'border-emerald-500/25 bg-emerald-500/[.06] text-emerald-700 dark:text-emerald-300',
    error: 'border-red-500/25 bg-red-500/[.06] text-red-700 dark:text-red-300',
};

function defaultIcon(variant: AlertVariant): ReactNode {
    if (variant === 'success') {
        return <CheckCircleIcon size={18} aria-hidden="true" />;
    }

    if (variant === 'error') {
        return <WarningCircleIcon size={18} aria-hidden="true" />;
    }

    return <InfoIcon size={18} aria-hidden="true" />;
}

export function Alert({
    variant = 'info',
    icon,
    className,
    children,
}: AlertProps) {
    return (
        <div
            role={variant === 'error' ? 'alert' : 'status'}
            className={cn(
                'flex items-start gap-3 rounded-xl border px-4 py-3 text-sm leading-6',
                VARIANT_CLASSES[variant],
                className,
            )}
        >
            <span className="mt-0.5 shrink-0">
                {icon ?? defaultIcon(variant)}
            </span>
            <div className="min-w-0 flex-1">{children}</div>
        </div>
    );
}
