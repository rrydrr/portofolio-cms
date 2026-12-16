<?php

use App\Enums\Locale;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;

/**
 * Build a bilingual translations payload for project form requests.
 *
 * @param  array<string, array{title: string, description: string, image_alt?: ?string}>  $overrides
 * @return array<string, array{title: string, description: string, image_alt: ?string}>
 */
function bilingualTranslations(array $overrides = []): array
{
    return [
        'en' => [
            'title' => $overrides['en']['title'] ?? 'Portfolio CMS',
            'description' => $overrides['en']['description'] ?? 'Headless CMS built with Laravel and Inertia for managing portfolio content.',
            'image_alt' => $overrides['en']['image_alt'] ?? null,
        ],
        'id' => [
            'title' => $overrides['id']['title'] ?? 'CMS Portofolio',
            'description' => $overrides['id']['description'] ?? 'CMS headless berbasis Laravel dan Inertia untuk mengelola konten portofolio.',
            'image_alt' => $overrides['id']['image_alt'] ?? null,
        ],
    ];
}

test('guests are redirected to login when accessing project routes', function () {
    $project = Project::factory()->create();

    $this->get(route('projects.index'))->assertRedirect(route('login'));
    $this->get(route('projects.create'))->assertRedirect(route('login'));
    $this->post(route('projects.store'), [])->assertRedirect(route('login'));
    $this->get(route('projects.edit', $project))->assertRedirect(route('login'));
    $this->put(route('projects.update', $project), [])->assertRedirect(route('login'));
    $this->delete(route('projects.destroy', $project))->assertRedirect(route('login'));
});

test('authenticated users can view ordered projects, translations, and stats on the index page', function () {
    $user = User::factory()->create();

    $second = Project::factory()
        ->withTranslations([
            'en' => ['title' => 'Beta Project', 'description' => 'Beta English'],
            'id' => ['title' => 'Proyek Beta', 'description' => 'Beta Indonesia'],
        ])
        ->create([
            'sort_order' => 2,
            'is_featured' => false,
            'is_published' => true,
        ]);
    $first = Project::factory()
        ->featured()
        ->withTranslations([
            'en' => ['title' => 'Alpha Project', 'description' => 'Alpha English'],
            'id' => ['title' => 'Proyek Alpha', 'description' => 'Alpha Indonesia'],
        ])
        ->create([
            'sort_order' => 1,
            'is_published' => true,
        ]);
    Project::factory()->draft()->create([
        'sort_order' => 3,
    ]);

    $this->actingAs($user)
        ->get(route('projects.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/index')
            ->has('projects', 3)
            ->has('locales', 2)
            ->where('projects.0.id', $first->id)
            ->where('projects.0.translations.en.title', 'Alpha Project')
            ->where('projects.0.translations.id.title', 'Proyek Alpha')
            ->where('projects.1.id', $second->id)
            ->where('stats', [
                'total' => 3,
                'published' => 2,
                'draft' => 1,
                'featured' => 1,
            ])
            ->where('filters', [
                'search' => '',
                'filter' => 'all',
            ]));
});

