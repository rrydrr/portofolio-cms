<?php

use App\Enums\Locale;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('project_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->cascadeOnDelete();
            $table->string('locale', 5);
            $table->string('title');
            $table->text('description');
            $table->string('image_alt')->nullable();
            $table->timestamps();

            $table->unique(['project_id', 'locale']);
            $table->index('locale');
        });

        if (Schema::hasColumns('projects', ['title', 'description', 'image_alt'])) {
            $now = now();
            $existingProjects = DB::table('projects')
                ->select(['id', 'title', 'description', 'image_alt', 'created_at', 'updated_at'])
                ->get();

            $rows = [];

            foreach ($existingProjects as $project) {
                foreach (Locale::values() as $locale) {
                    $rows[] = [
                        'project_id' => $project->id,
                        'locale' => $locale,
                        'title' => $project->title,
                        'description' => $project->description,
                        'image_alt' => $project->image_alt,
                        'created_at' => $project->created_at ?? $now,
                        'updated_at' => $project->updated_at ?? $now,
                    ];
                }
            }

            if ($rows !== []) {
                DB::table('project_translations')->insert($rows);
            }

            Schema::table('projects', function (Blueprint $table) {
                $table->dropColumn(['title', 'description', 'image_alt']);
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (! Schema::hasColumns('projects', ['title', 'description', 'image_alt'])) {
            Schema::table('projects', function (Blueprint $table) {
                $table->string('title')->default('')->after('id');
                $table->text('description')->nullable()->after('slug');
                $table->string('image_alt')->nullable()->after('image_path');
            });

            $projects = DB::table('projects')->select(['id'])->get();

            foreach ($projects as $project) {
                $translation = DB::table('project_translations')
                    ->where('project_id', $project->id)
                    ->where('locale', Locale::default()->value)
                    ->first()
                    ?? DB::table('project_translations')
                        ->where('project_id', $project->id)
                        ->first();

                DB::table('projects')
                    ->where('id', $project->id)
                    ->update([
                        'title' => $translation !== null ? $translation->title : '',
                        'description' => $translation !== null ? $translation->description : '',
                        'image_alt' => $translation !== null ? $translation->image_alt : null,
                    ]);
            }
        }

        Schema::dropIfExists('project_translations');
    }
};
