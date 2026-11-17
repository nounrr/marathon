<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `checkins` (générées depuis le schéma).
 *
 * @property int $id
 * @property int $volunteer_profile_id
 * @property int $group_id
 * @property string $type
 * @property int $scanned_by
 * @property Carbon $scanned_at
 * @property Carbon $synced_at
 * @property string|null $client_uuid
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class Checkin extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return ['scanned_at' => 'datetime', 'synced_at' => 'datetime'];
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
