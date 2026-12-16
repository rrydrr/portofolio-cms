import { Link, router } from '@inertiajs/react';
import {
    ArrowUpRightIcon,
    FoldersIcon,
    GlobeIcon,
    ImageIcon,
    MagnifyingGlassIcon,
    PencilSimpleIcon,
    PlusIcon,
    StarIcon,
    TrashIcon,
    XIcon,
} from '@phosphor-icons/react';
import { useState, type FormEvent } from 'react';
import {
    create,
    destroy,
    edit,
    index,
} from '@/actions/App/Http/Controllers/ProjectController';
import { Alert } from '@/components/ui/alert';
import { Button, buttonClasses } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { PageHeader } from '@/components/ui/page-header';
import { AppLayout } from '@/layouts/app-layout';
import { cn } from '@/lib/utils';
import type { BreadcrumbItem } from '@/types/navigation';
import type {
    LocaleOption,
    ProjectFilter,
    ProjectFilters,
    ProjectItem,
    ProjectLocale,
    ProjectStats,
} from '@/types/project';

type ProjectsIndexProps = {
    projects: ProjectItem[];
    locales: LocaleOption[];
    filters: ProjectFilters;
    stats: ProjectStats;
    status?: string | null;
};

const BREADCRUMBS: BreadcrumbItem[] = [
    { label: 'Portfolio' },
    { label: 'Projects' },
];

const FILTER_OPTIONS: { value: ProjectFilter; label: string }[] = [
    { value: 'all', label: 'All' },
    { value: 'published', label: 'Published' },
    { value: 'featured', label: 'Featured' },
    { value: 'draft', label: 'Draft' },
];

