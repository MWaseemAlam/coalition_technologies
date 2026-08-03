<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReorderTasksTest extends TestCase
{
    use RefreshDatabase;

    public function test_dragging_a_task_rewrites_the_priorities_of_the_whole_project(): void
    {
        $project = Project::factory()->create();
        [$first, $second, $third] = $this->tasksInOrder($project, 'First', 'Second', 'Third')->all();

        $this->postJson(route('tasks.reorder'), [
            'project_id' => $project->id,
            'tasks' => [$third->id, $first->id, $second->id],
        ])->assertOk()->assertExactJson([
            'priorities' => [$third->id => 1, $first->id => 2, $second->id => 3],
        ]);

        $this->assertSame(
            ['Third' => 1, 'First' => 2, 'Second' => 3],
            $project->tasks()->pluck('priority', 'name')->all(),
        );
    }

    public function test_reordering_is_rejected_when_the_list_does_not_match_the_project(): void
    {
        $project = Project::factory()->create();
        $otherProject = Project::factory()->create();

        $task = $this->tasksInOrder($project, 'Belongs here')->first();
        $foreignTask = $this->tasksInOrder($otherProject, 'Belongs elsewhere')->first();

        $this->postJson(route('tasks.reorder'), [
            'project_id' => $project->id,
            'tasks' => [$foreignTask->id, $task->id],
        ])->assertJsonValidationErrors('tasks');

        $this->assertSame(1, $task->refresh()->priority);
        $this->assertSame(1, $foreignTask->refresh()->priority);
    }

    public function test_reordering_is_rejected_when_a_task_is_missing_from_the_list(): void
    {
        $project = Project::factory()->create();
        [$first] = $this->tasksInOrder($project, 'First', 'Second')->all();

        $this->postJson(route('tasks.reorder'), [
            'project_id' => $project->id,
            'tasks' => [$first->id],
        ])->assertJsonValidationErrors('tasks');
    }
}
