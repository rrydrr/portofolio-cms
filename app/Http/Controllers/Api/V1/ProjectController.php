<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Resources\ProjectResource;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ProjectController extends Controller
{
    /**
     * Return published portfolio projects in display order.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Project::query()
            ->with('translations')
            ->where('is_published', true)
            ->ordered();

        if ($request->has('featured') && $request->boolean('featured')) {
            $query->where('is_featured', true);
        }

        if ($request->filled('limit')) {
            $limit = max(1, min(50, $request->integer('limit')));
            $query->limit($limit);
        }

        return ProjectResource::collection($query->get());
    }

    /**
     * Return a single published project by slug.
     */
    public function show(Project $project): ProjectResource
    {
        if (! $project->is_published) {
            abort(404);
        }

        $project->load('translations');

        return new ProjectResource($project);
    }
}
