<?php

namespace Database\Factories;

use App\Enums\Locale;
use App\Models\Project;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Arr;
use Illuminate\Support\Str;

/**
 * @extends Factory<Project>
 */
class ProjectFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $slug = Str::slug(rtrim(fake()->unique()->sentence(3), '.'));

        return [
            'slug' => $slug,
            'tags' => array_values(Arr::random(
                ['Next.js', 'TypeScript', 'Tailwind CSS', 'React', 'Laravel', 'Node.js', 'PostgreSQL', 'UI/UX'],
                3,
            )),
            'href' => 'https://github.com/rrydrr/'.$slug,
            'is_external' => true,
            'image_path' => null,
            'is_featured' => false,
            'is_published' => true,
            'sort_order' => fake()->numberBetween(0, 20),
        ];
    }

    /**
     * Configure the factory to ensure default translations exist for all locales.
     */
    public function configure(): static
    {
        return $this->afterCreating(function (Project $project): void {
            $baseTitle = Str::title(str_replace('-', ' ', $project->slug));

            foreach (Locale::cases() as $locale) {
                $project->translations()->firstOrCreate(
                    ['locale' => $locale->value],
                    [
                        'title' => $locale === Locale::Id ? $baseTitle.' (ID)' : $baseTitle,
                        'description' => fake()->sentence(14),
                        'image_alt' => null,
                    ],
                );
            }

            $project->load('translations');
        });
    }

    /**
     * Attach explicit translations for specific locales after creating the project.
     *
     * @param  array<string, array{title: string, description: string, image_alt?: ?string}>  $translations
     */
    public function withTranslations(array $translations): static
    {
        return $this->afterCreating(function (Project $project) use ($translations): void {
            foreach ($translations as $locale => $attributes) {
                $project->translations()->updateOrCreate(
                    ['locale' => $locale],
                    [
                        'title' => $attributes['title'],
                        'description' => $attributes['description'],
                        'image_alt' => $attributes['image_alt'] ?? null,
                    ],
                );
            }

            $project->load('translations');
        });
    }

    /**
     * Mark the project as featured on the portfolio homepage.
     */
    public function featured(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_featured' => true,
        ]);
    }

    /**
     * Mark the project as a draft (not published).
     */
    public function draft(): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_published' => false,
        ]);
    }

    /**
     * Configure the project with an internal portfolio route.
     */
    public function internal(): static
    {
        return $this->state(fn (array $attributes): array => [
            'href' => '/projects/'.(is_string($attributes['slug'] ?? null) ? $attributes['slug'] : 'project'),
            'is_external' => false,
        ]);
    }
}
