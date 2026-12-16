import { Link, usePage } from '@inertiajs/react';
import { XIcon } from '@phosphor-icons/react';
import { AppBrand } from '@/components/layout/app-brand';
import { useSidebar } from '@/components/layout/sidebar-provider';
import { UserMenu } from '@/components/layout/user-menu';
import { Separator } from '@/components/ui/separator';
import {
    isNavItemActive,
    MAIN_NAV_GROUPS,
    resolveNavGroups,
} from '@/lib/navigation';
import { cn } from '@/lib/utils';
import type { NavGroup } from '@/types/navigation';

type SidebarNavProps = {
    groups: NavGroup[];
    collapsed?: boolean;
    onNavigate?: () => void;
};

function SidebarNav({
    groups,
    collapsed = false,
    onNavigate,
}: SidebarNavProps) {
    const { url } = usePage();

    return (
        <nav
            aria-label="Main navigation"
            className="flex flex-1 flex-col gap-5 overflow-x-hidden overflow-y-auto px-3 py-4"
        >
            {groups.map((group, groupIndex) => (
                <div key={group.id} className="flex flex-col gap-1">
                    {group.label && (
                        <div
                            aria-hidden={collapsed || undefined}
                            className={cn(
                                'grid transition-[grid-template-rows,opacity,margin] duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] motion-reduce:transition-none',
                                collapsed
                                    ? 'mb-0 grid-rows-[0fr] opacity-0'
                                    : 'mb-1 grid-rows-[1fr] opacity-100',
                            )}
                        >
                            <p className="overflow-hidden px-[13px] font-mono text-[10px] font-medium tracking-widest whitespace-nowrap text-foreground/40 uppercase">
                                {group.label}
                            </p>
                        </div>
                    )}

                    {groupIndex > 0 && (
                        <div
                            aria-hidden={!collapsed || undefined}
                            className={cn(
                                'grid transition-[grid-template-rows,opacity,margin] duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] motion-reduce:transition-none',
                                collapsed
                                    ? 'mb-2 grid-rows-[1fr] opacity-100'
                                    : 'mb-0 grid-rows-[0fr] opacity-0',
                            )}
                        >
                            <div className="overflow-hidden">
                                <Separator className="mx-auto w-6" />
                            </div>
                        </div>
                    )}

                    <ul className="flex flex-col gap-1">
                        {group.items.map((item) => {
                            const Icon = item.icon;
                            const active = isNavItemActive(url, item);

                            const itemClasses = cn(
                                'group flex h-10 w-full items-center overflow-hidden rounded-lg px-[13px] text-sm transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30',
                                active
                                    ? 'bg-foreground/[.08] font-medium text-foreground'
                                    : item.disabled
                                      ? 'cursor-not-allowed text-foreground/35'
                                      : 'text-foreground/65 hover:bg-foreground/5 hover:text-foreground',
                            );

                            const labelClasses = cn(
                                'flex min-w-0 flex-1 items-center gap-2 overflow-hidden whitespace-nowrap transition-[max-width,opacity,margin] duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] motion-reduce:transition-none',
                                collapsed
                                    ? 'ml-0 max-w-0 opacity-0'
                                    : 'ml-2.5 max-w-44 opacity-100',
                            );

                            return (
                                <li key={item.id}>
                                    {item.disabled ? (
                                        <span
                                            aria-disabled="true"
                                            title={
                                                collapsed
                                                    ? item.label
                                                    : undefined
                                            }
                                            className={itemClasses}
                                        >
                                            <Icon
                                                size={18}
                                                aria-hidden="true"
                                                className="shrink-0"
                                            />
                                            <span
                                                aria-hidden={
                                                    collapsed || undefined
                                                }
                                                className={labelClasses}
                                            >
                                                <span className="min-w-0 flex-1 truncate">
                                                    {item.label}
                                                </span>
                                                {item.badge && (
                                                    <span className="rounded-full border border-foreground/15 px-1.5 py-0.5 font-mono text-[10px] text-foreground/45">
                                                        {item.badge}
                                                    </span>
                                                )}
                                            </span>
                                        </span>
                                    ) : (
                                        <Link
                                            href={item.href}
                                            prefetch
                                            aria-current={
                                                active ? 'page' : undefined
                                            }
                                            aria-label={
                                                collapsed
                                                    ? item.label
                                                    : undefined
                                            }
                                            title={
                                                collapsed
                                                    ? item.label
                                                    : undefined
                                            }
                                            onClick={onNavigate}
                                            className={itemClasses}
                                        >
                                            <Icon
                                                size={18}
                                                weight={
                                                    active ? 'fill' : 'regular'
                                                }
                                                aria-hidden="true"
                                                className="shrink-0"
                                            />
                                            <span
                                                aria-hidden={
                                                    collapsed || undefined
                                                }
                                                className={labelClasses}
                                            >
                                                <span className="min-w-0 flex-1 truncate">
                                                    {item.label}
                                                </span>
                                                {item.badge && (
                                                    <span className="rounded-full border border-foreground/15 px-1.5 py-0.5 font-mono text-[10px] text-foreground/55">
                                                        {item.badge}
                                                    </span>
                                                )}
                                            </span>
                                        </Link>
                                    )}
                                </li>
                            );
                        })}
                    </ul>
                </div>
            ))}
        </nav>
    );
}

