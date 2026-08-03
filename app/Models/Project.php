<?php

namespace App\Models;

use Database\Factories\ProjectFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Project extends Model
{
    /** @use HasFactory<ProjectFactory> */
    use HasFactory;

    protected $fillable = ['name'];

    /**
     * The project's tasks, highest priority first.
     *
     * @return HasMany<Task, $this>
     */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class)->orderBy('priority');
    }

    /**
     * The priority a newly added task should take: the bottom of the list.
     */
    public function nextTaskPriority(): int
    {
        return (int) $this->tasks()->max('priority') + 1;
    }

    /**
     * Pull every task below the given priority up one place, keeping the
     * project's priorities as a gapless 1..N sequence.
     */
    public function closePriorityGapAfter(int $priority): void
    {
        $this->tasks()->where('priority', '>', $priority)->decrement('priority');
    }
}
