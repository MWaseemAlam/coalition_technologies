<?php

namespace Tests\Unit;

use App\Http\Requests\ReorderTasksRequest;
use PHPUnit\Framework\TestCase;

class ReorderTasksRequestTest extends TestCase
{
    public function test_it_casts_the_submitted_order_to_integers(): void
    {
        $request = ReorderTasksRequest::create('/tasks/reorder', 'POST', [
            'tasks' => ['7', '4', '9'],
        ]);

        $this->assertSame([7, 4, 9], $request->orderedTaskIds());
    }
}
