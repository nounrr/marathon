<?php

namespace App\Http\Resources;

use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/**
 * @mixin Task
 */
class TaskResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->ulid,
            'group_id' => $this->group->ulid,
            'title' => $this->title,
            'description' => $this->description,
            'starts_at' => $this->starts_at?->toIso8601String(),
            'ends_at' => $this->ends_at?->toIso8601String(),
            'priority' => $this->priority,
            'status' => $this->status,
            'for_whole_group' => $this->assignees->isEmpty(),
            'assignees' => $this->assignees->map(fn ($profile) => [
                'id' => $profile->ulid,
                'name' => $profile->user->name,
                'done' => $profile->assignment->done_at !== null,
            ])->values(),
        ];
    }
}
