<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaskTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_list_only_shows_tasks_from_the_selected_project(): void
    {
        $selected = Project::factory()->create(['name' => 'Selected project']);
        $other = Project::factory()->create(['name' => 'Other project']);

        $this->tasksInOrder($selected, 'Visible task');
        $this->tasksInOrder($other, 'Filtered out task');

        $this->get(route('tasks.index', ['project' => $selected]))
            ->assertOk()
            ->assertSee('Visible task')
            ->assertDontSee('Filtered out task');
    }

    public function test_the_first_project_is_selected_when_none_is_requested(): void
    {
        Project::factory()->create(['name' => 'Alpha']);
        Project::factory()->create(['name' => 'Beta']);

        $this->get(route('tasks.index'))
            ->assertOk()
            ->assertViewHas('selectedProject', fn (Project $project) => $project->name === 'Alpha');
    }

    public function test_a_new_task_is_added_to_the_bottom_of_the_list(): void
    {
        $project = Project::factory()->create();
        $this->tasksInOrder($project, 'First', 'Second');

        $this->post(route('tasks.store'), [
            'project_id' => $project->id,
            'name' => 'Third',
        ])->assertRedirect(route('tasks.index', ['project' => $project]));

        $this->assertDatabaseHas('tasks', [
            'project_id' => $project->id,
            'name' => 'Third',
            'priority' => 3,
        ]);
    }

    public function test_a_task_requires_a_name(): void
    {
        $project = Project::factory()->create();

        $this->post(route('tasks.store'), ['project_id' => $project->id, 'name' => ''])
            ->assertSessionHasErrors('name', null, 'createTask');

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_a_task_can_be_renamed(): void
    {
        $project = Project::factory()->create();
        $task = $this->tasksInOrder($project, 'Old name')->first();

        $this->patch(route('tasks.update', $task), [
            'project_id' => $project->id,
            'name' => 'New name',
        ])->assertRedirect(route('tasks.index', ['project' => $project]));

        $this->assertSame('New name', $task->refresh()->name);
        $this->assertSame(1, $task->priority);
    }

    public function test_moving_a_task_appends_it_to_the_new_project_and_closes_the_gap(): void
    {
        $origin = Project::factory()->create();
        $destination = Project::factory()->create();

        [, $second] = $this->tasksInOrder($origin, 'First', 'Second', 'Third')->all();
        $this->tasksInOrder($destination, 'Existing');

        $this->patch(route('tasks.update', $second), [
            'project_id' => $destination->id,
            'name' => 'Second',
        ])->assertRedirect(route('tasks.index', ['project' => $destination]));

        $second->refresh();

        $this->assertSame($destination->id, $second->project_id);
        $this->assertSame(2, $second->priority);
        $this->assertSame(['First' => 1, 'Third' => 2], $origin->tasks()->pluck('priority', 'name')->all());
    }

    public function test_deleting_a_task_resequences_the_remaining_tasks(): void
    {
        $project = Project::factory()->create();
        [$first] = $this->tasksInOrder($project, 'First', 'Second', 'Third')->all();

        $this->delete(route('tasks.destroy', $first))
            ->assertRedirect(route('tasks.index', ['project' => $project]));

        $this->assertDatabaseMissing('tasks', ['id' => $first->id]);
        $this->assertSame(['Second' => 1, 'Third' => 2], $project->tasks()->pluck('priority', 'name')->all());
    }
}
