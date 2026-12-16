<?php

namespace App\Models;

use App\Enums\Locale;
use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $slug
 * @property list<string> $tags
 * @property string|null $href
 * @property bool $is_external
 * @property string|null $image_path
 * @property bool $is_featured
 * @property bool $is_published
 * @property int $sort_order
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property-read Collection<int, ProjectTranslation> $translations
 */
#[Fillable([
    'slug',
    'tags',
    'href',
    'is_external',
    'image_path',
    'is_featured',
    'is_published',
    'sort_order',
])]
class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    public const string TAGS_CACHE_KEY = 'projects.available_tags';

    /**
     * Register model event hooks to keep cached tags in sync.
     */
    protected static function booted(): void
    {
        static::saving(static function (Project $project): void {
            if (! $project->is_published) {
                $project->is_featured = false;
            }
        });

        static::saved(static function (): void {
            self::clearTagsCache();
        });

        static::deleted(static function (): void {
            self::clearTagsCache();
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tags' => 'array',
            'is_external' => 'boolean',
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    /**
     * @return HasMany<ProjectTranslation, $this>
     */
    public function translations(): HasMany
    {
        return $this->hasMany(ProjectTranslation::class);
    }

    /**
     * Find the translation matching the given locale, without fallback.
     */
    public function exactTranslation(Locale $locale): ?ProjectTranslation
    {
        return $this->translations->first(
            static fn (ProjectTranslation $translation): bool => $translation->locale === $locale,
        );
    }

    /**
     * Resolve the translation for the requested locale with fallback to the default locale.
     */
    public function resolveTranslation(Locale $locale): ?ProjectTranslation
    {
        return $this->exactTranslation($locale)
            ?? $this->exactTranslation(Locale::default())
            ?? $this->translations->first();
    }

    /**
     * Upsert localized translations for this project.
     *
     * @param  array<string, array{title: string, description: string, image_alt: ?string}>  $translations
     */
    public function syncTranslations(array $translations): void
    {
        foreach (Locale::cases() as $locale) {
            if (! array_key_exists($locale->value, $translations)) {
                continue;
            }

            $entry = $translations[$locale->value];

            $this->translations()->updateOrCreate(
                ['locale' => $locale->value],
                [
                    'title' => $entry['title'],
                    'description' => $entry['description'],
                    'image_alt' => $entry['image_alt'],
                ],
            );
        }

        $this->unsetRelation('translations');
    }

    /**
     * Build a keyed map of translations for all supported locales.
     *
     * @return array{
     *     en: array{title: string, description: string, image_alt: ?string},
     *     id: array{title: string, description: string, image_alt: ?string},
     * }
     */
    public function translationsMap(): array
    {
        $en = $this->exactTranslation(Locale::En);
        $id = $this->exactTranslation(Locale::Id);

        return [
            'en' => [
                'title' => $en !== null ? $en->title : '',
                'description' => $en !== null ? $en->description : '',
                'image_alt' => $en?->image_alt,
            ],
            'id' => [
                'title' => $id !== null ? $id->title : '',
                'description' => $id !== null ? $id->description : '',
                'image_alt' => $id?->image_alt,
            ],
        ];
    }

    /**
     * Retrieve the cached list of unique tech stack tags used across projects.
     *
     * @return list<string>
     */
    public static function cachedTags(): array
    {
        /** @var list<string> $cached */
        $cached = Cache::remember(
            self::TAGS_CACHE_KEY,
            now()->addHours(24),
            static function (): array {
                $unique = [];

                foreach (self::query()->pluck('tags') as $projectTags) {
                    if (! is_array($projectTags)) {
                        continue;
                    }

                    foreach ($projectTags as $tag) {
                        if (! is_string($tag)) {
                            continue;
                        }

                        $trimmed = trim($tag);
                        if ($trimmed === '') {
                            continue;
                        }

                        $key = mb_strtolower($trimmed);
                        if (! array_key_exists($key, $unique)) {
                            $unique[$key] = $trimmed;
                        }
                    }
                }

                $tags = array_values($unique);
                natcasesort($tags);

                return array_values($tags);
            },
        );

        return $cached;
    }

    /**
     * Clear the cached list of project tech stack tags.
     */
    public static function clearTagsCache(): void
    {
        Cache::forget(self::TAGS_CACHE_KEY);
    }

    /**
     * Order projects by their portfolio display order.
     *
     * @param  Builder<Project>  $query
     * @return Builder<Project>
     */
    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderByDesc('id');
    }

    /**
     * Resolve the filesystem disk used for project media.
     */
    public static function mediaDisk(): string
    {
        $disk = config('filesystems.default');

        if (! is_string($disk) || $disk === '' || $disk === 'local') {
            return 'public';
        }

        return $disk;
    }

    /**
     * Resolve the public URL for the project preview image.
     */
    public function imageUrl(): ?string
    {
        if ($this->image_path === null || $this->image_path === '') {
            return null;
        }

        if (str_starts_with($this->image_path, 'http://') || str_starts_with($this->image_path, 'https://')) {
            return $this->image_path;
        }

        $disk = self::mediaDisk();
        $driver = config("filesystems.disks.{$disk}.driver");

        if ($driver === 's3') {
            $customUrl = config("filesystems.disks.{$disk}.url");

            if (is_string($customUrl) && $customUrl !== '') {
                return rtrim($customUrl, '/').'/'.ltrim($this->image_path, '/');
            }

            return Storage::disk($disk)->temporaryUrl(
                $this->image_path,
                now()->addMinutes(60),
            );
        }

        return asset('storage/'.ltrim($this->image_path, '/'));
    }

    /**
     * Transform the project into a typed array for Inertia responses.
     *
     * @return array{
     *     id: int,
     *     slug: string,
     *     translations: array{
     *         en: array{title: string, description: string, image_alt: ?string},
     *         id: array{title: string, description: string, image_alt: ?string},
     *     },
     *     tags: list<string>,
     *     href: ?string,
     *     is_external: bool,
     *     image_url: ?string,
     *     is_featured: bool,
     *     is_published: bool,
     *     sort_order: int,
     *     created_at: ?string,
     *     updated_at: ?string,
     * }
     */
    public function toInertiaArray(): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'translations' => $this->translationsMap(),
            'tags' => $this->tags,
            'href' => $this->href,
            'is_external' => $this->is_external,
            'image_url' => $this->imageUrl(),
            'is_featured' => $this->is_featured,
            'is_published' => $this->is_published,
            'sort_order' => $this->sort_order,
            'created_at' => $this->created_at?->toIso8601String(),
            'updated_at' => $this->updated_at?->toIso8601String(),
        ];
    }
}
