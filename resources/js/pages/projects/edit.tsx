import { Link } from '@inertiajs/react';
import { ArrowLeftIcon } from '@phosphor-icons/react';
import { index } from '@/actions/App/Http/Controllers/ProjectController';
import { ProjectForm } from '@/components/partials/projects/project-form';
import { buttonClasses } from '@/components/ui/button';
import { PageHeader } from '@/components/ui/page-header';
import { AppLayout } from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types/navigation';
import type { LocaleOption, ProjectItem } from '@/types/project';

type EditProjectProps = {
    project: ProjectItem;
    availableTags: string[];
    locales: LocaleOption[];
};

export default function EditProject({
    project,
    availableTags,
    locales,
}: EditProjectProps) {
    const displayTitle =
        project.translations.en.title ||
        project.translations.id.title ||
        project.slug;

    const breadcrumbs: BreadcrumbItem[] = [
        { label: 'Portfolio' },
        { label: 'Projects', href: index.url() },
        { label: displayTitle },
    ];

    return (
        <AppLayout headTitle={`Edit ${displayTitle}`} breadcrumbs={breadcrumbs}>
            <PageHeader
                eyebrow="Portfolio"
                title={`Edit ${displayTitle}`}
                description="Update bilingual (EN & ID) project details, tags, preview image, or visibility on your portfolio."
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
                mode="edit"
                project={project}
                availableTags={availableTags}
                locales={locales}
            />
        </AppLayout>
    );
}
