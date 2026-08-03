@props(['task', 'projects'])

<li data-task-id="{{ $task->id }}" class="card overflow-hidden">
    <div class="flex items-center gap-1 px-2 py-2 sm:gap-2 sm:px-3">
        <button type="button" data-drag-handle class="btn btn-ghost cursor-grab px-1 active:cursor-grabbing">
            <svg class="size-4" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <circle cx="7" cy="4" r="1.5" />
                <circle cx="13" cy="4" r="1.5" />
                <circle cx="7" cy="10" r="1.5" />
                <circle cx="13" cy="10" r="1.5" />
                <circle cx="7" cy="16" r="1.5" />
                <circle cx="13" cy="16" r="1.5" />
            </svg>
            <span class="sr-only">Drag to reorder {{ $task->name }}</span>
        </button>

        <span data-priority class="flex size-6 shrink-0 items-center justify-center rounded-md bg-slate-900 text-xs font-semibold text-white">
            {{ $task->priority }}
        </span>

        <span class="min-w-0 flex-1 truncate px-1 text-sm font-medium" title="Created {{ $task->created_at->format('j M Y, g:i a') }}">
            {{ $task->name }}
        </span>

        <span class="hidden shrink-0 text-xs text-slate-400 md:inline">
            Updated {{ $task->updated_at->diffForHumans() }}
        </span>

        <button type="button" class="btn btn-ghost" data-edit-toggle="edit-task-{{ $task->id }}">Edit</button>

        <form method="POST" action="{{ route('tasks.destroy', $task) }}" data-confirm="Delete “{{ $task->name }}”?">
            @csrf
            @method('DELETE')
            <button type="submit" class="btn btn-danger">Delete</button>
        </form>
    </div>

    <form id="edit-task-{{ $task->id }}" method="POST" action="{{ route('tasks.update', $task) }}" hidden
          class="border-t border-slate-200 bg-slate-50">
        @csrf
        @method('PATCH')

        <div class="flex flex-wrap items-center gap-2 px-3 py-3">
            <label class="sr-only" for="task-{{ $task->id }}-name">Task name</label>
            <input id="task-{{ $task->id }}-name" class="input w-full min-w-40 sm:w-auto sm:flex-1"
                   name="name" value="{{ $task->name }}" maxlength="255" required>

            <label class="sr-only" for="task-{{ $task->id }}-project">Project</label>
            <select id="task-{{ $task->id }}-project" class="input w-full sm:w-48" name="project_id">
                @foreach ($projects as $project)
                    <option value="{{ $project->id }}" @selected($project->id === $task->project_id)>{{ $project->name }}</option>
                @endforeach
            </select>

            <button type="submit" class="btn btn-primary">Save</button>
            <button type="button" class="btn btn-secondary" data-edit-cancel>Cancel</button>
        </div>
    </form>
</li>
