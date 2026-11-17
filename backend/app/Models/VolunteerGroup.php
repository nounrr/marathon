<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `volunteer_groups` (générées depuis le schéma).
 *
 * @property int $id
 * @property string $ulid
 * @property int $edition_id
 * @property int $shift_id
 * @property string $name
 * @property string|null $description
 * @property string|null $zone
 * @property string|null $meeting_point
 * @property float|null $lat
 * @property float|null $lng
 * @property int $required_count
 * @property string $color
 * @property array<array-key, mixed>|null $needed_languages
 * @property array<array-key, mixed>|null $needed_skills
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read GroupMembership $membership présent quand le groupe est chargé via VolunteerProfile::groups()
 */
class VolunteerGroup extends Model
{
    use HasPublicUlid, SoftDeletes;

    protected $guarded = [];

    protected function casts(): array
    {
        return ['needed_languages' => 'array', 'needed_skills' => 'array', 'lat' => 'float', 'lng' => 'float'];
    }

    protected static function booted(): void
    {
        // La création d'un groupe crée automatiquement son salon de chat privé.
        static::created(function (self $group) {
            ChatChannel::create(['type' => 'group', 'name' => ['fr' => $group->name], 'group_id' => $group->id]);
        });
        static::updated(function (self $group) {
            if ($group->wasChanged('name')) {
                $group->channel?->update(['name' => ['fr' => $group->name]]);
            }
        });
    }

    /** @return BelongsTo<Edition, $this> */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class);
    }

    /** @return BelongsTo<VolunteerShift, $this> */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(VolunteerShift::class, 'shift_id');
    }

    /** @return BelongsToMany<VolunteerProfile, $this, GroupMembership, 'membership'> */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(VolunteerProfile::class, 'volunteer_group_members', 'group_id', 'volunteer_profile_id')
            ->using(GroupMembership::class)->as('membership')->withPivot('id', 'role')->withTimestamps();
    }

    /** @return BelongsToMany<VolunteerProfile, $this, GroupMembership, 'membership'> */
    public function leads(): BelongsToMany
    {
        return $this->members()->wherePivot('role', 'lead');
    }

    /** @return HasMany<Task, $this> */
    public function tasks(): HasMany
    {
        return $this->hasMany(Task::class, 'group_id');
    }

    /** @return HasMany<Checkin, $this> */
    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class, 'group_id');
    }

    /** @return HasOne<ChatChannel, $this> */
    public function channel(): HasOne
    {
        return $this->hasOne(ChatChannel::class, 'group_id');
    }

    public function hasMember(User $user): bool
    {
        return $this->members()->where('volunteer_profiles.user_id', $user->id)->exists();
    }

    public function hasLead(User $user): bool
    {
        return $this->leads()->where('volunteer_profiles.user_id', $user->id)->exists();
    }

    /**
     * Identifiants des profils présents : dernier pointage = arrivée.
     *
     * @return list<int>
     */
    public function presentProfileIds(): array
    {
        return $this->checkins()->orderBy('scanned_at')->orderBy('id')->get()
            ->groupBy('volunteer_profile_id')
            ->filter(fn ($scans) => $scans->last()->type === 'in')
            ->keys()->all();
    }

    /**
     * Indicateur de couverture : présents sur requis (vert si complet, orange au-dessus de 70 %, rouge en dessous).
     *
     * @return array{present: int, assigned: int, required: int, level: string}
     */
    public function coverage(): array
    {
        $present = count($this->presentProfileIds());
        $ratio = $this->required_count > 0 ? $present / $this->required_count : 1;

        return [
            'present' => $present,
            'assigned' => $this->members()->count(),
            'required' => $this->required_count,
            'level' => $ratio >= 1 ? 'green' : ($ratio >= 0.7 ? 'orange' : 'red'),
        ];
    }
}
