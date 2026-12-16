import {
    BriefcaseIcon,
    CodeIcon,
    EnvelopeSimpleIcon,
    FoldersIcon,
    GearIcon,
    ShareNetworkIcon,
    SquaresFourIcon,
    UserCircleIcon,
    type Icon,
} from '@phosphor-icons/react';
import { home } from '@/routes';
import type {
    NavGroup,
    NavIconName,
    NavItem,
    SharedNavGroup,
} from '@/types/navigation';

const NAV_ICON_MAP: Record<NavIconName, Icon> = {
    'squares-four': SquaresFourIcon,
    folders: FoldersIcon,
    briefcase: BriefcaseIcon,
    code: CodeIcon,
    'user-circle': UserCircleIcon,
    'envelope-simple': EnvelopeSimpleIcon,
    'share-network': ShareNetworkIcon,
    gear: GearIcon,
};

export function resolveNavGroups(sharedGroups: SharedNavGroup[]): NavGroup[] {
    return sharedGroups.map((group) => ({
        id: group.id,
        label: group.label,
        items: group.items.map((item) => ({
            id: item.id,
            label: item.label,
            href: item.href,
            icon: NAV_ICON_MAP[item.icon] ?? SquaresFourIcon,
            exact: item.exact,
            badge: item.badge ?? undefined,
            disabled: item.disabled,
        })),
    }));
}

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
