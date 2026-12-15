import { Link, type InertiaLinkProps } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { cn } from '@/lib/utils';

type TextLinkProps = InertiaLinkProps & {
    leadingIcon?: ReactNode;
    trailingIcon?: ReactNode;
};

export function TextLink({
    leadingIcon,
    trailingIcon,
    className,
    children,
    ...props
}: TextLinkProps) {
    return (
        <Link
            className={cn(
                'inline-flex items-center gap-1.5 rounded-sm text-sm font-medium text-foreground/65 transition-colors hover:text-foreground focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30',
                className,
            )}
            {...props}
        >
            {leadingIcon}
            {children}
            {trailingIcon}
        </Link>
    );
}
