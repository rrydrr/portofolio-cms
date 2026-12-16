export type ProjectLocale = 'en' | 'id';

export type LocaleOption = {
    code: ProjectLocale;
    label: string;
    short_label: string;
};

export type ProjectTranslationContent = {
    title: string;
    description: string;
    image_alt: string | null;
};

export type ProjectTranslations = Record<
    ProjectLocale,
    ProjectTranslationContent
>;

export type ProjectFilter = 'all' | 'published' | 'draft' | 'featured';

export type ProjectItem = {
    id: number;
    slug: string;
    translations: ProjectTranslations;
    tags: string[];
    href: string | null;
    is_external: boolean;
    image_url: string | null;
    is_featured: boolean;
    is_published: boolean;
    sort_order: number;
    created_at: string | null;
    updated_at: string | null;
};

export type ProjectStats = {
    total: number;
    published: number;
    draft: number;
    featured: number;
};

export type ProjectFilters = {
    search: string;
    filter: ProjectFilter;
};
