import { ListIcon, SidebarSimpleIcon } from '@phosphor-icons/react';
import type { ReactNode } from 'react';
import { useSidebar } from '@/components/layout/sidebar-provider';
import { Breadcrumb } from '@/components/ui/breadcrumb';
import { Separator } from '@/components/ui/separator';
import { ThemeToggle } from '@/components/ui/theme-toggle';
import { cn } from '@/lib/utils';
import type { BreadcrumbItem } from '@/types/navigation';

type AppHeaderProps = {
    breadcrumbs?: BreadcrumbItem[];
    actions?: ReactNode;
    className?: string;
};

export function AppHeader({
    breadcrumbs = [],
    actions,
    className,
}: AppHeaderProps) {
    const { isCollapsed, isMobileOpen, toggleCollapsed, openMobile } =
        useSidebar();

    return (
        <header
            className={cn(
                'sticky top-0 z-30 flex h-14 shrink-0 items-center justify-between gap-4 border-b border-foreground/10 bg-background/80 px-4 backdrop-blur-md sm:px-6',
                className,
            )}
        >
            <div className="flex min-w-0 items-center gap-3">
                <button
                    type="button"
                    onClick={openMobile}
                    aria-label="Open navigation menu"
                    aria-expanded={isMobileOpen}
                    className="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md text-foreground/75 transition-colors hover:bg-foreground/5 hover:text-foreground focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30 lg:hidden"
                >
                    <ListIcon size={18} aria-hidden="true" />
                </button>

                <button
                    type="button"
                    onClick={toggleCollapsed}
                    aria-label={
                        isCollapsed ? 'Expand sidebar' : 'Collapse sidebar'
                    }
                    aria-pressed={isCollapsed}
                    title={`${isCollapsed ? 'Expand' : 'Collapse'} sidebar (Ctrl+B)`}
                    className="hidden h-9 w-9 shrink-0 items-center justify-center rounded-md text-foreground/75 transition-colors hover:bg-foreground/5 hover:text-foreground focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30 lg:inline-flex"
                >
                    <SidebarSimpleIcon size={18} aria-hidden="true" />
                </button>

                {breadcrumbs.length > 0 && (
                    <>
                        <Separator orientation="vertical" className="h-4" />
                        <Breadcrumb items={breadcrumbs} />
                    </>
                )}
            </div>

            <div className="flex shrink-0 items-center gap-2">
                {actions}
                <ThemeToggle />
            </div>
        </header>
    );
}
