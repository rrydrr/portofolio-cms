import { Link, useForm } from '@inertiajs/react';
import {
    ArrowUpRightIcon,
    CopySimpleIcon,
    FloppyDiskIcon,
    GlobeIcon,
    ImageIcon,
    LinkSimpleIcon,
    PlusIcon,
    TrashIcon,
    UploadSimpleIcon,
    XIcon,
} from '@phosphor-icons/react';
import {
    useEffect,
    useMemo,
    useRef,
    useState,
    type ChangeEvent,
    type FormEvent,
    type KeyboardEvent,
} from 'react';
import {
    index,
    store,
    update,
} from '@/actions/App/Http/Controllers/ProjectController';
import { Alert } from '@/components/ui/alert';
import { Button, buttonClasses } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { FormField } from '@/components/ui/form-field';
import { Input } from '@/components/ui/input';
import { Separator } from '@/components/ui/separator';
import { Textarea } from '@/components/ui/textarea';
import { cn } from '@/lib/utils';
import type { LocaleOption, ProjectItem, ProjectLocale } from '@/types/project';

type ProjectFormProps = {
    mode: 'create' | 'edit';
    project?: ProjectItem;
    defaultSortOrder?: number;
    availableTags?: string[];
    locales?: LocaleOption[];
};

type TranslationFormEntry = {
    title: string;
    description: string;
    image_alt: string;
};

type ProjectFormData = {
    _method?: 'put';
    slug: string;
    translations: Record<ProjectLocale, TranslationFormEntry>;
    tags: string[];
    href: string;
    is_external: boolean;
    image: File | null;
    remove_image: boolean;
    is_featured: boolean;
    is_published: boolean;
    sort_order: number;
};

const DEFAULT_LOCALES: LocaleOption[] = [
    { code: 'en', label: 'English', short_label: 'EN' },
    { code: 'id', label: 'Indonesia', short_label: 'ID' },
];

function slugify(value: string): string {
    return value
        .toLowerCase()
        .trim()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '');
}

