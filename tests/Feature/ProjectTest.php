<?php

namespace Tests\Feature;

use App\Models\Project;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProjectTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_project_can_be_created_and_is_selected_afterwards(): void
    {
        $this->post(route('projects.store'), ['name' => 'Launch plan'])
            ->assertRedirect(route('tasks.index', ['project' => Project::first()]));

        $this->assertDatabaseHas('projects', ['name' => 'Launch plan']);
    }

    public function test_project_names_are_unique(): void
    {
        Project::factory()->create(['name' => 'Launch plan']);

        $this->post(route('projects.store'), ['name' => 'Launch plan'])
            ->assertSessionHasErrors('name', null, 'createProject');

        $this->assertDatabaseCount('projects', 1);
    }

    public function test_deleting_a_project_deletes_its_tasks(): void
    {
        $project = Project::factory()->create();
        $this->tasksInOrder($project, 'Doomed task');

        $this->delete(route('projects.destroy', $project))
            ->assertRedirect(route('tasks.index'));

        $this->assertDatabaseCount('projects', 0);
        $this->assertDatabaseCount('tasks', 0);
    }
}
