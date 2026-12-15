import { Link } from '@inertiajs/react';
import { ArrowLeftIcon } from '@phosphor-icons/react';
import { buttonClasses } from '@/components/ui/button';
import { cn } from '@/lib/utils';

type BackLinkProps = {
    href: string;
    label?: string;
    className?: string;
};

export function BackLink({
    href,
    label = 'Back to sign in',
    className,
}: BackLinkProps) {
    return (
        <div className={cn('border-t border-foreground/10 pt-6', className)}>
            <Link
                href={href}
                className={buttonClasses({
                    variant: 'ghost',
                    fullWidth: true,
                })}
            >
                <ArrowLeftIcon size={15} aria-hidden="true" />
                {label}
            </Link>
        </div>
    );
}
