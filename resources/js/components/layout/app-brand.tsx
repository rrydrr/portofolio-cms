import { Link, usePage } from '@inertiajs/react';
import { cn } from '@/lib/utils';
import { home } from '@/routes';

type AppBrandProps = {
    collapsed?: boolean;
    subtitle?: string;
    className?: string;
};

export function AppBrand({
    collapsed = false,
    subtitle,
    className,
}: AppBrandProps) {
    const { name } = usePage().props;
    const appName = name || 'Portfolio CMS';

    return (
        <Link
            href={home.url()}
            aria-label={appName}
            title={collapsed ? appName : undefined}
            className={cn(
                'group inline-flex min-w-0 items-center overflow-hidden rounded-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30',
                className,
            )}
        >
            <span
                aria-hidden="true"
                className="inline-flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-foreground text-background transition-opacity group-hover:opacity-85"
            >
                <svg
                    viewBox="0 0 64 64"
                    fill="currentColor"
                    className="h-8 w-8"
                    aria-hidden="true"
                >
                    <path d="M12 16h7.8v5.2c2.1-3.6 5.6-5.6 10.2-5.6 1.3 0 2.5.1 3.5.4v7.6c-1.1-.3-2.3-.4-3.6-.4-5.7 0-9.9 3.1-9.9 9.4V48H12V16z" />
                    <rect x="32" y="40" width="20" height="8" rx="1.5" />
                </svg>
            </span>

            <span
                aria-hidden={collapsed || undefined}
                className={cn(
                    'flex min-w-0 flex-col overflow-hidden leading-tight whitespace-nowrap transition-[max-width,opacity,margin] duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] motion-reduce:transition-none',
                    collapsed
                        ? 'ml-0 max-w-0 opacity-0'
                        : 'ml-2.5 max-w-44 opacity-100',
                )}
            >
                <span className="truncate text-sm font-semibold tracking-tight text-foreground">
                    {appName}
                </span>
                {subtitle && (
                    <span className="truncate font-mono text-[10px] tracking-wider text-foreground/45 uppercase">
                        {subtitle}
                    </span>
                )}
            </span>
        </Link>
    );
}
