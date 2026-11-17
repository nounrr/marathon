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
 * Candidature et profil bénévole d'un compte pour une édition.
 * Statuts : applied → approved ou rejected → assigned (placé dans un groupe).
 *
 * @property int $id
 * @property string $ulid
 * @property int $user_id
 * @property int $edition_id
 * @property Carbon|null $birth_date
 * @property array<array-key, mixed>|null $languages
 * @property array<array-key, mixed>|null $skills
 * @property string|null $tshirt_size
 * @property string|null $diet
 * @property array<array-key, mixed>|null $emergency_contact
 * @property string $status
 * @property int $points
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read GroupMembership $membership présent quand le profil est chargé via VolunteerGroup::members()
 * @property-read TaskAssignment $assignment présent quand le profil est chargé via Task::assignees()
 */
class VolunteerProfile extends Model
{
    use HasPublicUlid, SoftDeletes;

    public const LANGUAGES = ['fr', 'ar', 'ary', 'en', 'es', 'amazigh', 'other'];

    public const SKILLS = ['first_aid', 'logistics', 'reception', 'photo', 'medical', 'driving', 'other'];

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'birth_date' => 'date',
            'languages' => 'array',
            'skills' => 'array',
            'emergency_contact' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    /** @return BelongsTo<Edition, $this> */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class);
    }

    /** @return BelongsToMany<VolunteerShift, $this> */
    public function shifts(): BelongsToMany
    {
        return $this->belongsToMany(VolunteerShift::class, 'volunteer_shift_user', 'volunteer_profile_id', 'shift_id');
    }

    /** @return BelongsToMany<VolunteerGroup, $this, GroupMembership, 'membership'> */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(VolunteerGroup::class, 'volunteer_group_members', 'volunteer_profile_id', 'group_id')
            ->using(GroupMembership::class)->as('membership')->withPivot('id', 'role')->withTimestamps();
    }

    /** @return HasMany<Checkin, $this> */
    public function checkins(): HasMany
    {
        return $this->hasMany(Checkin::class);
    }

    /** @return HasOne<VolunteerCertificate, $this> */
    public function certificate(): HasOne
    {
        return $this->hasOne(VolunteerCertificate::class);
    }

    public function isActive(): bool
    {
        return in_array($this->status, ['approved', 'assigned'], true);
    }

    /**
     * Profil bénévole du compte pour l'édition en cours.
     */
    public static function currentFor(User $user): ?self
    {
        $edition = Edition::current();

        return $edition ? self::where('user_id', $user->id)->where('edition_id', $edition->id)->first() : null;
    }
}
