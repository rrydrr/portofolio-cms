<?php

namespace Database\Seeders;

use App\Models\Project;
use Illuminate\Database\Seeder;

class ProjectSeeder extends Seeder
{
    /**
     * Seed the initial portfolio projects with English and Indonesian translations.
     */
    public function run(): void
    {
        $projects = [
            [
                'slug' => 'project-one',
                'tags' => ['Next.js', 'TypeScript', 'Tailwind CSS'],
                'href' => 'https://github.com/rrydrr',
                'is_external' => true,
                'is_featured' => true,
                'is_published' => true,
                'sort_order' => 1,
                'translations' => [
                    'en' => [
                        'title' => 'Project One',
                        'description' => 'A full-stack web application focused on clean architecture, fast performance, and intuitive user experience.',
                        'image_alt' => null,
                    ],
                    'id' => [
                        'title' => 'Proyek Satu',
                        'description' => 'Aplikasi web full-stack yang berfokus pada arsitektur bersih, performa cepat, dan pengalaman pengguna yang intuitif.',
                        'image_alt' => null,
                    ],
                ],
            ],
            [
                'slug' => 'project-two',
                'tags' => ['React', 'Node.js', 'PostgreSQL'],
                'href' => 'https://github.com/rrydrr',
                'is_external' => true,
                'is_featured' => true,
                'is_published' => true,
                'sort_order' => 2,
                'translations' => [
                    'en' => [
                        'title' => 'Project Two',
                        'description' => 'Developer tooling and API integration built for reliability, observability, and seamless team workflows.',
                        'image_alt' => null,
                    ],
                    'id' => [
                        'title' => 'Proyek Dua',
                        'description' => 'Perkakas developer dan integrasi API yang dirancang untuk keandalan, observabilitas, dan alur kerja tim yang mulus.',
                        'image_alt' => null,
                    ],
                ],
            ],
            [
                'slug' => 'project-three',
                'tags' => ['UI/UX', 'Design System', 'CSS'],
                'href' => 'https://github.com/rrydrr',
                'is_external' => true,
                'is_featured' => true,
                'is_published' => true,
                'sort_order' => 3,
                'translations' => [
                    'en' => [
                        'title' => 'Project Three',
                        'description' => 'Interactive interface experiment exploring responsive design systems, motion, and accessibility.',
                        'image_alt' => null,
                    ],
                    'id' => [
                        'title' => 'Proyek Tiga',
                        'description' => 'Eksperimen antarmuka interaktif yang mengeksplorasi sistem desain responsif, animasi, dan aksesibilitas.',
                        'image_alt' => null,
                    ],
                ],
            ],
            [
                'slug' => 'project-four',
                'tags' => ['TypeScript', 'WebSockets', 'React'],
                'href' => 'https://github.com/rrydrr',
                'is_external' => true,
                'is_featured' => false,
                'is_published' => true,
                'sort_order' => 4,
                'translations' => [
                    'en' => [
                        'title' => 'Project Four',
                        'description' => 'Real-time collaborative dashboard with optimistic updates, keyboard shortcuts, and dark mode support.',
                        'image_alt' => null,
                    ],
                    'id' => [
                        'title' => 'Proyek Empat',
                        'description' => 'Dasbor kolaboratif real-time dengan pembaruan optimistik, pintasan keyboard, dan dukungan mode gelap.',
                        'image_alt' => null,
                    ],
                ],
            ],
            [
                'slug' => 'project-five',
                'tags' => ['Node.js', 'CLI', 'Automation'],
                'href' => 'https://github.com/rrydrr',
                'is_external' => true,
                'is_featured' => false,
                'is_published' => true,
                'sort_order' => 5,
                'translations' => [
                    'en' => [
                        'title' => 'Project Five',
                        'description' => 'CLI utility and automation pipeline designed to streamline repetitive build and deployment tasks.',
                        'image_alt' => null,
                    ],
                    'id' => [
                        'title' => 'Proyek Lima',
                        'description' => 'Utilitas CLI dan pipeline otomatisasi yang dirancang untuk menyederhanakan proses build dan deployment berulang.',
                        'image_alt' => null,
                    ],
                ],
            ],
            [
                'slug' => 'project-six',
                'tags' => ['Next.js', 'MDX', 'Tailwind CSS'],
                'href' => 'https://github.com/rrydrr',
                'is_external' => true,
                'is_featured' => false,
                'is_published' => true,
                'sort_order' => 6,
                'translations' => [
                    'en' => [
                        'title' => 'Project Six',
                        'description' => 'Lightweight content publishing platform featuring MDX support, static generation, and clean typography.',
                        'image_alt' => null,
                    ],
                    'id' => [
                        'title' => 'Proyek Enam',
                        'description' => 'Platform publikasi konten ringan dengan dukungan MDX, static generation, dan tipografi yang bersih.',
                        'image_alt' => null,
                    ],
                ],
            ],
        ];

        foreach ($projects as $entry) {
            $translations = $entry['translations'];
            unset($entry['translations']);

            $project = Project::query()->updateOrCreate(
                ['slug' => $entry['slug']],
                $entry,
            );

            $project->syncTranslations($translations);
        }
    }
}
