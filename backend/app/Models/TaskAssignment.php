<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;
use Illuminate\Support\Carbon;

/**
 * Tâche assignée à un bénévole. Accessible par ->assignment sur la relation assignees().
 *
 * @property int $task_id
 * @property int $volunteer_profile_id
 * @property Carbon|null $done_at
 */
class TaskAssignment extends Pivot
{
    protected $table = 'task_assignees';

    public $timestamps = false;

    protected function casts(): array
    {
        return ['done_at' => 'datetime'];
    }
}
