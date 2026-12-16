import { Link } from '@inertiajs/react';
import { ArrowLeftIcon } from '@phosphor-icons/react';
import { index } from '@/actions/App/Http/Controllers/ProjectController';
import { ProjectForm } from '@/components/partials/projects/project-form';
import { buttonClasses } from '@/components/ui/button';
import { PageHeader } from '@/components/ui/page-header';
import { AppLayout } from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types/navigation';
import type { LocaleOption } from '@/types/project';

type CreateProjectProps = {
    nextSortOrder: number;
    availableTags: string[];
    locales: LocaleOption[];
};

const BREADCRUMBS: BreadcrumbItem[] = [
    { label: 'Portfolio' },
    { label: 'Projects', href: index.url() },
    { label: 'New Project' },
];

export default function CreateProject({
    nextSortOrder,
    availableTags,
    locales,
}: CreateProjectProps) {
    return (
        <AppLayout headTitle="New Project" breadcrumbs={BREADCRUMBS}>
            <PageHeader
                eyebrow="Portfolio"
                title="Create project"
                description="Add a new bilingual (EN & ID) project entry to display on your portfolio website."
                actions={
                    <Link
                        href={index.url()}
                        className={buttonClasses({
                            variant: 'secondary',
                            size: 'sm',
                        })}
                    >
                        <ArrowLeftIcon size={14} aria-hidden="true" />
                        Back to projects
                    </Link>
                }
            />

            <ProjectForm
                mode="create"
                defaultSortOrder={nextSortOrder}
                availableTags={availableTags}
                locales={locales}
            />
        </AppLayout>
    );
}
