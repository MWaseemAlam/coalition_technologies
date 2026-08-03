<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Project;

class ProjectSeeder extends Seeder
{
    public function run(): void
    {
        $projects = [
            'Website Redesign' => [
                'Audit the current sitemap',
                'Draft the new homepage wireframe',
                'Pick a typography scale',
                'Migrate the blog templates',
            ],
            'Mobile App' => [
                'Set up push notifications',
                'Fix the onboarding carousel',
                'Ship the 2.1 release notes',
            ],
        ];

        foreach ($projects as $name => $taskNames) {
            $project = Project::firstOrCreate(['name' => $name]);

            foreach (array_values($taskNames) as $index => $taskName) {
                $project->tasks()->firstOrCreate(
                    ['name' => $taskName],
                    ['priority' => $index + 1],
                );
            }
        }
    }
}
