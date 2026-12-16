import type { Icon } from '@phosphor-icons/react';

export type NavIconName =
    | 'squares-four'
    | 'folders'
    | 'briefcase'
    | 'code'
    | 'user-circle'
    | 'envelope-simple'
    | 'share-network'
    | 'gear';

export type BreadcrumbItem = {
    label: string;
    href?: string;
};

export type SharedNavItem = {
    id: string;
    label: string;
    href: string;
    icon: NavIconName;
    exact?: boolean;
    badge?: string | null;
    disabled?: boolean;
};

export type SharedNavGroup = {
    id: string;
    label?: string;
    items: SharedNavItem[];
};

export type NavItem = {
    id: string;
    label: string;
    href: string;
    icon: Icon;
    exact?: boolean;
    badge?: string;
    disabled?: boolean;
};

export type NavGroup = {
    id: string;
    label?: string;
    items: NavItem[];
};
