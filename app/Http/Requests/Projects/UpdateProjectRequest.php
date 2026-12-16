<?php

namespace App\Http\Requests\Projects;

use App\Models\Project;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Unique;

class UpdateProjectRequest extends StoreProjectRequest
{
    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        parent::prepareForValidation();

        $this->merge([
            'remove_image' => $this->boolean('remove_image'),
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'remove_image' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Build the uniqueness rule for the project slug while ignoring the current project.
     */
    protected function slugUniqueRule(): Unique
    {
        $project = $this->route('project');

        return Rule::unique('projects', 'slug')->ignore(
            $project instanceof Project ? $project->id : null,
        );
    }
}
