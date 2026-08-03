<?php

namespace Tests;

use App\Models\Project;
use App\Models\Task;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Collection;

abstract class TestCase extends BaseTestCase
{
    /**
     * Give a project the named tasks, priority 1 first.
     *
     * @return Collection<int, Task>
     */
    protected function tasksInOrder(Project $project, string ...$names): Collection
    {
        return collect($names)->map(fn (string $name, int $index) => $project->tasks()->create([
            'name' => $name,
            'priority' => $index + 1,
        ]));
    }
}
