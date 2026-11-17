<?php

namespace App\Services;

use App\Enums\Role;
use App\Events\CheckinRecorded;
use App\Events\HelpRequested;
use App\Models\Checkin;
use App\Models\HelpAlert;
use App\Models\User;
use App\Models\VolunteerCertificate;
use App\Models\VolunteerGroup;
use App\Models\VolunteerProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use DomainException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class VolunteerService
{
    public function __construct(
        private readonly Notifier $notifier,
        private readonly QrTokenService $tokens,
    ) {}

    public function approve(VolunteerProfile $profile): void
    {
        $profile->update(['status' => $profile->groups()->exists() ? 'assigned' : 'approved']);
        $profile->user->assignRole(Role::Volunteer->value);
        $this->notifier->push($profile->user, 'volunteer_approved');
    }

    public function reject(VolunteerProfile $profile): void
    {
        $profile->groups()->detach();
        $profile->update(['status' => 'rejected']);
        $profile->user->removeRole(Role::Volunteer->value);
        $this->notifier->push($profile->user, 'volunteer_rejected');
    }

    /**
     * Ajoute un bénévole à un groupe. Un bénévole appartient à un seul groupe par créneau.
     */
    public function addMember(VolunteerGroup $group, VolunteerProfile $profile, string $role = 'member'): void
    {
        if (! $profile->isActive()) {
            throw new DomainException(__('volunteer.not_approved'));
        }

        $group->loadMissing('shift');
        $conflict = $profile->groups()->with('shift')->where('volunteer_groups.id', '!=', $group->id)->get()
            ->first(fn (VolunteerGroup $other) => $other->shift->overlaps($group->shift));

        if ($conflict !== null) {
            throw new DomainException(__('volunteer.shift_conflict', ['group' => $conflict->name]));
        }

        $group->members()->syncWithoutDetaching([$profile->id => ['role' => $role]]);
        $profile->update(['status' => 'assigned']);

        $this->notifier->push($profile->user, 'group_assigned', ['group' => $group->name], ['group_id' => $group->ulid]);
    }

    public function removeMember(VolunteerGroup $group, VolunteerProfile $profile): void
    {
        $group->members()->detach($profile->id);

        if ($profile->status === 'assigned' && ! $profile->groups()->exists()) {
            $profile->update(['status' => 'approved']);
        }
    }

    public function setRole(VolunteerGroup $group, VolunteerProfile $profile, string $role): void
    {
        $group->members()->updateExistingPivot($profile->id, ['role' => $role]);

        if ($role === 'lead') {
            $this->notifier->push($profile->user, 'group_lead', ['group' => $group->name], ['group_id' => $group->ulid]);
        }
    }

    /**
     * Suggestion automatique : classe les candidats selon leurs disponibilités,
     * leurs langues et leurs compétences par rapport aux besoins du groupe. L'admin valide toujours.
     *
     * @return Collection<int, array{profile: VolunteerProfile, score: int, reasons: list<string>}>
     */
    public function suggest(VolunteerGroup $group, int $limit = 20): Collection
    {
        $group->loadMissing('shift');
        $memberIds = $group->members()->pluck('volunteer_profiles.id');

        return VolunteerProfile::where('edition_id', $group->edition_id)
            ->whereIn('status', ['approved', 'assigned'])
            ->whereNotIn('id', $memberIds)
            ->with('user', 'shifts', 'groups.shift')
            ->get()
            ->reject(fn (VolunteerProfile $profile) => $profile->groups->contains(fn (VolunteerGroup $other) => $other->shift->overlaps($group->shift)))
            ->map(fn (VolunteerProfile $profile) => [
                'profile' => $profile,
                'score' => $this->score($group, $profile),
                'reasons' => $this->reasons($group, $profile),
            ])
            ->sortByDesc('score')->take($limit)->values();
    }

    private function score(VolunteerGroup $group, VolunteerProfile $profile): int
    {
        return ($profile->shifts->contains('id', $group->shift_id) ? 3 : 0)
            + count(array_intersect($group->needed_languages ?? [], $profile->languages ?? []))
            + 2 * count(array_intersect($group->needed_skills ?? [], $profile->skills ?? []));
    }

    /**
     * Raisons de la suggestion, affichées à l'admin.
     *
     * @return list<string>
     */
    private function reasons(VolunteerGroup $group, VolunteerProfile $profile): array
    {
        $languages = array_intersect($group->needed_languages ?? [], $profile->languages ?? []);
        $skills = array_intersect($group->needed_skills ?? [], $profile->skills ?? []);

        return array_values(array_filter([
            $profile->shifts->contains('id', $group->shift_id) ? 'Disponible sur ce créneau' : null,
            $languages !== [] ? 'Langues : '.implode(', ', $languages) : null,
            $skills !== [] ? 'Compétences : '.implode(', ', $skills) : null,
        ]));
    }

    /**
     * Enregistre un lot de scans de pointage (y compris ceux faits hors ligne).
     *
     * @param  list<array{token: string, type: string, scanned_at?: string|null, client_uuid?: string|null}>  $scans
     * @return list<array{client_uuid: string|null, status: string, name?: string}>
     */
    public function recordCheckins(VolunteerGroup $group, User $lead, array $scans): array
    {
        $results = [];

        foreach ($scans as $scan) {
            $uuid = $scan['client_uuid'] ?? null;
            $ulid = $this->tokens->read($scan['token'], 'volunteer');
            $profile = $ulid ? VolunteerProfile::where('ulid', $ulid)->with('user')->first() : null;

            if ($profile === null) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'invalid'];

                continue;
            }
            if (! $group->members()->where('volunteer_profiles.id', $profile->id)->exists()) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'not_member', 'name' => $profile->user->name];

                continue;
            }
            if ($uuid !== null && Checkin::where('client_uuid', $uuid)->exists()) {
                $results[] = ['client_uuid' => $uuid, 'status' => 'duplicate', 'name' => $profile->user->name];

                continue;
            }

            $checkin = Checkin::create([
                'volunteer_profile_id' => $profile->id,
                'group_id' => $group->id,
                'type' => $scan['type'],
                'scanned_by' => $lead->id,
                'scanned_at' => isset($scan['scanned_at']) ? Carbon::parse($scan['scanned_at']) : now(),
                'synced_at' => now(),
                'client_uuid' => $uuid,
            ]);

            CheckinRecorded::dispatch($group->ulid, [
                'profile_id' => $profile->ulid,
                'name' => $profile->user->name,
                'type' => $checkin->type,
                'scanned_at' => $checkin->scanned_at->toIso8601String(),
            ]);
            $results[] = ['client_uuid' => $uuid, 'status' => 'ok', 'name' => $profile->user->name];
        }

        return $results;
    }

    /**
     * Bouton « Besoin d'aide » : alerte le responsable du groupe et les admins.
     *
     * @param  array{message?: string|null, lat?: float|null, lng?: float|null}  $data
     */
    public function requestHelp(VolunteerProfile $profile, ?VolunteerGroup $group, array $data): HelpAlert
    {
        $alert = HelpAlert::create([
            'volunteer_profile_id' => $profile->id,
            'group_id' => $group?->id,
            'message' => $data['message'] ?? null,
            'lat' => $data['lat'] ?? null,
            'lng' => $data['lng'] ?? null,
        ]);

        $leadIds = $group ? $group->leads()->pluck('volunteer_profiles.user_id')->all() : [];
        $adminIds = User::role(Role::panelRoles())->pluck('id')->all();
        $recipients = array_values(array_diff(array_unique([...$leadIds, ...$adminIds]), [$profile->user_id]));

        $this->notifier->push($recipients, 'help_requested', [
            'name' => $profile->user->name,
            'group' => $group->name ?? '-',
        ], ['alert_id' => $alert->ulid, 'group_id' => $group?->ulid, 'lat' => $alert->lat, 'lng' => $alert->lng], 'urgent');

        if ($group) {
            HelpRequested::dispatch($group->ulid, [
                'alert_id' => $alert->ulid,
                'name' => $profile->user->name,
                'message' => $alert->message,
                'lat' => $alert->lat,
                'lng' => $alert->lng,
            ]);
        }

        return $alert;
    }

    /**
     * Heures de présence par groupe, calculées d'après les paires arrivée → départ.
     *
     * @return array{hours: float, completed_group_ids: list<int>}
     */
    public function attendanceSummary(VolunteerProfile $profile): array
    {
        $minutes = 0;
        $completed = [];

        foreach ($profile->checkins()->orderBy('scanned_at')->orderBy('id')->get()->groupBy('group_id') as $groupId => $scans) {
            $in = null;
            foreach ($scans as $scan) {
                if ($scan->type === 'in') {
                    $in ??= $scan->scanned_at;
                } elseif ($in !== null) {
                    $minutes += $in->diffInMinutes($scan->scanned_at);
                    $completed[] = (int) $groupId;
                    $in = null;
                }
            }
        }

        return ['hours' => round($minutes / 60, 2), 'completed_group_ids' => array_values(array_unique($completed))];
    }

    /**
     * Après l'événement : attestation PDF (nom, groupe, poste, heures) et points bénévole.
     */
    public function issueCertificate(VolunteerProfile $profile): ?VolunteerCertificate
    {
        $summary = $this->attendanceSummary($profile);

        if ($summary['hours'] <= 0) {
            return null;
        }

        return DB::transaction(function () use ($profile, $summary) {
            $profile->load('user', 'edition', 'groups.shift');
            $profile->update(['points' => count($summary['completed_group_ids']) * config('deuxmers.points_per_shift')]);

            $path = 'volunteer-certificates/'.$profile->ulid.'.pdf';
            Storage::disk('local')->put($path, Pdf::loadView('pdf.volunteer-certificate', [
                'profile' => $profile,
                'hours' => $summary['hours'],
                'groups' => $profile->groups->whereIn('id', $summary['completed_group_ids']),
            ])->output());

            $certificate = VolunteerCertificate::updateOrCreate(
                ['volunteer_profile_id' => $profile->id],
                ['hours' => $summary['hours'], 'file_path' => $path, 'issued_at' => now()],
            );

            $this->notifier->push($profile->user, 'volunteer_certificate');
            $this->notifier->mail($profile->user, 'volunteer_certificate', ['hours' => (string) $summary['hours']], [
                'disk' => 'local', 'path' => $path, 'name' => 'attestation-benevole.pdf',
            ]);

            return $certificate;
        });
    }
}
