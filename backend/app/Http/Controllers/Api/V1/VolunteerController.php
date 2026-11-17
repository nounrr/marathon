<?php

namespace App\Http\Controllers\Api\V1;

use App\Events\TaskUpdated;
use App\Http\Controllers\Controller;
use App\Http\Resources\TaskResource;
use App\Models\Edition;
use App\Models\Task;
use App\Models\VolunteerGroup;
use App\Models\VolunteerProfile;
use App\Models\VolunteerShift;
use App\Services\QrTokenService;
use App\Services\VolunteerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\URL;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class VolunteerController extends Controller
{
    /**
     * Créneaux proposés aux bénévoles pour l'édition en cours.
     */
    public function shifts(): JsonResponse
    {
        $edition = Edition::current();
        $shifts = $edition ? VolunteerShift::where('edition_id', $edition->id)->orderBy('starts_at')->get() : collect();

        return response()->json(['data' => $shifts->map(fn (VolunteerShift $shift) => $this->presentShift($shift))]);
    }

    public function showProfile(Request $request): JsonResponse
    {
        $profile = VolunteerProfile::currentFor($request->user());

        return response()->json(['data' => $profile ? $this->presentProfile($profile) : null]);
    }

    /**
     * Candidature bénévole (18 ans minimum en V1).
     */
    public function storeProfile(Request $request): JsonResponse
    {
        $edition = Edition::current();
        abort_if($edition === null, 404);
        abort_if(VolunteerProfile::currentFor($request->user()) !== null, 409, __('volunteer.already_applied'));

        $data = $this->validateProfile($request, $edition, true);

        $profile = DB::transaction(function () use ($request, $edition, $data) {
            $profile = VolunteerProfile::create([
                'user_id' => $request->user()->id,
                'edition_id' => $edition->id,
                'status' => 'applied',
            ] + collect($data)->except('shift_ids')->all());
            $profile->shifts()->sync(VolunteerShift::whereIn('ulid', $data['shift_ids'])->pluck('id'));

            return $profile;
        });

        return response()->json(['data' => $this->presentProfile($profile)], 201);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $profile = VolunteerProfile::currentFor($request->user());
        abort_if($profile === null, 404);
        abort_if($profile->status === 'rejected', 409, __('volunteer.rejected'));

        $data = $this->validateProfile($request, $profile->edition, false);
        $profile->update(collect($data)->except('shift_ids')->all());

        // Les créneaux ne changent plus une fois le bénévole placé dans un groupe.
        if (isset($data['shift_ids']) && $profile->status !== 'assigned') {
            $profile->shifts()->sync(VolunteerShift::whereIn('ulid', $data['shift_ids'])->pluck('id'));
        }

        return response()->json(['data' => $this->presentProfile($profile->fresh())]);
    }

    /**
     * Mon groupe : poste, créneau, point de rendez-vous, responsables et membres.
     */
    public function groups(Request $request): JsonResponse
    {
        $profile = $this->activeProfile($request);
        $groups = $profile->groups()->with('shift', 'members.user', 'channel')->get();

        return response()->json(['data' => $groups->map(fn (VolunteerGroup $group) => [
            'id' => $group->ulid,
            'name' => $group->name,
            'description' => $group->description,
            'zone' => $group->zone,
            'meeting_point' => $group->meeting_point,
            'lat' => $group->lat,
            'lng' => $group->lng,
            'color' => $group->color,
            'shift' => $this->presentShift($group->shift),
            'my_role' => $group->membership->role,
            'chat_channel_id' => $group->channel?->ulid,
            // Le téléphone du responsable n'est visible que par les membres de son groupe.
            'leads' => $group->members->where('membership.role', 'lead')->map(fn (VolunteerProfile $lead) => [
                'id' => $lead->ulid,
                'name' => $lead->user->name,
                'avatar' => $lead->user->avatar,
                'phone' => $lead->user->phone,
            ])->values(),
            'members' => $group->members->map(fn (VolunteerProfile $member) => [
                'id' => $member->ulid,
                'name' => $member->user->name,
                'role' => $member->membership->role,
                'languages' => $member->languages ?? [],
            ])->values(),
            'coverage' => $group->membership->isLead() ? $group->coverage() : null,
        ])]);
    }

    /**
     * Mes tâches : celles qui me sont assignées et celles de tout mon groupe.
     */
    public function tasks(Request $request): JsonResponse
    {
        $profile = $this->activeProfile($request);

        $tasks = Task::whereIn('group_id', $profile->groups()->pluck('volunteer_groups.id'))
            ->where(fn ($query) => $query->doesntHave('assignees')
                ->orWhereHas('assignees', fn ($assignee) => $assignee->where('volunteer_profiles.id', $profile->id)))
            ->with('group', 'assignees.user')
            ->orderByRaw("case status when 'done' then 1 else 0 end")->orderBy('starts_at')->get();

        return response()->json(['data' => TaskResource::collection($tasks)]);
    }

    /**
     * Cocher une tâche : todo → in_progress → done.
     */
    public function updateTask(Request $request, Task $task): JsonResponse
    {
        $profile = $this->activeProfile($request);
        $data = $request->validate(['status' => ['required', Rule::in(['todo', 'in_progress', 'done'])]]);

        abort_unless($task->group->hasMember($request->user()), 403);
        $assigned = $task->assignees()->where('volunteer_profiles.id', $profile->id)->exists();
        abort_unless($assigned || ! $task->assignees()->exists(), 403);

        if ($assigned) {
            $task->assignees()->updateExistingPivot($profile->id, ['done_at' => $data['status'] === 'done' ? now() : null]);
            $pending = $task->assignees()->wherePivotNull('done_at')->count();
            $task->update(['status' => $pending === 0 ? 'done' : ($data['status'] === 'todo' && $pending === $task->assignees()->count() ? 'todo' : 'in_progress')]);
        } else {
            $task->update(['status' => $data['status']]);
        }

        $task->load('group', 'assignees.user');
        TaskUpdated::dispatch($task->group->ulid, ['task' => (new TaskResource($task))->resolve(), 'action' => 'status']);

        return response()->json(['data' => new TaskResource($task)]);
    }

    /**
     * Jeton de mon QR code de pointage (signé, sans donnée personnelle lisible).
     */
    public function qr(Request $request, QrTokenService $tokens): JsonResponse
    {
        $profile = $this->activeProfile($request);

        return response()->json(['data' => ['token' => $tokens->make('volunteer', $profile->ulid)]]);
    }

    /**
     * Alerte « Besoin d'aide », avec la position GPS si le bénévole l'autorise.
     */
    public function help(Request $request, VolunteerService $volunteers): JsonResponse
    {
        $profile = $this->activeProfile($request);
        $data = $request->validate([
            'group_id' => ['nullable', 'string'],
            'message' => ['nullable', 'string', 'max:255'],
            'lat' => ['nullable', 'numeric', 'between:-90,90', 'required_with:lng'],
            'lng' => ['nullable', 'numeric', 'between:-180,180', 'required_with:lat'],
        ]);

        $groups = $profile->groups();
        $group = isset($data['group_id']) ? $groups->where('ulid', $data['group_id'])->first() : $groups->first();
        abort_if(isset($data['group_id']) && $group === null, 403);

        $alert = $volunteers->requestHelp($profile, $group, $data);

        return response()->json(['data' => ['id' => $alert->ulid]], 201);
    }

    /**
     * Attestation PDF de bénévolat (lien temporaire).
     */
    public function certificate(Request $request): JsonResponse
    {
        $certificate = $this->activeProfile($request)->certificate;
        abort_if($certificate === null, 404);

        return response()->json(['data' => [
            'hours' => $certificate->hours,
            'issued_at' => $certificate->issued_at->toIso8601String(),
            'url' => URL::temporarySignedRoute('files.volunteer-certificate', now()->addMinutes(config('deuxmers.signed_url_minutes')), ['certificate' => $certificate->ulid]),
        ]]);
    }

    public function points(Request $request, VolunteerService $volunteers): JsonResponse
    {
        $profile = $this->activeProfile($request);
        $completed = count($volunteers->attendanceSummary($profile)['completed_group_ids']);
        $perBib = max(1, (int) config('deuxmers.shifts_per_free_bib'));

        return response()->json(['data' => [
            'points' => $completed * config('deuxmers.points_per_shift'),
            'completed_shifts' => $completed,
            'shifts_per_free_bib' => $perBib,
            'free_bibs_earned' => intdiv($completed, $perBib),
        ]]);
    }

    private function activeProfile(Request $request): VolunteerProfile
    {
        $profile = VolunteerProfile::currentFor($request->user());
        abort_unless($profile?->isActive(), 403, __('volunteer.not_approved'));

        return $profile;
    }

    /**
     * @return array<string, mixed>
     */
    private function validateProfile(Request $request, Edition $edition, bool $creating): array
    {
        $required = $creating ? 'required' : 'sometimes';

        $data = $request->validate([
            'birth_date' => [$required, 'date', 'before:today'],
            'languages' => [$required, 'array', 'min:1'],
            'languages.*' => [Rule::in(VolunteerProfile::LANGUAGES)],
            'skills' => ['sometimes', 'array'],
            'skills.*' => [Rule::in(VolunteerProfile::SKILLS)],
            'tshirt_size' => [$required, Rule::in(['XS', 'S', 'M', 'L', 'XL', 'XXL'])],
            'diet' => ['nullable', 'string', 'max:120'],
            'emergency_contact' => [$required, 'array'],
            'emergency_contact.name' => ['required_with:emergency_contact', 'string', 'max:120'],
            'emergency_contact.phone' => ['required_with:emergency_contact', 'string', 'max:32'],
            'shift_ids' => [$required, 'array', 'min:1'],
            'shift_ids.*' => ['string', Rule::exists('volunteer_shifts', 'ulid')->where('edition_id', $edition->id)],
        ]);

        if (isset($data['birth_date']) && now()->parse($data['birth_date'])->diffInYears($edition->starts_on) < 18) {
            throw ValidationException::withMessages(['birth_date' => [__('volunteer.minimum_age')]]);
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function presentShift(VolunteerShift $shift): array
    {
        return [
            'id' => $shift->ulid,
            'name' => $shift->name,
            'starts_at' => $shift->starts_at->toIso8601String(),
            'ends_at' => $shift->ends_at->toIso8601String(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function presentProfile(VolunteerProfile $profile): array
    {
        return [
            'id' => $profile->ulid,
            'status' => $profile->status,
            'birth_date' => $profile->birth_date?->toDateString(),
            'languages' => $profile->languages ?? [],
            'skills' => $profile->skills ?? [],
            'tshirt_size' => $profile->tshirt_size,
            'diet' => $profile->diet,
            'emergency_contact' => $profile->emergency_contact,
            'points' => $profile->points,
            'shifts' => $profile->shifts()->orderBy('starts_at')->get()->map(fn (VolunteerShift $shift) => $this->presentShift($shift)),
            'has_certificate' => $profile->certificate()->exists(),
        ];
    }
}
