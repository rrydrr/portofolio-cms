import { Link } from '@inertiajs/react';
import { CaretRightIcon } from '@phosphor-icons/react';
import { Fragment } from 'react';
import { cn } from '@/lib/utils';
import type { BreadcrumbItem } from '@/types/navigation';

type BreadcrumbProps = {
    items: BreadcrumbItem[];
    className?: string;
};

export function Breadcrumb({ items, className }: BreadcrumbProps) {
    if (items.length === 0) {
        return null;
    }

    return (
        <nav aria-label="Breadcrumb" className={cn('min-w-0', className)}>
            <ol className="flex min-w-0 items-center gap-1.5 text-sm">
                {items.map((item, index) => {
                    const isLast = index === items.length - 1;

                    return (
                        <Fragment key={`${item.label}-${index}`}>
                            <li className="flex min-w-0 items-center">
                                {!isLast && item.href ? (
                                    <Link
                                        href={item.href}
                                        className="truncate rounded-sm text-foreground/55 transition-colors hover:text-foreground focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30"
                                    >
                                        {item.label}
                                    </Link>
                                ) : (
                                    <span
                                        aria-current={
                                            isLast ? 'page' : undefined
                                        }
                                        className={cn(
                                            'truncate',
                                            isLast
                                                ? 'font-medium text-foreground'
                                                : 'text-foreground/55',
                                        )}
                                    >
                                        {item.label}
                                    </span>
                                )}
                            </li>

                            {!isLast && (
                                <li
                                    aria-hidden="true"
                                    className="flex shrink-0 items-center text-foreground/30"
                                >
                                    <CaretRightIcon size={12} />
                                </li>
                            )}
                        </Fragment>
                    );
                })}
            </ol>
        </nav>
    );
}
