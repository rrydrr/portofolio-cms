<?php

namespace App\Http\Resources;

use App\Enums\Locale;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Project
 */
class ProjectResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $locale = Locale::fromRequest($request);
        $resolved = $this->resolveTranslation($locale);
        $translations = $this->translationsMap();

        return [
            'id' => $this->id,
            'title' => $resolved !== null ? $resolved->title : '',
            'slug' => $this->slug,
            'description' => $resolved !== null ? $resolved->description : '',
            'tags' => $this->tags,
            'href' => $this->href,
            'external' => $this->is_external,
            'imageSrc' => $this->imageUrl(),
            'imageAlt' => $resolved?->image_alt,
            'featured' => $this->is_featured,
            'sortOrder' => $this->sort_order,
            'locale' => $locale->value,
            'translations' => [
                'en' => [
                    'title' => $translations['en']['title'],
                    'description' => $translations['en']['description'],
                    'imageAlt' => $translations['en']['image_alt'],
                ],
                'id' => [
                    'title' => $translations['id']['title'],
                    'description' => $translations['id']['description'],
                    'imageAlt' => $translations['id']['image_alt'],
                ],
            ],
        ];
    }
}
