<?php

namespace App\Models;

use App\Models\Concerns\HasPublicUlid;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Colonnes de la table `volunteer_certificates` (générées depuis le schéma).
 *
 * @property int $id
 * @property string $ulid
 * @property int $volunteer_profile_id
 * @property float $hours
 * @property string $file_path
 * @property Carbon $issued_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class VolunteerCertificate extends Model
{
    protected $guarded = [];

    use HasPublicUlid;

    protected function casts(): array
    {
        return ['issued_at' => 'datetime', 'hours' => 'float'];
    }

    /** @return BelongsTo<VolunteerProfile, $this> */
    public function profile(): BelongsTo
    {
        return $this->belongsTo(VolunteerProfile::class, 'volunteer_profile_id');
    }
}
