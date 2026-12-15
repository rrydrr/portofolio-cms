import { Head } from '@inertiajs/react';
import type { ReactNode } from 'react';
import { AppHeader } from '@/components/layout/app-header';
import { AppSidebar } from '@/components/layout/app-sidebar';
import { SidebarProvider } from '@/components/layout/sidebar-provider';
import { cn } from '@/lib/utils';
import type { BreadcrumbItem, NavGroup } from '@/types/navigation';

export type AppLayoutProps = {
    headTitle?: string;
    breadcrumbs?: BreadcrumbItem[];
    headerActions?: ReactNode;
    navGroups?: NavGroup[];
    className?: string;
    children: ReactNode;
};

export function AppLayout({
    headTitle,
    breadcrumbs = [],
    headerActions,
    navGroups,
    className,
    children,
}: AppLayoutProps) {
    return (
        <>
            {headTitle && <Head title={headTitle} />}

            <SidebarProvider>
                <div className="flex min-h-screen w-full bg-background text-foreground">
                    <AppSidebar navGroups={navGroups} />

                    <div className="flex min-w-0 flex-1 flex-col">
                        <AppHeader
                            breadcrumbs={breadcrumbs}
                            actions={headerActions}
                        />

                        <main
                            className={cn(
                                'mx-auto flex w-full max-w-6xl flex-1 flex-col gap-8 px-4 py-8 sm:px-6 lg:px-8',
                                className,
                            )}
                        >
                            {children}
                        </main>
                    </div>
                </div>
            </SidebarProvider>
        </>
    );
}
