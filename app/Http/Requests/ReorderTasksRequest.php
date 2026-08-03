<?php

namespace App\Http\Requests;

use App\Models\Task;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class ReorderTasksRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'tasks' => ['required', 'array', 'min:1'],
            'tasks.*' => ['required', 'integer', 'distinct'],
        ];
    }

    /**
     * @return array<int, callable>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                // The payload has to describe the project's list in full, otherwise
                // the resulting priorities would not form a gapless 1..N sequence.
                $submitted = $this->orderedTaskIds();
                sort($submitted);

                if ($submitted !== $this->projectTaskIds()) {
                    $validator->errors()->add('tasks', 'The submitted tasks do not match the selected project.');
                }
            },
        ];
    }

    /**
     * Task ids in their new top-to-bottom order.
     *
     * @return array<int, int>
     */
    public function orderedTaskIds(): array
    {
        return array_map(intval(...), $this->input('tasks', []));
    }

    /**
     * Every task id currently belonging to the project, ascending.
     *
     * @return array<int, int>
     */
    private function projectTaskIds(): array
    {
        return Task::query()
            ->where('project_id', $this->integer('project_id'))
            ->orderBy('id')
            ->pluck('id')
            ->all();
    }
}
