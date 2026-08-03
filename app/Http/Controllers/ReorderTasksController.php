<?php

namespace App\Http\Controllers;

use App\Http\Requests\ReorderTasksRequest;
use App\Models\Task;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class ReorderTasksController extends Controller
{
    /**
     * Persist the order produced by dragging tasks around: the first task in
     * the payload becomes priority 1, the next 2, and so on. The stored
     * priorities are returned so the browser can label the list from them.
     */
    public function __invoke(ReorderTasksRequest $request): JsonResponse
    {
        $priorities = collect($request->orderedTaskIds())
            ->mapWithKeys(fn (int $taskId, int $index) => [$taskId => $index + 1]);

        DB::transaction(function () use ($priorities): void {
            $priorities->each(fn (int $priority, int $taskId) => Task::whereKey($taskId)->update([
                'priority' => $priority,
            ]));
        });

        return response()->json(['priorities' => $priorities]);
    }
}
