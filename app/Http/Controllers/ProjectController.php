<?php

namespace App\Http\Controllers;

use App\Enums\Locale;
use App\Http\Requests\Projects\StoreProjectRequest;
use App\Http\Requests\Projects\UpdateProjectRequest;
use App\Models\Project;
use App\Services\PortfolioRevalidationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Inertia\Inertia;
use Inertia\Response;

class ProjectController extends Controller
{
    /**
     * Display the list of portfolio projects.
     */
    public function index(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $filter = $request->string('filter')->toString();

        if (! in_array($filter, ['all', 'published', 'draft', 'featured'], true)) {
            $filter = 'all';
        }

        $query = Project::query()
            ->with('translations')
            ->ordered();

        if ($search !== '') {
            $query->where(function ($builder) use ($search): void {
                $like = '%'.$search.'%';

                $builder
                    ->where('slug', 'like', $like)
                    ->orWhereHas('translations', function ($translationQuery) use ($like): void {
                        $translationQuery
                            ->where('title', 'like', $like)
                            ->orWhere('description', 'like', $like);
                    });
            });
        }

        if ($filter === 'published') {
            $query->where('is_published', true);
        } elseif ($filter === 'draft') {
            $query->where('is_published', false);
        } elseif ($filter === 'featured') {
            $query->where('is_featured', true);
        }

        $projects = $query
            ->get()
            ->map(static fn (Project $project): array => $project->toInertiaArray())
            ->all();

        $totalCount = Project::query()->count();
        $publishedCount = Project::query()->where('is_published', true)->count();
        $featuredCount = Project::query()->where('is_featured', true)->count();

        return Inertia::render('projects/index', [
            'projects' => $projects,
            'locales' => Locale::options(),
            'filters' => [
                'search' => $search,
                'filter' => $filter,
            ],
            'stats' => [
                'total' => $totalCount,
                'published' => $publishedCount,
                'draft' => $totalCount - $publishedCount,
                'featured' => $featuredCount,
            ],
            'status' => $request->session()->get('status'),
        ]);
    }

    /**
     * Show the form for creating a new project.
     */
    public function create(): Response
    {
        $maxSortOrder = Project::query()->max('sort_order');
        $nextSortOrder = is_numeric($maxSortOrder) ? ((int) $maxSortOrder) + 1 : 1;

        return Inertia::render('projects/create', [
            'nextSortOrder' => $nextSortOrder,
            'availableTags' => Project::cachedTags(),
            'locales' => Locale::options(),
        ]);
    }

    /**
     * Store a newly created project in storage.
     */
    public function store(StoreProjectRequest $request): RedirectResponse
    {
        $validated = $request->validated();
        $imagePath = null;

        $image = $request->file('image');

        if ($image instanceof UploadedFile) {
            $imagePath = $this->storeUploadedImage($image);
        }

        /** @var array<string, array{title: string, description: string, image_alt: ?string}> $translations */
        $translations = $validated['translations'];

        $createdSlug = DB::transaction(function () use ($validated, $imagePath, $translations): string {
            $project = Project::query()->create([
                'slug' => $validated['slug'],
                'tags' => $validated['tags'],
                'href' => $validated['href'],
                'is_external' => $validated['is_external'],
                'image_path' => $imagePath,
                'is_featured' => $validated['is_featured'],
                'is_published' => $validated['is_published'],
                'sort_order' => $validated['sort_order'],
            ]);

            $project->syncTranslations($translations);

            return $project->slug;
        });

        DB::afterCommit(static function () use ($createdSlug): void {
            app(PortfolioRevalidationService::class)->revalidateProjects('project.created', $createdSlug);
        });

        return redirect()
            ->route('projects.index')
            ->with('status', 'Project created successfully.');
    }

    /**
     * Show the form for editing an existing project.
     */
    public function edit(Project $project): Response
    {
        $project->load('translations');

        return Inertia::render('projects/edit', [
            'project' => $project->toInertiaArray(),
            'availableTags' => Project::cachedTags(),
            'locales' => Locale::options(),
        ]);
    }

    /**
     * Update the specified project in storage.
     */
    public function update(UpdateProjectRequest $request, Project $project): RedirectResponse
    {
        $validated = $request->validated();
        $imagePath = $project->image_path;

        $image = $request->file('image');

        if ($image instanceof UploadedFile) {
            $this->deleteStoredImage($project->image_path);
            $imagePath = $this->storeUploadedImage($image);
        } elseif (($validated['remove_image'] ?? false) === true) {
            $this->deleteStoredImage($project->image_path);
            $imagePath = null;
        }

        /** @var array<string, array{title: string, description: string, image_alt: ?string}> $translations */
        $translations = $validated['translations'];
        $previousSlug = $project->slug;

        $updatedSlug = DB::transaction(function () use ($project, $validated, $imagePath, $translations): string {
            $project->update([
                'slug' => $validated['slug'],
                'tags' => $validated['tags'],
                'href' => $validated['href'],
                'is_external' => $validated['is_external'],
                'image_path' => $imagePath,
                'is_featured' => $validated['is_featured'],
                'is_published' => $validated['is_published'],
                'sort_order' => $validated['sort_order'],
            ]);

            $project->syncTranslations($translations);

            return $project->slug;
        });

        $changedFromSlug = $previousSlug !== $updatedSlug ? $previousSlug : null;

        DB::afterCommit(static function () use ($updatedSlug, $changedFromSlug): void {
            app(PortfolioRevalidationService::class)->revalidateProjects('project.updated', $updatedSlug, $changedFromSlug);
        });

        return redirect()
            ->route('projects.index')
            ->with('status', 'Project updated successfully.');
    }

    /**
     * Remove the specified project from storage.
     */
    public function destroy(Project $project): RedirectResponse
    {
        $slug = $project->slug;
        $this->deleteStoredImage($project->image_path);
        $project->delete();

        DB::afterCommit(static function () use ($slug): void {
            app(PortfolioRevalidationService::class)->revalidateProjects('project.deleted', $slug);
        });

        return redirect()
            ->route('projects.index')
            ->with('status', 'Project deleted successfully.');
    }

    /**
     * Store an uploaded project preview image on the configured media disk.
     */
    private function storeUploadedImage(UploadedFile $image): ?string
    {
        $disk = Project::mediaDisk();
        $realPath = $image->getRealPath();

        if (is_string($realPath) && $realPath !== '') {
            $storedPath = $image->store('projects', $disk);

            return is_string($storedPath) ? $storedPath : null;
        }

        $pathname = $image->getPathname();

        if ($pathname === '' || ! is_readable($pathname)) {
            return null;
        }

        $targetPath = 'projects/'.$image->hashName();
        $stream = fopen($pathname, 'r');

        if ($stream === false) {
            return null;
        }

        try {
            $stored = Storage::disk($disk)->put($targetPath, $stream);
        } finally {
            fclose($stream);
        }

        return $stored ? $targetPath : null;
    }

    /**
     * Delete a stored project image from the configured media disk.
     */
    private function deleteStoredImage(?string $imagePath): void
    {
        if ($imagePath === null || $imagePath === '') {
            return;
        }

        if (str_starts_with($imagePath, 'http://') || str_starts_with($imagePath, 'https://')) {
            return;
        }

        Storage::disk(Project::mediaDisk())->delete($imagePath);
    }
}