test('projects index supports searching across english and indonesian translations and filtering by status', function () {
    $user = User::factory()->create();

    $featured = Project::factory()
        ->featured()
        ->withTranslations([
            'en' => ['title' => 'Portfolio Redesign', 'description' => 'Modern personal site'],
            'id' => ['title' => 'Desain Ulang Portofolio', 'description' => 'Situs pribadi modern'],
        ])
        ->create([
            'slug' => 'portfolio-redesign',
            'is_published' => true,
        ]);
    Project::factory()
        ->draft()
        ->withTranslations([
            'en' => ['title' => 'Internal Draft Tool', 'description' => 'Work in progress'],
            'id' => ['title' => 'Alat Draf Internal', 'description' => 'Sedang dikerjakan'],
        ])
        ->create([
            'slug' => 'internal-draft-tool',
        ]);

    $this->actingAs($user)
        ->get(route('projects.index', ['search' => 'Desain Ulang', 'filter' => 'featured']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/index')
            ->has('projects', 1)
            ->where('projects.0.id', $featured->id)
            ->where('filters.search', 'Desain Ulang')
            ->where('filters.filter', 'featured'));

    $this->actingAs($user)
        ->get(route('projects.index', ['filter' => 'draft']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->has('projects', 1)
            ->where('projects.0.slug', 'internal-draft-tool'));
});

test('authenticated users can create a bilingual project with an uploaded preview image', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $image = UploadedFile::fake()->image('preview.png', 1200, 675);

    $response = $this->actingAs($user)->post(route('projects.store'), [
        'slug' => '',
        'translations' => bilingualTranslations([
            'en' => [
                'title' => 'Portfolio CMS',
                'description' => 'Headless CMS built with Laravel and Inertia for managing portfolio content.',
                'image_alt' => 'Portfolio CMS preview screenshot',
            ],
            'id' => [
                'title' => 'CMS Portofolio',
                'description' => 'CMS headless berbasis Laravel dan Inertia untuk mengelola konten portofolio.',
                'image_alt' => 'Tangkapan layar CMS Portofolio',
            ],
        ]),
        'tags' => ['Laravel', 'React', 'Tailwind CSS', 'Laravel'],
        'href' => 'https://github.com/rrydrr/portofolio-cms',
        'is_external' => true,
        'image' => $image,
        'is_featured' => true,
        'is_published' => true,
        'sort_order' => 1,
    ]);

    $response
        ->assertRedirect(route('projects.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Project created successfully.');

    $project = Project::query()->with('translations')->where('slug', 'portfolio-cms')->first();

    expect($project)->not->toBeNull()
        ->and($project->exactTranslation(Locale::En)?->title)->toBe('Portfolio CMS')
        ->and($project->exactTranslation(Locale::En)?->image_alt)->toBe('Portfolio CMS preview screenshot')
        ->and($project->exactTranslation(Locale::Id)?->title)->toBe('CMS Portofolio')
        ->and($project->exactTranslation(Locale::Id)?->image_alt)->toBe('Tangkapan layar CMS Portofolio')
        ->and($project->tags)->toBe(['Laravel', 'React', 'Tailwind CSS'])
        ->and($project->is_external)->toBeTrue()
        ->and($project->is_featured)->toBeTrue()
        ->and($project->is_published)->toBeTrue()
        ->and($project->image_path)->not->toBeNull();

    Storage::disk('public')->assertExists((string) $project->image_path);
});

test('creating a project rejects missing translations, unsafe urls, empty tags, and duplicate slugs', function () {
    $user = User::factory()->create();
    Project::factory()->create(['slug' => 'existing-project']);

    $this->actingAs($user)
        ->from(route('projects.create'))
        ->post(route('projects.store'), [
            'slug' => 'existing-project',
            'translations' => [
                'en' => [
                    'title' => 'Unsafe Project',
                    'description' => 'Testing validation rules.',
                ],
                'id' => [
                    'title' => '',
                    'description' => '',
                ],
            ],
            'tags' => [],
            'href' => 'javascript:alert(1)',
            'is_external' => true,
            'is_featured' => false,
            'is_published' => true,
            'sort_order' => 0,
        ])
        ->assertRedirect(route('projects.create'))
        ->assertSessionHasErrors([
            'slug',
            'tags',
            'href',
            'translations.id.title',
            'translations.id.description',
        ]);

    expect(Project::query()->count())->toBe(1);
});

test('authenticated users can create a project without a project link', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('projects.store'), [
            'slug' => 'linkless-project',
            'translations' => bilingualTranslations([
                'en' => [
                    'title' => 'Linkless Project',
                    'description' => 'A project entry without a public URL yet.',
                ],
                'id' => [
                    'title' => 'Proyek Tanpa Tautan',
                    'description' => 'Entri proyek tanpa URL publik.',
                ],
            ]),
            'tags' => ['Laravel', 'React'],
            'href' => '',
            'is_external' => true,
            'is_featured' => false,
            'is_published' => true,
            'sort_order' => 1,
        ])
        ->assertRedirect(route('projects.index'))
        ->assertSessionHasNoErrors();

    $project = Project::query()->where('slug', 'linkless-project')->first();

    expect($project)->not->toBeNull()
        ->and($project->href)->toBeNull();
});

