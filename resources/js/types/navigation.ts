import type { Icon } from '@phosphor-icons/react';

export type BreadcrumbItem = {
    label: string;
    href?: string;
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
