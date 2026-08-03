<x-layouts.app>
    <header class="mb-6">
        <h1 class="text-2xl font-semibold tracking-tight">Task Manager</h1>
        <p class="mt-1 text-sm text-slate-500">
            Drag a task by its handle to change its priority — the task at the top is #1.
        </p>
    </header>

    @if (session('status'))
        <x-alert class="mb-4">{{ session('status') }}</x-alert>
    @endif

    @if ($errors->updateTask->any())
        <x-alert variant="error" class="mb-4">{{ $errors->updateTask->first() }}</x-alert>
    @endif

    <section class="card mb-6 flex flex-col gap-4 p-4 sm:flex-row sm:items-start">
        @if ($projects->isNotEmpty())
            <form method="GET" action="{{ route('tasks.index') }}" class="sm:w-56">
                <label class="label" for="project">View project</label>
                <div class="flex gap-2">
                    <select id="project" name="project" class="input w-full" data-auto-submit>
                        @foreach ($projects as $project)
                            <option value="{{ $project->id }}" @selected($selectedProject?->is($project))>
                                {{ $project->name }}
                            </option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-secondary" data-submit-fallback>View</button>
                </div>
            </form>
        @endif

        <form method="POST" action="{{ route('projects.store') }}" class="sm:w-56">
            @csrf
            <label class="label" for="new-project">New project</label>
            <div class="flex gap-2">
                <input id="new-project" class="input w-full" name="name" maxlength="255" required
                       placeholder="e.g. Marketing site"
                       value="{{ $errors->createProject->any() ? old('name') : '' }}">
                <button type="submit" class="btn btn-secondary">Add</button>
            </div>
            @error('name', 'createProject')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </form>

        @if ($selectedProject)
            <form method="POST" action="{{ route('projects.destroy', $selectedProject) }}" class="sm:ml-auto sm:pt-6"
                  data-confirm="Delete “{{ $selectedProject->name }}” and all of its tasks?">
                @csrf
                @method('DELETE')
                <button type="submit" class="btn btn-danger">Delete project</button>
            </form>
        @endif
    </section>

    @if (! $selectedProject)
        <p class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">
            Create your first project above to start adding tasks.
        </p>
    @else
        <form method="POST" action="{{ route('tasks.store') }}" class="mb-4">
            @csrf
            <input type="hidden" name="project_id" value="{{ $selectedProject->id }}">

            <label class="sr-only" for="task-name">Task name</label>
            <div class="flex gap-2">
                <input id="task-name" class="input w-full" name="name" maxlength="255" required
                       placeholder="Add a task to {{ $selectedProject->name }}"
                       value="{{ $errors->createTask->any() ? old('name') : '' }}">
                <button type="submit" class="btn btn-primary">Add task</button>
            </div>
            @error('name', 'createTask')
                <p class="field-error">{{ $message }}</p>
            @enderror
        </form>

        @if ($tasks->isEmpty())
            <p class="rounded-2xl border border-dashed border-slate-300 p-10 text-center text-sm text-slate-500">
                No tasks in {{ $selectedProject->name }} yet.
            </p>
        @else
            <ul class="space-y-2"
                data-task-list
                data-project-id="{{ $selectedProject->id }}"
                data-reorder-url="{{ route('tasks.reorder') }}">
                @foreach ($tasks as $task)
                    <x-task-item :$task :$projects />
                @endforeach
            </ul>
        @endif
    @endif
</x-layouts.app>
