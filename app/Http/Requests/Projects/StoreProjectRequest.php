<?php

namespace App\Http\Requests\Projects;

use App\Enums\Locale;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class StoreProjectRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $rawTranslations = $this->input('translations');
        $translations = [];

        foreach (Locale::cases() as $locale) {
            $entry = is_array($rawTranslations) && is_array($rawTranslations[$locale->value] ?? null)
                ? $rawTranslations[$locale->value]
                : [];

            $rawAlt = $entry['image_alt'] ?? null;

            $translations[$locale->value] = [
                'title' => is_string($entry['title'] ?? null) ? trim($entry['title']) : '',
                'description' => is_string($entry['description'] ?? null) ? trim($entry['description']) : '',
                'image_alt' => is_string($rawAlt) && trim($rawAlt) !== '' ? trim($rawAlt) : null,
            ];
        }

        $fallbackTitle = $translations[Locale::En->value]['title'] !== ''
            ? $translations[Locale::En->value]['title']
            : $translations[Locale::Id->value]['title'];

        $rawSlug = is_string($this->input('slug')) ? trim($this->input('slug')) : '';
        $slug = $rawSlug !== '' ? Str::slug($rawSlug) : Str::slug($fallbackTitle);

        $rawTags = $this->input('tags');
        $tags = [];

        if (is_string($rawTags)) {
            $tags = explode(',', $rawTags);
        } elseif (is_array($rawTags)) {
            $tags = $rawTags;
        }

        $normalizedTags = array_values(array_unique(array_filter(
            array_map(
                static fn (mixed $tag): string => is_scalar($tag) ? trim((string) $tag) : '',
                $tags,
            ),
            static fn (string $tag): bool => $tag !== '',
        )));

        $rawSortOrder = $this->input('sort_order');
        $sortOrder = ($rawSortOrder === null || $rawSortOrder === '') ? 0 : $rawSortOrder;

        $isPublished = $this->boolean('is_published');

        $this->merge([
            'slug' => $slug,
            'translations' => $translations,
            'tags' => $normalizedTags,
            'href' => is_string($this->input('href')) && trim($this->input('href')) !== ''
                ? trim($this->input('href'))
                : null,
            'is_external' => $this->boolean('is_external'),
            'is_featured' => $isPublished ? $this->boolean('is_featured') : false,
            'is_published' => $isPublished,
            'sort_order' => $sortOrder,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $rules = [
            'slug' => ['required', 'string', 'max:255', 'alpha_dash:ascii', $this->slugUniqueRule()],
            'translations' => ['required', 'array'],
            'tags' => ['required', 'array', 'min:1', 'max:10'],
            'tags.*' => ['required', 'string', 'max:50'],
            'href' => [
                'nullable',
                'string',
                'max:2048',
                function (string $attribute, mixed $value, Closure $fail): void {
                    if ($value === null || $value === '') {
                        return;
                    }

                    if (! is_string($value)) {
                        $fail('The project URL must be a valid URL or relative path.');

                        return;
                    }

                    $isRelative = str_starts_with($value, '/') && ! str_starts_with($value, '//');
                    $isHttpUrl = filter_var($value, FILTER_VALIDATE_URL) !== false
                        && (str_starts_with($value, 'https://') || str_starts_with($value, 'http://'));

                    if (! $isRelative && ! $isHttpUrl) {
                        $fail('The project URL must be a valid http(s) URL or a relative path starting with /.');
                    }
                },
            ],
            'is_external' => ['required', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp,avif', 'max:4096'],
            'is_featured' => ['required', 'boolean'],
            'is_published' => ['required', 'boolean'],
            'sort_order' => ['required', 'integer', 'min:0', 'max:9999'],
        ];

        foreach (Locale::cases() as $locale) {
            $prefix = "translations.{$locale->value}";
            $rules["{$prefix}.title"] = ['required', 'string', 'max:255'];
            $rules["{$prefix}.description"] = ['required', 'string', 'max:2000'];
            $rules["{$prefix}.image_alt"] = ['nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    /**
     * Get custom attributes for validator errors.
     *
     * @return array<string, string>
     */
    public function attributes(): array
    {
        $attributes = [];

        foreach (Locale::cases() as $locale) {
            $label = $locale->label();
            $prefix = "translations.{$locale->value}";
            $attributes["{$prefix}.title"] = "{$label} title";
            $attributes["{$prefix}.description"] = "{$label} description";
            $attributes["{$prefix}.image_alt"] = "{$label} image alt text";
        }

        return $attributes;
    }

    /**
     * Build the uniqueness rule for the project slug.
     */
    protected function slugUniqueRule(): Unique
    {
        return Rule::unique('projects', 'slug');
    }
}
