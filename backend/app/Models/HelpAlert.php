<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `help_alerts` (générées depuis le schéma).
 *
 * @property int $id
 * @property string $ulid
 * @property int $volunteer_profile_id
 * @property int|null $group_id
 * @property string|null $message
 * @property float|null $lat
 * @property float|null $lng
 * @property Carbon|null $resolved_at
 * @property int|null $resolved_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class HelpAlert extends Model
{
    protected $guarded = [];

    use HasPublicUlid;

    protected function casts(): array
    {
        return ['resolved_at' => 'datetime', 'lat' => 'float', 'lng' => 'float'];
    }

    /** @return BelongsTo<VolunteerProfile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(VolunteerProfile::class, 'volunteer_profile_id');
    }

    /** @return BelongsTo<VolunteerGroup, $this> */
    public function group(): BelongsTo
    {
        return $this->belongsTo(VolunteerGroup::class, 'group_id');
    }
}