export default function ProjectsIndex({
    projects,
    locales,
    filters,
    stats,
    status,
}: ProjectsIndexProps) {
    const [search, setSearch] = useState<string>(filters.search);
    const [previewLocale, setPreviewLocale] = useState<ProjectLocale>('en');
    const [confirmingDeleteId, setConfirmingDeleteId] = useState<number | null>(
        null,
    );
    const [deletingId, setDeletingId] = useState<number | null>(null);

    function applyFilters(nextSearch: string, nextFilter: ProjectFilter): void {
        const query: Record<string, string> = {};

        if (nextSearch.trim() !== '') {
            query.search = nextSearch.trim();
        }

        if (nextFilter !== 'all') {
            query.filter = nextFilter;
        }

        router.get(
            index.url({ query }),
            {},
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            },
        );
    }

    function handleSearchSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();
        applyFilters(search, filters.filter);
    }

    function handleClearSearch(): void {
        setSearch('');
        applyFilters('', filters.filter);
    }

    function handleDelete(project: ProjectItem): void {
        setDeletingId(project.id);

        router.delete(destroy.url(project.id), {
            preserveScroll: true,
            onFinish: () => {
                setDeletingId(null);
                setConfirmingDeleteId(null);
            },
        });
    }

    const hasActiveFilters = filters.search !== '' || filters.filter !== 'all';

    return (
        <AppLayout headTitle="Projects" breadcrumbs={BREADCRUMBS}>
            <PageHeader
                eyebrow="Portfolio"
                title="Projects"
                description="Manage bilingual (EN & ID) projects showcased on your portfolio site, including featured items, tags, links, and display order."
                actions={
                    <Link
                        href={create.url()}
                        className={buttonClasses({ variant: 'primary' })}
                    >
                        <PlusIcon size={16} aria-hidden="true" />
                        New project
                    </Link>
                }
            />

            {status && <Alert variant="success">{status}</Alert>}

            {/* Summary Stats */}
            <section
                aria-label="Project statistics"
                className="grid grid-cols-2 gap-4 sm:grid-cols-4"
            >
                {[
                    { label: 'Total Projects', value: stats.total },
                    { label: 'Published', value: stats.published },
                    { label: 'Featured', value: stats.featured },
                    { label: 'Drafts', value: stats.draft },
                ].map((stat) => (
                    <div
                        key={stat.label}
                        className="flex flex-col gap-1 rounded-xl border border-foreground/10 bg-background p-4"
                    >
                        <span className="font-mono text-[11px] tracking-wider text-foreground/50 uppercase">
                            {stat.label}
                        </span>
                        <span className="text-2xl font-semibold tracking-tight text-foreground">
                            {stat.value}
                        </span>
                    </div>
                ))}
            </section>

            {/* Search, Locale & Filter Toolbar */}
            <section className="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <form
                    onSubmit={handleSearchSubmit}
                    className="w-full sm:max-w-sm"
                >
                    <Input
                        type="search"
                        aria-label="Search projects"
                        placeholder="Search by title, slug, or description..."
                        value={search}
                        onChange={(event) => setSearch(event.target.value)}
                        leadingIcon={
                            <MagnifyingGlassIcon size={16} aria-hidden="true" />
                        }
                        trailingAction={
                            search !== '' ? (
                                <button
                                    type="button"
                                    aria-label="Clear search"
                                    onClick={handleClearSearch}
                                    className="inline-flex h-8 w-8 items-center justify-center rounded-md text-foreground/50 transition-colors hover:bg-foreground/5 hover:text-foreground"
                                >
                                    <XIcon size={14} aria-hidden="true" />
                                </button>
                            ) : undefined
                        }
                    />
                </form>

                <div className="flex flex-wrap items-center gap-3">
                    <div
                        role="group"
                        aria-label="Preview language"
                        className="inline-flex items-center gap-1 rounded-full border border-foreground/15 bg-background p-0.5"
                    >
                        <span className="inline-flex items-center pl-2 text-foreground/50">
                            <GlobeIcon size={14} aria-hidden="true" />
                        </span>
                        {locales.map((locale) => {
                            const active = previewLocale === locale.code;

                            return (
                                <button
                                    key={locale.code}
                                    type="button"
                                    aria-pressed={active}
                                    onClick={() =>
                                        setPreviewLocale(locale.code)
                                    }
                                    className={cn(
                                        'rounded-full px-2.5 py-1 font-mono text-xs transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30',
                                        active
                                            ? 'bg-foreground text-background'
                                            : 'text-foreground/65 hover:text-foreground',
                                    )}
                                >
                                    {locale.short_label}
                                </button>
                            );
                        })}
                    </div>

                    <div
                        role="group"
                        aria-label="Filter projects by status"
                        className="flex flex-wrap items-center gap-1.5"
                    >
                        {FILTER_OPTIONS.map((option) => {
                            const active = filters.filter === option.value;

                            return (
                                <button
                                    key={option.value}
                                    type="button"
                                    aria-pressed={active}
                                    onClick={() =>
                                        applyFilters(search, option.value)
                                    }
                                    className={cn(
                                        'rounded-full border px-3.5 py-1.5 font-mono text-xs transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30',
                                        active
                                            ? 'border-foreground bg-foreground text-background'
                                            : 'border-foreground/15 bg-background text-foreground/70 hover:bg-foreground/5 hover:text-foreground',
                                    )}
                                >
                                    {option.label}
                                </button>
                            );
                        })}
                    </div>
                </div>
            </section>

            {/* Projects Grid or Empty State */}
            {projects.length === 0 ? (
                <section className="flex flex-col items-center justify-center gap-4 rounded-2xl border border-dashed border-foreground/15 bg-background px-6 py-16 text-center">
                    <span className="inline-flex h-12 w-12 items-center justify-center rounded-xl border border-foreground/10 bg-foreground/[.03] text-foreground/55">
                        <FoldersIcon size={24} aria-hidden="true" />
                    </span>
                    <div className="flex flex-col gap-1">
                        <h2 className="text-base font-semibold text-foreground">
                            {hasActiveFilters
                                ? 'No matching projects'
                                : 'No projects yet'}
                        </h2>
                        <p className="max-w-md text-sm text-foreground/60">
                            {hasActiveFilters
                                ? 'Try adjusting your search query or status filter.'
                                : 'Create your first project to start populating your portfolio showcase.'}
                        </p>
                    </div>
                    {hasActiveFilters ? (
                        <Button
                            variant="secondary"
                            size="sm"
                            onClick={() => {
                                setSearch('');
                                applyFilters('', 'all');
                            }}
                        >
                            Reset filters
                        </Button>
                    ) : (
                        <Link
                            href={create.url()}
                            className={buttonClasses({
                                variant: 'primary',
                                size: 'sm',
                            })}
                        >
                            <PlusIcon size={15} aria-hidden="true" />
                            Create your first project
                        </Link>
                    )}
                </section>
            ) : (
                <section
                    aria-label="Projects list"
                    className="grid gap-6 sm:grid-cols-2 lg:grid-cols-3"
                >
                    {projects.map((project) => {
                        const isConfirming = confirmingDeleteId === project.id;
                        const isDeleting = deletingId === project.id;
                        const translation = project.translations[previewLocale];
                        const displayTitle =
                            translation.title ||
                            project.translations.en.title ||
                            project.translations.id.title ||
                            project.slug;
                        const displayDescription =
                            translation.description ||
                            project.translations.en.description ||
                            project.translations.id.description;

                        return (
                            <article
                                key={project.id}
                                className="group flex flex-col overflow-hidden rounded-xl border border-foreground/10 bg-background transition-colors hover:border-foreground/25"
                            >
                                <div className="relative flex aspect-video w-full items-center justify-center overflow-hidden bg-foreground/[.05]">
                                    {project.image_url ? (
                                        <img
                                            src={project.image_url}
                                            alt={
                                                translation.image_alt ??
                                                `${displayTitle} preview`
                                            }
                                            className="h-full w-full object-cover transition-transform duration-300 group-hover:scale-[1.02]"
                                        />
                                    ) : (
                                        <div className="flex flex-col items-center gap-1.5 text-foreground/30">
                                            <ImageIcon
                                                size={26}
                                                aria-hidden="true"
                                            />
                                            <span className="font-mono text-[11px]">
                                                No image
                                            </span>
                                        </div>
                                    )}

                                    <div className="absolute top-3 left-3 flex flex-wrap items-center gap-1.5">
                                        <span
                                            className={cn(
                                                'inline-flex items-center gap-1.5 rounded-full border px-2.5 py-0.5 font-mono text-[10px] font-medium backdrop-blur-xs',
                                                project.is_published
                                                    ? 'border-emerald-500/30 bg-background/90 text-emerald-700 dark:text-emerald-300'
                                                    : 'border-foreground/15 bg-background/90 text-foreground/65',
                                            )}
                                        >
                                            <span
                                                aria-hidden="true"
                                                className={cn(
                                                    'h-1.5 w-1.5 rounded-full',
                                                    project.is_published
                                                        ? 'bg-emerald-500'
                                                        : 'bg-foreground/40',
                                                )}
                                            />
                                            {project.is_published
                                                ? 'Published'
                                                : 'Draft'}
                                        </span>

                                        {project.is_featured && (
                                            <span className="inline-flex items-center gap-1 rounded-full border border-amber-500/30 bg-background/90 px-2.5 py-0.5 font-mono text-[10px] font-medium text-amber-700 backdrop-blur-xs dark:text-amber-300">
                                                <StarIcon
                                                    size={11}
                                                    weight="fill"
                                                    aria-hidden="true"
                                                />
                                                Featured
                                            </span>
                                        )}
                                    </div>

                                    <span className="absolute top-3 right-3 rounded-full border border-foreground/15 bg-background/90 px-2 py-0.5 font-mono text-[10px] text-foreground/65 backdrop-blur-xs">
                                        #{project.sort_order}
                                    </span>
                                </div>

                                <div className="flex flex-1 flex-col justify-between gap-4 p-5">
                                    <div className="flex flex-col gap-2">
                                        <div className="flex items-start justify-between gap-2">
                                            <div className="min-w-0">
                                                <h2 className="truncate text-base font-semibold tracking-tight text-foreground">
                                                    {displayTitle}
                                                </h2>
                                                <p className="truncate font-mono text-[11px] text-foreground/45">
                                                    /{project.slug}
                                                </p>
                                            </div>
                                            {project.href && (
                                                <a
                                                    href={project.href}
                                                    target={
                                                        project.is_external
                                                            ? '_blank'
                                                            : undefined
                                                    }
                                                    rel={
                                                        project.is_external
                                                            ? 'noopener noreferrer'
                                                            : undefined
                                                    }
                                                    aria-label={`Open ${displayTitle} link`}
                                                    className="shrink-0 rounded-md p-1 text-foreground/50 transition-colors hover:bg-foreground/5 hover:text-foreground"
                                                >
                                                    <ArrowUpRightIcon
                                                        size={17}
                                                        aria-hidden="true"
                                                    />
                                                </a>
                                            )}
                                        </div>

                                        <p className="line-clamp-3 text-sm leading-6 text-foreground/65">
                                            {displayDescription}
                                        </p>
                                    </div>

                                    <div className="flex flex-col gap-4">
                                        <ul className="flex flex-wrap gap-1.5">
                                            {project.tags.map((tag) => (
                                                <li
                                                    key={tag}
                                                    className="rounded-md border border-foreground/10 bg-foreground/[.04] px-2 py-0.5 font-mono text-[11px] text-foreground/75"
                                                >
                                                    {tag}
                                                </li>
                                            ))}
                                        </ul>

                                        <div className="flex items-center justify-between gap-2 border-t border-foreground/10 pt-3">
                                            {isConfirming ? (
                                                <div className="flex w-full items-center justify-between gap-2">
                                                    <span className="text-xs font-medium text-red-600 dark:text-red-400">
                                                        Delete project?
                                                    </span>
                                                    <div className="flex items-center gap-1.5">
                                                        <Button
                                                            type="button"
                                                            variant="ghost"
                                                            size="sm"
                                                            disabled={
                                                                isDeleting
                                                            }
                                                            onClick={() =>
                                                                setConfirmingDeleteId(
                                                                    null,
                                                                )
                                                            }
                                                        >
                                                            Cancel
                                                        </Button>
                                                        <Button
                                                            type="button"
                                                            variant="primary"
                                                            size="sm"
                                                            loading={isDeleting}
                                                            onClick={() =>
                                                                handleDelete(
                                                                    project,
                                                                )
                                                            }
                                                            className="bg-red-600 text-white hover:opacity-90 dark:bg-red-500"
                                                        >
                                                            Delete
                                                        </Button>
                                                    </div>
                                                </div>
                                            ) : (
                                                <>
                                                    <Link
                                                        href={edit.url(
                                                            project.id,
                                                        )}
                                                        className={buttonClasses(
                                                            {
                                                                variant:
                                                                    'secondary',
                                                                size: 'sm',
                                                            },
                                                        )}
                                                    >
                                                        <PencilSimpleIcon
                                                            size={14}
                                                            aria-hidden="true"
                                                        />
                                                        Edit
                                                    </Link>
                                                    <Button
                                                        type="button"
                                                        variant="ghost"
                                                        size="sm"
                                                        aria-label={`Delete ${displayTitle}`}
                                                        onClick={() =>
                                                            setConfirmingDeleteId(
                                                                project.id,
                                                            )
                                                        }
                                                        className="text-foreground/55 hover:bg-red-500/10 hover:text-red-600 dark:hover:text-red-400"
                                                    >
                                                        <TrashIcon
                                                            size={15}
                                                            aria-hidden="true"
                                                        />
                                                        Delete
                                                    </Button>
                                                </>
                                            )}
                                        </div>
                                    </div>
                                </div>
                            </article>
                        );
                    })}
                </section>
            )}
        </AppLayout>
    );
}
