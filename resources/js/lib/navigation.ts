import { SquaresFourIcon } from '@phosphor-icons/react';
import { home } from '@/routes';
import type { NavGroup, NavItem } from '@/types/navigation';

export const MAIN_NAV_GROUPS: NavGroup[] = [
    {
        id: 'overview',
        label: 'Overview',
        items: [
            {
                id: 'dashboard',
                label: 'Dashboard',
                href: home.url(),
                icon: SquaresFourIcon,
                exact: true,
            },
        ],
    },
];

function normalizePath(url: string): string {
    const pathname = url.split(/[?#]/)[0] ?? '/';

    if (pathname === '/' || pathname === '') {
        return '/';
    }

    return pathname.replace(/\/+$/, '');
}

export function isNavItemActive(currentUrl: string, item: NavItem): boolean {
    if (item.disabled) {
        return false;
    }

    const currentPath = normalizePath(currentUrl);
    const targetPath = normalizePath(item.href);

    if (item.exact || targetPath === '/') {
        return currentPath === targetPath;
    }

    return (
        currentPath === targetPath || currentPath.startsWith(`${targetPath}/`)
    );
}
