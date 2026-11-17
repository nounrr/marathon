<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Support\Carbon;
use Spatie\Translatable\HasTranslations;

/**
 * Créneau proposé aux bénévoles (retrait des dossards, courses enfants, course principale, rangement).
 *
 * @property int $id
 * @property string $ulid
 * @property int $edition_id
 * @property string $name
 * @property Carbon $starts_at
 * @property Carbon $ends_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class VolunteerShift extends Model
{
    use HasPublicUlid, HasTranslations;

    protected $guarded = [];

    /** @var list<string> */
    public array $translatable = ['name'];

    protected function casts(): array
    {
        return ['starts_at' => 'datetime', 'ends_at' => 'datetime'];
    }

    /** @return BelongsTo<Edition, $this> */
    public function edition(): BelongsTo
    {
        return $this->belongsTo(Edition::class);
    }

    /** @return BelongsToMany<VolunteerProfile, $this> */
    public function profiles(): BelongsToMany
    {
        return $this->belongsToMany(VolunteerProfile::class, 'volunteer_shift_user', 'shift_id', 'volunteer_profile_id');
    }

    public function overlaps(self $other): bool
    {
        return $this->starts_at < $other->ends_at && $other->starts_at < $this->ends_at;
    }
}