type AppSidebarProps = {
    navGroups?: NavGroup[];
};

export function AppSidebar({ navGroups }: AppSidebarProps) {
    const { navigation } = usePage().props;
    const { isCollapsed, isMobileOpen, closeMobile } = useSidebar();
    const resolvedGroups =
        navGroups ??
        (navigation.length > 0
            ? resolveNavGroups(navigation)
            : MAIN_NAV_GROUPS);

    return (
        <>
            <aside
                aria-label="Sidebar"
                className={cn(
                    'hidden motion-reduce:transition-none lg:sticky lg:top-0 lg:z-40 lg:flex lg:h-screen lg:shrink-0 lg:flex-col lg:border-r lg:border-foreground/10 lg:bg-background lg:transition-[width] lg:duration-300 lg:ease-[cubic-bezier(0.32,0.72,0,1)]',
                    isCollapsed ? 'lg:w-[68px]' : 'lg:w-64',
                )}
            >
                <div className="flex h-14 shrink-0 items-center overflow-hidden border-b border-foreground/10 px-[18px]">
                    <AppBrand collapsed={isCollapsed} />
                </div>

                <SidebarNav groups={resolvedGroups} collapsed={isCollapsed} />

                <div className="shrink-0 border-t border-foreground/10 p-3">
                    <UserMenu collapsed={isCollapsed} />
                </div>
            </aside>

            <div
                inert={!isMobileOpen}
                aria-hidden={!isMobileOpen}
                className={cn(
                    'fixed inset-0 z-50 lg:hidden',
                    isMobileOpen
                        ? 'pointer-events-auto'
                        : 'pointer-events-none',
                )}
            >
                <button
                    type="button"
                    tabIndex={isMobileOpen ? 0 : -1}
                    aria-label="Close navigation menu"
                    onClick={closeMobile}
                    className={cn(
                        'fixed inset-0 bg-black/50 backdrop-blur-xs transition-opacity duration-300 ease-out motion-reduce:transition-none',
                        isMobileOpen ? 'opacity-100' : 'opacity-0',
                    )}
                />

                <aside
                    role="dialog"
                    aria-modal={isMobileOpen || undefined}
                    aria-label="Navigation menu"
                    className={cn(
                        'fixed inset-y-0 left-0 flex w-72 max-w-[85vw] flex-col border-r border-foreground/10 bg-background shadow-2xl shadow-black/20 transition-transform duration-300 ease-[cubic-bezier(0.32,0.72,0,1)] motion-reduce:transition-none',
                        isMobileOpen ? 'translate-x-0' : '-translate-x-full',
                    )}
                >
                    <div className="flex h-14 shrink-0 items-center justify-between gap-3 border-b border-foreground/10 px-4">
                        <AppBrand />
                        <button
                            type="button"
                            onClick={closeMobile}
                            aria-label="Close navigation menu"
                            className="inline-flex h-9 w-9 shrink-0 items-center justify-center rounded-md text-foreground/70 transition-colors hover:bg-foreground/5 hover:text-foreground focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30"
                        >
                            <XIcon size={18} aria-hidden="true" />
                        </button>
                    </div>

                    <SidebarNav
                        groups={resolvedGroups}
                        onNavigate={closeMobile}
                    />

                    <div className="shrink-0 border-t border-foreground/10 p-3">
                        <UserMenu />
                    </div>
                </aside>
            </div>
        </>
    );
}
