<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\TaskUpdated;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Task;
use App\Models\VolunteerGroup;
use App\Models\VolunteerProfile;
use App\Services\Notifier;
use App\Services\VolunteerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

/**
 * Outils du responsable de groupe dans l'app : tâches, pointage, présences.
 * Chaque action est limitée à son groupe par VolunteerGroupPolicy.
 */
class LeadController extends Controller
{
    public function __construct(private readonly Notifier $notifier) {}

    public function tasks(VolunteerGroup $group): JsonResponse
    {
        Gate::authorize('manage', $group);

        return response()->json(['data' => TaskResource::collection(
            $group->tasks()->with('group', 'assignees.user')->orderBy('starts_at')->get(),
        )]);
    }

    public function storeTask(Request $request, VolunteerGroup $group): JsonResponse
    {
        Gate::authorize('manage', $group);
        $data = $this->validateTask($request, true);

        $task = DB::transaction(function () use ($request, $group, $data) {
            $task = $group->tasks()->create(collect($data)->except('assignee_ids')->all() + ['created_by' => $request->user()->id]);
            $task->assignees()->sync($this->memberIds($group, $data['assignee_ids'] ?? []));

            return $task;
        });

        return $this->saved($task, 'created', 201);
    }

    public function updateTask(Request $request, VolunteerGroup $group, Task $task): JsonResponse
    {
        Gate::authorize('manage', $group);
        abort_unless($task->group_id === $group->id, 404);
        $data = $this->validateTask($request, false);

        DB::transaction(function () use ($group, $task, $data) {
            $task->update(collect($data)->except('assignee_ids')->all());
            if (array_key_exists('assignee_ids', $data)) {
                $task->assignees()->sync($this->memberIds($group, $data['assignee_ids'] ?? []));
            }
        });

        return $this->saved($task, 'updated', 200);
    }

    public function destroyTask(VolunteerGroup $group, Task $task): JsonResponse
    {
        Gate::authorize('manage', $group);
        abort_unless($task->group_id === $group->id, 404);

        $task->delete();
        TaskUpdated::dispatch($group->ulid, ['task' => ['id' => $task->ulid], 'action' => 'deleted']);

        return response()->json(status: 204);
    }

    /**
     * Envoyer un lot de scans de pointage, y compris ceux faits hors ligne.
     */
    public function checkins(Request $request, VolunteerGroup $group, VolunteerService $volunteers): JsonResponse
    {
        Gate::authorize('manage', $group);
        $data = $request->validate([
            'scans' => ['required', 'array', 'min:1', 'max:200'],
            'scans.*.token' => ['required', 'string'],
            'scans.*.type' => ['required', Rule::in(['in', 'out'])],
            'scans.*.scanned_at' => ['nullable', 'date', 'before_or_equal:now'],
            'scans.*.client_uuid' => ['nullable', 'string', 'max:64'],
        ]);

        return response()->json(['data' => $volunteers->recordCheckins($group, $request->user(), $data['scans'])]);
    }

    /**
     * Qui est présent, qui manque.
     */
    public function attendance(VolunteerGroup $group): JsonResponse
    {
        Gate::authorize('manage', $group);
        $scans = $group->checkins()->orderBy('scanned_at')->orderBy('id')->get()->groupBy('volunteer_profile_id');

        return response()->json(['data' => [
            'coverage' => $group->coverage(),
            'members' => $group->members()->with('user')->get()->map(function (VolunteerProfile $member) use ($scans) {
                $mine = $scans->get($member->id, collect());
                $last = $mine->last();

                return [
                    'id' => $member->ulid,
                    'name' => $member->user->name,
                    'role' => $member->membership->role,
                    'status' => $last === null ? 'absent' : ($last->type === 'in' ? 'present' : 'left'),
                    'checked_in_at' => $mine->firstWhere('type', 'in')?->scanned_at->toIso8601String(),
                    'checked_out_at' => $last?->type === 'out' ? $last->scanned_at->toIso8601String() : null,
                ];
            })->values(),
        ]]);
    }

    /**
     * @return array<string, mixed>
     */
    private function validateTask(Request $request, bool $creating): array
    {
        return $request->validate([
            'title' => [$creating ? 'required' : 'sometimes', 'string', 'max:160'],
            'description' => ['nullable', 'string', 'max:2000'],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'priority' => ['sometimes', Rule::in(['low', 'normal', 'high'])],
            'status' => ['sometimes', Rule::in(['todo', 'in_progress', 'done'])],
            'assignee_ids' => ['sometimes', 'array'],
            'assignee_ids.*' => ['string'],
        ]);
    }

    /**
     * Seuls les membres du groupe peuvent recevoir une tâche.
     *
     * @param  list<string>  $ulids
     * @return list<int>
     */
    private function memberIds(VolunteerGroup $group, array $ulids): array
    {
        return $group->members()->whereIn('volunteer_profiles.ulid', $ulids)->pluck('volunteer_profiles.id')->all();
    }

    /**
     * Toute création ou modification de tâche prévient les personnes concernées.
     */
    private function saved(Task $task, string $action, int $status): JsonResponse
    {
        $task->load('group', 'assignees.user');
        $resource = new TaskResource($task);

        TaskUpdated::dispatch($task->group->ulid, ['task' => $resource->resolve(), 'action' => $action]);
        $this->notifier->push(
            array_values(array_diff($task->concernedUserIds(), [request()->user()->id])),
            'task_'.$action,
            ['title' => $task->title, 'group' => $task->group->name],
            ['task_id' => $task->ulid, 'group_id' => $task->group->ulid],
        );

        return response()->json(['data' => $resource], $status);
    }
}