test('authenticated users can update bilingual translations and replace or remove project image', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $initialPath = UploadedFile::fake()->image('old.png')->store('projects', 'public');

    $project = Project::factory()->create([
        'slug' => 'old-title',
        'image_path' => $initialPath,
    ]);

    $newImage = UploadedFile::fake()->image('new.webp');

    $this->actingAs($user)
        ->put(route('projects.update', $project), [
            'slug' => 'old-title',
            'translations' => bilingualTranslations([
                'en' => [
                    'title' => 'Updated Title',
                    'description' => 'Updated English description.',
                    'image_alt' => 'Updated English preview',
                ],
                'id' => [
                    'title' => 'Judul Diperbarui',
                    'description' => 'Deskripsi Bahasa Indonesia yang diperbarui.',
                    'image_alt' => 'Pratinjau Bahasa Indonesia',
                ],
            ]),
            'tags' => ['Next.js', 'TypeScript'],
            'href' => '/projects/old-title',
            'is_external' => false,
            'image' => $newImage,
            'is_featured' => true,
            'is_published' => false,
            'sort_order' => 5,
        ])
        ->assertRedirect(route('projects.index'))
        ->assertSessionHasNoErrors()
        ->assertSessionHas('status', 'Project updated successfully.');

    $project->refresh()->load('translations');

    expect($project->exactTranslation(Locale::En)?->title)->toBe('Updated Title')
        ->and($project->exactTranslation(Locale::Id)?->title)->toBe('Judul Diperbarui')
        ->and($project->exactTranslation(Locale::Id)?->image_alt)->toBe('Pratinjau Bahasa Indonesia')
        ->and($project->href)->toBe('/projects/old-title')
        ->and($project->is_external)->toBeFalse()
        ->and($project->is_featured)->toBeFalse()
        ->and($project->is_published)->toBeFalse()
        ->and($project->sort_order)->toBe(5)
        ->and($project->image_path)->not->toBe($initialPath);

    Storage::disk('public')->assertMissing((string) $initialPath);
    Storage::disk('public')->assertExists((string) $project->image_path);

    $replacedPath = (string) $project->image_path;

    $this->actingAs($user)
        ->put(route('projects.update', $project), [
            'slug' => 'old-title',
            'translations' => bilingualTranslations([
                'en' => [
                    'title' => 'Updated Title',
                    'description' => 'Updated English description.',
                ],
                'id' => [
                    'title' => 'Judul Diperbarui',
                    'description' => 'Deskripsi Bahasa Indonesia yang diperbarui.',
                ],
            ]),
            'tags' => ['Next.js'],
            'href' => '/projects/old-title',
            'is_external' => false,
            'remove_image' => true,
            'is_featured' => false,
            'is_published' => true,
            'sort_order' => 5,
        ])
        ->assertRedirect(route('projects.index'))
        ->assertSessionHasNoErrors();

    $project->refresh();

    expect($project->image_path)->toBeNull();
    Storage::disk('public')->assertMissing($replacedPath);
});

test('authenticated users can delete a project and its stored preview image', function () {
    Storage::fake('public');

    $user = User::factory()->create();
    $imagePath = UploadedFile::fake()->image('cover.png')->store('projects', 'public');

    $project = Project::factory()->create([
        'image_path' => $imagePath,
    ]);

    $this->actingAs($user)
        ->delete(route('projects.destroy', $project))
        ->assertRedirect(route('projects.index'))
        ->assertSessionHas('status', 'Project deleted successfully.');

    $this->assertDatabaseMissing('projects', ['id' => $project->id]);
    $this->assertDatabaseMissing('project_translations', ['project_id' => $project->id]);
    Storage::disk('public')->assertMissing((string) $imagePath);
});

test('create and edit pages share cached tech stack tags and invalidate cache on changes', function () {
    $user = User::factory()->create();

    $project = Project::factory()->create([
        'tags' => ['Laravel', 'React'],
    ]);
    Project::factory()->create([
        'tags' => ['TypeScript', 'laravel'],
    ]);

    expect(Cache::has(Project::TAGS_CACHE_KEY))->toBeFalse();

    $this->actingAs($user)
        ->get(route('projects.create'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/create')
            ->where('availableTags', ['Laravel', 'React', 'TypeScript'])
            ->has('locales', 2));

    expect(Cache::has(Project::TAGS_CACHE_KEY))->toBeTrue();

    $this->actingAs($user)
        ->get(route('projects.edit', $project))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('projects/edit')
            ->where('availableTags', ['Laravel', 'React', 'TypeScript'])
            ->has('locales', 2));

    $this->actingAs($user)
        ->post(route('projects.store'), [
            'slug' => 'cached-tag-test',
            'translations' => bilingualTranslations([
                'en' => [
                    'title' => 'Cached Tag Test',
                    'description' => 'Verifying tag cache invalidation.',
                ],
                'id' => [
                    'title' => 'Tes Cache Tag',
                    'description' => 'Memverifikasi invalidasi cache tag.',
                ],
            ]),
            'tags' => ['Tailwind CSS'],
            'href' => '',
            'is_external' => true,
            'is_featured' => false,
            'is_published' => true,
            'sort_order' => 10,
        ])
        ->assertRedirect(route('projects.index'));

    expect(Cache::has(Project::TAGS_CACHE_KEY))->toBeFalse()
        ->and(Project::cachedTags())->toBe(['Laravel', 'React', 'Tailwind CSS', 'TypeScript']);
});

test('draft projects automatically clear featured status', function () {
    $user = User::factory()->create();

    $project = Project::factory()->featured()->create([
        'slug' => 'draft-featured-check',
        'is_published' => true,
    ]);

    expect($project->is_featured)->toBeTrue();

    $this->actingAs($user)
        ->put(route('projects.update', $project), [
            'slug' => 'draft-featured-check',
            'translations' => bilingualTranslations(),
            'tags' => ['Laravel'],
            'href' => '',
            'is_external' => true,
            'is_featured' => true,
            'is_published' => false,
            'sort_order' => 1,
        ])
        ->assertRedirect(route('projects.index'))
        ->assertSessionHasNoErrors();

    $project->refresh();

    expect($project->is_published)->toBeFalse()
        ->and($project->is_featured)->toBeFalse();
});