export function ProjectForm({
    mode,
    project,
    defaultSortOrder = 1,
    availableTags = [],
    locales = DEFAULT_LOCALES,
}: ProjectFormProps) {
    const fileInputRef = useRef<HTMLInputElement | null>(null);
    const [activeLocale, setActiveLocale] = useState<ProjectLocale>('en');
    const [slugEdited, setSlugEdited] = useState<boolean>(mode === 'edit');
    const [tagInput, setTagInput] = useState<string>('');

    const { data, setData, transform, post, processing, errors, clearErrors } =
        useForm<ProjectFormData>({
            ...(mode === 'edit' ? { _method: 'put' as const } : {}),
            slug: project?.slug ?? '',
            translations: {
                en: {
                    title: project?.translations.en.title ?? '',
                    description: project?.translations.en.description ?? '',
                    image_alt: project?.translations.en.image_alt ?? '',
                },
                id: {
                    title: project?.translations.id.title ?? '',
                    description: project?.translations.id.description ?? '',
                    image_alt: project?.translations.id.image_alt ?? '',
                },
            },
            tags: project?.tags ?? [],
            href: project?.href ?? '',
            is_external: project?.is_external ?? true,
            image: null,
            remove_image: false,
            is_featured: project?.is_featured ?? false,
            is_published: project?.is_published ?? true,
            sort_order: project?.sort_order ?? defaultSortOrder,
        });

    const objectPreviewUrl = useMemo(() => {
        if (!data.image) {
            return null;
        }

        return URL.createObjectURL(data.image);
    }, [data.image]);

    useEffect(() => {
        return () => {
            if (objectPreviewUrl) {
                URL.revokeObjectURL(objectPreviewUrl);
            }
        };
    }, [objectPreviewUrl]);

    const activePreviewUrl =
        objectPreviewUrl ??
        (data.remove_image ? null : (project?.image_url ?? null));

    const errorMap = errors as Record<string, string | undefined>;
    const currentTranslation = data.translations[activeLocale];
    const otherLocale: ProjectLocale = activeLocale === 'en' ? 'id' : 'en';
    const otherLocaleOption =
        locales.find((item) => item.code === otherLocale) ?? DEFAULT_LOCALES[1];
    const activeLocaleOption =
        locales.find((item) => item.code === activeLocale) ??
        DEFAULT_LOCALES[0];

    function getTranslationError(
        locale: ProjectLocale,
        field: keyof TranslationFormEntry,
    ): string | undefined {
        return errorMap[`translations.${locale}.${field}`];
    }

    function localeHasErrors(locale: ProjectLocale): boolean {
        return Object.keys(errorMap).some((key) =>
            key.startsWith(`translations.${locale}.`),
        );
    }

    function isLocaleComplete(locale: ProjectLocale): boolean {
        const entry = data.translations[locale];

        return entry.title.trim() !== '' && entry.description.trim() !== '';
    }

    function updateTranslationField(
        locale: ProjectLocale,
        field: keyof TranslationFormEntry,
        value: string,
    ): void {
        setData((prev) => {
            const nextTranslations = {
                ...prev.translations,
                [locale]: {
                    ...prev.translations[locale],
                    [field]: value,
                },
            };

            let nextSlug = prev.slug;

            if (!slugEdited && field === 'title') {
                const slugSource =
                    nextTranslations.en.title.trim() !== ''
                        ? nextTranslations.en.title
                        : nextTranslations.id.title;
                nextSlug = slugify(slugSource);
            }

            return {
                ...prev,
                slug: nextSlug,
                translations: nextTranslations,
            };
        });

        const errorKey = `translations.${locale}.${field}`;
        if (errorMap[errorKey]) {
            clearErrors(errorKey as never);
        }
    }

    function handleCopyFromOtherLocale(): void {
        const source = data.translations[otherLocale];

        setData((prev) => ({
            ...prev,
            translations: {
                ...prev.translations,
                [activeLocale]: {
                    title: source.title,
                    description: source.description,
                    image_alt: source.image_alt,
                },
            },
        }));

        clearErrors(
            `translations.${activeLocale}.title` as never,
            `translations.${activeLocale}.description` as never,
            `translations.${activeLocale}.image_alt` as never,
        );
    }

    function mergeTags(existingTags: string[], raw: string): string[] {
        const candidates = raw
            .split(',')
            .map((item) => item.trim())
            .filter((item) => item.length > 0);

        if (candidates.length === 0) {
            return existingTags;
        }

        const nextTags = [...existingTags];

        for (const candidate of candidates) {
            if (nextTags.length >= 10) {
                break;
            }

            if (
                !nextTags.some(
                    (existing) =>
                        existing.toLowerCase() === candidate.toLowerCase(),
                )
            ) {
                nextTags.push(candidate);
            }
        }

        return nextTags;
    }

    function addTagsFromRaw(raw: string): void {
        const nextTags = mergeTags(data.tags, raw);

        if (nextTags === data.tags) {
            return;
        }

        setData('tags', nextTags);
        setTagInput('');

        if (errors.tags) {
            clearErrors('tags');
        }
    }

    function handleTagKeyDown(event: KeyboardEvent<HTMLInputElement>): void {
        if (event.key === 'Enter' || event.key === ',') {
            event.preventDefault();
            addTagsFromRaw(tagInput);
        } else if (
            event.key === 'Backspace' &&
            tagInput === '' &&
            data.tags.length > 0
        ) {
            setData('tags', data.tags.slice(0, -1));
        }
    }

    function handleRemoveTag(tagToRemove: string): void {
        setData(
            'tags',
            data.tags.filter((tag) => tag !== tagToRemove),
        );
    }

    function handleImageChange(event: ChangeEvent<HTMLInputElement>): void {
        const file = event.target.files?.[0] ?? null;

        if (!file) {
            return;
        }

        setData((prev) => ({
            ...prev,
            image: file,
            remove_image: false,
        }));

        if (errors.image) {
            clearErrors('image');
        }
    }

    function handleClearImage(): void {
        setData((prev) => ({
            ...prev,
            image: null,
            remove_image: true,
        }));

        if (fileInputRef.current) {
            fileInputRef.current.value = '';
        }
    }

    function handleSubmit(event: FormEvent<HTMLFormElement>): void {
        event.preventDefault();

        const resolvedTags = mergeTags(data.tags, tagInput);

        if (resolvedTags !== data.tags) {
            setData('tags', resolvedTags);
            setTagInput('');
        }

        transform((formData) => {
            const payload: Record<string, unknown> = {
                ...formData,
                tags: resolvedTags,
            };

            if (formData.image === null) {
                delete payload.image;
            }

            return payload;
        });

        const targetUrl =
            mode === 'edit' && project ? update.url(project.id) : store.url();

        post(targetUrl, {
            forceFormData: true,
            preserveScroll: true,
        });
    }

    const tagError =
        errors.tags ??
        Object.entries(errorMap).find(([key]) => key.startsWith('tags.'))?.[1];

    const hasValidTags = mergeTags(data.tags, tagInput).length > 0;
    const tagSearch = tagInput.trim().toLowerCase();
    const suggestedTags = availableTags.filter(
        (tag) =>
            !data.tags.some(
                (selected) => selected.toLowerCase() === tag.toLowerCase(),
            ) &&
            (tagSearch === '' || tag.toLowerCase().includes(tagSearch)),
    );

    const incompleteLocales = locales.filter(
        (locale) => !isLocaleComplete(locale.code),
    );

    const isFormIncomplete =
        incompleteLocales.length > 0 ||
        data.slug.trim() === '' ||
        !hasValidTags ||
        !Number.isInteger(data.sort_order) ||
        data.sort_order < 0;

    const canCopyFromOther =
        data.translations[otherLocale].title.trim() !== '' ||
        data.translations[otherLocale].description.trim() !== '' ||
        data.translations[otherLocale].image_alt.trim() !== '';

    return (
        <div className="grid items-start gap-8 lg:grid-cols-[1.35fr_0.85fr]">
            <form
                onSubmit={handleSubmit}
                className="flex flex-col gap-6 rounded-2xl border border-foreground/10 bg-background p-6 sm:p-8"
                noValidate
            >
                {Object.keys(errors).length > 0 && (
                    <Alert variant="error">
                        Please fix the highlighted fields across both language
                        tabs before saving the project.
                    </Alert>
                )}

                {/* Localized Content Section */}
                <div className="flex flex-col gap-5 rounded-xl border border-foreground/10 bg-foreground/[.02] p-4 sm:p-5">
                    <div className="flex flex-wrap items-center justify-between gap-3">
                        <div className="flex items-center gap-2">
                            <GlobeIcon
                                size={16}
                                aria-hidden="true"
                                className="text-foreground/60"
                            />
                            <span className="font-mono text-xs tracking-wider text-foreground/65 uppercase">
                                Localized Content
                            </span>
                        </div>

                        <div className="flex flex-wrap items-center gap-2">
                            <div
                                role="tablist"
                                aria-label="Content language"
                                className="inline-flex rounded-full border border-foreground/15 bg-background p-0.5"
                            >
                                {locales.map((locale) => {
                                    const active = activeLocale === locale.code;
                                    const complete = isLocaleComplete(
                                        locale.code,
                                    );
                                    const hasErr = localeHasErrors(locale.code);

                                    return (
                                        <button
                                            key={locale.code}
                                            type="button"
                                            role="tab"
                                            aria-selected={active}
                                            onClick={() =>
                                                setActiveLocale(locale.code)
                                            }
                                            className={cn(
                                                'inline-flex items-center gap-1.5 rounded-full px-3 py-1 font-mono text-xs transition-colors focus:outline-none focus-visible:ring-2 focus-visible:ring-foreground/30',
                                                active
                                                    ? 'bg-foreground text-background'
                                                    : 'text-foreground/65 hover:text-foreground',
                                            )}
                                        >
                                            <span>{locale.label}</span>
                                            <span
                                                aria-hidden="true"
                                                className={cn(
                                                    'h-1.5 w-1.5 rounded-full',
                                                    hasErr
                                                        ? 'bg-red-500'
                                                        : complete
                                                          ? 'bg-emerald-500'
                                                          : active
                                                            ? 'bg-background/45'
                                                            : 'bg-amber-500',
                                                )}
                                            />
                                        </button>
                                    );
                                })}
                            </div>

                            {canCopyFromOther && (
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    disabled={processing}
                                    leadingIcon={
                                        <CopySimpleIcon
                                            size={14}
                                            aria-hidden="true"
                                        />
                                    }
                                    onClick={handleCopyFromOtherLocale}
                                >
                                    Copy from {otherLocaleOption.short_label}
                                </Button>
                            )}
                        </div>
                    </div>

                    <FormField
                        id={`project-title-${activeLocale}`}
                        label={`Title (${activeLocaleOption.short_label})`}
                        required
                        error={getTranslationError(activeLocale, 'title')}
                    >
                        <Input
                            id={`project-title-${activeLocale}`}
                            name={`translations[${activeLocale}][title]`}
                            required
                            autoFocus={activeLocale === 'en'}
                            placeholder={
                                activeLocale === 'id'
                                    ? 'cth. Portofolio CMS'
                                    : 'e.g. Portfolio CMS'
                            }
                            value={currentTranslation.title}
                            hasError={Boolean(
                                getTranslationError(activeLocale, 'title'),
                            )}
                            disabled={processing}
                            onChange={(event) =>
                                updateTranslationField(
                                    activeLocale,
                                    'title',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>

                    <FormField
                        id={`project-description-${activeLocale}`}
                        label={`Description (${activeLocaleOption.short_label})`}
                        required
                        error={getTranslationError(activeLocale, 'description')}
                        hint={
                            activeLocale === 'id'
                                ? 'Ditampilkan di bawah judul project pada kartu portofolio versi Bahasa Indonesia.'
                                : 'Shown below the project title on the English portfolio card.'
                        }
                    >
                        <Textarea
                            id={`project-description-${activeLocale}`}
                            name={`translations[${activeLocale}][description]`}
                            required
                            rows={4}
                            placeholder={
                                activeLocale === 'id'
                                    ? 'Jelaskan secara singkat tentang project ini, teknologi yang dipakai, dan masalah yang diselesaikan.'
                                    : 'Briefly describe what this project does, the stack, and the problem it solves.'
                            }
                            value={currentTranslation.description}
                            hasError={Boolean(
                                getTranslationError(
                                    activeLocale,
                                    'description',
                                ),
                            )}
                            disabled={processing}
                            onChange={(event) =>
                                updateTranslationField(
                                    activeLocale,
                                    'description',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>

                    <FormField
                        id={`project-image-alt-${activeLocale}`}
                        label={`Image Alt Text (${activeLocaleOption.short_label})`}
                        error={getTranslationError(activeLocale, 'image_alt')}
                        hint={
                            activeLocale === 'id'
                                ? 'Deskripsi aksesibilitas opsional untuk gambar preview (Bahasa Indonesia).'
                                : 'Optional accessibility description for the preview image (English).'
                        }
                    >
                        <Input
                            id={`project-image-alt-${activeLocale}`}
                            name={`translations[${activeLocale}][image_alt]`}
                            placeholder={
                                activeLocale === 'id'
                                    ? 'Tangkapan layar dasbor project'
                                    : 'Screenshot of the project dashboard'
                            }
                            value={currentTranslation.image_alt}
                            hasError={Boolean(
                                getTranslationError(activeLocale, 'image_alt'),
                            )}
                            disabled={processing}
                            onChange={(event) =>
                                updateTranslationField(
                                    activeLocale,
                                    'image_alt',
                                    event.target.value,
                                )
                            }
                        />
                    </FormField>
                </div>

                {/* Shared Project Metadata */}
                <FormField
                    id="project-slug"
                    label="Slug"
                    required
                    error={errors.slug}
                    hint="Unique URL identifier shared across languages (lowercase letters, numbers, hyphens)."
                >
                    <Input
                        id="project-slug"
                        name="slug"
                        required
                        placeholder="portfolio-cms"
                        value={data.slug}
                        hasError={Boolean(errors.slug)}
                        disabled={processing}
                        className="font-mono text-xs"
                        onChange={(event) => {
                            setSlugEdited(true);
                            setData('slug', event.target.value);

                            if (errors.slug) {
                                clearErrors('slug');
                            }
                        }}
                    />
                </FormField>

                <FormField
                    id="project-tags"
                    label="Tech Stack / Tags"
                    required
                    error={tagError}
                    hint="Press Enter or comma to add up to 10 tags."
                >
                    <div className="flex flex-col gap-2.5">
                        <div className="flex gap-2">
                            <div className="flex-1">
                                <Input
                                    id="project-tags"
                                    name="tag_input"
                                    placeholder="Next.js, TypeScript, Tailwind CSS"
                                    value={tagInput}
                                    hasError={Boolean(tagError)}
                                    disabled={
                                        processing || data.tags.length >= 10
                                    }
                                    onChange={(event) =>
                                        setTagInput(event.target.value)
                                    }
                                    onKeyDown={handleTagKeyDown}
                                />
                            </div>
                            <Button
                                type="button"
                                variant="secondary"
                                disabled={
                                    processing ||
                                    tagInput.trim() === '' ||
                                    data.tags.length >= 10
                                }
                                leadingIcon={
                                    <PlusIcon size={15} aria-hidden="true" />
                                }
                                onClick={() => addTagsFromRaw(tagInput)}
                            >
                                Add
                            </Button>
                        </div>

                        {data.tags.length > 0 && (
                            <ul className="flex flex-wrap gap-1.5">
                                {data.tags.map((tag) => (
                                    <li
                                        key={tag}
                                        className="inline-flex items-center gap-1.5 rounded-md border border-foreground/15 bg-foreground/[.04] px-2.5 py-1 font-mono text-xs text-foreground/80"
                                    >
                                        <span>{tag}</span>
                                        <button
                                            type="button"
                                            aria-label={`Remove ${tag}`}
                                            disabled={processing}
                                            onClick={() => handleRemoveTag(tag)}
                                            className="inline-flex text-foreground/50 transition-colors hover:text-foreground"
                                        >
                                            <XIcon
                                                size={12}
                                                aria-hidden="true"
                                            />
                                        </button>
                                    </li>
                                ))}
                            </ul>
                        )}

                        {suggestedTags.length > 0 && data.tags.length < 10 && (
                            <div className="flex flex-wrap items-center gap-1.5 pt-0.5">
                                <span className="font-mono text-[10px] tracking-wider text-foreground/45 uppercase">
                                    Suggestions:
                                </span>
                                {suggestedTags.map((tag) => (
                                    <button
                                        key={tag}
                                        type="button"
                                        disabled={processing}
                                        onClick={() => addTagsFromRaw(tag)}
                                        className="inline-flex items-center gap-1 rounded-md border border-dashed border-foreground/20 px-2 py-0.5 font-mono text-[11px] text-foreground/65 transition-colors hover:border-foreground/40 hover:bg-foreground/5 hover:text-foreground disabled:opacity-50"
                                    >
                                        <PlusIcon
                                            size={10}
                                            aria-hidden="true"
                                        />
                                        {tag}
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>
                </FormField>

                <Separator />

                <div className="flex flex-col gap-4">
                    <FormField
                        id="project-href"
                        label="Project Link"
                        error={errors.href}
                        hint="Optional external URL (https://...) or internal portfolio path (/projects/...)."
                    >
                        <Input
                            id="project-href"
                            name="href"
                            placeholder="https://github.com/rrydrr/project-name"
                            value={data.href}
                            hasError={Boolean(errors.href)}
                            disabled={processing}
                            leadingIcon={
                                <LinkSimpleIcon size={16} aria-hidden="true" />
                            }
                            onChange={(event) => {
                                setData('href', event.target.value);

                                if (errors.href) {
                                    clearErrors('href');
                                }
                            }}
                        />
                    </FormField>

                    <Checkbox
                        id="project-is-external"
                        name="is_external"
                        label="Open link in a new tab (external URL)"
                        checked={data.is_external}
                        disabled={processing}
                        onChange={(event) =>
                            setData('is_external', event.target.checked)
                        }
                    />
                </div>

                <Separator />

                <FormField
                    id="project-image"
                    label="Preview Image"
                    error={errors.image}
                    hint="Recommended 16:9 ratio (JPG, PNG, WebP, or AVIF, max 4 MB)."
                >
                    <div className="flex flex-wrap items-center gap-3">
                        <input
                            ref={fileInputRef}
                            id="project-image"
                            name="image"
                            type="file"
                            accept="image/jpeg,image/png,image/webp,image/avif"
                            disabled={processing}
                            onChange={handleImageChange}
                            className="sr-only"
                        />
                        <Button
                            type="button"
                            variant="secondary"
                            size="sm"
                            disabled={processing}
                            leadingIcon={
                                <UploadSimpleIcon
                                    size={15}
                                    aria-hidden="true"
                                />
                            }
                            onClick={() => fileInputRef.current?.click()}
                        >
                            {activePreviewUrl
                                ? 'Replace image'
                                : 'Upload image'}
                        </Button>

                        {activePreviewUrl && (
                            <Button
                                type="button"
                                variant="ghost"
                                size="sm"
                                disabled={processing}
                                leadingIcon={
                                    <TrashIcon size={15} aria-hidden="true" />
                                }
                                onClick={handleClearImage}
                            >
                                Remove image
                            </Button>
                        )}

                        {data.image && (
                            <span className="truncate font-mono text-xs text-foreground/55">
                                {data.image.name}
                            </span>
                        )}
                    </div>
                </FormField>

                <Separator />

                <div className="grid gap-5 sm:grid-cols-2">
                    <FormField
                        id="project-sort-order"
                        label="Display Order"
                        required
                        error={errors.sort_order}
                        hint="Lower numbers appear first on your portfolio."
                    >
                        <Input
                            id="project-sort-order"
                            name="sort_order"
                            type="number"
                            min={0}
                            max={9999}
                            value={data.sort_order}
                            hasError={Boolean(errors.sort_order)}
                            disabled={processing}
                            onChange={(event) => {
                                const parsed = Number.parseInt(
                                    event.target.value,
                                    10,
                                );
                                setData(
                                    'sort_order',
                                    Number.isNaN(parsed) ? 0 : parsed,
                                );

                                if (errors.sort_order) {
                                    clearErrors('sort_order');
                                }
                            }}
                        />
                    </FormField>

                    <div className="flex flex-col justify-center gap-3 pt-1 sm:pt-6">
                        <Checkbox
                            id="project-is-featured"
                            name="is_featured"
                            label="Feature on portfolio homepage"
                            checked={data.is_published && data.is_featured}
                            disabled={processing || !data.is_published}
                            onChange={(event) =>
                                setData('is_featured', event.target.checked)
                            }
                        />
                        <Checkbox
                            id="project-is-published"
                            name="is_published"
                            label="Published (visible on portfolio)"
                            checked={data.is_published}
                            disabled={processing}
                            onChange={(event) => {
                                const published = event.target.checked;
                                setData((prev) => ({
                                    ...prev,
                                    is_published: published,
                                    is_featured: published
                                        ? prev.is_featured
                                        : false,
                                }));
                            }}
                        />
                    </div>
                </div>

                <div className="flex flex-wrap items-center justify-between gap-3 border-t border-foreground/10 pt-5">
                    {incompleteLocales.length > 0 ? (
                        <p className="font-mono text-xs text-amber-600 dark:text-amber-400">
                            Required:{' '}
                            {incompleteLocales
                                .map(
                                    (locale) =>
                                        `${locale.label} (${locale.short_label})`,
                                )
                                .join(' & ')}
                        </p>
                    ) : (
                        <span />
                    )}

                    <div className="flex flex-wrap items-center gap-3">
                        <Link
                            href={index.url()}
                            className={buttonClasses({ variant: 'secondary' })}
                        >
                            Cancel
                        </Link>
                        <Button
                            type="submit"
                            variant="primary"
                            loading={processing}
                            disabled={isFormIncomplete}
                            leadingIcon={
                                <FloppyDiskIcon size={16} aria-hidden="true" />
                            }
                        >
                            {processing
                                ? mode === 'edit'
                                    ? 'Saving changes...'
                                    : 'Creating project...'
                                : mode === 'edit'
                                  ? 'Save changes'
                                  : 'Create project'}
                        </Button>
                    </div>
                </div>
            </form>

            {/* Live Portfolio Card Preview */}
            <aside className="flex flex-col gap-3 lg:sticky lg:top-20">
                <div className="flex items-center justify-between gap-2">
                    <p className="font-mono text-xs tracking-wider text-foreground/50 uppercase">
                        Portfolio Card Preview
                    </p>

                    <div className="inline-flex rounded-full border border-foreground/15 bg-background p-0.5">
                        {locales.map((locale) => (
                            <button
                                key={locale.code}
                                type="button"
                                onClick={() => setActiveLocale(locale.code)}
                                className={cn(
                                    'rounded-full px-2.5 py-0.5 font-mono text-[10px] transition-colors',
                                    activeLocale === locale.code
                                        ? 'bg-foreground text-background'
                                        : 'text-foreground/60 hover:text-foreground',
                                )}
                            >
                                {locale.short_label}
                            </button>
                        ))}
                    </div>
                </div>

                <article className="flex flex-col overflow-hidden rounded-xl border border-foreground/10 bg-background">
                    <div className="relative flex aspect-video w-full items-center justify-center overflow-hidden bg-foreground/[.05]">
                        {activePreviewUrl ? (
                            <img
                                src={activePreviewUrl}
                                alt={
                                    currentTranslation.image_alt ||
                                    `${currentTranslation.title || 'Project'} preview`
                                }
                                className="h-full w-full object-cover"
                            />
                        ) : (
                            <div className="flex flex-col items-center gap-2 text-foreground/35">
                                <ImageIcon size={28} aria-hidden="true" />
                                <span className="font-mono text-[11px]">
                                    16:9 preview
                                </span>
                            </div>
                        )}
                    </div>

                    <div className="flex flex-1 flex-col justify-between gap-4 p-5">
                        <div className="flex flex-col gap-2">
                            <div className="flex items-center justify-between gap-2">
                                <h3 className="truncate text-lg font-semibold tracking-tight text-foreground">
                                    {currentTranslation.title ||
                                        (activeLocale === 'id'
                                            ? 'Judul Project'
                                            : 'Untitled Project')}
                                </h3>
                                {data.href.trim() !== '' && (
                                    <span className="shrink-0 text-foreground/50">
                                        <ArrowUpRightIcon
                                            size={18}
                                            aria-hidden="true"
                                        />
                                    </span>
                                )}
                            </div>
                            <p className="line-clamp-3 text-sm leading-6 text-foreground/65">
                                {currentTranslation.description ||
                                    (activeLocale === 'id'
                                        ? 'Deskripsi project versi Bahasa Indonesia akan tampil di sini seperti pada website portofolio.'
                                        : 'Your project description will appear here just like on your portfolio website.')}
                            </p>
                        </div>

                        <ul className="flex flex-wrap gap-1.5 pt-1">
                            {(data.tags.length > 0
                                ? data.tags
                                : ['Next.js', 'TypeScript']
                            ).map((tag) => (
                                <li
                                    key={tag}
                                    className="flex-auto rounded-md border border-foreground/10 bg-foreground/[.04] px-2.5 py-1 text-center font-mono text-xs text-foreground/75"
                                >
                                    {tag}
                                </li>
                            ))}
                        </ul>
                    </div>
                </article>

                <div className="flex flex-wrap items-center gap-2 font-mono text-[11px] text-foreground/55">
                    <span className="rounded-full border border-foreground/10 px-2.5 py-0.5">
                        Order #{data.sort_order}
                    </span>
                    <span className="rounded-full border border-foreground/10 px-2.5 py-0.5">
                        {data.is_published ? 'Published' : 'Draft'}
                    </span>
                    {data.is_featured && (
                        <span className="rounded-full border border-amber-500/30 bg-amber-500/10 px-2.5 py-0.5 text-amber-700 dark:text-amber-300">
                            Featured
                        </span>
                    )}
                </div>
            </aside>
        </div>
    );
}
