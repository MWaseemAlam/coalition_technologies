<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTaskRequest;
use App\Http\Requests\UpdateTaskRequest;
use App\Models\Project;
use App\Models\Task;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TaskController extends Controller
{
    /**
     * Show the tasks of the selected project, ordered by priority.
     */
    public function index(Request $request): View
    {
        $projects = Project::orderBy('name')->get();

        // Fall back to the first project so the page is never empty-handed
        // when no (or a stale) project is requested.
        $selectedProject = $projects->firstWhere('id', $request->integer('project'))
            ?? $projects->first();

        return view('tasks.index', [
            'projects' => $projects,
            'selectedProject' => $selectedProject,
            'tasks' => $selectedProject?->tasks ?? collect(),
        ]);
    }

    /**
     * Add a task to the bottom of its project's list.
     */
    public function store(StoreTaskRequest $request): RedirectResponse
    {
        $project = Project::findOrFail($request->validated('project_id'));

        $project->tasks()->create([
            'name' => $request->validated('name'),
            'priority' => $project->nextTaskPriority(),
        ]);

        return $this->redirectToProject($project, 'Task created.');
    }

    /**
     * Rename a task and, when it is moved to another project, re-hang it at
     * the bottom of that project's list.
     */
    public function update(UpdateTaskRequest $request, Task $task): RedirectResponse
    {
        $destination = Project::findOrFail($request->validated('project_id'));

        DB::transaction(function () use ($request, $task, $destination): void {
            $origin = $task->project;
            $vacatedPriority = $task->priority;
            $isMoving = $destination->isNot($origin);

            $task->name = $request->validated('name');

            if ($isMoving) {
                $task->project()->associate($destination);
                $task->priority = $destination->nextTaskPriority();
            }

            $task->save();

            if ($isMoving) {
                $origin->closePriorityGapAfter($vacatedPriority);
            }
        });

        return $this->redirectToProject($destination, 'Task updated.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $project = $task->project;

        DB::transaction(function () use ($task, $project): void {
            $task->delete();
            $project->closePriorityGapAfter($task->priority);
        });

        return $this->redirectToProject($project, 'Task deleted.');
    }

    private function redirectToProject(Project $project, string $status): RedirectResponse
    {
        return redirect()
            ->route('tasks.index', ['project' => $project])
            ->with('status', $status);
    }
}
